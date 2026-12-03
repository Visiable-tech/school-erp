<?php
namespace App\Http\Controllers;
use App\Services\AcademicCoordinatorAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AcademicActivityMonitoringController extends Controller {
 public function index(Request $r, AcademicCoordinatorAccess $access, string $kind){
  abort_unless(in_array($kind,['attendance','homework','classwork','notices'],true),404);
  $u=$r->user(); $school=$u->school_id; $admin=$u->hasRole('Super Admin');
  abort_unless($school && $u->status && ($admin || $u->hasRole('Teacher')),403);
  $r->validate(['academic_year_id'=>'nullable|integer','wing_id'=>'nullable|integer','class_id'=>'nullable|integer','section_id'=>'nullable|integer','teacher_id'=>'nullable|integer','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','q'=>'nullable|string|max:100']);
  $years=DB::table('academic_years')->where('school_id',$school);
  if(!$admin) $years->whereIn('id',DB::table('academic_coordinators')->where('school_id',$school)->where('teacher_user_id',$u->id)->where('active',1)->select('academic_year_id'));
  $years=$years->orderByDesc('is_current')->orderByDesc('start_date')->get();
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
  $from=$r->input('from')?:today()->startOfMonth()->toDateString(); $to=$r->input('to')?:today()->toDateString(); abort_unless($from<=$to,422,'Invalid date range');
  $search=$r->input('q');
  if($kind==='attendance'){
   $q=DB::table('student_attendance_sessions as a')->join('student_attendances as m','m.attendance_session_id','=','a.id')->join('student_enrollments as e',function($j){$j->on('e.id','=','m.student_enrollment_id')->on('e.section_id','=','a.section_id')->on('e.student_id','=','m.student_id');})->join('students as st','st.id','=','e.student_id')->join('sections as s','s.id','=','a.section_id')->join('school_classes as c','c.id','=','s.school_class_id')->leftJoin('users as u',function($j)use($school){$j->on('u.id','=','a.marked_by')->where('u.school_id',$school);})->where('a.school_id',$school)->where('m.school_id',$school)->where('e.school_id',$school)->where('st.school_id',$school)->where('e.academic_year_id',$year->id)->where('a.academic_year_id',$year->id)->where('a.status',1)->whereIn('a.section_id',$ids)->whereBetween('a.attendance_date',[$from,$to]);
   if($r->filled('teacher_id'))$q->where('a.marked_by',$r->integer('teacher_id')); if($search)$q->where('st.student_name','like','%'.$search.'%');
   $headers=['Date','Class','Section','Student','Status','Marked by']; $q->select('a.attendance_date as date','c.name as class','s.name as section','st.student_name as student','m.attendance_status as status','u.name as teacher')->orderByDesc('a.attendance_date')->orderByDesc('m.id');
  }elseif($kind==='notices'){
   // Only notices with a recipient in the selected authorized enrollment scope. Never expose recipient lists or global counts.
   $recipients=DB::table('student_notice_recipients as nr')->join('student_enrollments as e','e.student_id','=','nr.student_id')->where('e.school_id',$school)->where('e.academic_year_id',$year->id)->where('e.status',1)->where('e.is_current',1)->whereIn('e.section_id',$ids)->selectRaw('nr.notice_id, COUNT(DISTINCT nr.student_id) as recipients')->groupBy('nr.notice_id');
   $q=DB::table('student_notices as n')->leftJoinSub($recipients,'rec','rec.notice_id','=','n.id')->leftJoin('users as u',function($j)use($school){$j->on('u.id','=','n.created_by')->where('u.school_id',$school);})->where('n.school_id',$school)->where('n.academic_year_id',$year->id)->whereBetween('n.publish_at',[$from.' 00:00:00',$to.' 23:59:59']);
   if(!$admin || $r->filled('wing_id') || $r->filled('class_id') || $r->filled('section_id'))$q->whereNotNull('rec.notice_id');
   if($r->filled('teacher_id'))$q->where('n.created_by',$r->integer('teacher_id')); if($search)$q->where('n.title','like','%'.$search.'%');
   $headers=['Publish date','Title','Audience type','Status','Created by','Scoped recipients']; $q->select('n.publish_at as date','n.title','n.recipient_type as audience','n.status','u.name as teacher',DB::raw('COALESCE(rec.recipients,0) as recipients'))->orderByDesc('n.publish_at')->orderByDesc('n.id');
  }else{
   $q=DB::table('teacher_classworks as w')->join('teacher_assignments as a',function($j){$j->on('a.id','=','w.teacher_assignment_id')->on('a.teacher_user_id','=','w.teacher_user_id');})->join('sections as s','s.id','=','a.section_id')->join('school_classes as c','c.id','=','s.school_class_id')->leftJoin('subjects as sub','sub.id','=','a.subject_id')->join('users as u','u.id','=','w.teacher_user_id')->where('w.school_id',$school)->where('a.school_id',$school)->where('u.school_id',$school)->where('a.academic_year_id',$year->id)->whereIn('a.section_id',$ids)->where('w.type',$kind)->where('w.approval_status','approved')->whereBetween('w.work_date',[$from,$to]);
   if($r->filled('teacher_id'))$q->where('w.teacher_user_id',$r->integer('teacher_id')); if($search)$q->where('w.title','like','%'.$search.'%');
   $headers=['Work date','Teacher','Class','Section','Subject','Title','Description','Due date']; $q->select('w.work_date as date','u.name as teacher','c.name as class','s.name as section','sub.name as subject','w.title','w.description','w.due_date')->orderByDesc('w.work_date')->orderByDesc('w.id');
  }
  $rows=$q->paginate(30)->withQueryString();
  return view('teacher.activity-monitoring.index',compact('kind','admin','years','year','wings','classes','sections','teachers','from','to','headers','rows'));
 }
}
