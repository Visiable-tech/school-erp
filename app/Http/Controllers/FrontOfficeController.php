<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Carbon\CarbonImmutable;
use App\Support\FrontOfficeWorkflows;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class FrontOfficeController extends Controller {
 private const TYPES=['Parent / Guardian','Admission Enquiry','Vendor','Official','Other'];
 private function scope(string $permission){ $u=auth()->user(); abort_unless($u && $u->status && $u->school_id && $u->can('front-office.view') && $u->can('front-office.'.$permission),403); return DB::table('front_office_visits')->where('school_id',$u->school_id); }
 private function today(){return now('Asia/Kolkata')->toDateString();}
 // Visit records are date-based, not enrollment-based. Always use the
 // school-specific academic-year boundaries, including historical sessions.
 private function validateRange(string $from,string $to):void {
  if($from>$to)throw ValidationException::withMessages(['to'=>'End date must be on or after start date.']);
  if(CarbonImmutable::parse($from)->diffInDays(CarbonImmutable::parse($to))>366)
   throw ValidationException::withMessages(['to'=>'Choose a date range of at most 367 days.']);
 }
 public function dashboard(Request $r){
  $base=$this->scope('view'); $school=auth()->user()->school_id;
  $today=$this->today();
  $years=DB::table('academic_years')->where('school_id',$school)->orderByDesc('start_date')->get(['id','name','start_date','end_date','is_current']);
  $allowed=$years->pluck('id')->map(fn($id)=>(string)$id)->push('all')->all();
  $v=$r->validate([
   'academic_year_id'=>['nullable',Rule::in($allowed)],
   'from'=>'nullable|required_with:to|date_format:Y-m-d','to'=>'nullable|required_with:from|date_format:Y-m-d',
  ]);
  $defaultYear=$years->first(fn($y)=>$y->start_date<=$today && $y->end_date>=$today && $y->is_current)
   ?? $years->first(fn($y)=>$y->start_date<=$today && $y->end_date>=$today)
   ?? $years->firstWhere('is_current',1);
  $yearId=(string)($v['academic_year_id']??$defaultYear?->id??'all');
  $year=$yearId==='all'?null:$years->firstWhere('id',(int)$yearId);
  if($year && $year->start_date>$year->end_date)
   throw ValidationException::withMessages(['academic_year_id'=>'Selected academic year has invalid start/end dates.']);
  // Initial visit: today if possible. Changing year without dates: full year
  // to date (or complete historical/future session), never another session.
  $initial=!$r->hasAny(['academic_year_id','from','to']);
  $todayInYear=!$year||($year->start_date<=$today && $year->end_date>=$today);
  $defaultFrom=($initial && $todayInYear)?$today:($year?->start_date??$today);
  $defaultTo=$year?($todayInYear?$today:$year->end_date):$today;
  $from=$v['from']??$defaultFrom; $to=$v['to']??$defaultTo;
  $this->validateRange($from,$to);
  if($year && ($from<$year->start_date||$to>$year->end_date))
   throw ValidationException::withMessages(['from'=>'Both dates must fall within the selected academic year. Clear dates to use the selected session.']);
  $q=(clone $base)->whereBetween('visit_date',[$from,$to]);
  $entries=(clone $q)->count(); $people=(int)(clone $q)->sum('team_size');
  $open=(clone $q)->whereNull('out_time')->count();
  $categories=(clone $q)->selectRaw('visitor_type, COUNT(*) AS total')->groupBy('visitor_type')->pluck('total','visitor_type');
  $parents=(int)$categories->get('Parent / Guardian',0);
  $recent=(clone $q)->orderByDesc('visit_date')->orderByDesc('in_time')->orderByDesc('id')->limit(10)->get();
  // For a single selected day, show context from the previous six days (within the chosen session).
  // All KPI cards and lists still use the exact selected date range.
  $trendFrom=$from;
  if($from===$to){
   $trendFrom=CarbonImmutable::parse($to)->subDays(6)->toDateString();
   if($year && $trendFrom<$year->start_date)$trendFrom=$year->start_date;
  }
  $daily=(clone $base)->whereBetween('visit_date',[$trendFrom,$to])
   ->selectRaw('visit_date, COUNT(*) AS total')->groupBy('visit_date')->pluck('total','visit_date');
  $start=CarbonImmutable::parse($trendFrom); $end=CarbonImmutable::parse($to);
  $monthly=$start->diffInDays($end)>30;
  $days=collect();
  if($monthly){
   $totals=$daily->groupBy(fn($count,$date)=>substr($date,0,7))->map(fn($counts)=>$counts->sum());
   for($d=$start->startOfMonth();$d<=$end;$d=$d->addMonth())
    $days->push(['label'=>$d->format('M Y'),'total'=>(int)$totals->get($d->format('Y-m'),0)]);
  }else{
   for($d=$start;$d<=$end;$d=$d->addDay())
    $days->push(['label'=>$d->format('d M'),'total'=>(int)$daily->get($d->toDateString(),0)]);
  }
  $workflowSummary=FrontOfficeWorkflows::summary((int)$school,$from,$to);
  $workQuery=fn(string $kind)=>FrontOfficeWorkflows::query((int)$school,$kind)->whereBetween('record_date',[$from,$to]);
  $incomingCalls=$workQuery('calls')->where('direction','incoming')->count();
  $issueCounts=$workQuery('complaints')->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total','status');
  $recentCalls=$workQuery('calls')->orderByDesc('record_date')->orderByDesc('record_time')->orderByDesc('id')->limit(4)->get();
  $recentMaterials=$workQuery('materials')->orderByDesc('record_date')->orderByDesc('record_time')->orderByDesc('id')->limit(4)->get();
  $appointments=$workQuery('appointments')->orderBy('record_date')->orderBy('record_time')->orderBy('id')->limit(5)->get();
  $communications=$workQuery('communications')->orderByDesc('record_date')->orderByDesc('id')->limit(5)->get();
  // Assignment is free-text in the existing reception registers, not a department foreign key.
  // Strict SQL: group only by a materialized output column, not a nested expression on assigned_to.
  $pendingOwnerRows=DB::table('front_office_work_items')->where('school_id',$school)->whereBetween('record_date',[$from,$to])
   ->where(function($q){
    $q->where(function($q){$q->where('kind','complaints')->whereIn('status',FrontOfficeWorkflows::KINDS['complaints']['open']);})
      ->orWhere(function($q){$q->where('kind','helpdesk')->whereIn('status',FrontOfficeWorkflows::KINDS['helpdesk']['open']);});
   })->selectRaw("COALESCE(NULLIF(TRIM(assigned_to), ''), 'Unassigned') AS owner");
  $pendingOwners=DB::query()->fromSub($pendingOwnerRows,'pending_owner_rows')
   ->select('pending_owner_rows.owner')->selectRaw('COUNT(*) AS total')
   ->groupBy('pending_owner_rows.owner')->orderByDesc('total')->orderBy('pending_owner_rows.owner')->limit(5)->get();
  return view('front-office.dashboard',compact('today','from','to','years','yearId','year','entries','people','parents','open','categories','recent','days','monthly','trendFrom','workflowSummary','incomingCalls','issueCounts','recentCalls','recentMaterials','appointments','communications','pendingOwners'));
 }
 public function index(Request $r){
  $q=$this->scope('view');
  // Keep the existing date links from create/edit/report compatible.
  $v=$r->validate(['date'=>'nullable|date_format:Y-m-d','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
  $date=$v['date']??$this->today();
  $from=$v['from']??$date; $to=$v['to']??($v['from']??$date);
  $this->validateRange($from,$to);
  $q->whereBetween('visit_date',[$from,$to]);
  $stats=(clone $q)->selectRaw("COUNT(*) AS entries, COALESCE(SUM(team_size),0) AS people, SUM(CASE WHEN visitor_type='Parent / Guardian' THEN 1 ELSE 0 END) AS parents, SUM(CASE WHEN out_time IS NULL THEN 1 ELSE 0 END) AS open_entries, SUM(CASE WHEN out_time IS NOT NULL THEN 1 ELSE 0 END) AS closed_entries")->first();
  $visits=$q->orderByDesc('visit_date')->orderByDesc('in_time')->orderByDesc('id')->paginate(30)->withQueryString();
  return view('front-office.index',compact('from','to','stats','visits'));
 }
 public function create(){ $this->scope('create'); return view('front-office.form',['visit'=>null,'types'=>self::TYPES,'today'=>$this->today(),'time'=>now('Asia/Kolkata')->format('H:i')]); }
 private function data(Request $r){return $r->validate(['visit_date'=>['required','date_format:Y-m-d','before_or_equal:'.$this->today()],'in_time'=>'required|date_format:H:i','out_time'=>'nullable|date_format:H:i|after_or_equal:in_time','visitor_name'=>'required|string|max:255','mobile'=>'nullable|string|max:30','visitor_type'=>['required',Rule::in(self::TYPES)],'team_size'=>'required|integer|min:1|max:1000','meet_person'=>'required|string|max:255','student_name'=>'nullable|string|max:255','purpose'=>'required|string|max:2000','remarks'=>'nullable|string|max:2000']);}
 public function store(Request $r){$this->scope('create'); $v=$this->data($r); DB::table('front_office_visits')->insert($v+['school_id'=>auth()->user()->school_id,'created_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]); return redirect()->route('front-office.visitors',['date'=>$v['visit_date']])->with('success','Visitor saved.');}
 public function edit($id){$visit=$this->scope('edit')->where('id',$id)->first(); abort_unless($visit,404); return view('front-office.form',['visit'=>$visit,'types'=>self::TYPES,'today'=>$this->today(),'time'=>now('Asia/Kolkata')->format('H:i')]);}
 public function update(Request $r,$id){$q=$this->scope('edit')->where('id',$id); abort_unless((clone $q)->exists(),404); $v=$this->data($r); $q->update($v+['updated_at'=>now()]); return redirect()->route('front-office.visitors',['date'=>$v['visit_date']])->with('success','Visitor updated.');}
 public function checkout($id){$q=$this->scope('edit')->where('id',$id); DB::transaction(function()use($q){$visit=(clone $q)->lockForUpdate()->first(); abort_unless($visit,404); if($visit->out_time!==null)return; $time=now('Asia/Kolkata')->format('H:i:s'); if($visit->visit_date!==$this->today() || $time<$visit->in_time) throw ValidationException::withMessages(['out_time'=>'Use Edit to enter the actual checkout time for this visit.']); $q->update(['out_time'=>$time,'updated_at'=>now()]);}); return back()->with('success','Checkout recorded.');}
 public function report(Request $r){$q=$this->scope('view'); $v=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']); $from=$v['from']??now('Asia/Kolkata')->startOfMonth()->toDateString(); $to=$v['to']??$this->today(); if($from>$to)throw ValidationException::withMessages(['to'=>'End date must be on or after start date.']); $rows=$q->whereBetween('visit_date',[$from,$to])->selectRaw("visit_date, COUNT(*) AS entries, SUM(team_size) AS people, SUM(CASE WHEN visitor_type='Parent / Guardian' THEN 1 ELSE 0 END) AS parents")->groupBy('visit_date')->orderByDesc('visit_date')->get(); $workflowSummary=FrontOfficeWorkflows::summary((int)auth()->user()->school_id,$from,$to); return view('front-office.report',compact('rows','from','to','workflowSummary'));}
}
