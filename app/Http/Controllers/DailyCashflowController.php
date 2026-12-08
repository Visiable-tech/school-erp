<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
class DailyCashflowController extends Controller {
 public function index(Request $r) {
  $u=$r->user(); abort_unless($u->status && $u->school_id,403); $s=$u->school_id;
  $v=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','type'=>'nullable|in:all,income,expense','mode'=>'nullable|string|max:40','search'=>'nullable|string|max:100','format'=>'nullable|in:xlsx']);
  $from=$v['from']??now()->toDateString(); $to=$v['to']??$from; abort_if($from>$to || \Carbon\Carbon::parse($from)->diffInDays($to)>366,422,'Choose a date range of at most 367 days.');
  $rows=collect();
  $add=function($q,$date,$amount,$label,$ref,$mode,$direction)use(&$rows,$from,$to){foreach($q->whereBetween($date,[$from,$to])->get([$date.' as day',$amount.' as amount',$ref.' as ref',DB::raw($mode.' as mode')]) as $x){$rows->push(['date'=>$x->day,'category'=>$label,'reference'=>(string)$x->ref,'mode'=>$x->mode??'Unknown','income'=>$direction==='income'?(float)$x->amount:0,'expense'=>$direction==='expense'?(float)$x->amount:0]);}};
  $table=fn($t)=>DB::table($t)->where('school_id',$s);
  $add($table('fee_collections')->where('status','posted'),'payment_date','total_amount','Student fees','receipt_no','payment_mode','income');
  $add($table('fee_refunds')->where('status','posted'),'refund_date','total_amount','Fee refund','refund_no',"'Unknown'",'expense');
  foreach(['account_expense_payments'=>'Daily expense','account_vendor_payments'=>'Vendor payment','account_salary_payments'=>'Salary payment'] as $t=>$label) $add($table($t),'payment_date','amount',$label,'id','payment_mode','expense');
  // Manual receipts/payments only: linked operational journals must not be counted again.
  $manual=DB::table('account_journals as j')->join('account_journal_lines as l','l.journal_id','=','j.id')->join('account_ledger_accounts as a','a.id','=','l.account_id')->where('j.school_id',$s)->where('a.school_id',$s)->where('j.status','posted')->whereNull('j.source')->whereIn('j.kind',['receipt','payment'])->whereIn('a.type',['cash','bank'])->whereBetween('j.entry_date',[$from,$to])->groupBy('j.id','j.entry_date','j.kind','j.description','a.id','a.name')->selectRaw('j.id,j.entry_date,j.kind,j.description,a.name,SUM(l.debit-l.credit) net')->get();
  foreach($manual as $x){$n=(float)$x->net;if($n==0)continue;$rows->push(['date'=>$x->entry_date,'category'=>'Manual journal: '.$x->description,'reference'=>'Journal #'.$x->id,'mode'=>$x->name,'income'=>max(0,$n),'expense'=>max(0,-$n)]);}
  $modes=$rows->pluck('mode')->unique()->sort()->values();
  $rows=$rows->filter(fn($x)=>(($v['type']??'all')==='all'||$x[$v['type']]>0)&& (empty($v['mode'])||$x['mode']===$v['mode']) && (empty($v['search'])||stripos($x['reference'].' '.$x['category'],$v['search'])!==false))->sortByDesc('date')->values();
  $income=round($rows->sum('income'),2);$expense=round($rows->sum('expense'),2);$days=$rows->groupBy('date')->map(fn($g)=>['income'=>$g->sum('income'),'expense'=>$g->sum('expense')]);
  $note='Operational cash-flow register, not a bank balance or accrual profit report. Posted fee receipts/refunds and recorded expense, vendor and salary payments are included. Manual unlinked receipt/payment journals are included; do not enter duplicate manual journals for operational payments. Contra transfers and linked journals are excluded. Refund payment mode is unavailable. Cancelled receipts/refunds are excluded retrospectively.';
  if(($v['format']??'')==='xlsx'){$book=new Spreadsheet();$sheet=$book->getActiveSheet();$sheet->fromArray(['Date','Category','Reference','Mode','Income','Outflow'],null,'A1');foreach($rows as $i=>$row){foreach(array_values($row) as $j=>$value){$cell=chr(65+$j).($i+2);if($j>=4)$sheet->setCellValue($cell,$value);else $sheet->setCellValueExplicit($cell,(string)$value,DataType::TYPE_STRING);}}$sheet->fromArray(['Total','','','',$income,$expense],null,'A'.($rows->count()+2));$sheet->getStyle('A1:F1')->getFont()->setBold(true);$sheet->freezePane('A2');foreach(range('A','F') as $c)$sheet->getColumnDimension($c)->setWidth(24);$book->createSheet()->setCellValue('A1',$note);return response()->streamDownload(fn()=>(new Xlsx($book))->save('php://output'),'daily-cashflow-'.$to.'.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);}
  return view('accounts.daily-cashflow',compact('rows','days','income','expense','from','to','modes','v','note'));
 }
}
