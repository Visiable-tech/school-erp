<?php

namespace App\Http\Controllers;

use App\Services\MonthlyPayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AccountPaidDaysController extends Controller
{
    private function school(Request $r,string $permission): int
    {
        $u=$r->user();
        abort_unless($u && $u->status && $u->school_id && $u->can($permission),403);
        return (int)$u->school_id;
    }

    public function template(Request $r,MonthlyPayrollService $payroll)
    {
        $school=$this->school($r,'accounts.salary.process');
        $d=$r->validate(['month'=>'required|date_format:Y-m']);
        $profiles=$payroll->eligibleProfiles($school,$d['month']);
        return response()->streamDownload(function()use($profiles){
            $f=fopen('php://output','w');
            fputcsv($f,['Employee ID','Paid Days']);
            foreach($profiles as $p) fputcsv($f,[$p->employee_code,'']);
            fclose($f);
        },'paid-days-'.$d['month'].'.csv',['Content-Type'=>'text/csv']);
    }

    public function preview(Request $r,MonthlyPayrollService $payroll)
    {
        $school=$this->school($r,'accounts.salary.process');
        $d=$r->validate(['month'=>'required|date_format:Y-m','working_days'=>'required|integer|between:1,31','file'=>'required|file|max:2048']);
        $month=$d['month'];$days=(int)$d['working_days'];
        $r->session()->forget('accounts_paid_days_preview');
        try {
            $rows=$payroll->readPaidDays($d['file']->getRealPath(),$days);
            $plan=$payroll->preview($school,$month,$days,$rows);
        } catch(\Illuminate\Database\QueryException $e) {
            return redirect()->route('accounts.salary.index',['month'=>$month])->withErrors(['import'=>'Payroll preview failed. Verify Phase 1C migration.']);
        } catch(RuntimeException $e) {
            return redirect()->route('accounts.salary.index',['month'=>$month])->withErrors(['import'=>$e->getMessage()]);
        }
        $token=Str::random(48);
        $r->session()->put('accounts_paid_days_preview',['school'=>$school,'actor'=>$r->user()->id,'token'=>$token,'month'=>$month,'days'=>$days,'rows'=>$rows,'hash'=>$plan['hash'],'expires'=>time()+1800]);
        return response()->view('accounts.salary-paid-days-preview',compact('plan','token'))->header('Cache-Control','no-store');
    }

    public function apply(Request $r,MonthlyPayrollService $payroll)
    {
        $school=$this->school($r,'accounts.salary.process');
        $d=$r->validate(['token'=>'required|string','confirm'=>'accepted']);
        $p=$r->session()->get('accounts_paid_days_preview');
        abort_unless($p && $p['school']===$school && $p['actor']===$r->user()->id && $p['expires']>=time() && hash_equals($p['token'],$d['token']),422,'Preview expired. Upload again.');
        $r->session()->forget('accounts_paid_days_preview');
        try {
            $payroll->generate($school,$r->user()->id,$p['month'],$p['days'],$p['rows'],$p['hash']);
        } catch(\Illuminate\Database\QueryException $e) {
            return redirect()->route('accounts.salary.index',['month'=>$p['month']])->withErrors(['import'=>'Draft generation rolled back. Check database schema and retry.']);
        } catch(RuntimeException $e) {
            return redirect()->route('accounts.salary.index',['month'=>$p['month']])->withErrors(['import'=>$e->getMessage()]);
        }
        return redirect()->route('accounts.salary.index',['month'=>$p['month']])->with('success','Paid days saved and draft salary calculated. No payments were recorded.');
    }

    public function finalize(Request $r,int $id)
    {
        $school=$this->school($r,'accounts.salary.finalize');
        $d=$r->validate(['confirm'=>'accepted','draft_hash'=>'required|string|size:64']);
        try {
            $month=DB::transaction(function()use($school,$r,$id,$d){
                DB::table('schools')->where('id',$school)->lockForUpdate()->first();
                $q=DB::table('hr_payroll_runs')->where('school_id',$school)->where('id',$id);
                $run=$q->lockForUpdate()->first();
                abort_unless($run,404);
                if($run->status!=='draft') throw new RuntimeException('Payroll already finalized.');
                $slips=DB::table('hr_payslips')->where('school_id',$school)->where('payroll_run_id',$id)->orderBy('id')->lockForUpdate()->get();
                if($slips->isEmpty()) throw new RuntimeException('No salaries in this draft.');
                if(!hash_equals($d['draft_hash'],self::draftHash($run,$slips))) throw new RuntimeException('Draft changed since review. Review it again.');
                if($slips->contains(fn($slip)=>(float)$slip->net_salary<0)) throw new RuntimeException('Resolve negative net salary before finalizing.');
                $q->update(['status'=>'finalized','finalized_by'=>$r->user()->id,'finalized_at'=>now(),'updated_at'=>now()]);
                return $run->pay_month;
            });
        } catch(RuntimeException $e) {
            return back()->withErrors(['import'=>$e->getMessage()]);
        }
        return redirect()->route('accounts.salary.index',['month'=>$month])->with('success','Payroll finalized. Record payments only after actual disbursement.');
    }

    public static function draftHash($run,$slips): string
    {
        return hash('sha256',json_encode([(array)$run,$slips->map(fn($x)=>(array)$x)->all()],JSON_THROW_ON_ERROR));
    }
}
