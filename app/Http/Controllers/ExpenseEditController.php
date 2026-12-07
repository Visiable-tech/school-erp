<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
class ExpenseEditController extends Controller {
 private function school(){ $u=auth()->user(); abort_unless($u && $u->status && $u->school_id && $u->hasAnyRole(['Super Admin','Accounts']),403); return $u->school_id; }
 private function q($table){return DB::table($table)->where('school_id',$this->school());}
 private function records($id){
  $e=$this->q('account_expenses')->where('id',$id)->lockForUpdate()->first(); abort_unless($e,404);
  abort_unless($e->created_at && Carbon::parse($e->created_at)->lte(now()) && now()->lt(Carbon::parse($e->created_at)->addDays(7)),403,'Expense editing period expired.');
  abort_unless($e->status==='paid',422,'Only paid expenses can be edited.');
  $ps=$this->q('account_expense_payments')->where('expense_id',$id)->lockForUpdate()->get(); abort_unless($ps->count()===1,422,'Expense requires reconciliation.'); $p=$ps->first();
  $js=$this->q('account_journals')->where('source','expense_payment')->where('source_id',$p->id)->lockForUpdate()->get(); abort_unless($js->count()===1,422,'Missing or duplicate journal.'); $j=$js->first();
  $ls=DB::table('account_journal_lines')->where('journal_id',$j->id)->lockForUpdate()->get();
  $d=$ls->filter(fn($l)=>$l->debit>0 && $l->credit==0)->first(); $c=$ls->filter(fn($l)=>$l->credit>0 && $l->debit==0)->first();
  abort_unless($j->status==='posted' && $j->kind==='payment' && $ls->count()===2 && $d && $c && $d->debit==$e->amount && $c->credit==$e->amount && $p->amount==$e->amount && $p->payment_date===$e->expense_date && $j->entry_date===$e->expense_date,422,'Expense requires reconciliation.');
  abort_unless($this->q('account_ledger_accounts')->where('id',$d->account_id)->where('type','expense')->exists() && $this->q('account_ledger_accounts')->where('id',$c->account_id)->whereIn('type',['cash','bank'])->exists(),422,'Invalid journal accounts.');
  return compact('e','p','j','d','c');
 }
 public function edit($id){$data=DB::transaction(fn()=> $this->records($id)); return view('accounts.expense-edit',$data+['categories'=>$this->q('account_expense_categories')->where('active',1)->orderBy('name')->get(),'accounts'=>$this->q('account_ledger_accounts')->whereIn('type',['cash','bank'])->orderBy('name')->get()]);}
 public function update(Request $r,$id){$school=$this->school(); $v=$r->validate(['category_id'=>['required',Rule::exists('account_expense_categories','id')->where('school_id',$school)->where('active',1)],'expense_date'=>'required|date_format:Y-m-d|before_or_equal:today','payee'=>'required|string|max:255','amount'=>'required|numeric|decimal:0,2|min:0.01|max:9999999999.99','description'=>'required|string|max:4000','invoice_reference'=>'nullable|string|max:255','payment_mode'=>'required|in:cash,upi,bank_transfer,cheque,card,other','reference'=>'nullable|string|max:255','payment_account_id'=>'required|integer','invoice_file'=>'nullable|file|max:20480|mimes:pdf,doc,docx,xls,xlsx,csv,txt,jpg,jpeg,png,webp,gif,tif,tiff,bmp,heic,zip,odt,ods','version'=>'required|string']);
 $path=null; try { DB::transaction(function()use($r,$id,$v,$school,&$path){extract($this->records($id)); abort_unless(hash_equals(hash('sha256',json_encode([$e,$p,$j,$d,$c])), $v['version']),409,'Expense changed; reopen the edit form.');
 $year=$this->q('academic_years')->where('id',$e->academic_year_id)->first(); abort_unless($year && $v['expense_date'] >= $year->start_date && $v['expense_date'] <= $year->end_date,422,'Date must remain in original academic year.');
 $category=$this->q('account_expense_categories')->where('id',$v['category_id'])->lockForUpdate()->first(); abort_unless($category && $category->active,422);
 $debit=\App\Services\ExpenseCategoryLedger::resolve($school,$v['category_id']); $credit=$this->q('account_ledger_accounts')->where('id',$v['payment_account_id'])->where('type',$v['payment_mode']==='cash'?'cash':'bank')->lockForUpdate()->first(); abort_unless($credit,422,'Select correct payment account.');
 $ev=collect($v)->only(['category_id','expense_date','payee','amount','description','invoice_reference'])->all(); $ev['invoice_reference']=$v['invoice_reference']??null;
 if($file=$r->file('invoice_file')){$path=$file->store('expense-invoices/'.$school,'local'); if(!$path)throw new \RuntimeException('Upload failed'); $ev['invoice_path']=$path; $ev['invoice_name']=mb_substr(basename(str_replace('\\','/',$file->getClientOriginalName())),0,255);}
 $pv=['payment_date'=>$v['expense_date'],'amount'=>$v['amount'],'payment_mode'=>$v['payment_mode'],'reference'=>$v['reference']??null]; $jv=['entry_date'=>$v['expense_date'],'description'=>mb_substr('Expense #'.$id.' - '.$v['payee'],0,255)]; $dv=['account_id'=>$debit->id,'debit'=>$v['amount'],'credit'=>0]; $cv=['account_id'=>$credit->id,'debit'=>0,'credit'=>$v['amount']];
 $this->q('account_expenses')->where('id',$id)->update($ev+['updated_at'=>now()]); $this->q('account_expense_payments')->where('id',$p->id)->update($pv+['updated_at'=>now()]); $this->q('account_journals')->where('id',$j->id)->update($jv+['updated_at'=>now()]); DB::table('account_journal_lines')->where('id',$d->id)->update($dv); DB::table('account_journal_lines')->where('id',$c->id)->update($cv);
 DB::table('account_expense_edit_logs')->insert(['school_id'=>$school,'expense_id'=>$id,'edited_by'=>auth()->id(),'before_data'=>json_encode(compact('e','p','j','d','c'),JSON_THROW_ON_ERROR),'after_data'=>json_encode(['expense'=>array_replace((array)$e,$ev),'payment'=>array_replace((array)$p,$pv),'journal'=>array_replace((array)$j,$jv),'debit'=>array_replace((array)$d,$dv),'credit'=>array_replace((array)$c,$cv)],JSON_THROW_ON_ERROR),'created_at'=>now()]);
 }); }catch(\Throwable $ex){if($path)Storage::disk('local')->delete($path);throw $ex;} return redirect()->route('accounts.expenses',['academic_year_id'=>DB::table('account_expenses')->where('school_id',$school)->where('id',$id)->value('academic_year_id')])->with('success','Expense and ledger updated.');}
}
