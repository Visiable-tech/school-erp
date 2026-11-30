<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class AcademicManagementController extends Controller {
 public function index(Request $r){
  $school=(int)$r->user()->school_id; abort_unless($school,403);
  $years=DB::table('academic_years')->where('school_id',$school)->orderByDesc('is_current')->orderByDesc('start_date')->get();
  $year=$r->filled('year_id')?$years->firstWhere('id',(int)$r->query('year_id')):$years->first(); abort_if($r->filled('year_id')&&!$year,404);
  $id=$year?->id??0;
  $en=DB::table('student_enrollments')->where('school_id',$school)->where('academic_year_id',$id)->where('status',1);
  $assign=DB::table('teacher_assignments')->where('school_id',$school)->where('academic_year_id',$id)->where('status',1);
  $stats=['Total Students'=>(clone $en)->distinct()->count('student_id'),'Classes & Sections'=>(clone $en)->distinct()->count('school_class_id').' / '.(clone $en)->distinct()->count('section_id'),'Teaching Staff'=>(clone $assign)->distinct()->count('teacher_user_id'),'Subjects'=>DB::table('subjects')->where('school_id',$school)->where('status',1)->count()];
  $ass=DB::table('teacher_assessments as a')->join('teacher_assignments as t','t.id','=','a.teacher_assignment_id')->where('a.school_id',$school)->where('t.school_id',$school)->where('t.academic_year_id',$id);
  $terms=(clone $ass)->distinct()->orderBy('a.term')->pluck('a.term'); $term=(string)$r->query('term',''); if($term!=='') abort_unless($terms->contains($term),422);
  if($term!=='')$ass->where('a.term',$term);
  $assessments=(clone $ass)->select('a.*')->orderBy('a.assessment_date')->limit(8)->get();
  $marks=(clone $ass)->join('teacher_assessment_marks as m','m.assessment_id','=','a.id')->join('student_enrollments as e','e.id','=','m.student_enrollment_id')->where('e.school_id',$school)->where('e.academic_year_id',$id)->whereColumn('e.school_class_id','t.school_class_id')->whereColumn('e.section_id','t.section_id')->whereNotNull('m.marks')->where('a.max_marks','>',0);
  $expr='AVG(100*m.marks/a.max_marks)';
  $scores=(clone $marks)->selectRaw("e.student_id, $expr as score")->groupBy('e.student_id')->get();
  $avg=$scores->avg('score'); $stats['Avg. Academic Score']=$avg===null?'—':number_format($avg,1).'%'; $stats['Activity Participation']='—';$stats['Board Results']='—';
  $classes=(clone $marks)->join('school_classes as c','c.id','=','e.school_class_id')->where('c.school_id',$school)->selectRaw("c.id,c.name,$expr as score")->groupBy('c.id','c.name')->orderBy('c.name')->get();
  $subjects=(clone $marks)->join('subjects as s','s.id','=','t.subject_id')->where('s.school_id',$school)->selectRaw("s.id,s.name,$expr as score")->groupBy('s.id','s.name')->orderBy('s.name')->get();
  $top=(clone $marks)->join('students as s','s.id','=','e.student_id')->where('s.school_id',$school)->selectRaw("s.id,s.student_name,$expr as score")->groupBy('s.id','s.student_name')->orderByDesc('score')->limit(5)->get();
  $events=DB::table('school_calendar_events')->where('school_id',$school)->where('academic_year_id',$id)->where('status',1)->where('start_at','>=',now())->orderBy('start_at')->limit(5)->get();
  return view('academic-management.dashboard',compact('years','year','terms','term','stats','avg','scores','classes','subjects','top','events','assessments'));
 }
 public function workspace(Request $r,string $page){$groups=config('academic_management');abort_unless(isset($groups[$page]),404);return view('academic-management.workspace',['group'=>$groups[$page]]);}
}
