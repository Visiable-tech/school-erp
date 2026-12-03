<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Services\AcademicCoordinatorAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class AcademicCoordinatorController extends Controller {
 private function school(Request $r): int { abort_unless($r->user()->school_id && $r->user()->status,403); return $r->user()->school_id; }
 private function years($school){return DB::table('academic_years')->where('school_id',$school)->orderByDesc('is_current')->orderByDesc('start_date')->get();}
 public function index(Request $r){
  $school=$this->school($r); $years=$this->years($school); $year=$r->integer('academic_year_id',$years->first()?->id??0); abort_unless($years->contains('id',$year),422);
  $teachers=User::role('Teacher')->where('school_id',$school)->where('status',1)->orderBy('name')->get(['id','name']);
  $wings=DB::table('wings')->where('school_id',$school)->where('status',1)->orderBy('sort_order')->get();
  $classes=DB::table('school_classes')->where('school_id',$school)->where('status',1)->orderBy('sort_order')->get();
  $sections=DB::table('sections as s')->join('school_classes as c','c.id','=','s.school_class_id')->where('s.school_id',$school)->where('c.school_id',$school)->where('s.academic_year_id',$year)->where('s.status',1)->where('c.status',1)->select('s.*','c.name as class_name')->orderBy('c.sort_order')->orderBy('s.sort_order')->get();
  $appointments=DB::table('academic_coordinators as a')->join('users as u','u.id','=','a.teacher_user_id')->where('a.school_id',$school)->where('u.school_id',$school)->where('a.academic_year_id',$year)->select('a.*','u.name')->orderBy('u.name')->paginate(25)->withQueryString();
  $scopes=DB::table('academic_coordinator_scopes')->whereIn('academic_coordinator_id',$appointments->pluck('id'))->get()->groupBy('academic_coordinator_id');
  $edit=$r->filled('edit')?DB::table('academic_coordinators')->where('school_id',$school)->where('academic_year_id',$year)->where('id',$r->integer('edit'))->first():null;
  abort_if($r->filled('edit')&&!$edit,404);
  $selected=$edit?DB::table('academic_coordinator_scopes')->where('academic_coordinator_id',$edit->id)->get()->map(fn($s)=>$s->scope_type.':'.$s->scope_id)->all():[];
  return view('teacher.coordinators.index',compact('years','year','teachers','wings','classes','sections','appointments','scopes','edit','selected'));
 }
 public function store(Request $r){
  $school=$this->school($r); $v=$r->validate(['academic_year_id'=>['required','integer',Rule::exists('academic_years','id')->where('school_id',$school)],'teacher_user_id'=>'required|integer','designation'=>'required|string|max:100','scopes'=>'required|array|min:1|max:500','scopes.*'=>'required|string|distinct|regex:/^(wing|class|section):[1-9][0-9]*$/','permissions'=>'nullable|array','permissions.*'=>['distinct',Rule::in(AcademicCoordinatorAccess::PERMISSIONS)]]);
  $teacher=User::role('Teacher')->where('school_id',$school)->where('status',1)->findOrFail($v['teacher_user_id']);
  $rows=[]; foreach($v['scopes'] as $scope){[$type,$id]=explode(':',$scope); $table=['wing'=>'wings','class'=>'school_classes','section'=>'sections'][$type]; $q=DB::table($table)->where('school_id',$school)->where('id',$id)->where('status',1); if($type==='section')$q->where('academic_year_id',$v['academic_year_id']); abort_unless($q->exists(),422,'Invalid monitoring scope'); $rows[]=['scope_type'=>$type,'scope_id'=>$id];}
  DB::transaction(function()use($school,$v,$teacher,$rows,$r){
   // Serialize appointments for the same teacher.
   DB::table('users')->where('id',$teacher->id)->lockForUpdate()->first();
   $key=['school_id'=>$school,'academic_year_id'=>$v['academic_year_id'],'teacher_user_id'=>$teacher->id];
   $a=DB::table('academic_coordinators')->where($key)->first();
   $data=['designation'=>$v['designation'],'permissions'=>json_encode($v['permissions']??[]),'updated_at'=>now()];
   if($a){$id=$a->id; DB::table('academic_coordinators')->where('id',$id)->update($data);}else{$id=DB::table('academic_coordinators')->insertGetId($key+$data+['active'=>1,'created_by'=>$r->user()->id,'created_at'=>now()]);}
   DB::table('academic_coordinator_scopes')->where('academic_coordinator_id',$id)->delete(); foreach($rows as $row)DB::table('academic_coordinator_scopes')->insert($row+['academic_coordinator_id'=>$id]);
  });
  return redirect()->route('teacher.coordinators.index',['academic_year_id'=>$v['academic_year_id']])->with('success','Coordinator assignment saved.');
 }
 public function status(Request $r,int $id){$school=$this->school($r); $v=$r->validate(['active'=>'required|boolean']); $a=DB::table('academic_coordinators')->where('school_id',$school)->where('id',$id)->first(); abort_unless($a,404); DB::table('academic_coordinators')->where('school_id',$school)->where('id',$id)->update(['active'=>$v['active'],'updated_at'=>now()]); return back()->with('success','Coordinator status updated.');}
 public function scope(Request $r,AcademicCoordinatorAccess $access){$school=$this->school($r); $years=$this->years($school); $year=$r->integer('academic_year_id',$years->first()?->id??0); $ids=$access->sections($r->user(),$year); $sections=DB::table('sections as s')->join('school_classes as c','c.id','=','s.school_class_id')->whereIn('s.id',$ids)->select('s.name','c.name as class_name')->orderBy('c.sort_order')->orderBy('s.sort_order')->get(); $a=$access->appointment($r->user(),$year); return view('teacher.coordinators.scope',compact('sections','year','years','a'));}
}
