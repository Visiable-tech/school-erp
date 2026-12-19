<?php

namespace App\Http\Controllers;

use App\Support\FrontOfficeWorkflows as Workflows;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FrontOfficeWorkflowController extends Controller
{
    private function school(string $permission): int
    {
        $u=auth()->user();
        abort_unless($u && $u->status && $u->school_id && $u->can('front-office.view')
            && $u->can('front-office.'.$permission),403);
        return (int)$u->school_id;
    }

    public function index(Request $r,string $kind)
    {
        $school=$this->school('view');
        $def=Workflows::definition($kind);
        $v=$r->validate([
            'from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d',
            'status'=>['nullable',Rule::in(array_keys($def['statuses']))],
            'search'=>'nullable|string|max:150',
        ]);
        $from=$v['from']??null; $to=$v['to']??null;
        if($from && $to && $from>$to)throw ValidationException::withMessages(['to'=>'End date must be on or after start date.']);
        $q=Workflows::query($school,$kind);
        if($from)$q->whereDate('record_date','>=',$from);
        if($to)$q->whereDate('record_date','<=',$to);
        if(!empty($v['status']))$q->where('status',$v['status']);
        if(isset($v['search']) && $v['search']!==''){
            $value=trim($v['search']);
            $q->where(function($match)use($value,$def){
                foreach(['contact_name','mobile','student_name','subject','assigned_to','external_reference','carrier','destination','storage_location','completion_by','authorized_by','request_type','communication_channel'] as $field)
                    $match->orWhere($field,'like','%'.$value.'%');
                if(preg_match('/^'.preg_quote($def['prefix'],'/').'\/([0-9]+)$/i',$value,$m))
                    $match->orWhere('id',(int)$m[1]);
            });
        }
        $rows=$q->orderByDesc('record_date')->orderByDesc('record_time')->orderByDesc('id')->paginate(30)->withQueryString();
        return view('front-office.workflows.index',compact('kind','def','v','from','to','rows'));
    }

    private function linkOptions(string $kind,?object $item=null): array
    {
        $u=auth()->user();
        $options=[];
        if($kind==='vendor-enquiries' && Workflows::vendorAccess($u)){
            $options['vendors']=Workflows::vendorQuery($u)->orderBy('name')->get(['id','name','active']);
        }
        if($kind==='communications' && Workflows::noticeAccess($u)){
            $q=Workflows::noticeQuery($u);
            // Keep an older linked notice selectable when it remains in this user's notice scope.
            $options['notices']=(clone $q)->orderByDesc('id')->limit(200)->get(['id','title','status']);
            if($item && $item->linked_notice_id && !$options['notices']->contains('id',$item->linked_notice_id)){
                $selected=(clone $q)->where('id',$item->linked_notice_id)->first(['id','title','status']);
                if($selected)$options['notices']->prepend($selected);
                else unset($options['notices']); // Do not disclose or silently unlink a notice owned by another user.
            }
        }
        return $options;
    }

    public function create(string $kind)
    {
        $this->school('create');
        $def=Workflows::definition($kind);$item=null;
        $linkOptions=$this->linkOptions($kind,$item);
        return view('front-office.workflows.form',compact('kind','def','item','linkOptions'));
    }

    public function show(string $kind,int $id)
    {
        $school=$this->school('view');
        $def=Workflows::definition($kind);
        $item=Workflows::query($school,$kind)->where('id',$id)->first();
        abort_unless($item,404);
        $history=DB::table('front_office_work_status_history as h')
            ->leftJoin('users as u',function($j){$j->on('u.id','=','h.changed_by')->on('u.school_id','=','h.school_id');})
            ->where('h.school_id',$school)->where('h.work_item_id',$id)
            ->orderByDesc('h.id')->get(['h.*','u.name as actor_name']);
        $linkedVendor=null;$linkedNotice=null;
        if($kind==='vendor-enquiries' && $item->linked_vendor_id && Workflows::vendorAccess(auth()->user()))
            $linkedVendor=Workflows::vendorQuery(auth()->user())->where('id',$item->linked_vendor_id)->first(['id','name']);
        if($kind==='communications' && $item->linked_notice_id && Workflows::noticeAccess(auth()->user()))
            $linkedNotice=Workflows::noticeQuery(auth()->user())->where('id',$item->linked_notice_id)->first(['id','title']);
        return view('front-office.workflows.show',compact('kind','def','item','history','linkedVendor','linkedNotice'));
    }

    public function printPass(string $kind,int $id)
    {
        $school=$this->school('view');
        abort_unless($kind==='gate-pass',404);
        $def=Workflows::definition($kind);
        $item=Workflows::query($school,$kind)->where('id',$id)->first();
        abort_unless($item,404);
        $schoolName=DB::table('schools')->where('id',$school)->value('school_name');
        return view('front-office.workflows.gate-pass-print',compact('kind','def','item','schoolName'));
    }

    public function edit(string $kind,int $id)
    {
        $school=$this->school('edit');
        $def=Workflows::definition($kind);
        $item=Workflows::query($school,$kind)->where('id',$id)->first();
        abort_unless($item,404);
        $linkOptions=$this->linkOptions($kind,$item);
        return view('front-office.workflows.form',compact('kind','def','item','linkOptions'));
    }

    private function data(Request $r,string $kind,bool $editing): array
    {
        $def=Workflows::definition($kind);
        $today=now('Asia/Kolkata')->toDateString();
        $rules=[
            'record_date'=>['required','date_format:Y-m-d'],
            'contact_name'=>'required|string|max:150','mobile'=>'nullable|string|max:30',
            'student_name'=>'nullable|string|max:150','assigned_to'=>'nullable|string|max:150',
            'subject'=>'required|string|max:200','details'=>'nullable|string|max:4000',
            'status'=>['required',Rule::in(array_keys($def['statuses']))],
            'resolution'=>'nullable|string|max:4000',
        ];
        if($def['time_label'])$rules['record_time']='required|date_format:H:i';
        if(!in_array($kind,['appointments','gate-pass','recruitment'],true))$rules['record_date'][]='before_or_equal:'.$today;
        if($kind==='appointments')$rules['assigned_to']='required|string|max:150';
        if($kind==='complaints'){
            $rules['details']='required|string|max:4000';
            $rules['priority']=['required',Rule::in(array_keys(Workflows::PRIORITIES))];
            $rules['resolution']='nullable|required_if:status,resolved,closed|string|max:4000';
        }
        if($kind==='calls'){
            $rules['direction']=['required',Rule::in(array_keys(Workflows::DIRECTIONS))];
            $rules['callback_date']='nullable|required_if:status,callback_pending|date_format:Y-m-d|after_or_equal:record_date';
            $rules['resolution']='nullable|required_if:status,callback_done|string|max:4000';
        }
        // Phase 2 fields are allowlisted by kind; other workflow data cannot be injected.
        foreach($def['extra']??[] as $key=>$spec){
            $fieldRules=[!empty($spec['required'])?'required':'nullable'];
            switch($spec['type']){
                case 'select': $fieldRules[]=Rule::in(array_keys($spec['options']));break;
                case 'number': $fieldRules[]='numeric';$fieldRules[]='decimal:0,3';$fieldRules[]='min:0.001';$fieldRules[]='max:999999999.999';break;
                case 'date': $fieldRules[]='date_format:Y-m-d';break;
                case 'datetime-local': $fieldRules[]='date_format:Y-m-d\TH:i';break;
                default: $fieldRules[]='string';$fieldRules[]='max:'.$spec['max'];
            }
            $rules[$key]=$fieldRules;
        }
        if($kind==='materials'){
            $rules['assigned_to']='required|string|max:150';
            $rules['completion_by'][]='required_if:status,handed_over,returned';
            $rules['completion_date'][]='required_if:status,handed_over,returned';
            $rules['resolution']='nullable|required_if:status,returned,cancelled|string|max:4000';
        }
        if($kind==='courier'){
            $rules['completion_by'][]='required_if:status,delivered,returned';
            $rules['completion_date'][]='required_if:status,delivered,returned';
            $rules['resolution']='nullable|required_if:status,returned,cancelled|string|max:4000';
        }
        if($kind==='lost-found'){
            $rules['details']='required|string|max:4000';
            $rules['storage_location'][]='required_if:status,located';
            $rules['completion_by'][]='required_if:status,returned';
            $rules['completion_date'][]='required_if:status,returned,closed';
            $rules['resolution']='nullable|required_if:status,returned,closed|string|max:4000';
        }
        if(in_array($kind,['materials','courier','lost-found'],true)){
            $rules['completion_date'][]='after_or_equal:record_date';
            $rules['completion_date'][]='before_or_equal:'.$today;
        }
        if($kind==='gate-pass'){
            $rules['authorized_by'][]='required_if:status,approved,exited,returned,closed';
            $rules['exit_at'][]='required_if:status,exited,returned,closed';
            $rules['return_at'][]='required_if:status,returned';
            $rules['return_at'][]='after_or_equal:exit_at';
            $rules['resolution']='nullable|required_if:status,cancelled,closed|string|max:4000';
        }
        if($kind==='helpdesk'){
            $rules['details']='required|string|max:4000';
            $rules['assigned_to']='nullable|required_if:status,assigned,in_progress,resolved|string|max:150';
            $rules['completion_date'][]='required_if:status,resolved,closed';
            $rules['resolution']='nullable|required_if:status,resolved,closed|string|max:4000';
        }
        if($kind==='recruitment'){
            $rules['assigned_to']='required|string|max:150';
            $rules['completion_date'][]='required_if:status,interviewed,shortlisted,selected,rejected';
            $rules['resolution']='nullable|required_if:status,shortlisted,selected,rejected,cancelled|string|max:4000';
        }
        if($kind==='vendor-enquiries'){
            $rules['due_date'][]='required_if:status,follow_up';
            $rules['completion_date'][]='required_if:status,closed,cancelled';
            $rules['resolution']='nullable|required_if:status,referred,closed,cancelled|string|max:4000';
            if($r->has('linked_vendor_id')){
                abort_unless(Workflows::vendorAccess($r->user()),403);
                $rules['linked_vendor_id']='nullable|integer|min:1';
            }
        }
        if($kind==='communications'){
            $rules['details']='required|string|max:4000';
            $rules['completion_date'][]='required_if:status,completed,closed';
            $rules['resolution']='nullable|required_if:status,completed,closed|string|max:4000';
            if($r->has('linked_notice_id')){
                abort_unless(Workflows::noticeAccess($r->user()),403);
                $rules['linked_notice_id']='nullable|integer|min:1';
            }
        }
        if(in_array($kind,['helpdesk','recruitment','vendor-enquiries','communications'],true)){
            $rules['completion_date'][]='after_or_equal:record_date';
            $rules['completion_date'][]='before_or_equal:'.$today;
            if(isset($rules['due_date']))$rules['due_date'][]='after_or_equal:record_date';
        }
        if($editing)$rules['version']='required|integer|min:1';
        $v=$r->validate($rules);
        if(!empty($v['linked_vendor_id']) && !Workflows::vendorQuery($r->user())->where('id',$v['linked_vendor_id'])->exists())
            throw ValidationException::withMessages(['linked_vendor_id'=>'Select a vendor from this school.']);
        if(!empty($v['linked_notice_id']) && !Workflows::noticeQuery($r->user())->where('id',$v['linked_notice_id'])->exists())
            throw ValidationException::withMessages(['linked_notice_id'=>'Select a notice available to your account.']);
        // Explicitly clear missing nullable values; never accept school/user/kind from forms.
        foreach(['mobile','student_name','assigned_to','details','resolution','record_time','priority','direction','callback_date'] as $key)
            $v[$key]=$v[$key]??null;
        foreach($def['extra']??[] as $key=>$spec){
            $v[$key]=$v[$key]??null;
            if($v[$key]!==null && $spec['type']==='datetime-local'){
                $v[$key]=str_replace('T',' ',$v[$key]).':00';
            }
        }
        if(($def['show_student']??true)===false)$v['student_name']=null;
        if($kind==='lost-found' && $v['direction']==='found' && in_array($v['status'],['open','located'],true) && empty($v['storage_location']))
            throw ValidationException::withMessages(['storage_location'=>'Record where the found item is kept.']);
        if($kind==='gate-pass'){
            $now=now('Asia/Kolkata')->format('Y-m-d H:i:s');
            if($v['expected_return_at'] && $v['expected_return_at']<$v['record_date'].' '.$v['record_time'].':00')
                throw ValidationException::withMessages(['expected_return_at'=>'Expected return cannot precede the planned exit.']);
            if($v['exit_at'] && (substr($v['exit_at'],0,10)<$v['record_date'] || $v['exit_at']>$now))
                throw ValidationException::withMessages(['exit_at'=>'Actual exit must be on/after the pass date and not in the future.']);
            if($v['return_at'] && (!$v['exit_at'] || $v['return_at']<$v['exit_at'] || $v['return_at']>$now))
                throw ValidationException::withMessages(['return_at'=>'Enter an actual return after the exit and not in the future.']);
            if($v['exit_at'] && !in_array($v['status'],['exited','returned','closed'],true))
                throw ValidationException::withMessages(['status'=>'A pass with an actual exit must be recorded as exited, returned or closed.']);
            if($v['return_at'] && $v['status']!=='returned')
                throw ValidationException::withMessages(['status'=>'A pass with an actual return must be marked returned.']);
        }
        return $v;
    }

    private function statusHistory(int $school,int $id,?string $from,string $to): void
    {
        DB::table('front_office_work_status_history')->insert([
            'school_id'=>$school,'work_item_id'=>$id,'from_status'=>$from,'to_status'=>$to,
            'changed_by'=>auth()->id(),'changed_at'=>now(),
        ]);
    }

    public function store(Request $r,string $kind)
    {
        $school=$this->school('create');
        $v=$this->data($r,$kind,false);
        $id=DB::transaction(function()use($school,$kind,$v){
            $id=DB::table('front_office_work_items')->insertGetId($v+[
                'school_id'=>$school,'kind'=>$kind,'created_by'=>auth()->id(),'updated_by'=>auth()->id(),
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            $this->statusHistory($school,$id,null,$v['status']);
            return $id;
        });
        return redirect()->route('front-office.workflows.show',[$kind,$id])->with('success','Record saved.');
    }

    public function update(Request $r,string $kind,int $id)
    {
        $school=$this->school('edit');
        $v=$this->data($r,$kind,true);
        DB::transaction(function()use($school,$kind,$id,$v){
            $q=Workflows::query($school,$kind)->where('id',$id);
            $item=(clone $q)->lockForUpdate()->first();
            abort_unless($item,404);
            if((int)$v['version']!==(int)$item->version)
                throw ValidationException::withMessages(['version'=>'This record was updated by another user. Reload before saving again.']);
            if($kind==='communications' && array_key_exists('linked_notice_id',$v) && $item->linked_notice_id
                && !Workflows::noticeQuery(auth()->user())->where('id',$item->linked_notice_id)->exists())
                abort(403,'You cannot change a linked notice outside your notice access.');
            if($kind==='gate-pass'){
                if(($item->exit_at && !$v['exit_at']) || ($item->return_at && !$v['return_at']))
                    throw ValidationException::withMessages(['exit_at'=>'Recorded exit or return times cannot be removed. Correct the actual time instead.']);
            }
            $v['version']=(int)$item->version+1;
            (clone $q)->update($v+['updated_by'=>auth()->id(),'updated_at'=>now()]);
            if($item->status!==$v['status'])$this->statusHistory($school,$id,$item->status,$v['status']);
        });
        return redirect()->route('front-office.workflows.show',[$kind,$id])->with('success','Record updated.');
    }
}
