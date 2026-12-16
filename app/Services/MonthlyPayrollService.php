<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class MonthlyPayrollService
{
    private function paise($value): int { return (int)round((float)$value*100); }
    private function money(int $value): string { return number_format($value/100,2,'.',''); }

    public function readPaidDays(string $path,int $workingDays): array
    {
        $file=@fopen($path,'r');
        if(!$file) throw new RuntimeException('Unable to read CSV.');
        try {
            $header=fgetcsv($file,0,',','"','');
            if(!$header) throw new RuntimeException('Empty CSV.');
            $header=array_map(fn($x)=>strtolower(trim(preg_replace('/^\xEF\xBB\xBF/','',(string)$x))),$header);
            if(count($header)!==2 || count(array_unique($header))!==2 || !in_array('employee id',$header,true) || !in_array('paid days',$header,true)) {
                throw new RuntimeException('CSV must have exactly two columns: Employee ID, Paid Days.');
            }
            $rows=[];$line=1;
            while(($fields=fgetcsv($file,0,',','"',''))!==false) {
                $line++;
                if(count($fields)===1 && trim((string)$fields[0])==='') continue;
                if(count($fields)!==2) throw new RuntimeException('Invalid CSV columns at line '.$line.'.');
                $row=array_combine($header,$fields);
                $code=mb_strtoupper(trim($row['employee id']),'UTF-8');
                $days=trim($row['paid days']);
                if($code==='' || mb_strlen($code)>40 || !mb_check_encoding($code,'UTF-8')) throw new RuntimeException('Invalid Employee ID at line '.$line.'.');
                if(!preg_match('/^\d{1,2}(?:\.\d{1,2})?$/D',$days) || (float)$days>$workingDays) throw new RuntimeException('Invalid Paid Days at line '.$line.'. Use 0 to '.$workingDays.'.');
                if(isset($rows[$code])) throw new RuntimeException('Duplicate Employee ID at line '.$line.': '.$code);
                $rows[$code]=number_format((float)$days,2,'.','');
                if(count($rows)>1000) throw new RuntimeException('Maximum 1000 employees per CSV.');
            }
            if(!$rows) throw new RuntimeException('No employee rows in CSV.');
            ksort($rows,SORT_STRING);
            return $rows;
        } finally { fclose($file); }
    }

    private function validateMonth(string $month,int $days): void
    {
        if(!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$month) || $days<1 || $days>31) throw new RuntimeException('Invalid month or working days.');
    }

    public function eligibleProfiles(int $school,string $month,bool $lock=false)
    {
        $this->validateMonth($month,1);
        return DB::table('hr_salary_profiles as p')->join('erp_employees as e',function($j){$j->on('e.id','=','p.employee_id')->on('e.school_id','=','p.school_id');})
            ->where('p.school_id',$school)->where('p.is_active',1)->where('e.status','active')->where('e.skip_salary_generation',0)
            ->where('e.joining_date','<=',date('Y-m-t',strtotime($month.'-01')))
            ->where(fn($q)=>$q->whereNull('p.starts_on')->orWhere('p.starts_on','<=',$month.'-01'))
            ->select('p.*','e.name as employee_name','e.employee_code')->orderBy('p.employee_id')->when($lock,fn($q)=>$q->lockForUpdate())->get();
    }

    /** Plan only; optional paid-day map is keyed by current employee code. */
    public function preview(int $school,string $month,int $days,?array $uploaded=null,bool $lock=false): array
    {
        $this->validateMonth($month,$days);
        $table=fn($t)=>DB::table($t)->where('school_id',$school)->when($lock,fn($q)=>$q->lockForUpdate());
        $run=$table('hr_payroll_runs')->where('pay_month',$month)->first();
        if($run && $run->status!=='draft') throw new RuntimeException('Payroll is finalized. It cannot be replaced.');
        $oldIds=$run?$table('hr_payslips')->where('payroll_run_id',$run->id)->orderBy('id')->pluck('id')->all():[];
        if($oldIds && $table('account_salary_payments')->whereIn('payslip_id',$oldIds)->exists()) throw new RuntimeException('This run already has recorded payments.');
        if($table('hr_salary_profiles')->whereNull('employee_id')->where('is_active',1)->where(fn($q)=>$q->whereNull('starts_on')->orWhere('starts_on','<=',$month.'-01'))->exists()) throw new RuntimeException('Unmapped legacy salary profiles must be resolved.');
        if($table('hr_gross_salary_rates')->whereNull('employee_id')->where('effective_from','<=',$month.'-01')->exists()) throw new RuntimeException('Unmapped legacy gross rates must be resolved.');
        if($table('hr_payroll_adjustments')->whereNull('employee_id')->where('pay_month',$month)->exists()) throw new RuntimeException('Unmapped legacy adjustments exist for this month.');
        if($table('hr_salary_advances')->whereNull('employee_id')->where('status','approved')->exists()) throw new RuntimeException('Unmapped approved legacy advances exist.');

        $profiles=$this->eligibleProfiles($school,$month,$lock);
        if($profiles->isEmpty()) throw new RuntimeException('No eligible employee salary profiles for this month.');
        $rates=$table('hr_gross_salary_rates')->whereNotNull('employee_id')->where('effective_from','<=',$month.'-01')->orderBy('effective_from')->orderBy('id')->get()->keyBy('employee_id');
        $overrides=$table('hr_employee_paid_day_overrides')->where('pay_month',$month)->whereNotNull('employee_id')->orderBy('id')->get()->keyBy('employee_id');
        $adjustments=$table('hr_payroll_adjustments')->where('pay_month',$month)->orderBy('id')->get()->groupBy('employee_id');
        $advances=$table('hr_salary_advances')->where('status','approved')->orderBy('id')->get()->groupBy('employee_id');
        // Treat current draft recoveries as replaceable, while preserving recoveries on every other run.
        $previousRecoveries=$table('hr_advance_recoveries')->when($oldIds,fn($q)=>$q->whereNotIn('payslip_id',$oldIds))->orderBy('id')->get()->groupBy('salary_advance_id');

        $errors=[];$rows=[];$seen=[];$totals=['gross'=>0,'prorated'=>0,'earnings'=>0,'deductions'=>0,'net'=>0];$warnings=[];
        foreach($profiles as $p) {
            $code=mb_strtoupper(trim($p->employee_code),'UTF-8');
            $seen[$code]=true;
            $paid=$uploaded!==null?($uploaded[$code]??null):($overrides->get($p->employee_id)?->paid_days);
            if($paid===null || !is_numeric($paid) || (float)$paid<0 || (float)$paid>$days) {
                $errors[]=$code.' — '.$p->employee_name.': '.($paid===null?'Paid days missing':'Paid days outside working days.');
                continue;
            }
            $paid=number_format((float)$paid,2,'.','');
            $earn=[];$ded=[];
            foreach(['basic','hra','allowance','other_earning'] as $col) $earn[$col]=$this->paise($p->$col);
            $rate=$rates->get($p->employee_id);
            if($rate) $earn=['gross_salary'=>$this->paise($rate->gross_salary)];
            foreach(['pf','professional_tax','tds','other_deduction'] as $col) $ded[$col]=$this->paise($p->$col);
            $gross=array_sum($earn);$prorated=(int)round($gross*(float)$paid/$days);
            $baseDed=array_sum($ded);
            $extraEarn=0;$extraDed=0;$adjustmentLines=[];
            foreach($adjustments->get($p->employee_id,collect()) as $a) {
                $amount=$this->paise($a->amount);
                if($a->type==='earning') $extraEarn+=$amount;
                else $extraDed+=$amount;
                $adjustmentLines[]=['label'=>$a->label,'type'=>$a->type,'amount'=>$this->money($amount)];
            }
            $recoveries=[];$recovered=0;$recoverable=max(0,$prorated+$extraEarn-$baseDed-$extraDed);
            foreach($advances->get($p->employee_id,collect()) as $a) {
                $already=$previousRecoveries->get($a->id,collect())->sum(fn($x)=>$this->paise($x->amount));
                $balance=max(0,$this->paise($a->amount)-$already);
                $take=min($balance,$this->paise($a->monthly_recovery),max(0,$recoverable-$recovered));
                if($take>0){$recoveries[]=['advance_id'=>(int)$a->id,'amount'=>$this->money($take)];$recovered+=$take;}
            }
            $net=$prorated+$extraEarn-$baseDed-$extraDed-$recovered;
            if($net<0) $warnings[]=$code.': negative net salary; review deductions before finalization.';
            $rows[]=['employee_id'=>(int)$p->employee_id,'code'=>$p->employee_code,'name'=>$p->employee_name,
                'paid_days'=>$paid,'gross_salary'=>$this->money($gross),'prorated_earnings'=>$this->money($prorated),
                'adjustment_earnings'=>$this->money($extraEarn),'base_deductions'=>$this->money($baseDed),
                'adjustment_deductions'=>$this->money($extraDed),'advance_recovery'=>$this->money($recovered),'net_salary'=>$this->money($net),
                'breakdown'=>['earnings'=>array_map(fn($v)=>$this->money($v),$earn),'deductions'=>array_map(fn($v)=>$this->money($v),$ded),'adjustments'=>$adjustmentLines],
                'recoveries'=>$recoveries];
            $totals['gross']+=$gross;$totals['prorated']+=$prorated;$totals['earnings']+=$extraEarn;$totals['deductions']+=$baseDed+$extraDed+$recovered;$totals['net']+=$net;
        }
        if($uploaded!==null) foreach($uploaded as $code=>$paid) if(!isset($seen[$code])) $errors[]=$code.': no eligible salary profile for this school/month.';
        $totals=array_map(fn($v)=>$this->money($v),$totals);
        $plan=['month'=>$month,'working_days'=>$days,'rows'=>$rows,'errors'=>$errors,'warnings'=>$warnings,'totals'=>$totals,'eligible'=>$profiles->count(),'existing_draft'=>$run?(int)$run->id:null];
        $plan['hash']=hash('sha256',json_encode([$school,$plan,$oldIds,$run?->updated_at],JSON_THROW_ON_ERROR));
        return $plan;
    }

    public function generate(int $school,int $actor,string $month,int $days,?array $uploaded=null,?string $expectedHash=null): int
    {
        return DB::transaction(function()use($school,$actor,$month,$days,$uploaded,$expectedHash){
            if(!DB::table('schools')->where('id',$school)->lockForUpdate()->first()) throw new RuntimeException('School not found.');
            $plan=$this->preview($school,$month,$days,$uploaded,true);
            if($expectedHash!==null && !hash_equals($expectedHash,$plan['hash'])) throw new RuntimeException('Payroll data changed after preview. Upload again.');
            if($plan['errors']) throw new RuntimeException(implode(' | ',array_slice($plan['errors'],0,5)).' Resolve all errors before generating.');
            $now=now();
            $id=$plan['existing_draft'];
            if(!$id) $id=DB::table('hr_payroll_runs')->insertGetId(['school_id'=>$school,'pay_month'=>$month,'working_days'=>$days,'status'=>'draft','created_by'=>$actor,'created_at'=>$now,'updated_at'=>$now]);
            else DB::table('hr_payroll_runs')->where('school_id',$school)->where('id',$id)->update(['working_days'=>$days,'updated_at'=>$now]);
            $oldIds=DB::table('hr_payslips')->where('school_id',$school)->where('payroll_run_id',$id)->pluck('id');
            if($oldIds->isNotEmpty()) DB::table('hr_advance_recoveries')->where('school_id',$school)->whereIn('payslip_id',$oldIds)->delete();
            DB::table('hr_payslips')->where('school_id',$school)->where('payroll_run_id',$id)->delete();
            foreach($plan['rows'] as $row) {
                if($uploaded!==null) {
                    DB::table('hr_employee_paid_day_overrides')->updateOrInsert(
                        ['school_id'=>$school,'employee_id'=>$row['employee_id'],'pay_month'=>$month],
                        ['paid_days'=>$row['paid_days'],'set_by'=>$actor,'calculation_note'=>'Verified paid days imported from Accounts CSV; working days: '.$days,'updated_at'=>$now]
                    );
                }
                $slip=$row;
                unset($slip['code'],$slip['name'],$slip['recoveries']);
                $slip['breakdown']=json_encode($slip['breakdown'],JSON_THROW_ON_ERROR);
                $slipId=DB::table('hr_payslips')->insertGetId($slip+['school_id'=>$school,'payroll_run_id'=>$id,'pay_month'=>$month,'working_days'=>$days,'created_at'=>$now,'updated_at'=>$now]);
                foreach($row['recoveries'] as $recovery) DB::table('hr_advance_recoveries')->insert(['school_id'=>$school,'salary_advance_id'=>$recovery['advance_id'],'payslip_id'=>$slipId,'amount'=>$recovery['amount'],'created_at'=>$now,'updated_at'=>$now]);
            }
            return $id;
        });
    }
}
