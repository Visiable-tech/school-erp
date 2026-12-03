<?php
namespace App\Services;
use App\Models\{StudentFeeDue,FeeCollection,FeeCollectionItem,PaymentMode};
use Illuminate\Support\Facades\{DB,Http};
class EasebuzzFeeService {
 public function base($env,$dashboard=false){return 'https://'.($env==='prod'?($dashboard?'dashboard':'pay'):($dashboard?'testdashboard':'testpay')).'.easebuzz.in/';}
 public function initiate($t,$name,$email,$phone){
  $p=['key'=>config('easebuzz.key'),'txnid'=>$t->txnid,'amount'=>number_format($t->amount,2,'.',''),'productinfo'=>'School fees','firstname'=>$name,'email'=>$email,'phone'=>$phone,'surl'=>route('easebuzz.callback'),'furl'=>route('easebuzz.callback')];
  $p['hash']=hash('sha512',implode('|',array_merge(array_values(array_intersect_key($p,array_flip(['key','txnid','amount','productinfo','firstname','email']))),array_fill(0,10,''),[config('easebuzz.salt')])));
  $r=Http::asForm()->timeout(20)->post($this->base($t->environment).'payment/initiateLink',$p)->throw()->json();
  if((int)($r['status']??0)!==1 || !is_string($r['data']??null) || !preg_match('/^[A-Za-z0-9_-]+$/',$r['data'])) throw new \RuntimeException('Checkout unavailable');
  return $this->base($t->environment).'pay/'.$r['data'];
 }
 public function verify($t){
  if($t->receipt_id || $t->status==='review')return;
  abort_unless($t->environment===config('easebuzz.env'),409);
  $key=config('easebuzz.key');$r=Http::asForm()->timeout(20)->post($this->base($t->environment,true).'transaction/v2/retrieve',['key'=>$key,'txnid'=>$t->txnid,'hash'=>hash('sha512',$key.'|'.$t->txnid.'|'.config('easebuzz.salt'))])->throw()->json();
  // Accept only an explicit matching successful transaction from the authenticated gateway endpoint.
  $rows=$r['msg']??$r['data']??[]; if(isset($rows['txnid']))$rows=[$rows];
  if(!is_array($rows))return;
  foreach($rows as $row){if(!is_array($row)||($row['txnid']??null)!==$t->txnid||strtolower($row['status']??'')!=='success')continue;
   if(!isset($row['amount'],$row['easepayid'])||!is_numeric($row['amount'])||!is_string($row['easepayid'])||$row['easepayid']==='')continue;
   DB::transaction(function()use($t,$row){
    $t=DB::table('online_fee_transactions')->where('id',$t->id)->lockForUpdate()->first();if($t->receipt_id||$t->status==='review')return;
    $review=function($note)use($t,$row){DB::table('online_fee_transactions')->where('id',$t->id)->update(['status'=>'review','gateway_id'=>$row['easepayid'],'note'=>$note,'updated_at'=>now()]);};
    if(round((float)$row['amount']*100)!==round((float)$t->amount*100)){ $review('Gateway amount mismatch');return; }
    $alloc=json_decode($t->allocations,true);$dues=StudentFeeDue::where('school_id',$t->school_id)->where('student_id',$t->student_id)->where('academic_year_id',$t->academic_year_id)->where('student_enrollment_id',$t->enrollment_id)->where('status',1)->whereIn('id',array_keys($alloc))->orderBy('id')->lockForUpdate()->get();
    if($dues->count()!==count($alloc)){ $review('Due missing');return; }
    foreach($dues as $d)if(round($d->balance_amount*100)!==round($alloc[$d->id]*100)){ $review('Balance changed; reconcile manually');return; }
    $mode=PaymentMode::where('school_id',$t->school_id)->where('code','EASEBUZZ')->where('mode_type','online')->where('status',1)->first();if(!$mode){$review('Payment mode missing');return;}
    $receipt=FeeCollection::create(['school_id'=>$t->school_id,'student_id'=>$t->student_id,'student_enrollment_id'=>$t->enrollment_id,'academic_year_id'=>$t->academic_year_id,'receipt_no'=>app(FeeReceiptNumberService::class)->generate($t->school_id,$t->academic_year_id),'payment_date'=>now()->toDateString(),'total_amount'=>$t->amount,'payment_mode'=>'online','payment_mode_id'=>$mode->id,'school_account_id'=>null,'transaction_no'=>$t->txnid,'remarks'=>'Verified Easebuzz payment','collected_by'=>null,'status'=>'posted']);
    foreach($dues as $d){FeeCollectionItem::create(['school_id'=>$t->school_id,'fee_collection_id'=>$receipt->id,'student_fee_due_id'=>$d->id,'amount'=>$alloc[$d->id],'concession_amount'=>0,'fee_head_name'=>$d->fee_head_name,'installment_name'=>$d->installment_name,'due_date'=>$d->due_date,'due_amount'=>$d->payable_amount]);$d->paid_amount=round($d->paid_amount+$alloc[$d->id],2);$d->save();app(FeeLedgerService::class)->recalculateDue($d);}
    DB::table('online_fee_transactions')->where('id',$t->id)->update(['status'=>'posted','gateway_id'=>$row['easepayid'],'receipt_id'=>$receipt->id,'updated_at'=>now()]);
   },3);return;
  }
 }
}
