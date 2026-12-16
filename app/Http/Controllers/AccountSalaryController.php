<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AccountSalaryController extends Controller {
 private function school(){ $u=auth()->user();abort_unless($u->status && $u->school_id,403);return $u->school_id; }
 private function payments(){return DB::table('account_salary_payments')->where('school_id',$this->school());}
 private function slips(){return DB::table('hr_payslips as p')->join('hr_payroll_runs as r','r.id','=','p.payroll_run_id')->leftJoin('erp_employees as e',function($j){$j->on('e.id','=','p.employee_id')->on('e.school_id','=','p.school_id');})->leftJoin('users as u',function($j){$j->on('u.id','=','p.user_id')->on('u.school_id','=','p.school_id');})->where('p.school_id',$this->school())->where('r.school_id',$this->school())->where('r.status','finalized')->select('p.*','e.employee_code',DB::raw("COALESCE(e.name,u.name,'Legacy unmapped employee') as name"),'r.finalized_at')->selectSub($this->payments()->whereColumn('payslip_id','p.id')->selectRaw('COALESCE(SUM(amount),0)'),'paid');}
 private function month(Request $r){$r->validate(['month'=>'nullable|date_format:Y-m']);return $r->month??now()->format('Y-m');}
 public function index(Request $r){
  $month=$this->month($r);$school=$this->school();
  $q=$this->slips()->where('p.pay_month',$month);
  $summary=DB::query()->fromSub(clone $q,'s')->selectRaw('COALESCE(SUM(net_salary),0) total, COALESCE(SUM(paid),0) paid, COALESCE(SUM(GREATEST(net_salary-paid,0)),0) due')->first();
  $rows=$q->orderBy('name')->paginate(20)->withQueryString();
  $history=$this->payments()->whereIn('payslip_id',$rows->pluck('id'))->orderByDesc('id')->get()->groupBy('payslip_id');
  $run=DB::table('hr_payroll_runs')->where('school_id',$school)->where('pay_month',$month)->first();
  $draft=collect();$draftHash=null;
  if($run && $run->status==='draft'){
   $raw=DB::table('hr_payslips')->where('school_id',$school)->where('payroll_run_id',$run->id)->orderBy('id')->get();
   $draftHash=AccountPaidDaysController::draftHash($run,$raw);
   $employees=DB::table('erp_employees')->where('school_id',$school)->whereIn('id',$raw->pluck('employee_id')->filter())->get()->keyBy('id');
   $draft=$raw->map(function($p)use($employees){
    $e=$employees->get($p->employee_id);
    $p->name=$e?->name??'Legacy unmapped employee';$p->employee_code=$e?->employee_code??'—';
    return $p;
   })->sortBy('name')->values();
  }
  return response()->view('accounts.salary',compact('month','summary','rows','history','run','draft','draftHash'))->header('Cache-Control','no-store');
 }
 public function pay(Request $r,$id){$v=$r->validate(['amount'=>'required|numeric|decimal:0,2|min:0.01|max:9999999999.99','payment_date'=>'required|date_format:Y-m-d|before_or_equal:today','payment_mode'=>'required|in:cash,bank_transfer,upi,cheque,other','reference'=>'required_unless:payment_mode,cash|nullable|string|max:255','request_key'=>'required|uuid']);DB::transaction(function()use($v,$id){$p=DB::table('hr_payslips')->where('school_id',$this->school())->where('id',$id)->lockForUpdate()->first();abort_unless($p,404);$run=DB::table('hr_payroll_runs')->where('school_id',$this->school())->where('id',$p->payroll_run_id)->where('status','finalized')->first();abort_unless($run,422,'Payroll must be finalized.');$old=$this->payments()->where('request_key',$v['request_key'])->first();if($old){abort_unless($old->payslip_id==$id && $old->amount==$v['amount'] && $old->payment_date==$v['payment_date'] && $old->payment_mode==$v['payment_mode'] && $old->reference==($v['reference']??null),422,'Payment request already used.');return;} $paid=$this->payments()->where('payslip_id',$id)->sum('amount');abort_unless(round($v['amount']*100)<=round($p->net_salary*100)-round($paid*100),422,'Amount exceeds outstanding salary.');abort_unless($v['payment_date']>=substr($run->finalized_at,0,10),422,'Payment cannot precede finalization.');DB::table('account_salary_payments')->insert($v+['school_id'=>$this->school(),'payslip_id'=>$id,'paid_by'=>auth()->id(),'created_at'=>now(),'updated_at'=>now()]);});return back()->with('success','Salary payment recorded.');}
 public function voucher($id){$payment=$this->payments()->where('id',$id)->first();abort_unless($payment,404);$slip=$this->slips()->where('p.id',$payment->payslip_id)->first();abort_unless($slip,404);return view('accounts.salary-voucher',compact('payment','slip'));}
 public function export(Request $r){$month=$this->month($r);$rows=$this->slips()->where('p.pay_month',$month)->orderBy('name')->get();return response()->streamDownload(function()use($rows){$f=fopen('php://output','w');fputcsv($f,['Employee ID','Employee','Month','Gross salary','Net salary','Paid','Outstanding']);foreach($rows as $p){$name=preg_match('/^[\s=+@-]/u',$p->name)?"'".$p->name:$p->name;fputcsv($f,[$p->employee_code??($p->employee_id??$p->user_id),$name,$p->pay_month,$p->gross_salary,$p->net_salary,$p->paid,max(0,$p->net_salary-$p->paid)]);}fclose($f);},'salary-register-'.$month.'.csv',['Content-Type'=>'text/csv']);}
}
