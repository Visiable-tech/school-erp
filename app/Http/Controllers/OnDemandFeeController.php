<?php
namespace App\Http\Controllers;
use App\Models\FeeHead;
use App\Models\StudentEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class OnDemandFeeController extends Controller {
    public function store(Request $request) {
        $v = $request->validate([
            'student_enrollment_id'=>'required|integer', 'academic_year_id'=>'required|integer',
            'student_id'=>'required|integer', 'fee_head_id'=>'required|integer',
            'amount'=>'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
            'description'=>'required|string|max:100', 'key'=>'required|uuid',
        ]);
        $school = $request->user()->school_id;
        abort_unless($school,403);
        $id = DB::transaction(function () use ($v,$school,$request) {
            $e = StudentEnrollment::where('school_id',$school)->where('academic_year_id',$v['academic_year_id'])
                ->where('student_id',$v['student_id'])->where('status',1)
                ->whereHas('student',fn($q)=>$q->where('status',1))->lockForUpdate()->findOrFail($v['student_enrollment_id']);
            $head = FeeHead::where('school_id',$school)->where('status',1)->where('collection_type','on_demand')->lockForUpdate()->findOrFail($v['fee_head_id']);
            abort_unless(DB::table('academic_years')->where('school_id',$school)->where('id',$e->academic_year_id)->where('status',1)->exists(),422,'Inactive academic year.');
            $existing = DB::table('student_fee_dues')->where('on_demand_key',$v['key'])->first();
            if ($existing) {
                abort_unless((int)$existing->school_id === (int)$school && (int)$existing->student_enrollment_id === (int)$e->id && (int)$existing->fee_head_id === (int)$head->id && (float)$existing->base_amount === (float)$v['amount'] && $existing->installment_name === trim($v['description']),409,'Request key already used.');
                return $existing->id;
            }
            return DB::table('student_fee_dues')->insertGetId([
                'school_id'=>$school,'student_id'=>$e->student_id,'student_enrollment_id'=>$e->id,'academic_year_id'=>$e->academic_year_id,
                'student_fee_assignment_id'=>null,'fee_structure_id'=>null,'fee_head_id'=>$head->id,'fee_head_name'=>$head->name,
                'installment_name'=>trim($v['description']),'due_date'=>now()->toDateString(),
                'base_amount'=>$v['amount'],'payable_amount'=>$v['amount'],'balance_amount'=>$v['amount'],'paid_amount'=>0,
                'payment_status'=>'unpaid','status'=>1,'on_demand_key'=>$v['key'],'on_demand_created_by'=>$request->user()->id,
                'created_at'=>now(),'updated_at'=>now(),
            ]);
        });
        return response()->json(['id'=>$id,'message'=>'Fee demand added. Select it to collect payment.']);
    }
}
