<?php
namespace App\Http\Controllers;
use App\Services\AccountCashDocuments as Docs;
use App\Services\SchoolBankLedger;
use App\Services\ReceiptClassification as Classification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AccountCashDocumentController extends Controller
{
 private function school():int{$u=auth()->user();abort_unless($u->status && $u->school_id,403);return $u->school_id;}
 private function table($t){return DB::table($t)->where('school_id',$this->school());}
 public function opening(Request $r){return $this->listing($r,'opening');}
 public function receipts(Request $r){return $this->listing($r,'receipt');}
 private function listing(Request $r,string $kind){
  $s=$this->school();$v=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','format'=>'nullable|in:csv']);
  $from=$v['from']??now()->startOfYear()->toDateString();$to=$v['to']??now()->toDateString();abort_if($from>$to,422);
  $q=Docs::documents($s)->where('d.kind',$kind)->whereBetween('d.entry_date',[$from,$to])->select('d.*','j.status','j.created_by','j.reviewed_by','j.reviewed_at','a.name as account_name')->orderByDesc('d.entry_date')->orderByDesc('d.id');
  if(($v['format']??null)==='csv')return response()->streamDownload(function()use($q){$f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Date','Reference','Account','Category','Classification','Party','Mode','Bank ref','Amount','Side','Status','Original ID','Remarks','Classification name']);foreach($q->cursor() as $x){$row=[$x->entry_date,$x->reference,$x->account_name,$x->category_name,$x->classification,$x->received_from,$x->mode,$x->bank_reference,$x->amount,$x->side,$x->status,$x->reverses_id,$x->remarks,$x->classification_name??(Classification::TYPES[$x->classification]??$x->classification)];fputcsv($f,array_map(fn($z)=>is_string($z)&&!is_numeric($z)&&preg_match('/^[\s=+@-]/u',$z)?"'".$z:$z,$row));}fclose($f);},$kind.'-'.$to.'.csv',['Content-Type'=>'text/csv']);
  $rows=$q->paginate(25)->withQueryString();
  $accounts=SchoolBankLedger::selectable($s)->orderBy('name')->get();
  $classifications=$kind==='receipt'?Classification::options($s):collect();
  $classificationNames=$classifications->pluck('name','id');
  $categories=$this->table('account_receipt_categories')->orderBy('name')->get();
  $years=$this->table('academic_years')->orderByDesc('start_date')->get();
  $balances=DB::table('account_ledger_accounts as a')->leftJoin('account_journal_lines as l','l.account_id','=','a.id')->leftJoin('account_journals as j',function($join){$join->on('j.id','=','l.journal_id')->on('j.school_id','=','a.school_id')->where('j.status','posted');})->where('a.school_id',$s)->whereIn('a.type',['cash','bank'])->groupBy('a.id','a.name','a.code')->selectRaw('a.id,a.name,a.code, SUM(CASE WHEN j.entry_date < ? OR (j.entry_date = ? AND j.kind = ?) THEN l.debit-l.credit ELSE 0 END) opening, SUM(CASE WHEN j.entry_date <= ? THEN l.debit-l.credit ELSE 0 END) closing',[$from,$from,'opening',$to])->get();
  $reversals=Docs::documents($s)->whereIn('d.reverses_id',$rows->pluck('id'))->whereIn('j.status',['pending','posted'])->pluck('j.status','d.reverses_id');
  return view('accounts.cash-documents',compact('kind','from','to','rows','accounts','categories','years','balances','reversals','classifications','classificationNames'));
 }
 public function category(Request $r){
  $s=$this->school();$v=$r->validate(['name'=>['required','string','max:150',Rule::unique('account_receipt_categories')->where('school_id',$s)],'classification_id'=>'required|integer|min:1']);
  DB::transaction(function()use($s,$v){
   SchoolBankLedger::lockSchool($s);
   $classification=Classification::query($s)->where('id',$v['classification_id'])->first();
   abort_unless($classification && isset(Classification::LEDGER_TYPES[$classification->base_type]),422,'Select a valid classification for this school.');
   $type=Classification::LEDGER_TYPES[$classification->base_type];
   $id=DB::table('account_ledger_accounts')->insertGetId(['school_id'=>$s,'code'=>'SRC-'.Str::upper(Str::random(18)),'name'=>$v['name'],'type'=>$type,'created_at'=>now(),'updated_at'=>now()]);
   DB::table('account_receipt_categories')->insert($v+['classification'=>$classification->base_type,'school_id'=>$s,'ledger_account_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);
  });
  return back()->with('success','Receipt category created.');
 }
 public function toggle(Request $r,int $id){$v=$r->validate(['active'=>'required|boolean']);DB::transaction(function()use($id,$v){SchoolBankLedger::lockSchool($this->school());abort_unless($this->table('account_receipt_categories')->where('id',$id)->exists(),404);$this->table('account_receipt_categories')->where('id',$id)->update(['active'=>$v['active'],'updated_at'=>now()]);});return back()->with('success','Category status updated.');}
 public function store(Request $r,string $kind){
  abort_unless(in_array($kind,['opening','receipt']),404);$s=$this->school();
  $rules=['token'=>'required|uuid','entry_date'=>'required|date_format:Y-m-d|before_or_equal:today','account_id'=>'required|integer','amount'=>'required|numeric|decimal:0,2|min:0.01|max:9999999999.99','remarks'=>'nullable|string|max:2000','document'=>'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240'];
  $rules+=$kind==='opening'?['side'=>'required|in:debit,credit','remarks'=>'required|string|max:2000']:['academic_year_id'=>'required|integer','category_id'=>'required|integer','received_from'=>'required|string|max:150','mode'=>'required|in:cash,upi,neft,rtgs,imps,cheque,bank_transfer,other','bank_reference'=>'nullable|string|max:150'];
  if($kind==='opening')$rules['remarks']='required|string|max:2000';
  $v=$r->validate($rules);unset($v['document']);$path=null;
  try{
   if($r->file('document')){$path=$r->file('document')->store('cash-documents/'.$s,'local');abort_unless($path,500,'Attachment could not be stored.');}
   $created=DB::transaction(function()use($s,$kind,$v,$path){
    SchoolBankLedger::lockSchool($s);
    if($this->table('account_cash_documents')->where('token',$v['token'])->exists())return false;
    $a=Docs::liquid($s,$v['account_id']);
    if($kind==='opening'){
     Docs::assertOpening($s,$a->id,$v['entry_date']);
     $eq=$this->table('account_ledger_accounts')->where('code','OPEN-BAL-EQUITY')->first();
     if(!$eq){$id=DB::table('account_ledger_accounts')->insertGetId(['school_id'=>$s,'code'=>'OPEN-BAL-EQUITY','name'=>'Opening Balance Clearing (Equity)','type'=>'equity','created_at'=>now(),'updated_at'=>now()]);}
     else{abort_unless($eq->type==='equity',422,'Opening clearing account code conflict.');$id=$eq->id;}
     $v+=['offset_id'=>$id,'category_name'=>'Opening balance','classification'=>'opening'];
    }else{
     $year=$this->table('academic_years')->where('id',$v['academic_year_id'])->first();
     abort_unless($year && $v['entry_date'] >= $year->start_date && $v['entry_date'] <= $year->end_date,422,'Receipt date must fall in selected session.');
     $c=$this->table('account_receipt_categories')->where('active',1)->where('id',$v['category_id'])->first();abort_unless($c,422,'Select an active receipt category.');
     $classification=$c->classification_id?Classification::query($s)->where('id',$c->classification_id)->first():null;
     abort_if($c->classification_id && (!$classification || $classification->base_type!==$c->classification),422,'Receipt classification mismatch.');
     $offset=$this->table('account_ledger_accounts')->where('id',$c->ledger_account_id)->first();
     abort_unless($offset && $offset->type===['income'=>'income','capital'=>'equity','loan'=>'liability'][$c->classification],422,'Invalid receipt ledger classification.');
     abort_unless(($v['mode']==='cash')===($a->type==='cash'),422,'Cash mode requires cash ledger; other modes require bank ledger.');
     $v+=['offset_id'=>$offset->id,'category_name'=>$c->name,'classification'=>$c->classification,'classification_name'=>$classification?->name??(Classification::TYPES[$c->classification]??$c->classification),'side'=>'debit','reference'=>Docs::next($s,$year)];
    }
    Docs::create($s,$v+['kind'=>$kind,'document_path'=>$path]);return true;
   });
   if(!$created && $path)Storage::disk('local')->delete($path);
  }catch(\Throwable $e){if($path)Storage::disk('local')->delete($path);throw $e;}
  return back()->with('success',$created?'Submitted for independent approval.':'Already submitted; no duplicate created.');
 }
 public function reverse(Request $r,int $id){
  $s=$this->school();$v=$r->validate(['entry_date'=>'required|date_format:Y-m-d|before_or_equal:today','remarks'=>'required|string|max:2000']);
  DB::transaction(function()use($s,$v,$id){SchoolBankLedger::lockSchool($s);
   $d=Docs::documents($s)->where('d.id',$id)->whereNull('d.reverses_id')->where('j.status','posted')->first(['d.*']);abort_unless($d,422,'Only a posted original can be reversed.');
   abort_if(Docs::documents($s)->where('d.reverses_id',$id)->whereIn('j.status',['pending','posted'])->exists(),422,'Reversal already submitted.');
   abort_unless($v['entry_date'] >= $d->entry_date,422,'Reversal cannot precede original.');
   if($d->kind==='opening')abort_unless($v['entry_date']===$d->entry_date,422,'Opening correction must use the original opening date.');
   $year=$this->table('academic_years')->whereDate('start_date','<=',$v['entry_date'])->whereDate('end_date','>=',$v['entry_date'])->get();
   if($d->kind==='receipt')abort_unless($year->count()===1,422,'Reversal date must belong to exactly one school session.');
   Docs::create($s,$v+['kind'=>$d->kind,'academic_year_id'=>$d->kind==='receipt'?$year->first()->id:null,'account_id'=>$d->account_id,'offset_id'=>$d->offset_id,'category_id'=>$d->category_id,'category_name'=>$d->category_name,'classification'=>$d->classification,'classification_name'=>$d->classification_name,'side'=>$d->side==='debit'?'credit':'debit','amount'=>$d->amount,'received_from'=>$d->received_from,'mode'=>$d->mode,'reverses_id'=>$id,'token'=>(string)Str::uuid(),'reference'=>null]);
  });return back()->with('success','Reversal submitted for independent approval.');
 }
 public function print(int $id){$s=$this->school();$row=Docs::documents($s)->where('d.id',$id)->first(['d.*','j.status','a.name as account_name']);abort_unless($row,404);$school=DB::table('schools')->where('id',$s)->first();return view('accounts.cash-document-print',compact('row','school'));}
 public function document(int $id){$d=$this->table('account_cash_documents')->where('id',$id)->first();abort_unless($d && $d->document_path && Storage::disk('local')->exists($d->document_path),404);return Storage::disk('local')->download($d->document_path,null,['X-Content-Type-Options'=>'nosniff']);}
}
