<?php
namespace App\Http\Controllers;
use App\Models\ErpEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
class HrDashboardController extends Controller {
 public function index(Request $r) {
  abort_unless($r->user()->hasAnyRole(['Admin','Super Admin']) && $r->user()->school_id,403);
  $school=(int)$r->user()->school_id; $today=Carbon::today();
  $q=fn($t)=>DB::table($t)->where($t.'.school_id',$school);
  $years=$q('academic_years')->orderByDesc('start_date')->get();
  $year=$r->filled('year_id')?$years->firstWhere('id',(int)$r->year_id):($years->firstWhere('is_current',1)??$years->first());
  abort_if($r->filled('year_id')&&!$year,422,'Invalid academic year');
  $start=Carbon::parse($year->start_date??$today->copy()->startOfYear()); $end=Carbon::parse($year->end_date??$today->copy()->endOfYear());
  $asOf=$end->lt($today)?$end:$today;
  $r->validate(['month'=>'nullable|date_format:Y-m']);
  $month=$r->input('month',$asOf->format('Y-m')); $ms=Carbon::createFromFormat('!Y-m',$month); $me=$ms->copy()->endOfMonth();
  $all=ErpEmployee::where('school_id',$school)->get();
  $classify=fn($e)=>match(strtolower(trim((string)$e->staff_category))){'teaching','teaching staff'=>'Teaching','non-teaching','non teaching','non-teaching staff','non teaching staff'=>'Non-teaching',default=>'Unclassified'};
  $onDate=fn($d)=>$all->filter(fn($e)=>$e->joining_date && $e->joining_date->lte($d) && (!$e->date_of_separation || $e->date_of_separation->gt($d)));
  $staff=$onDate($asOf); $active=$staff->where('status','active'); $mix=$staff->countBy($classify);
  $join=$all->filter(fn($e)=>$e->joining_date && $e->joining_date->betweenIncluded($start,$asOf))->count();
  $exit=$all->filter(fn($e)=>$e->date_of_separation && $e->date_of_separation->betweenIncluded($start,$asOf))->count();
  $trend=$years->filter(fn($y)=>$y->start_date <= $asOf->toDateString())->take(3)->reverse()->map(function($y)use($onDate,$asOf,$classify){$s=$onDate(Carbon::parse(min($y->end_date,$asOf->toDateString())));return ['year'=>$y->name,'total'=>$s->count(),'mix'=>$s->countBy($classify)];});
  $run=Schema::hasTable('hr_payroll_runs')?$q('hr_payroll_runs')->where('pay_month',$month)->first():null;
  $pay=$run&&Schema::hasTable('hr_payslips')?$q('hr_payslips')->where('payroll_run_id',$run->id)->selectRaw('COUNT(*) as slips, SUM(prorated_earnings + adjustment_earnings) as gross, SUM(base_deductions + adjustment_deductions + advance_recovery) as deductions, SUM(net_salary) as net')->first():null;
  $att=collect(); if(Schema::hasTable('hr_daily_attendance')&&Schema::hasTable('hr_attendance_statuses')) $att=$q('hr_daily_attendance')->join('hr_attendance_statuses as s',function($j){$j->on('s.id','=','hr_daily_attendance.attendance_status_id')->on('s.school_id','=','hr_daily_attendance.school_id');})->whereBetween('attendance_date',[$ms->toDateString(),$me->toDateString()])->groupBy('s.count_as')->selectRaw('s.count_as, COUNT(*) as total')->pluck('total','count_as');
  $leaves=Schema::hasTable('teacher_staff_leave_requests')?$q('teacher_staff_leave_requests')->where('status','approved')->where('start_date','<=',$me->toDateString())->where('end_date','>=',$ms->toDateString())->get()->countBy('leave_type'):collect();
  $pending=Schema::hasTable('teacher_staff_leave_requests')?$q('teacher_staff_leave_requests')->where('status','pending')->count():null;
  $adv=Schema::hasTable('hr_salary_advances')?$q('hr_salary_advances')->where('status','pending')->count():null;
  $prob=$active->filter(fn($e)=>!$e->confirmation_date && $e->probation_ends_on); $confirmed=$active->filter(fn($e)=>$e->confirmation_date && $e->confirmation_date->lte($asOf))->count();
  $due=$prob->filter(fn($e)=>$e->probation_ends_on->lte($today->copy()->addDays(30)))->count();
  $contract=$active->where('employment_type','Contract')->count();
  return view('hr-payroll.dashboard',compact('years','year','month','staff','active','mix','join','exit','trend','run','pay','att','leaves','pending','adv','prob','confirmed','due','contract'));
 }
}
