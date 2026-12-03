<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
class DetailedFeeSummary {
 public function report($s,$from,$to,$names,$accounts,$v){
 $report='fee_summary'; $headers=['Institute','Branch','Student Name','Fees Id','Fees Schedule Id','E-Mail Address','Mobile Number','Standard/Course','Division','Roll Number','Registration Code','Fee Head','Due Date ','Fees Category','Total Amount','Late Payment Charges','CGST','SGST','IGST','Remark','Fees Sequence','Receipt Number','RRN','Student Status','Payment Status','Concession Amount','Concession Description','Paid Amount','Remaining Amount','Fees Paid Date','Fees Paid Time','ERP Reference Number','Payment Gateway Transaction Id','Bank Reference No','Payment Option','Payment Mode','Payment Reference Details','Payment Details','Bank Name','Bank Branch Name','IFSC Code','Cheque/DD No.','Settlement Date','Refund Amount','Refund Date','Refund Status','Default Account','Account Allocation'];
 $q=DB::table('fee_collection_items as i')->join('fee_collections as c',function($j){$j->on('c.id','=','i.fee_collection_id')->on('c.school_id','=','i.school_id');})
 ->join('students as st',function($j){$j->on('st.id','=','c.student_id')->on('st.school_id','=','c.school_id');})
 ->join('student_enrollments as e',function($j){$j->on('e.id','=','c.student_enrollment_id')->on('e.school_id','=','c.school_id')->on('e.student_id','=','c.student_id');})
 ->join('student_fee_dues as d',function($j){$j->on('d.id','=','i.student_fee_due_id')->on('d.school_id','=','i.school_id')->on('d.student_id','=','c.student_id');})
 ->join('school_classes as cl',function($j){$j->on('cl.id','=','e.school_class_id')->on('cl.school_id','=','e.school_id');})
 ->join('sections as sec',function($j){$j->on('sec.id','=','e.section_id')->on('sec.school_id','=','e.school_id');})
 ->join('academic_years as y',function($j){$j->on('y.id','=','c.academic_year_id')->on('y.school_id','=','c.school_id');})
 ->join('schools as sc','sc.id','=','c.school_id')->where('i.school_id',$s)->where('c.status','posted')->whereBetween('c.payment_date',[$from,$to]);
 $refund=DB::table('fee_refund_items as ri')->join('fee_refunds as r',function($j){$j->on('r.id','=','ri.fee_refund_id')->on('r.school_id','=','ri.school_id');})->where('ri.school_id',$s)->where('r.status','posted')->where('r.refund_date','<=',$to)->groupBy('ri.fee_collection_item_id')->selectRaw('ri.fee_collection_item_id, SUM(ri.refund_amount) refund, MAX(r.refund_date) refund_date');
 $q->leftJoinSub($refund,'rf','rf.fee_collection_item_id','=','i.id');
 $q->select('i.id','i.student_fee_due_id','i.fee_head_name','i.installment_name','i.due_date','i.amount','i.due_amount','c.receipt_no','c.payment_date','c.payment_mode','c.transaction_reference','c.bank_name','c.cheque_no','c.remarks','st.student_name','st.admission_no','st.father_email','st.father_mobile','st.mother_mobile','st.status as student_status','e.roll_no','cl.name as class_name','sec.name as section_name','y.name as year_name','sc.school_name','d.balance_amount','d.payment_status','rf.refund','rf.refund_date')->selectRaw(Schema::hasColumn('fee_collection_items','concession_amount')?'i.concession_amount as concession':'NULL as concession');
 $rows=[];foreach($q->orderBy('c.payment_date')->orderBy('c.id')->orderBy('i.id')->cursor() as $x){
 $rows[]=[$x->school_name,$x->school_name.' '.$x->year_name,$x->student_name,(string)$x->id,(string)$x->student_fee_due_id,$x->father_email,$x->father_mobile?:$x->mother_mobile,$x->class_name,$x->section_name,$x->roll_no,$x->admission_no,$x->installment_name.' '.$x->fee_head_name,$x->due_date,'',$x->due_amount,'','','','',$x->remarks,'',$x->receipt_no,'',$x->student_status?'Active':'Inactive',$x->payment_status,$x->concession,'',$x->amount,$x->balance_amount,$x->payment_date,'',(string)$x->id,'','',$x->payment_mode==='online'?'Online':'',$x->payment_mode,$x->transaction_reference,'',$x->bank_name,'','',$x->cheque_no,'',$x->refund??0,$x->refund_date,$x->refund?'Posted':'','',''];
 }
 $note='One row per posted receipt item, filtered by payment date. Total Amount is receipt-time due amount; remaining amount and payment status are current, not historical. Refunds are cumulative through end date for selected receipts. Do not sum repeated due balances. Unavailable fields are blank.';
 if(($v['format']??'')==='xlsx'){
 $book=new Spreadsheet();$sheet=$book->getActiveSheet();$sheet->setTitle('Fee Summary');$sheet->setCellValue('A1','Fee summary report: '.$from.' to '.$to);$sheet->mergeCells('A1:AV1');$sheet->fromArray($headers,null,'A2');$sheet->getStyle('A1:AV2')->getFont()->setBold(true);$sheet->freezePane('D3');$sheet->setAutoFilter('A2:AV'.max(2,count($rows)+2));
 foreach($rows as $i=>$row)foreach($row as $j=>$value){$cell=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($j+1).($i+3);if(in_array($j,[14,25,27,28,43])&&is_numeric($value))$sheet->setCellValue($cell,(float)$value);else $sheet->setCellValueExplicit($cell,(string)$value,DataType::TYPE_STRING);}
 foreach(range(1,48) as $j)$sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($j))->setWidth(22);$sheet->getColumnDimension('C')->setWidth(32);$sheet->getStyle('A2:AV2')->getAlignment()->setWrapText(true);$sheet->getRowDimension(2)->setRowHeight(32);$notes=$book->createSheet();$notes->setTitle('Report notes');$notes->setCellValue('A1',$note);$notes->getColumnDimension('A')->setWidth(100);$notes->getStyle('A1')->getAlignment()->setWrapText(true);$notes->getRowDimension(1)->setRowHeight(75);$book->setActiveSheetIndex(0);
 return response()->streamDownload(function()use($book){(new Xlsx($book))->save('php://output');},'fee-summary-'.$to.'.xlsx',['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);}
 if(($v['format']??'')==='csv')return response()->streamDownload(function()use($headers,$rows){$f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,$headers);foreach($rows as $row)fputcsv($f,array_map(fn($x)=>is_string($x)&&preg_match('/^[\s=+@-]/u',$x)?"'".$x:$x,$row));fclose($f);},'fee-summary-'.$to.'.csv',['Content-Type'=>'text/csv']);
 return view('accounts.reports',compact('names','report','from','to','accounts','headers','rows','note','v'));
 }
}
