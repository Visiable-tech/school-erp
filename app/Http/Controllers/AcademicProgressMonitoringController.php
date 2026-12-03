<?php
namespace App\Http\Controllers;
use App\Services\AcademicCoordinatorAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AcademicProgressMonitoringController extends Controller {
 public function index(Request $r, AcademicCoordinatorAccess $access, string $kind){
  abort_unless(in_array($kind,['assessments','performance'],true),404);
  $u=$r->user(); $school=$u->school_id; $admin=$u->hasRole('Super Admin');
  abort_unless($school && $u->status && ($admin || $u->hasRole('Teacher')),403);
  $r->validate(['academic_year_id'=>'nullable|integer','wing_id'=>'nullable|integer','class_id'=>'nullable|integer','section_id'=>'nullable|integer','teacher_id'=>'nullable|integer','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','q'=>'nullable|string|max:100']);
  $years=DB::table('academic_years')->where('school_id',$school);
  if(!$admin) $years->whereIn('id',DB::table('academic_coordinators')->where('school_id',$school)->where('teacher_user_id',$u->id)->where('active',1)->select('academic_year_id'));
  $years=$years->orderByDesc('is_current')->orderByDesc('start_date')->get();
  if(!$admin) $years=$years->filter(fn($y)=>in_array($kind,json_decode($access->appointment($u,$y->id)->permissions??'[]',true)??[],true));
  $year=$r->filled('academic_year_id')?$years->firstWhere('id',$r->integer('academic_year_id')):$years->first(); abort_unless($year,403);
  $authorized=$access->sections($u,$year->id,$kind);
  $scope=DB::table('sections as s')->join('school_classes as c','c.id','=','s.school_class_id')->where('s.school_id',$school)->where('c.school_id',$school)->whereIn('s.id',$authorized);
  $sections=(clone $scope)->select('s.id','s.name','c.name as class_name','c.id as class_id','c.wing_id')->orderBy('c.name')->orderBy('s.name')->get();
  $wings=DB::table('wings')->where('school_id',$school)->whereIn('id',$sections->pluck('wing_id'))->orderBy('name')->get();
  $classes=DB::table('school_classes')->where('school_id',$school)->whereIn('id',$sections->pluck('class_id'))->orderBy('name')->get();
  $teachers=DB::table('users')->where('school_id',$school)->whereIn('id',$access->assignments($u,$year->id,$kind)->select('teacher_user_id'))->orderBy('name')->get(['id','name']);
  foreach(['wing_id'=>$wings,'class_id'=>$classes,'section_id'=>$sections,'teacher_id'=>$teachers] as $key=>$options) if($r->filled($key)) abort_unless($options->contains('id',$r->integer($key)),422,'Invalid filter');
  foreach(['wing_id'=>'c.wing_id','class_id'=>'c.id','section_id'=>'s.id'] as $key=>$col) if($r->filled($key)) $scope->where($col,$r->integer($key));
  $ids=(clone $scope)->select('s.id');
  $from=$r->input('from')?:$year->start_date; $to=$r->input('to')?:max($year->start_date,min(today()->toDateString(),$year->end_date)); abort_unless($from<=$to,422,'Invalid date range');
  $search=$r->input('q');
  $assign=DB::table('teacher_assignments as a')->join('sections as s','s.id','=','a.section_id')->join('school_classes as c','c.id','=','a.school_class_id')->join('users as u','u.id','=','a.teacher_user_id')->leftJoin('subjects as sub','sub.id','=','a.subject_id')->where('a.school_id',$school)->where('u.school_id',$school)->where('a.academic_year_id',$year->id)->where('a.status',1)->whereColumn('s.school_class_id','a.school_class_id')->whereIn('a.section_id',$ids);
  if($r->filled('teacher_id')) $assign->where('a.teacher_user_id',$r->integer('teacher_id'));
  if($kind==='assessments'){
   $q=(clone $assign)->join('teacher_assessments as x','x.teacher_assignment_id','=','a.id')->where('x.school_id',$school)->whereBetween('x.assessment_date',[$from,$to]);
   if($search)$q->where('x.title','like','%'.$search.'%');
   $eligible=DB::table('student_enrollments as e')->where('e.school_id',$school)->where('e.academic_year_id',$year->id)->where('e.is_current',1)->whereColumn('e.section_id','a.section_id')->whereColumn('e.school_class_id','a.school_class_id');
   $marked=(clone $eligible)->join('teacher_assessment_marks as m','m.student_enrollment_id','=','e.id')->whereColumn('m.assessment_id','x.id')->whereNotNull('m.marks');
   $headers=['Date','Assigned teacher','Class','Section','Subject','Term','Assessment','Max marks','Current roster','Marks entered'];
   $q->select('x.assessment_date','u.name as teacher','c.name as class','s.name as section','sub.name as subject','x.term','x.title','x.max_marks')->selectSub((clone $eligible)->selectRaw('COUNT(DISTINCT e.id)'),'expected')->selectSub((clone $marked)->selectRaw('COUNT(DISTINCT e.id)'),'entered')->orderByDesc('x.assessment_date')->orderByDesc('x.id');
  }else{
   // Activity indicators are assignment-specific, never expose unscoped personnel reviews.
   $q=clone $assign; if($search)$q->where('u.name','like','%'.$search.'%');
   $work=DB::table('teacher_classworks as w')->where('w.school_id',$school)->whereColumn('w.teacher_assignment_id','a.id')->whereColumn('w.teacher_user_id','a.teacher_user_id')->where('w.approval_status','approved')->whereBetween('w.work_date',[$from,$to]);
   $tests=DB::table('teacher_assessments as x')->where('x.school_id',$school)->whereColumn('x.teacher_assignment_id','a.id')->whereBetween('x.assessment_date',[$from,$to]);
   $headers=['Teacher','Class','Section','Subject','Homework','Classwork','Assessments'];
   $q->select('u.name as teacher','c.name as class','s.name as section','sub.name as subject')->selectSub((clone $work)->where('w.type','homework')->selectRaw('COUNT(*)'),'homework')->selectSub((clone $work)->where('w.type','classwork')->selectRaw('COUNT(*)'),'classwork')->selectSub($tests->selectRaw('COUNT(*)'),'assessments')->orderBy('u.name')->orderBy('a.id');
  }
  $rows=$q->paginate(30)->withQueryString();
  return view('teacher.progress-monitoring.index',compact('kind','admin','years','year','wings','classes','sections','teachers','from','to','headers','rows'));
 }
}
