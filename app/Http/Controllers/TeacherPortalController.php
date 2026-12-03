<?php
namespace App\Http\Controllers;
use App\Models\TeacherAssignment;
use App\Models\StudentEnrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class TeacherPortalController extends Controller {
 private function assignments(Request $request) {
  $user=$request->user();
  abort_unless($user && $user->school_id,403,'A school must be assigned to your account.');
  return TeacherAssignment::query()->where('school_id',$user->school_id)->where('teacher_user_id',$user->id)->where('status',true);
 }
 public function dashboard(Request $request) {
  if($request->user()->hasRole('Super Admin')) return redirect()->route('teacher.monitoring.dashboard',$request->only('academic_year_id'));
  $school=$request->user()->school_id; $user=$request->user()->id;
  $years=DB::table('academic_years')->where('school_id',$school)->orderByDesc('is_current')->orderByDesc('start_date')->get();
  $year=$request->filled('academic_year_id')?$years->firstWhere('id',$request->integer('academic_year_id')):$years->first();
  abort_if($request->filled('academic_year_id') && !$year,422);
  $assignments=$this->assignments($request)->where('academic_year_id',$year?->id)->with(['academicYear','schoolClass','section','subject'])->get();
  $groups=$assignments->unique(fn($a)=>$a->school_class_id.':'.$a->section_id);
  $overview=collect(); $studentIds=collect();
  foreach($groups as $a){
   $enrollments=StudentEnrollment::where('school_id',$school)->where('academic_year_id',$year?->id)->where('school_class_id',$a->school_class_id)->where('section_id',$a->section_id)->where('is_current',1)->get(['id','student_id']);
   $studentIds=$studentIds->merge($enrollments->pluck('student_id'));
   $marks=DB::table('student_attendances as m')->join('student_attendance_sessions as s','s.id','=','m.attendance_session_id')->where('m.school_id',$school)->where('s.school_id',$school)->where('s.academic_year_id',$year?->id)->where('s.school_class_id',$a->school_class_id)->where('s.section_id',$a->section_id)->whereDate('s.attendance_date',today())->whereIn('m.student_enrollment_id',$enrollments->pluck('id'))->get(['m.student_enrollment_id','m.attendance_status'])->unique('student_enrollment_id');
   $overview->push(['name'=>($a->schoolClass?->name ?? '').' '.$a->section?->name,'strength'=>$enrollments->count(),'marked'=>$marks->count(),'present'=>$marks->where('attendance_status','present')->count()]);
  }
  $studentCount=$studentIds->unique()->count(); $ids=$assignments->pluck('id');
  $work=DB::table('teacher_classworks')->where('school_id',$school)->where('teacher_user_id',$user)->whereIn('teacher_assignment_id',$ids)->whereBetween('work_date',[now()->startOfWeek()->toDateString(),now()->endOfWeek()->toDateString()])->get();
  $assessments=DB::table('teacher_assessments')->where('school_id',$school)->whereIn('teacher_assignment_id',$ids)->get();
  $messages=DB::table('teacher_messages')->where('school_id',$school)->where('recipient_user_id',$user);
  $unread=(clone $messages)->whereNull('read_at')->count(); $recentMessages=$messages->latest()->limit(4)->get();
  $events=DB::table('school_calendar_events')->where('school_id',$school)->where('academic_year_id',$year?->id)->where('status',1)->where('start_at','>=',today())->orderBy('start_at')->limit(4)->get();
  $tasks=DB::table('teacher_support_tickets')->where('school_id',$school)->where(function($q)use($user){$q->where('created_by',$user)->orWhere('assigned_to',$user);})->where('status','open')->latest()->limit(5)->get();
  return view('teacher.dashboard',compact('assignments','studentCount','years','year','overview','work','assessments','unread','recentMessages','events','tasks'));
 }
 public function students(Request $request) {
  $sectionIds=$this->assignments($request)->pluck('section_id')->unique();
  $students=StudentEnrollment::query()->with(['student','academicYear','schoolClass','section'])
   ->where('school_id',$request->user()->school_id)->where('is_current',true)
   ->whereIn('section_id',$sectionIds)->orderBy('section_id')->orderBy('roll_no')->paginate(25);
  return view('teacher.students',compact('students'));
 }
 public function profile(Request $request){return view('teacher.profile',['teacher'=>$request->user()]);}
}
