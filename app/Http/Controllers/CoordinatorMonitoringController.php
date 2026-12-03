<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class CoordinatorMonitoringController extends Controller {
 public function index(Request $request, \App\Services\AcademicCoordinatorAccess $access){
  $user=$request->user(); abort_unless($user->hasRole('Teacher') && $user->school_id && $user->status,403);
  $school=$user->school_id;
  $request->validate(['academic_year_id'=>'nullable|integer','teacher_id'=>'nullable|integer','wing_id'=>'nullable|integer','class_id'=>'nullable|integer','section_id'=>'nullable|integer','date'=>'nullable|date_format:Y-m-d']);
  $years=DB::table('academic_years')->where('school_id',$school)->whereIn('id',DB::table('academic_coordinators')->where('school_id',$school)->where('teacher_user_id',$user->id)->where('active',1)->select('academic_year_id'))->orderByDesc('is_current')->orderByDesc('start_date')->get();
  $year=$request->filled('academic_year_id')?$years->firstWhere('id',$request->integer('academic_year_id')):$years->first(); abort_unless($year,422,'Select a valid academic year.');
  $appointment=$access->appointment($user,$year->id); abort_unless($appointment,403);
  $permissions=json_decode($appointment->permissions,true)??[];
  $allowed=fn($p)=>in_array($p,$permissions,true);
  $authorized=$access->sections($user,$year->id);
  $date=$request->input('date') ?: today()->toDateString();
  $teachers=User::role('Teacher')->where('school_id',$school)->where('status',1)->whereIn('id',$access->assignments($user,$year->id)->select('teacher_user_id'))->orderBy('name')->get(['id','name']);
  $wings=DB::table('wings')->where('school_id',$school)->whereIn('id',DB::table('school_classes')->where('school_id',$school)->whereIn('id',DB::table('sections')->whereIn('id',clone $authorized)->select('school_class_id'))->select('wing_id'))->orderBy('name')->get();
  $classes=DB::table('school_classes')->where('school_id',$school)->whereIn('id',DB::table('sections')->whereIn('id',clone $authorized)->select('school_class_id'))->orderBy('name')->get();
  $sections=DB::table('sections')->whereIn('id',clone $authorized)->where('school_id',$school)->where('academic_year_id',$year->id)->orderBy('name')->get();
  foreach(['teacher_id'=>$teachers,'wing_id'=>$wings,'class_id'=>$classes,'section_id'=>$sections] as $key=>$options) if($request->filled($key)) abort_unless($options->contains('id',$request->integer($key)),422,'Invalid filter.');
  $scope=DB::table('sections as s')->whereIn('s.id',clone $authorized)->join('school_classes as c','c.id','=','s.school_class_id')->where('s.school_id',$school)->where('c.school_id',$school)->where('s.academic_year_id',$year->id)->where('s.status',1)->where('c.status',1);
  foreach(['wing_id'=>'c.wing_id','class_id'=>'c.id','section_id'=>'s.id'] as $key=>$col) if($request->filled($key)) $scope->where($col,$request->integer($key));
  $a=DB::table('teacher_assignments as a')->where('a.school_id',$school)->where('a.academic_year_id',$year->id)->where('a.status',1)->whereIn('a.teacher_user_id',$teachers->pluck('id'))->whereIn('a.section_id',(clone $scope)->select('s.id'));
  if($request->filled('teacher_id')){$a->where('a.teacher_user_id',$request->integer('teacher_id')); $scope->whereIn('s.id',(clone $a)->select('a.section_id'));}
  $sectionRows=(clone $scope)->select('s.id','s.name','c.name as class_name')->orderBy('c.name')->orderBy('s.name')->get();
  $enroll=DB::table('student_enrollments')->where('school_id',$school)->where('academic_year_id',$year->id)->where('is_current',1)->where('status',1)->where('enrollment_status','active')->whereIn('section_id',$sectionRows->pluck('id'));
  $strength=(clone $enroll)->selectRaw('section_id, COUNT(*) as total')->groupBy('section_id')->pluck('total','section_id');
  $marks=$allowed('attendance') ? DB::table('student_attendances as m')->join('student_attendance_sessions as ses','ses.id','=','m.attendance_session_id')->joinSub((clone $enroll)->select('id','section_id'),'e',function($j){$j->on('e.id','=','m.student_enrollment_id')->on('e.section_id','=','ses.section_id');})->where('m.school_id',$school)->where('ses.school_id',$school)->where('ses.academic_year_id',$year->id)->where('ses.status',1)->whereDate('ses.attendance_date',$date)->selectRaw('ses.section_id, COUNT(DISTINCT m.student_enrollment_id) as marked')->groupBy('ses.section_id')->pluck('marked','section_id') : collect();
  foreach($sectionRows as $s){$s->strength=(int)($strength[$s->id]??0);$s->marked=(int)($marks[$s->id]??0);$s->complete=$s->strength>0 && $s->marked >= $s->strength;}
  $work=DB::table('teacher_classworks as w')->joinSub((clone $a)->select('a.id','a.teacher_user_id'),'ta',function($j){$j->on('ta.id','=','w.teacher_assignment_id')->on('ta.teacher_user_id','=','w.teacher_user_id');})->where('w.school_id',$school)->where('w.approval_status','approved')->whereDate('w.work_date',$date);
  $work->whereIn('w.type',array_values(array_intersect(['homework','classwork'],$permissions)));
  $counts=(clone $work)->selectRaw('w.teacher_user_id,w.type,COUNT(*) as total')->groupBy('w.teacher_user_id','w.type')->get()->groupBy('teacher_user_id');
  $assignmentCounts=(clone $a)->selectRaw('a.teacher_user_id,COUNT(DISTINCT a.section_id) as total')->groupBy('a.teacher_user_id')->pluck('total','teacher_user_id');
  $assessments=$allowed('assessments') ? DB::table('teacher_assessments')->where('school_id',$school)->whereIn('teacher_assignment_id',(clone $a)->select('a.id'))->count() : null;
  $list=User::role('Teacher')->where('school_id',$school)->where('status',1)->whereIn('id',(clone $a)->select('a.teacher_user_id'));
  if($request->filled('teacher_id'))$list->where('id',$request->integer('teacher_id'));
  if($request->filled('wing_id')||$request->filled('class_id')||$request->filled('section_id'))$list->whereIn('id',(clone $a)->select('a.teacher_user_id'));
  $totalTeachers=(clone $list)->count();$rows=$list->orderBy('name')->paginate(25,['id','name'],'teachers_page')->withQueryString();
  $studentCount=(clone $enroll)->distinct()->count('student_id');
  $cards=[['Active Teachers',$totalTeachers,'people'],['Sections',$sectionRows->count(),'school'],['Students',$studentCount,'people-fill'],['Attendance Complete',$sectionRows->where('complete',true)->count().'/'.$sectionRows->where('strength','>',0)->count(),'calendar-check'],['Published Homework',(clone $work)->where('w.type','homework')->count(),'book'],['Published Classwork',(clone $work)->where('w.type','classwork')->count(),'journal-text']];
  if(!$allowed('attendance')) $cards[3][1]='Restricted';
  if(!$allowed('homework')) $cards[4][1]='Restricted';
  if(!$allowed('classwork')) $cards[5][1]='Restricted';
  $detail= (clone $a)->join('school_classes as c','c.id','=','a.school_class_id')->join('sections as s','s.id','=','a.section_id')->leftJoin('subjects as sub','sub.id','=','a.subject_id')->select('c.name as class_name','s.name as section_name','sub.name as subject_name','a.is_class_teacher')->orderBy('c.name')->orderBy('s.name');
  $details=$request->filled('teacher_id')?$detail->paginate(25,['*'],'assignments_page')->withQueryString():null;
  $recent=(clone $work)->join('users as u','u.id','=','w.teacher_user_id')->select('w.title','w.type','w.work_date','u.name')->orderByDesc('w.id')->limit(10)->get();
  return view('teacher.coordinator-monitoring.dashboard',compact('appointment','allowed','years','year','date','teachers','wings','classes','sections','cards','rows','counts','assignmentCounts','sectionRows','assessments','details','recent'));
 }
}
