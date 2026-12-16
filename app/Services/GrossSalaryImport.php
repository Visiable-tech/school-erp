<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class GrossSalaryImport
{
    public static function normalize(string $name): string
    {
        $name = mb_strtoupper(trim($name), 'UTF-8');
        $name = preg_replace('/^(?:(?:MR|MRS|MS|MISS|DR|SMT|SHRI|SRI)\.?\s+)+/u', '', $name);
        return trim(preg_replace('/\s+/u', ' ', $name));
    }

    public static function validateDate(string $date): void
    {
        if (!preg_match('/^(\d{4})-(\d{2})-01$/D', $date, $m)
            || !checkdate((int) $m[2], 1, (int) $m[1]) || (int) $m[1] < 1900) {
            throw new RuntimeException('Effective date must be the first day of a valid month.');
        }
    }

    public static function read(array $paths): array
    {
        $rows = [];
        foreach ($paths as $path) {
            $fp = @fopen($path, 'r');
            if (!$fp) throw new RuntimeException('Cannot open CSV.');
            try {
                $header = fgetcsv($fp, 0, ',', '"', '');
                if (!$header) throw new RuntimeException('Empty CSV.');
                $header = array_map(fn ($v) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $v))), $header);
                if (count($header) !== count(array_unique($header))) throw new RuntimeException('Duplicate CSV headers.');
                foreach (['employee id', 'employee', 'gross salary'] as $key) {
                    if (!in_array($key, $header, true)) throw new RuntimeException('Missing CSV column: '.$key);
                }
                $line = 1;
                while (($fields = fgetcsv($fp, 0, ',', '"', '')) !== false) {
                    $line++;
                    if (count($fields) === 1 && trim((string) $fields[0]) === '') continue;
                    if (count($fields) !== count($header)) throw new RuntimeException('Invalid CSV column count on line '.$line);
                    $v = array_combine($header, $fields);
                    $code = strtoupper(trim($v['employee id']));
                    $name = trim($v['employee']);
                    $gross = trim($v['gross salary']);
                    if (!preg_match('/^[A-Z0-9][A-Z0-9\/-]{0,39}$/D', $code)
                        || $name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 255
                        || self::normalize($name) === ''
                        || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $gross)
                        || (float) $gross <= 0) throw new RuntimeException('Invalid ID, name or gross salary on line '.$line);
                    $rows[] = ['code'=>$code, 'name'=>$name, 'gross'=>number_format((float) $gross, 2, '.', '')];
                    if (count($rows) > 1000) throw new RuntimeException('Maximum 1000 rows per import.');
                }
            } finally { fclose($fp); }
        }
        if (!$rows) throw new RuntimeException('No CSV employee rows.');
        return $rows;
    }

    public function employees(int $school)
    {
        return DB::table('erp_employees')->where('school_id',$school)->orderBy('name')->get(['id','name','employee_code','status','skip_salary_generation','joining_date']);
    }

    public function preview(int $school, string $date, array $rows, bool $lock = false): array
    {
        self::validateDate($date);
        $query = fn ($table) => DB::table($table)->where('school_id',$school)->when($lock,fn ($q)=>$q->lockForUpdate());
        $employees = $query('erp_employees')->orderBy('id')->get();
        $byId = $employees->keyBy('id');
        $names = $employees->groupBy(fn ($e)=>self::normalize($e->name));
        $codes = $employees->groupBy(fn ($e)=>strtoupper(trim($e->employee_code)));
        $profiles = $query('hr_salary_profiles')->whereNotNull('employee_id')->get()->keyBy('employee_id');
        $rates = $query('hr_gross_salary_rates')->whereNotNull('employee_id')->where('effective_from','<=',$date)->orderBy('effective_from')->orderBy('id')->get()->groupBy('employee_id');
        $inputCodes = array_count_values(array_column($rows,'code'));
        $inputNames = array_count_values(array_map(fn ($r)=>self::normalize($r['name']),$rows));
        $plan = [];
        foreach ($rows as $i=>$r) {
            $key = self::normalize($r['name']);
            $matches = $names->get($key,collect());
            $choice = $r['choice'] ?? 'auto';
            $entry = $r + ['index'=>$i,'employee_id'=>null,'employee_name'=>null,'user_id'=>null,'old_code'=>null,'old_gross'=>null,'profile_snapshot'=>null,'prior_rate_date'=>null,'error'=>null,'change'=>false,'create'=>false];
            $entry['index']=$i;
            if ($inputCodes[$r['code']]>1 || $inputNames[$key]>1) {
                $entry['error']='Duplicate selected CSV code or name';
            } elseif ($choice==='create') {
                $joining=$r['joining_date']??'';
                if (!$matches->isEmpty() || !$codes->get($r['code'],collect())->isEmpty()) $entry['error']='Existing employee name or code found; select existing employee';
                elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$joining) || !checkdate((int)substr($joining,5,2),(int)substr($joining,8,2),(int)substr($joining,0,4)) || $joining > now()->toDateString()) $entry['error']='Enter the actual joining date (not in future)';
                elseif ($joining > date('Y-m-t',strtotime($date))) $entry['error']='Joining date is after effective salary month';
                else {$entry['create']=true;$entry['employee_name']=$r['name'];$entry['change']=true;}
            } else {
                $e = $choice==='auto' ? ($matches->count()===1?$matches->first():null) : (ctype_digit((string)$choice)?$byId->get((int)$choice):null);
                if (!$e) $entry['error']=$choice==='auto'?($matches->isEmpty()?'Unmatched employee name':'Ambiguous employee name'):'Invalid school employee selection';
                else {
                    $entry['employee_id']=(int)$e->id;
                    $entry['employee_name']=$e->name;
                    $entry['user_id']=$e->user_id ? (int)$e->user_id : null;
                    $entry['old_code']=$e->employee_code;
                    $p=$profiles->get($e->id);
                    $rate=$rates->get($e->id,collect())->last();
                    $entry['profile_snapshot']=$p?(array)$p:null;
                    $entry['prior_rate_date']=$rate?->effective_from;
                    $entry['old_gross']=$rate?(string)$rate->gross_salary:($p?number_format((float)$p->basic+(float)$p->hra+(float)$p->allowance+(float)$p->other_earning,2,'.',''):null);
                    $entry['change']=$e->employee_code!==$r['code'] || !$p || !$rate || $rate->effective_from!==$date || (float)$rate->gross_salary!==(float)$r['gross'];
                    if ($e->status!=='active' || $e->skip_salary_generation) $entry['error']='Employee inactive or excluded from salary';
                    elseif ($e->joining_date > date('Y-m-t',strtotime($date))) $entry['error']='Joining date is after effective salary month';
                    elseif ($p && !$p->is_active) $entry['error']='Existing salary profile is inactive';
                    elseif ($e->user_id && !$p && $query('hr_salary_profiles')->whereNull('employee_id')->where('user_id',$e->user_id)->exists()) $entry['error']='Legacy profile not mapped. Review migration.';
                }
            }
            $plan[]=$entry;
        }
        $ids=array_count_values(array_filter(array_column($plan,'employee_id'),fn($x)=>$x!==null));
        foreach ($plan as &$r) if ($r['employee_id'] && $ids[$r['employee_id']]>1) $r['error']='Same ERP employee selected more than once';
        unset($r);
        // Only permit a code swap when all owners are valid selected employees.
        do {
            $changed=false;$selected=[];
            foreach($plan as $r) if (!$r['error'] && $r['employee_id']) $selected[$r['employee_id']]=$r;
            foreach($plan as &$r) {
                if($r['error']) continue;
                foreach($codes->get($r['code'],collect()) as $owner) {
                    if ((int)$owner->id===$r['employee_id']) continue;
                    if (!isset($selected[$owner->id]) || $selected[$owner->id]['code']===$r['code']) {
                        $r['error']='Requested code belongs to another employee';$changed=true;break;
                    }
                }
            }
            unset($r);
        } while($changed);
        $errors=count(array_filter($plan,fn($r)=>$r['error']!==null));
        $count=count(array_filter($plan,fn($r)=>!$r['error'] && $r['change']));
        $finalized=$query('hr_payroll_runs')->where('pay_month','>=',substr($date,0,7))->where('status','finalized')->orderBy('pay_month')->pluck('pay_month')->all();
        return ['rows'=>$plan,'errors'=>$errors,'changes'=>$count,'finalized'=>$finalized,
            'hash'=>hash('sha256',json_encode([$school,$date,$plan,$finalized],JSON_THROW_ON_ERROR))];
    }

    public function apply(int $school, string $date, array $rows, string $expectedHash): int
    {
        return DB::transaction(function()use($school,$date,$rows,$expectedHash){
            if(!DB::table('schools')->where('id',$school)->lockForUpdate()->first()) throw new RuntimeException('School does not exist.');
            $plan=$this->preview($school,$date,$rows,true);
            if(!hash_equals($expectedHash,$plan['hash'])) throw new RuntimeException('Database changed since preview. Preview again.');
            if($plan['errors']) throw new RuntimeException('Resolve or skip every blocked selected row.');
            $now=now();
            $employees=DB::table('erp_employees')->where('school_id',$school);
            foreach($plan['rows'] as $r) {
                if(!$r['create'] && $r['old_code']!==$r['code']) {
                    (clone $employees)->where('id',$r['employee_id'])->update(['employee_code'=>'TMP-'.bin2hex(random_bytes(16))]);
                }
            }
            foreach($plan['rows'] as $r) {
                $id=$r['employee_id'];
                if($r['create']) {
                    $id=DB::table('erp_employees')->insertGetId(['school_id'=>$school,'employee_code'=>$r['code'],'name'=>$r['name'],'joining_date'=>$r['joining_date'],'status'=>'active','user_id'=>null,'create_user_login'=>0,'created_at'=>$now,'updated_at'=>$now]);
                } elseif($r['old_code']!==$r['code']) {
                    (clone $employees)->where('id',$id)->update(['employee_code'=>$r['code'],'updated_at'=>$now]);
                }
                $key=['school_id'=>$school,'employee_id'=>$id];
                if(!$r['profile_snapshot']) {
                    DB::table('hr_salary_profiles')->insert($key+['starts_on'=>$date,'is_active'=>1,'created_at'=>$now,'updated_at'=>$now]);
                } elseif($r['profile_snapshot']['starts_on'] && $date<$r['profile_snapshot']['starts_on']) {
                    DB::table('hr_salary_profiles')->where($key)->update(['starts_on'=>$date,'updated_at'=>$now]);
                }
                $rateKey=$key+['effective_from'=>$date];
                $existing=DB::table('hr_gross_salary_rates')->where($rateKey)->first();
                if(!$existing) DB::table('hr_gross_salary_rates')->insert($rateKey+['gross_salary'=>$r['gross'],'created_at'=>$now,'updated_at'=>$now]);
                elseif((float)$existing->gross_salary!==(float)$r['gross']) DB::table('hr_gross_salary_rates')->where($rateKey)->update(['gross_salary'=>$r['gross'],'updated_at'=>$now]);
            }
            return $plan['changes'];
        });
    }
}
