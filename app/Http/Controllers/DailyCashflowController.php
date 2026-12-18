<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class DailyCashflowController extends Controller
{
    public function index(Request $r)
    {
        $u=$r->user(); abort_unless($u->status && $u->school_id,403); $s=$u->school_id;
        $v=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','type'=>'nullable|in:all,income,expense','mode'=>'nullable|string|max:40','search'=>'nullable|string|max:100','format'=>'nullable|in:xlsx']);
        $from=$v['from']??now()->toDateString(); $to=$v['to']??$from;
        abort_if($from>$to || \Carbon\Carbon::parse($from)->diffInDays($to)>366,422,'Choose a date range of at most 367 days.');
        $rows=collect();
        $table=fn($t)=>DB::table($t)->where('school_id',$s);
        $push=function($date,$category,$component,$ref,$mode,$amount,$direction,$student=null)use($rows) {
            $rows->push(['date'=>$date,'category'=>$category,'reference'=>(string)$ref,
                'student_name'=>$student->student_name??null,'admission_no'=>$student->admission_no??null,
                'class_name'=>$student->class_name??null,'section_name'=>$student->section_name??null,
                'component'=>$component,'mode'=>$mode??'Unknown',
                'income'=>$direction==='income'?(float)$amount:0,
                'expense'=>$direction==='expense'?(float)$amount:0]);
        };

        // Read saved component snapshots separately from transaction totals to
        // avoid multiplying receipts when there are multiple installments.
        $components=function($items,$parent,$fk,$date,$amount)use($s,$from,$to) {
            return DB::table($items.' as i')->join($parent.' as p',function($j)use($fk){
                $j->on('p.id','=','i.'.$fk)->on('p.school_id','=','i.school_id');
            })->where('p.school_id',$s)->where('p.status','posted')->whereBetween('p.'.$date,[$from,$to])
                ->selectRaw('p.id as parent_id, i.fee_head_name, SUM(i.'.$amount.') as component_amount')
                ->groupBy('p.id','i.fee_head_name')->orderBy('i.fee_head_name')->get()->groupBy('parent_id');
        };
        $componentText=function($items) {
            if (!$items || $items->isEmpty()) return 'Not recorded';
            return $items->map(function($i){
                $name=trim((string)$i->fee_head_name);
                return ($name && $name!=='-'?$name:'Unspecified component').' (₹'.number_format($i->component_amount,2).')';
            })->implode("; ");
        };
        // Each receipt/refund carries its exact enrollment ID and academic year.
        // Never substitute the current enrollment for an older or advance receipt.
        // LEFT JOINs keep the financial row even if enrollment information is missing.
        $studentTransactions=function($table,$date,$columns)use($s,$from,$to) {
            return DB::table($table.' as p')
                ->leftJoin('students as st',function($j){
                    $j->on('st.id','=','p.student_id')->on('st.school_id','=','p.school_id');
                })
                ->leftJoin('student_enrollments as en',function($j){
                    $j->on('en.id','=','p.student_enrollment_id')
                        ->on('en.school_id','=','p.school_id')
                        ->on('en.student_id','=','p.student_id')
                        ->on('en.academic_year_id','=','p.academic_year_id');
                })
                ->leftJoin('school_classes as cl',function($j){
                    $j->on('cl.id','=','en.school_class_id')->on('cl.school_id','=','en.school_id');
                })
                ->leftJoin('sections as sec',function($j){
                    $j->on('sec.id','=','en.section_id')->on('sec.school_id','=','en.school_id')
                        ->on('sec.academic_year_id','=','en.academic_year_id')
                        ->on('sec.school_class_id','=','en.school_class_id');
                })
                ->where('p.school_id',$s)->where('p.status','posted')->whereBetween('p.'.$date,[$from,$to])
                ->get(array_merge(array_map(fn($c)=>'p.'.$c,$columns),[
                    'st.student_name','st.admission_no','cl.name as class_name','sec.name as section_name'
                ]));
        };
        $receiptComponents=$components('fee_collection_items','fee_collections','fee_collection_id','payment_date','amount');
        foreach($studentTransactions('fee_collections','payment_date',['id','payment_date','total_amount','receipt_no','payment_mode']) as $x) {
            $push($x->payment_date,'Student fees',$componentText($receiptComponents->get($x->id)),$x->receipt_no,$x->payment_mode,$x->total_amount,'income',$x);
        }
        $refundComponents=$components('fee_refund_items','fee_refunds','fee_refund_id','refund_date','refund_amount');
        foreach($studentTransactions('fee_refunds','refund_date',['id','refund_date','total_amount','refund_no']) as $x) {
            $push($x->refund_date,'Fee refund',$componentText($refundComponents->get($x->id)),$x->refund_no,'Unknown',$x->total_amount,'expense',$x);
        }

        // LEFT JOIN preserves every recorded payment even if its category is missing.
        $expenses=DB::table('account_expense_payments as p')
            ->leftJoin('account_expenses as e',function($j){$j->on('e.id','=','p.expense_id')->on('e.school_id','=','p.school_id');})
            ->leftJoin('account_expense_categories as c',function($j){$j->on('c.id','=','e.category_id')->on('c.school_id','=','p.school_id');})
            ->where('p.school_id',$s)->whereBetween('p.payment_date',[$from,$to])
            ->get(['p.id','p.payment_date','p.amount','p.payment_no','p.payment_mode','c.name as expense_head']);
        foreach($expenses as $x) {
            $push($x->payment_date,'Daily expense',$x->expense_head??'Not recorded',$x->payment_no??('Unnumbered #'.$x->id),$x->payment_mode,$x->amount,'expense');
        }
        // On-account/advance and invoice-linked vendor payments. LEFT JOIN retains
        // cashflow even if vendor data is missing; school conditions prevent cross-school names.
        $vendorPayments = DB::table('account_vendor_payments as p')
            ->leftJoin('account_vendor_invoices as i',function($j){
                $j->on('i.id','=','p.invoice_id')->on('i.school_id','=','p.school_id');
            })
            ->leftJoin('account_vendors as vendor',function($j){
                $j->on('vendor.id','=',DB::raw('COALESCE(p.vendor_id, i.vendor_id)'))->on('vendor.school_id','=','p.school_id');
            })
            ->where('p.school_id',$s)->whereBetween('p.payment_date',[$from,$to])
            ->get(['p.id','p.payment_date','p.amount','p.payment_no','p.payment_mode','vendor.name as vendor_name']);
        foreach($vendorPayments as $x) {
            $push($x->payment_date,'Vendor payment',$x->vendor_name??'Vendor not recorded',$x->payment_no??('Unnumbered #'.$x->id),$x->payment_mode,$x->amount,'expense');
        }
        foreach($table('account_salary_payments')->whereBetween('payment_date',[$from,$to])->get(['id','payment_date','amount','payment_mode']) as $x) {
            $push($x->payment_date,'Salary payment','—',$x->id,$x->payment_mode,$x->amount,'expense');
        }
        foreach(\App\Services\AccountCashDocuments::postedReceipts($s,$from,$to)->get(['d.*']) as $x) {
            $label=['income'=>'Other income','capital'=>'Capital receipt','loan'=>'Loan receipt'][$x->classification];
            $push($x->entry_date,$label.($x->reverses_id?' reversal':''),$x->category_name,$x->reference,$x->mode,$x->amount,$x->side==='debit'?'income':'expense');
        }
        // Manual receipts/payments only: linked operational journals must not be counted again.
        $manual=DB::table('account_journals as j')->join('account_journal_lines as l','l.journal_id','=','j.id')->join('account_ledger_accounts as a','a.id','=','l.account_id')->where('j.school_id',$s)->where('a.school_id',$s)->where('j.status','posted')->whereNull('j.source')->whereIn('j.kind',['receipt','payment'])->whereIn('a.type',['cash','bank'])->whereBetween('j.entry_date',[$from,$to])->groupBy('j.id','j.entry_date','j.kind','j.description','a.id','a.name')->selectRaw('j.id,j.entry_date,j.kind,j.description,a.name,SUM(l.debit-l.credit) net')->get();
        foreach($manual as $x) {
            $n=(float)$x->net;if($n==0)continue;
            $push($x->entry_date,'Manual journal: '.$x->description,'—','Journal #'.$x->id,$x->name,abs($n),$n>0?'income':'expense');
        }
        $modes=$rows->pluck('mode')->unique()->sort()->values();
        $rows=$rows->filter(fn($x)=>(($v['type']??'all')==='all'||$x[$v['type']]>0)&& (empty($v['mode'])||$x['mode']===$v['mode']) && (empty($v['search'])||stripos(implode(' ',[$x['reference'],$x['category'],$x['component'],$x['student_name'],$x['admission_no'],$x['class_name'],$x['section_name']]),$v['search'])!==false))->sortByDesc('date')->values();
        $income=round($rows->sum('income'),2);$expense=round($rows->sum('expense'),2);$days=$rows->groupBy('date')->map(fn($g)=>['income'=>$g->sum('income'),'expense'=>$g->sum('expense')]);
        $note='Operational cash-flow register, not a bank balance or accrual profit report. Posted fee receipts/refunds and recorded expense, vendor and salary payments are included. Manual unlinked receipt/payment journals are included; do not enter duplicate manual journals for operational payments. Other income, capital and loan receipts are separately labelled inflows; their posted reversals are outflows. Opening balances, contra transfers and other linked journals are excluded. Refund payment mode is unavailable. Cancelled receipts/refunds are excluded retrospectively. Component amounts are recorded allocations; transaction totals are unchanged. Student names and admission numbers use the student master; class/section come from the enrollment linked to each receipt or refund (not the current enrollment). Missing details are left blank.';
        if(($v['format']??'')==='xlsx') {
            $book=new Spreadsheet();$sheet=$book->getActiveSheet();
            $sheet->fromArray(['Date','Category','Reference','Student Name','Admission No.','Class','Section','Fee Component / Expense Head / Vendor','Mode','Income','Outflow'],null,'A1');
            foreach($rows as $i=>$row) {
                foreach(array_values($row) as $j=>$value) {
                    $cell=chr(65+$j).($i+2);
                    if($j>=9)$sheet->setCellValue($cell,$value);
                    else $sheet->setCellValueExplicit($cell,(string)$value,DataType::TYPE_STRING);
                }
            }
            $sheet->fromArray(['Total','','','','','','','','',$income,$expense],null,'A'.($rows->count()+2));
            $sheet->getStyle('A1:K1')->getFont()->setBold(true);$sheet->freezePane('A2');
            foreach(range('A','K') as $c)$sheet->getColumnDimension($c)->setWidth($c==='H'?48:($c==='D'?30:($c==='F'||$c==='G'?12:24)));
            $sheet->getStyle('H2:H'.max(2,$rows->count()+1))->getAlignment()->setWrapText(true);
            $book->createSheet()->setCellValue('A1',$note);
            return response()->streamDownload(fn()=>(new Xlsx($book))->save('php://output'),'daily-cashflow-'.$to.'.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        }
        return view('accounts.daily-cashflow',compact('rows','days','income','expense','from','to','modes','v','note'));
    }
}
