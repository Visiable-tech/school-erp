<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class ExpenseCategoryLedger {
 // Caller must hold a transaction. Lock category before resolving its ledger.
 public static function resolve(int $school, int $id) {
  $q=DB::table('account_expense_categories')->where('school_id',$school)->where('id',$id);
  $c=(clone $q)->lockForUpdate()->first();
  abort_unless($c,422,'Invalid expense category.');
  $accounts=DB::table('account_ledger_accounts')->where('school_id',$school)->where('type','expense');
  if($c->ledger_account_id){
   $a=(clone $accounts)->where('id',$c->ledger_account_id)->first();
   abort_unless($a,422,'Invalid category ledger mapping.');
   return $a;
  }
  $matches=(clone $accounts)->where('name',$c->name)->get();
  abort_if($matches->count()>1,422,'Duplicate expense ledger names; resolve before mapping '.$c->name);
  $a=$matches->first();
  if(!$a){
   $aid=DB::table('account_ledger_accounts')->insertGetId(['school_id'=>$school,'code'=>'EXPCAT-'.$id,'name'=>$c->name,'type'=>'expense','created_at'=>now(),'updated_at'=>now()]);
   $a=(clone $accounts)->where('id',$aid)->first();
  }
  $q->update(['ledger_account_id'=>$a->id]);
  return $a;
 }
}
