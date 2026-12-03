<?php
namespace App\Http\Controllers;
use App\Services\AcademicCoordinatorAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class TeacherAcademicPlanningController extends Controller {
 private function base(Request $r){
  $u=$r->user(); abort_unless($u->school_id && $u->status,403);
  return DB::table('teacher_assignments as a')->join('sections as s','s.id','=','a.section_id')->join('school_classes as c','c.id','=','a.school_class_id')->join('users as u','u.id','=','a.teacher_user_id')->join('academic_years as y','y.id','=','a.academic_year_id')->leftJoin('subjects as sub','sub.id','=','a.subject_id')->where('a.school_id',$u->school_id)->where('s.school_id',$u->school_id)->where('c.school_id',$u->school_id)->where('u.school_id',$u->school_id)->where('y.school_id',$u->school_id)->whereColumn('s.academic_year_id','a.academic_year_id')->whereColumn('s.school_class_id','a.school_class_id')->where('a.status',1)->where('s.status',1)->where('c.status',1)->where(function($q)use($u){$q->whereNull('a.subject_id')->orWhere('sub.school_id',$u->school_id);});
 }
 private function own(Request $r){return $this->base($r)->where('a.teacher_user_id',$r->user()->id);}
 private function page(Request $r, AcademicCoordinatorAccess $access,bool $monitor){
  $u=$r->user(); $r->validate(['academic_year_id'=>'nullable|integer','assignment_id'=>'nullable|integer','q'=>'nullable|string|max:100','edit_topic'=>'nullable|integer','edit_lesson'=>'nullable|integer']);
  $years=DB::table('academic_years')->where('school_id',$u->school_id)->orderByDesc('is_current')->orderByDesc('start_date')->get();
  if($monitor && !$u->hasRole('Super Admin'))$years=$years->filter(fn($y)=>in_array('performance',json_decode($access->appointment($u,$y->id)->permissions??'[]',true)??[],true));
  $year=$r->filled('academic_year_id')?$years->firstWhere('id',$r->integer('academic_year_id')):$years->first();abort_unless($year,403);
  $a=$monitor?$this->base($r)->whereIn('a.section_id',$access->sections($u,$year->id,'performance')):$this->own($r);
  $a->where('a.academic_year_id',$year->id);
  $assignments=(clone $a)->select('a.id','u.name as teacher','c.name as class_name','s.name as section','sub.name as subject')->orderBy('u.name')->orderBy('c.name')->get();
  if($r->filled('assignment_id')){abort_unless($assignments->contains('id',$r->integer('assignment_id')),403);$a->where('a.id',$r->integer('assignment_id'));}
  $t=(clone $a)->join('teacher_syllabus_topics as t','t.teacher_assignment_id','=','a.id');
  $l=(clone $t)->join('teacher_lesson_plans as l','l.teacher_syllabus_topic_id','=','t.id');
  $topicOptions=(clone $t)->select('t.id','t.title','c.name as class_name','s.name as section','sub.name as subject')->orderBy('t.title')->get();
  $editTopic=!$monitor && $r->filled('edit_topic')?(clone $t)->where('t.id',$r->integer('edit_topic'))->first(['t.*']):null;
  $editLesson=!$monitor && $r->filled('edit_lesson')?(clone $l)->where('l.id',$r->integer('edit_lesson'))->first(['l.*']):null;
  if($r->filled('q')){$t->where('t.title','like','%'.$r->q.'%');$l->where('l.title','like','%'.$r->q.'%');}
  $summary=['topics'=>(clone $t)->count(),'completed'=>(clone $t)->where('t.progress',100)->count(),'progress'=>round((clone $t)->avg('t.progress')??0,1),'lessons'=>(clone $l)->count(),'delivered'=>(clone $l)->where('l.status','completed')->count()];
  $topics=$t->select('t.*','u.name as teacher','c.name as class_name','s.name as section','sub.name as subject')->orderBy('t.target_date')->orderBy('t.id')->paginate(20,['*'],'topics_page')->withQueryString();
  $lessons=$l->select('l.*','t.title as topic','u.name as teacher','c.name as class_name','s.name as section','sub.name as subject')->orderByDesc('l.lesson_date')->orderByDesc('l.id')->paginate(20,['*'],'lessons_page')->withQueryString();
  return view('teacher.planning.index',compact('monitor','years','year','assignments','topicOptions','topics','lessons','summary','editTopic','editLesson'));
 }
 public function index(Request $r,AcademicCoordinatorAccess $access){return $this->page($r,$access,false);}
 public function monitor(Request $r,AcademicCoordinatorAccess $access){return $this->page($r,$access,true);}
 private function dateCheck($assignment,$date){abort_unless($date >= $assignment->start_date && $date <= $assignment->end_date,422,'Date must be within the academic year.');}
 public function topic(Request $r,?int $id=null){
  $v=$r->validate(['teacher_assignment_id'=>'required|integer','title'=>'required|string|max:200','objectives'=>'nullable|string|max:10000','target_date'=>'required|date_format:Y-m-d','progress'=>'required|integer|min:0|max:100','remarks'=>'nullable|string|max:10000']);
  DB::transaction(function()use($r,$id,$v){$a=$this->own($r)->where('a.id',$v['teacher_assignment_id'])->lockForUpdate()->first(['a.id','y.start_date','y.end_date']);abort_unless($a,403);$this->dateCheck($a,$v['target_date']);$old=$id?DB::table('teacher_syllabus_topics')->where('id',$id)->where('teacher_assignment_id',$a->id)->lockForUpdate()->first():null;if($id)abort_unless($old,404);$data=$v+['completed_on'=>$v['progress']==100?($old->completed_on??today()->toDateString()):null,'updated_at'=>now()];if($id)DB::table('teacher_syllabus_topics')->where('id',$id)->update($data);else DB::table('teacher_syllabus_topics')->insert($data+['created_at'=>now()]);});
  return back()->with('success','Syllabus topic saved.');
 }
 public function lesson(Request $r,?int $id=null){
  $v=$r->validate(['teacher_syllabus_topic_id'=>'required|integer','lesson_date'=>'required|date_format:Y-m-d','title'=>'required|string|max:200','objectives'=>'required|string|max:10000','activities'=>'required|string|max:10000','resources'=>'nullable|string|max:10000','assessment'=>'nullable|string|max:10000','status'=>'required|in:planned,completed,rescheduled','reflection'=>'nullable|string|max:10000']);
  DB::transaction(function()use($r,$id,$v){$a=$this->own($r)->join('teacher_syllabus_topics as t','t.teacher_assignment_id','=','a.id')->where('t.id',$v['teacher_syllabus_topic_id'])->lockForUpdate()->first(['t.id','y.start_date','y.end_date']);abort_unless($a,403);$this->dateCheck($a,$v['lesson_date']);if($v['status']==='completed')abort_unless($v['lesson_date']<=today()->toDateString(),422,'Future lesson cannot be completed.');$q=DB::table('teacher_lesson_plans')->where('teacher_syllabus_topic_id',$a->id);if($id)abort_unless((clone $q)->where('id',$id)->lockForUpdate()->first(),404);$data=$v+['updated_at'=>now()];if($id)$q->where('id',$id)->update($data);else DB::table('teacher_lesson_plans')->insert($data+['created_at'=>now()]);});return back()->with('success','Lesson plan saved.');
 }
}
