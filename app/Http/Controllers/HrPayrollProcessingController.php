<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HrPayrollProcessingController extends Controller {
 private const MONEY=['basic','hra','allowance','other_earning','pf','professional_tax','tds','other_deduction'];
 private function school(Request $r):int {abort_unless($r->user()?->school_id,403,'School assignment required');return (int)$r->user()->school_id;}
 private function admin(Request $r):void {\App\Support\HrAccess::enforce($r);}
 private function staff(int $school){return DB::table('erp_employees')->where('school_id',$school)->orderBy('name')->get(['id','name','employee_code','email']);}
 private function validEmployee(int $school,int $id):void {abort_unless(DB::table('erp_employees')->where('school_id',$school)->where('id',$id)->exists(),422,'Invalid employee for school');}
 private function month(Request $r):string {$m=(string)$r->input('pay_month',date('Y-m'));abort_unless(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$m),422,'Invalid pay month');return $m;}
 private function toPaise($value):int {return (int)round(((float)$value)*100);}
 private function amount(int $paise):string {return number_format($paise/100,2,'.','');}
 private function draftOnly(int $school,string $month):void {
  abort_if(DB::table('hr_payroll_runs')->where('school_id',$school)->where('pay_month',$month)->where('status','finalized')->exists(),422,'Payroll is finalized for this month');
 }
 public function profiles(Request $r){$this->admin($r);$school=$this->school($r);
  $profiles=DB::table('hr_salary_profiles as p')->leftJoin('erp_employees as e',function($j){$j->on('e.id','=','p.employee_id')->on('e.school_id','=','p.school_id');})->leftJoin('users as u',function($j){$j->on('u.id','=','p.user_id')->on('u.school_id','=','p.school_id');})->where('p.school_id',$school)->select('p.*',DB::raw("COALESCE(e.name,u.name,'Legacy unmapped employee') as name"))->orderBy('name')->paginate(30);
  $grossRates=DB::table('hr_gross_salary_rates')->where('school_id',$school)->whereIn('employee_id',$profiles->pluck('employee_id')->filter())->where('effective_from','<=',now()->startOfMonth()->toDateString())->orderBy('effective_from')->get()->keyBy('employee_id');
  $staff=$this->staff($school);return view('hr-payroll.processing.profiles',compact('profiles','staff','grossRates'));
 }
 public function saveProfile(Request $r){$this->admin($r);$school=$this->school($r);
  $rules=['employee_id'=>['required','integer',Rule::exists('erp_employees','id')->where('school_id',$school)],'is_active'=>'required|boolean'];
  foreach(self::MONEY as $col)$rules[$col]='required|numeric|between:0,9999999999.99';
  $d=$r->validate($rules);$this->validEmployee($school,(int)$d['employee_id']);
  DB::table('hr_salary_profiles')->updateOrInsert(['school_id'=>$school,'employee_id'=>$d['employee_id']],array_merge($d,['updated_at'=>now()]));
  return back()->with('success','Salary structure saved. Existing finalized payslips remain unchanged.');
 }
 public function advances(Request $r){$this->admin($r);$school=$this->school($r);
  $advances=DB::table('hr_salary_advances as a')->leftJoin('erp_employees as e',function($j){$j->on('e.id','=','a.employee_id')->on('e.school_id','=','a.school_id');})->leftJoin('users as u',function($j){$j->on('u.id','=','a.user_id')->on('u.school_id','=','a.school_id');})
   ->leftJoin('hr_advance_recoveries as rec',function($j){$j->on('rec.salary_advance_id','=','a.id');})
   ->where('a.school_id',$school)->groupBy('a.id','e.name','u.name')
   ->select('a.*',DB::raw("COALESCE(e.name,u.name,'Legacy unmapped employee') as name"),DB::raw('COALESCE(SUM(rec.amount),0) as recovered'))
   ->orderByDesc('a.id')->paginate(30);
  $staff=$this->staff($school);return view('hr-payroll.processing.advances',compact('advances','staff'));
 }
 public function saveAdvance(Request $r){$this->admin($r);$school=$this->school($r);
  $d=$r->validate(['employee_id'=>['required','integer',Rule::exists('erp_employees','id')->where('school_id',$school)],
   'amount'=>'required|numeric|between:0.01,9999999999.99','monthly_recovery'=>'required|numeric|between:0.01,9999999999.99','reason'=>'nullable|string|max:500']);
  abort_if($this->toPaise($d['monthly_recovery'])>$this->toPaise($d['amount']),422,'Recovery cannot exceed advance');
  DB::table('hr_salary_advances')->insert(['school_id'=>$school,'employee_id'=>$d['employee_id'],'amount'=>$d['amount'],
   'monthly_recovery'=>$d['monthly_recovery'],'reason'=>$d['reason']??null,'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);
  return back()->with('success','Advance request recorded; approval does not disburse funds automatically.');
 }
 public function reviewAdvance(Request $r,int $id){$this->admin($r);$school=$this->school($r);
  $d=$r->validate(['decision'=>['required',Rule::in(['approved','rejected'])]]);
  DB::transaction(function()use($school,$id,$d,$r){
   $q=DB::table('hr_salary_advances')->where('school_id',$school)->where('id',$id);
   $a=$q->lockForUpdate()->first();abort_unless($a,404);abort_unless($a->status==='pending',422,'Advance already reviewed');
   $q->update(['status'=>$d['decision'],'approved_on'=>$d['decision']==='approved'?now()->toDateString():null,
    'reviewed_by'=>$r->user()->id,'updated_at'=>now()]);
  });return back()->with('success','Advance reviewed.');
 }
 public function adjustments(Request $r){$this->admin($r);$school=$this->school($r);$month=$this->month($r);
  $items=DB::table('hr_payroll_adjustments as a')->leftJoin('erp_employees as e',function($j){$j->on('e.id','=','a.employee_id')->on('e.school_id','=','a.school_id');})->leftJoin('users as u',function($j){$j->on('u.id','=','a.user_id')->on('u.school_id','=','a.school_id');})->where('a.school_id',$school)->where('a.pay_month',$month)
   ->select('a.*',DB::raw("COALESCE(e.name,u.name,'Legacy unmapped employee') as name"))->orderBy('name')->paginate(30)->withQueryString();$staff=$this->staff($school);
  return view('hr-payroll.processing.adjustments',compact('items','staff','month'));
 }
 public function saveAdjustment(Request $r){$this->admin($r);$school=$this->school($r);
  $d=$r->validate(['employee_id'=>['required','integer',Rule::exists('erp_employees','id')->where('school_id',$school)],
   'pay_month'=>'required|date_format:Y-m','type'=>['required',Rule::in(['earning','deduction'])],
   'label'=>'required|string|max:150','amount'=>'required|numeric|between:0.01,9999999999.99']);
  $this->draftOnly($school,$d['pay_month']);
  DB::table('hr_payroll_adjustments')->insert(array_merge($d,['school_id'=>$school,'created_at'=>now(),'updated_at'=>now()]));
  return back()->with('success','Adjustment saved. Regenerate draft payroll to include it.');
 }
 public function deleteAdjustment(Request $r,int $id){$this->admin($r);$school=$this->school($r);
  $q=DB::table('hr_payroll_adjustments')->where('school_id',$school)->where('id',$id);$item=$q->first();abort_unless($item,404);
  $this->draftOnly($school,$item->pay_month);$q->delete();return back()->with('success','Adjustment deleted. Regenerate draft payroll.');
 }
 public function runs(Request $r){$this->admin($r);$school=$this->school($r);
  $runs=DB::table('hr_payroll_runs as r')->leftJoin('hr_payslips as p','p.payroll_run_id','=','r.id')
   ->where('r.school_id',$school)->groupBy('r.id')->select('r.*',DB::raw('COUNT(p.id) as employee_count'),DB::raw('COALESCE(SUM(p.net_salary),0) as net_total'))
   ->orderByDesc('r.pay_month')->paginate(24);return view('hr-payroll.processing.runs',compact('runs'));
 }
 public function generate(Request $r, \App\Services\MonthlyPayrollService $payroll){$this->admin($r);$school=$this->school($r);
  $d=$r->validate(['pay_month'=>'required|date_format:Y-m','working_days'=>'required|integer|between:1,31','default_paid_days'=>'required|integer|between:0,31']);
  abort_if($d['default_paid_days']>$d['working_days'],422,'Paid days cannot exceed working days');
  try {
   $payroll->generate($school,$r->user()->id,$d['pay_month'],(int)$d['working_days']);
  } catch (\Illuminate\Database\QueryException $e) {
   return back()->withErrors(['payroll'=>'Draft generation failed. No partial payroll was saved.']);
  } catch (\RuntimeException $e) {
   return back()->withErrors(['payroll'=>$e->getMessage()]);
  }
  return redirect()->route('hr-payroll.processing.runs')->with('success','Draft payroll generated. Review every payslip before finalizing.');
 }
 public function finalize(Request $r,int $id){$this->admin($r);$school=$this->school($r);
  DB::transaction(function()use($r,$school,$id){
   DB::table('schools')->where('id',$school)->lockForUpdate()->first();
   $q=DB::table('hr_payroll_runs')->where('school_id',$school)->where('id',$id);
   $run=$q->lockForUpdate()->first();abort_unless($run,404);abort_unless($run->status==='draft',422,'Already finalized');
   abort_unless(DB::table('hr_payslips')->where('school_id',$school)->where('payroll_run_id',$id)->exists(),422,'No payslips in run');
   abort_if(DB::table('hr_payslips')->where('school_id',$school)->where('payroll_run_id',$id)->where('net_salary','<',0)->exists(),422,'Resolve negative net salary before finalizing.');
   $q->update(['status'=>'finalized','finalized_by'=>$r->user()->id,'finalized_at'=>now(),'updated_at'=>now()]);
  });return back()->with('success','Payroll finalized. Payslips are now locked.');
 }
 public function slips(Request $r){$school=$this->school($r);abort_unless($r->user()->status,403);$isAdmin=\App\Support\HrAccess::allows('payslips.view',$r->user());
  $q=DB::table('hr_payslips as p')->leftJoin('erp_employees as e',function($j){$j->on('e.id','=','p.employee_id')->on('e.school_id','=','p.school_id');})->leftJoin('users as u',function($j){$j->on('u.id','=','p.user_id')->on('u.school_id','=','p.school_id');})->join('hr_payroll_runs as r','r.id','=','p.payroll_run_id')
   ->where('p.school_id',$school)->where('r.school_id',$school)->select('p.*',DB::raw("COALESCE(e.name,u.name,'Legacy unmapped employee') as name"),'r.status as run_status');
  if(!$isAdmin)$q->where(fn($q)=>$q->where('e.user_id',$r->user()->id)->orWhere(fn($q)=>$q->whereNull('p.employee_id')->where('p.user_id',$r->user()->id)))->where('r.status','finalized');
  if($r->filled('pay_month')){$month=$this->month($r);$q->where('p.pay_month',$month);}
  $slips=$q->orderByDesc('p.pay_month')->orderBy('name')->paginate(30)->withQueryString();
  return view('hr-payroll.processing.slips',compact('slips','isAdmin'));
 }
 public function showSlip(Request $r,int $id){$school=$this->school($r);abort_unless($r->user()->status,403);$isAdmin=\App\Support\HrAccess::allows('payslips.view',$r->user());
  $q=DB::table('hr_payslips as p')->leftJoin('erp_employees as e',function($j){$j->on('e.id','=','p.employee_id')->on('e.school_id','=','p.school_id');})->leftJoin('users as u',function($j){$j->on('u.id','=','p.user_id')->on('u.school_id','=','p.school_id');})->join('hr_payroll_runs as r','r.id','=','p.payroll_run_id')
   ->where('p.school_id',$school)->where('r.school_id',$school)->where('p.id',$id)->select('p.*',DB::raw("COALESCE(e.name,u.name,'Legacy unmapped employee') as name"),DB::raw('COALESCE(e.email,u.email) as email'),'r.status as run_status');
  if(!$isAdmin)$q->where(fn($q)=>$q->where('e.user_id',$r->user()->id)->orWhere(fn($q)=>$q->whereNull('p.employee_id')->where('p.user_id',$r->user()->id)))->where('r.status','finalized');
  $slip=$q->first();abort_unless($slip,404);$details=json_decode($slip->breakdown,true)?:[];
  return view('hr-payroll.processing.payslip',compact('slip','details'));
 }
}
