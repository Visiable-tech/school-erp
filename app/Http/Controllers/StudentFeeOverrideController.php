<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\StudentFeeDue;
use App\Services\FeeLedgerService;

class StudentFeeOverrideController extends Controller {
    private function school(){ return auth()->user()->school_id; }
    private function assignments(){return DB::table('student_fee_assignments as a')->join('students as s','s.id','=','a.student_id')->join('student_enrollments as e','e.id','=','a.student_enrollment_id')->join('school_classes as c','c.id','=','e.school_class_id')->join('sections as sec','sec.id','=','e.section_id')->join('fee_structures as f','f.id','=','a.fee_structure_id')->where('a.school_id',$this->school())->where('s.school_id',$this->school())->where('e.school_id',$this->school())->where('a.status',1);}
    private function dues($id){return StudentFeeDue::where('school_id',$this->school())->where('student_fee_assignment_id',$id)->where('status',1)->whereNotNull('fee_installment_id')->whereNotNull('fee_structure_item_id');}
    public function index(Request $r){
        $years=DB::table('academic_years')->where('school_id',$this->school())->orderByDesc('start_date')->get();
        $year=$r->input('year',$years->firstWhere('is_current',1)->id ?? $years->first()->id ?? null);
        $selected=null;$dues=collect();$history=collect();
        if($r->filled('assignment')){$selected=$this->assignments()->where('a.id',$r->assignment)->select('a.*','s.student_name','s.admission_no','c.name as class_name','sec.name as section_name')->first();abort_unless($selected,404);$year=$selected->academic_year_id;$dues=$this->dues($selected->id)->with('feeInstallment')->orderBy('fee_head_id')->orderBy('due_date')->get();$history=DB::table('student_fee_override_logs')->where('school_id',$this->school())->where('assignment_id',$selected->id)->latest('id')->limit(50)->get();}
        return view('student-fee-overrides.index',compact('years','year','selected','dues','history'));
    }
    public function search(Request $r){$v=$r->validate(['q'=>'required|string|min:2|max:100','year'=>'required|integer']);return $this->assignments()->where('a.academic_year_id',$v['year'])->where(function($q)use($v){$q->where('s.student_name','like','%'.$v['q'].'%')->orWhere('s.admission_no','like','%'.$v['q'].'%');})->orderBy('s.student_name')->limit(20)->get(['a.id','s.student_name','s.admission_no','c.name as class_name','sec.name as section_name']);}
    public function store(Request $r,$id){$v=$r->validate(['due_id'=>'required|integer','amount'=>'nullable|numeric|min:0|max:99999999.99','reset'=>'nullable|boolean','all'=>'nullable|boolean','reason'=>'required|string|max:255']);abort_if(empty($v['reset'])&&!isset($v['amount']),422,'Enter amount');
        DB::transaction(function()use($id,$v){$a=$this->assignments()->where('a.id',$id)->select('a.*')->first();abort_unless($a,404);DB::table('students')->where('school_id',$this->school())->where('id',$a->student_id)->lockForUpdate()->first();
            abort_if(DB::table('online_fee_transactions')->where('school_id',$this->school())->where('student_id',$a->student_id)->whereIn('status',['pending','review'])->exists(),409,'Reconcile pending online payments first.');
            $target=$this->dues($id)->findOrFail($v['due_id']);$query=$this->dues($id);if(!empty($v['all']))$query->where('fee_structure_item_id',$target->fee_structure_item_id);else $query->whereKey($target->id);
            $changed=0;foreach($query->orderBy('id')->lockForUpdate()->get() as $d){
                if($d->paid_amount>0 || $d->payment_status==='partial' || $d->collectionItems()->exists() || $d->discount_amount>0 || $d->waiver_amount>0 || $d->fine_amount>0 || $d->fine_waiver_amount>0)continue;
                $amount=!empty($v['reset'])?$d->feeInstallment?->amount:$v['amount'];abort_if($amount===null,422,'Original installment missing');$amount=round((float)$amount,2);if($amount==(float)$d->base_amount)continue;
                DB::table('student_fee_override_logs')->insert(['school_id'=>$this->school(),'assignment_id'=>$id,'due_id'=>$d->id,'old_amount'=>$d->base_amount,'new_amount'=>$amount,'reason'=>$v['reason'],'changed_by'=>auth()->id(),'created_at'=>now()]);$d->base_amount=$amount;app(FeeLedgerService::class)->recalculateDue($d);$changed++;
            }abort_if(!$changed,422,'No eligible installments changed. Paid, adjusted or unchanged installments are skipped.');
        },3);return redirect()->route('student-fee-overrides.index',['assignment'=>$id])->with('success','Eligible installments updated. Protected installments were skipped.');}
}
