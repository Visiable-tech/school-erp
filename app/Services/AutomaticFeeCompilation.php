<?php
namespace App\Services;

use App\Models\StudentEnrollment;
use App\Models\FeeStructure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AutomaticFeeCompilation
{
    public function supported(int $school, int $year): bool
    {
        return DB::table('academic_years')->where('school_id',$school)->where('id',$year)
            ->where('start_date','2027-04-01')->where('end_date','2028-03-31')->where('status',1)->exists();
    }

    public function run(int $school, int $id, ?int $actor = null, ?int $expectedTemplate = null): string
    {
        try {
            return DB::transaction(function () use ($school,$id,$actor,$expectedTemplate) {
                $e = StudentEnrollment::where('school_id',$school)->whereKey($id)->lockForUpdate()->firstOrFail();
                if (!$this->supported($school,$e->academic_year_id) || !$e->status || $e->enrollment_status !== 'active') return 'out_of_scope';
                $student = DB::table('students')->where('school_id',$school)->where('id',$e->student_id)->where('status',1)->lockForUpdate()->first();
                if (!$student) throw new RuntimeException('Inactive or missing student');
                $scope = ['school_id'=>$school,'student_id'=>$e->student_id,'academic_year_id'=>$e->academic_year_id];
                if (DB::table('student_fee_assignments')->where($scope)->exists()) return 'already_assigned';
                if (DB::table('student_fee_dues')->where($scope)->whereNotNull('fee_structure_id')->exists()) throw new RuntimeException('Existing structured dues require reconciliation');
                if (!in_array($e->admission_category,['new','existing'],true)) throw new RuntimeException('Admission category missing');
                if (!DB::table('sections')->where('id',$e->section_id)->where('school_id',$school)->where('academic_year_id',$e->academic_year_id)->where('school_class_id',$e->school_class_id)->where('status',1)->exists()) throw new RuntimeException('Invalid section');
                $templates = FeeStructure::where('school_id',$school)->where('academic_year_id',$e->academic_year_id)->where('school_class_id',$e->school_class_id)->where('section_id',$e->section_id)->where('admission_category',$e->admission_category)->where('status',1)->lockForUpdate()->get();
                if ($templates->count() !== 1) throw new RuntimeException('Missing or ambiguous fee template');
                $f = $templates->first();
                if ($expectedTemplate !== null && $f->id != $expectedTemplate) throw new RuntimeException('Selected template does not match enrollment');
                FeeTemplateEligibility::assertEligible($e,$f);
                $items = DB::table('fee_structure_items')->where('fee_structure_id',$f->id)->where('status',1)->get();
                if ($items->isEmpty() || $items->pluck('fee_head_id')->unique()->count() !== $items->count()) throw new RuntimeException('Invalid fee components');
                $rows=[]; $now=now(); $codes=[];
                foreach ($items as $item) {
                    $head=DB::table('fee_heads')->where('school_id',$school)->where('id',$item->fee_head_id)->where('status',1)->first();
                    if (!$head || $head->collection_type !== 'scheduled' || $head->is_optional || !in_array($head->code,['TUI','ANNUAL','MONTHLY','APPLICATION'],true)) throw new RuntimeException('Unsupported or optional fee component');
                    $codes[]=$head->code;
                    if ($head->code === 'APPLICATION') {
                        if (DB::table('student_fee_dues')->where($scope)->where('fee_head_id',$head->id)->exists()) throw new RuntimeException('Existing application fee requires review');
                        // Form sales are not reliably linked to student IDs. Hold possible matches rather than double charge.
                        $sales=DB::table('admission_form_sales as s')->leftJoin('admission_candidates as c',function($j){$j->on('c.id','=','s.admission_candidate_id')->on('c.school_id','=','s.school_id');})->where('s.school_id',$school)->where('s.academic_year_id',$e->academic_year_id)->where('s.amount','>',0)->where(function($q) use($student){
                            $q->where('s.candidate_name',$student->student_name)->orWhere('c.candidate_name',$student->student_name);
                            if ($student->admission_application_id) $q->orWhere('c.admission_application_id',$student->admission_application_id);
                            foreach (['father_mobile','mother_mobile','guardian_mobile'] as $key) if (!empty($student->$key)) $q->orWhere('s.mobile',$student->$key)->orWhere('c.mobile',$student->$key);
                        });
                        if ($student->admission_application_id || $sales->exists()) throw new RuntimeException('Application payment needs manual reconciliation');
                    }
                    $schedule=DB::table('fee_installments')->where('school_id',$school)->where('fee_structure_id',$f->id)->where('fee_structure_item_id',$item->id)->where('status',1)->orderBy('due_date')->get();
                    $n=$head->code==='MONTHLY'?12:1;
                    if ($schedule->count()!==$n) throw new RuntimeException('Incomplete installment schedule');
                    foreach ($schedule as $k=>$i) {
                        $date=\Carbon\Carbon::parse('2027-04-01')->addMonths($n===12?$k:0)->toDateString();
                        if ($i->due_date!==$date || (float)$i->amount<=0 || round((float)$i->amount,2)!==round((float)$item->amount,2)) throw new RuntimeException('Installment amount or date mismatch');
                        $rows[]=array_merge($scope,['student_enrollment_id'=>$e->id,'fee_structure_id'=>$f->id,'fee_structure_item_id'=>$item->id,'fee_installment_id'=>$i->id,'fee_head_id'=>$head->id,'fee_head_name'=>$head->name,'installment_name'=>$i->installment_name,'period_start'=>$i->period_start,'period_end'=>$i->period_end,'due_date'=>$i->due_date,'base_amount'=>$i->amount,'discount_amount'=>0,'fine_amount'=>0,'payable_amount'=>$i->amount,'paid_amount'=>0,'balance_amount'=>$i->amount,'payment_status'=>'unpaid','status'=>1,'created_at'=>$now,'updated_at'=>$now]);
                    }
                }
                if (!in_array('ANNUAL',$codes,true)||!in_array('MONTHLY',$codes,true)) throw new RuntimeException('Required components missing');
                $assignment=DB::table('student_fee_assignments')->insertGetId(array_merge($scope,['student_enrollment_id'=>$e->id,'fee_structure_id'=>$f->id,'assigned_date'=>$now->toDateString(),'discount_type'=>'none','discount_value'=>0,'remarks'=>'Automatic fee compilation','assigned_by'=>$actor,'status'=>1,'created_at'=>$now,'updated_at'=>$now]));
                foreach ($rows as &$row) $row['student_fee_assignment_id']=$assignment;
                unset($row);
                DB::table('student_fee_dues')->insert($rows);
                return 'compiled';
            },3);
        } catch (\Throwable $ex) {
            Log::warning('Automatic fee compilation pending',['school_id'=>$school,'enrollment_id'=>$id,'reason'=>$ex->getMessage()]);
            return 'pending';
        }
    }

    public function pending(int $school,int $year)
    {
        return StudentEnrollment::where('school_id',$school)->where('academic_year_id',$year)->where('status',1)->where('enrollment_status','active')->whereNotExists(function($q){$q->selectRaw('1')->from('student_fee_assignments as a')->whereColumn('a.school_id','student_enrollments.school_id')->whereColumn('a.student_id','student_enrollments.student_id')->whereColumn('a.academic_year_id','student_enrollments.academic_year_id');});
    }
}
