<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class AccountCashDocuments
{
 public const SOURCE='cash_document';
 public static function documents(int $s){
  return DB::table('account_cash_documents as d')->join('account_journals as j',function($q){$q->on('j.id','=','d.journal_id')->on('j.school_id','=','d.school_id');})
   ->join('account_ledger_accounts as a',function($q){$q->on('a.id','=','d.account_id')->on('a.school_id','=','d.school_id');})
   ->where('d.school_id',$s);
 }
 public static function postedReceipts(int $s,string $from,string $to){
  return self::documents($s)->where('j.status','posted')->where('d.kind','receipt')->whereBetween('d.entry_date',[$from,$to]);
 }
 public static function next(int $s,$year):string{
  $q=DB::table('account_receipt_sequences')->where('school_id',$s)->where('academic_year_id',$year->id);
  $row=(clone $q)->first();
  if(!$row){
   $label=substr($year->start_date,0,4).'-'.substr($year->end_date,0,4);
   abort_unless(preg_match('/^\d{4}-\d{4}$/D',$label),422,'Invalid academic year dates.');
   abort_if(DB::table('account_receipt_sequences')->where('school_id',$s)->where('year_label',$label)->exists(),422,'Academic year number prefix already used.');
   DB::table('account_receipt_sequences')->insert(['school_id'=>$s,'academic_year_id'=>$year->id,'year_label'=>$label,'last_number'=>0]);
   $row=(clone $q)->first();
  }
  $n=(int)$row->last_number+1; $q->update(['last_number'=>$n]);
  return 'INC/'.$row->year_label.'/'.str_pad((string)$n,6,'0',STR_PAD_LEFT);
 }
 public static function assertOpening(int $s,int $account,string $date,?int $ignore=null):void{
  // An opening must precede ordinary posted history, and never overlap a legacy opening.
  $old=DB::table('account_journal_lines as l')->join('account_journals as j','j.id','=','l.journal_id')->where('j.school_id',$s)->where('l.account_id',$account)->whereIn('j.status',['pending','posted'])
   ->where(function($q){$q->whereNull('j.source')->orWhere('j.source','<>',self::SOURCE)->orWhere('j.kind','<>','opening');})
   ->where(function($q)use($date){$q->where('j.entry_date','<',$date)->orWhere('j.kind','opening');});
  abort_if($old->exists(),422,'Earlier ledger history or a legacy opening already exists. Reconcile rather than entering a duplicate opening.');
  $originals=self::documents($s)->where('d.account_id',$account)->where('d.kind','opening')->whereNull('d.reverses_id')->whereIn('j.status',['pending','posted']);
  if($ignore)$originals->where('d.id','<>',$ignore);
  foreach($originals->get(['d.id']) as $o){
   abort_unless(self::documents($s)->where('d.reverses_id',$o->id)->where('j.status','posted')->exists(),422,'An opening already exists or awaits approval for this account.');
  }
 }
 public static function liquid(int $s,int $id){
  $a=SchoolBankLedger::selectable($s)->where('id',$id)->first();abort_unless($a,422,'Choose an active mapped cash/bank ledger.');return $a;
 }
 public static function create(int $s,array $v):int{
  $id=DB::table('account_cash_documents')->insertGetId($v+['school_id'=>$s,'created_at'=>now(),'updated_at'=>now()]);
  $ref=$v['reference']??(($v['kind']==='opening'?'OB':'REV').'/'.str_pad((string)$id,6,'0',STR_PAD_LEFT));
  DB::table('account_cash_documents')->where('id',$id)->update(['reference'=>$ref]);
  $jid=DB::table('account_journals')->insertGetId(['school_id'=>$s,'entry_date'=>$v['entry_date'],'kind'=>$v['kind']==='opening'?'opening':($v['side']==='debit'?'receipt':'payment'),'description'=>mb_substr($ref.' - '.$v['category_name'],0,255),'status'=>'pending','created_by'=>auth()->id(),'source'=>self::SOURCE,'source_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);
  $debit=$v['side']==='debit'?$v['account_id']:$v['offset_id'];$credit=$v['side']==='debit'?$v['offset_id']:$v['account_id'];
  DB::table('account_journal_lines')->insert([['journal_id'=>$jid,'account_id'=>$debit,'debit'=>$v['amount'],'credit'=>0],['journal_id'=>$jid,'account_id'=>$credit,'debit'=>0,'credit'=>$v['amount']]]);
  DB::table('account_cash_documents')->where('id',$id)->update(['journal_id'=>$jid]);return $id;
 }
 // Called from the existing independent approval action, inside school lock and transaction.
 public static function checkApproval(int $s,$j):void{
  $d=self::documents($s)->where('d.id',$j->source_id)->where('j.id',$j->id)->first(['d.*']);abort_unless($d,422,'Missing cash document.');
  if(!$d->reverses_id){
   self::liquid($s,$d->account_id);
   if($d->kind==='opening')self::assertOpening($s,$d->account_id,$d->entry_date,$d->id);
  }else{
   abort_unless(self::documents($s)->where('d.id',$d->reverses_id)->where('j.status','posted')->exists(),422,'Original document not posted.');
   abort_if(self::documents($s)->where('d.reverses_id',$d->reverses_id)->where('d.id','<>',$d->id)->where('j.status','posted')->exists(),422,'Already reversed.');
  }
 }
}
