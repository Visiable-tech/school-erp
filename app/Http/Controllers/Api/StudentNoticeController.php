<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\StudentAppAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\PersonalAccessToken;
class StudentNoticeController extends Controller
{
    private function inbox(Request $r)
    {
        $a = $r->user();
        abort_unless($a instanceof StudentAppAccount && $a->is_active && $a->student && $a->student->status && (int)$a->student->school_id === (int)$a->school_id && $r->bearerToken() && $a->currentAccessToken() instanceof PersonalAccessToken && $a->tokenCan('student:mobile'), 403);
        return DB::table('student_notice_recipients as r')->join('student_notices as n','n.id','=','r.notice_id')->where('r.student_id',$a->student_id)->where('n.school_id',$a->school_id)->where('n.status','published')->where('n.publish_at','<=',now())->where(fn($q)=>$q->whereNull('n.expires_at')->orWhere('n.expires_at','>',now()));
    }
    private function fields(): array { return ['n.id','n.title','n.body','n.priority','n.recipient_type','n.publish_at','n.expires_at','r.read_at']; }
    private function ok($data) { return response()->json(['success'=>true,'data'=>$data]); }
    public function index(Request $r) { $r->validate(['page'=>'nullable|integer|min:1']); return $this->ok($this->inbox($r)->orderByDesc('n.publish_at')->orderByDesc('n.id')->paginate(20,$this->fields())); }
    public function unreadCount(Request $r) { return $this->ok(['unread_count'=>$this->inbox($r)->whereNull('r.read_at')->count()]); }
    public function show(Request $r,$id) { $n=$this->inbox($r)->where('n.id',$id)->first($this->fields()); abort_unless($n,404); $files=DB::table('student_notice_attachments')->where('notice_id',$id)->get()->map(fn($f)=>['id'=>$f->id,'name'=>$f->original_name,'mime'=>$f->mime,'size'=>$f->size,'download_url'=>route('api.student.notices.download',['id'=>$id,'file'=>$f->id])]); return $this->ok(['notice'=>$n,'attachments'=>$files]); }
    public function read(Request $r,$id) { $row=$this->inbox($r)->where('n.id',$id)->first(['r.id']); abort_unless($row,404); DB::table('student_notice_recipients')->where('id',$row->id)->whereNull('read_at')->update(['read_at'=>now()]); return $this->ok(['id'=>(int)$id,'read'=>true]); }
    public function readAll(Request $r) { $count=0; $this->inbox($r)->whereNull('r.read_at')->select('r.id as recipient_id')->chunkById(500,function($rows)use(&$count){$count+=DB::table('student_notice_recipients')->whereIn('id',$rows->pluck('recipient_id'))->whereNull('read_at')->update(['read_at'=>now()]);},'r.id','recipient_id'); return $this->ok(['updated'=>$count]); }
    public function download(Request $r,$id,$file) { abort_unless($this->inbox($r)->where('n.id',$id)->exists(),404); $f=DB::table('student_notice_attachments')->where('notice_id',$id)->where('id',$file)->first(); abort_unless($f && Storage::disk('local')->exists($f->path),404); return Storage::disk('local')->download($f->path,$f->original_name,['X-Content-Type-Options'=>'nosniff']); }
}
