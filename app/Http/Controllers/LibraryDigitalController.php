<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\Rule;
class LibraryDigitalController extends Controller {
 private function school():int {abort_unless(auth()->user()->school_id,403);return (int)auth()->user()->school_id;}
 private function q(){return DB::table('lc_resources')->where('school_id',$this->school());}
 public function index(){ $rows=$this->q()->orderByDesc('id')->paginate(25);$classes=DB::table('school_classes')->where('school_id',$this->school())->orderBy('name')->get();return view('library-centre.digital',compact('rows','classes')); }
 public function store(Request $r){$v=$r->validate(['title'=>'required|string|max:255','description'=>'nullable|string|max:5000','audience'=>'required|in:all,students,teachers,class','school_class_id'=>['nullable','required_if:audience,class',Rule::exists('school_classes','id')->where('school_id',$this->school())],'file'=>'nullable|required_without:url|prohibits:url|file|mimes:pdf,epub|max:20480','url'=>'nullable|required_without:file|prohibits:file|url:https|max:2000']);$file=$r->file('file');unset($v['file']);if($v['audience']!=='class')$v['school_class_id']=null;$path=$file?->store('library-digital/'.$this->school(),'local');try{DB::table('lc_resources')->insert($v+['school_id'=>$this->school(),'path'=>$path,'original_name'=>$file?->getClientOriginalName(),'created_at'=>now(),'updated_at'=>now()]);}catch(\Throwable $e){if($path)Storage::disk('local')->delete($path);throw $e;}return back()->with('success','Resource saved');}
 public function toggle($id){$row=$this->q()->where('id',$id)->first();abort_unless($row,404);$this->q()->where('id',$id)->update(['published'=>!$row->published,'updated_at'=>now()]);return back();}
 public function download($id){$row=$this->q()->where('id',$id)->first();abort_unless($row && $row->path && Storage::disk('local')->exists($row->path),404);return Storage::disk('local')->download($row->path,$row->original_name,['X-Content-Type-Options'=>'nosniff']);}
}
