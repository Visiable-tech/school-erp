<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class FrontOfficeWorkflows
{
    public const KINDS = [
        'appointments' => [
            'title'=>'Appointments & Meetings','single'=>'Appointment','icon'=>'calendar-check',
            'prefix'=>'APT','date_label'=>'Appointment date','time_label'=>'Appointment time',
            'contact_label'=>'Visitor / parent name','assigned_label'=>'Person to meet',
            'subject_label'=>'Purpose / meeting agenda','details_label'=>'Meeting notes','resolution_label'=>'Outcome / remarks',
            'statuses'=>['scheduled'=>'Scheduled','completed'=>'Completed','cancelled'=>'Cancelled','no_show'=>'No show'],
            'open'=>['scheduled'],'default'=>'scheduled','open_label'=>'Scheduled',
        ],
        'complaints' => [
            'title'=>'Parent Support & Complaints','single'=>'Parent Request','icon'=>'chat-dots',
            'prefix'=>'CMP','date_label'=>'Received date','time_label'=>null,
            'contact_label'=>'Parent / guardian name','assigned_label'=>'Assigned staff / department',
            'subject_label'=>'Issue / request','details_label'=>'Complaint details','resolution_label'=>'Resolution',
            'statuses'=>['open'=>'Open','in_progress'=>'In progress','resolved'=>'Resolved','closed'=>'Closed'],
            'open'=>['open','in_progress'],'default'=>'open','open_label'=>'Open / in progress',
        ],
        'calls' => [
            'title'=>'Telephone & Call Log','single'=>'Call','icon'=>'telephone',
            'prefix'=>'CALL','date_label'=>'Call date','time_label'=>'Call time',
            'contact_label'=>'Caller / contact name','assigned_label'=>'Handled by / callback owner',
            'subject_label'=>'Call subject','details_label'=>'Call notes','resolution_label'=>'Callback outcome / remarks',
            'statuses'=>['completed'=>'Completed','callback_pending'=>'Callback pending','callback_done'=>'Callback completed','no_answer'=>'No answer'],
            'open'=>['callback_pending'],'default'=>'completed','open_label'=>'Callbacks pending',
        ],
        'materials' => [
            'title'=>'Incoming Material & Receipt','single'=>'Material Receipt','icon'=>'box-seam',
            'prefix'=>'MAT','date_label'=>'Received date','time_label'=>'Received time',
            'contact_label'=>'Supplier / sender','assigned_label'=>'Receiving department / staff',
            'subject_label'=>'Material / item name','details_label'=>'Description / condition','resolution_label'=>'Handover / discrepancy remarks',
            'statuses'=>['received'=>'Received','handover_pending'=>'Handover pending','handed_over'=>'Handed over','returned'=>'Returned to sender','cancelled'=>'Cancelled'],
            'open'=>['received','handover_pending'],'default'=>'received','open_label'=>'Awaiting handover',
            'show_student'=>false,
            'extra'=>[
                'external_reference'=>['label'=>'Challan / invoice no.','type'=>'text','max'=>150],
                'quantity'=>['label'=>'Quantity','type'=>'number','required'=>true],
                'unit'=>['label'=>'Unit (pcs, boxes, kg, etc.)','type'=>'text','max'=>30,'required'=>true],
                'storage_location'=>['label'=>'Temporary storage location','type'=>'text','max'=>150],
                'completion_by'=>['label'=>'Handed over / returned to','type'=>'text','max'=>150],
                'completion_date'=>['label'=>'Handover / return date','type'=>'date'],
            ],
        ],
        'courier' => [
            'title'=>'Courier & Document Dispatch','single'=>'Courier Entry','icon'=>'envelope-paper',
            'prefix'=>'CRR','date_label'=>'Receipt / dispatch date','time_label'=>'Receipt / dispatch time',
            'contact_label'=>'Sender / dispatch contact','assigned_label'=>'Handled by / department',
            'subject_label'=>'Document / parcel description','details_label'=>'Contents / address notes','resolution_label'=>'Delivery / return remarks',
            'statuses'=>['recorded'=>'Recorded','in_transit'=>'In transit','delivered'=>'Delivered / handed over','returned'=>'Returned','cancelled'=>'Cancelled'],
            'open'=>['recorded','in_transit'],'default'=>'recorded','open_label'=>'Awaiting delivery',
            'show_student'=>false,
            'extra'=>[
                'direction'=>['label'=>'Courier direction','type'=>'select','options'=>self::DIRECTIONS,'default'=>'incoming','required'=>true],
                'carrier'=>['label'=>'Courier service / transport','type'=>'text','max'=>150],
                'external_reference'=>['label'=>'AWB / tracking / dispatch no.','type'=>'text','max'=>150],
                'destination'=>['label'=>'Recipient / destination','type'=>'text','max'=>255,'required'=>true],
                'completion_by'=>['label'=>'Delivered / returned to','type'=>'text','max'=>150],
                'completion_date'=>['label'=>'Delivery / return date','type'=>'date'],
            ],
        ],
        'gate-pass' => [
            'title'=>'Gate Pass & Entry / Exit','single'=>'Gate Pass','icon'=>'door-open',
            'prefix'=>'GP','date_label'=>'Pass date','time_label'=>'Planned exit time',
            'contact_label'=>'Person leaving / entering','assigned_label'=>'Accompanying parent / staff',
            'subject_label'=>'Reason for leaving campus','details_label'=>'Travel / contact details','resolution_label'=>'Cancellation / other remarks',
            'statuses'=>['requested'=>'Requested','approved'=>'Authorization recorded','exited'=>'Exited','returned'=>'Returned','closed'=>'Closed (no return)','cancelled'=>'Cancelled'],
            'open'=>['requested','approved','exited'],'default'=>'requested','open_label'=>'Open passes',
            'extra'=>[
                'person_type'=>['label'=>'Person type','type'=>'select','options'=>['student'=>'Student','staff'=>'Staff','visitor'=>'Visitor'],'default'=>'student','required'=>true],
                'authorized_by'=>['label'=>'Authorized by (school official)','type'=>'text','max'=>150],
                'destination'=>['label'=>'Destination','type'=>'text','max'=>255],
                'expected_return_at'=>['label'=>'Expected return (if applicable)','type'=>'datetime-local'],
                'exit_at'=>['label'=>'Actual exit date / time','type'=>'datetime-local'],
                'return_at'=>['label'=>'Actual return date / time','type'=>'datetime-local'],
            ],
        ],
        'lost-found' => [
            'title'=>'Lost & Found','single'=>'Lost / Found Entry','icon'=>'search',
            'prefix'=>'LF','date_label'=>'Reported / found date','time_label'=>null,
            'contact_label'=>'Reporter / finder name','assigned_label'=>'Responsible staff / department',
            'subject_label'=>'Item name','details_label'=>'Identifying details / location','resolution_label'=>'Claim verification / closure remarks',
            'statuses'=>['open'=>'Open','located'=>'Located / in custody','returned'=>'Returned to owner','closed'=>'Closed'],
            'open'=>['open','located'],'default'=>'open','open_label'=>'Unresolved items',
            'extra'=>[
                'direction'=>['label'=>'Report type','type'=>'select','options'=>['lost'=>'Lost','found'=>'Found'],'default'=>'lost','required'=>true],
                'storage_location'=>['label'=>'Storage / custody location','type'=>'text','max'=>150],
                'completion_by'=>['label'=>'Claimant / owner name','type'=>'text','max'=>150],
                'completion_date'=>['label'=>'Return / closure date','type'=>'date'],
            ],
        ],
        'helpdesk' => [
            'title'=>'Helpdesk & Service Requests','single'=>'Service Request','icon'=>'headset',
            'prefix'=>'HD','date_label'=>'Request date','time_label'=>null,
            'contact_label'=>'Requester name','assigned_label'=>'Assigned staff / department',
            'subject_label'=>'Request subject','details_label'=>'Issue / service details','resolution_label'=>'Resolution / closure notes',
            'statuses'=>['open'=>'Open','assigned'=>'Assigned','in_progress'=>'In progress','resolved'=>'Resolved','closed'=>'Closed'],
            'open'=>['open','assigned','in_progress'],'default'=>'open','open_label'=>'Open requests',
            'extra'=>[
                'request_type'=>['label'=>'Service category','type'=>'select','options'=>['it'=>'IT / technical','maintenance'=>'Maintenance','housekeeping'=>'Housekeeping','transport'=>'Transport','administration'=>'Administration','other'=>'Other'],'required'=>true],
                'priority'=>['label'=>'Priority','type'=>'select','options'=>self::PRIORITIES,'default'=>'normal','required'=>true],
                'due_date'=>['label'=>'Target resolution date','type'=>'date'],
                'completion_date'=>['label'=>'Resolved / closed date','type'=>'date'],
            ],
        ],
        'recruitment' => [
            'title'=>'Interview & Recruitment','single'=>'Interview','icon'=>'briefcase',
            'prefix'=>'INT','date_label'=>'Interview date','time_label'=>'Interview time',
            'contact_label'=>'Candidate name','assigned_label'=>'Interviewer / panel',
            'subject_label'=>'Position applied for','details_label'=>'Candidate / interview notes','resolution_label'=>'Interview outcome / decision notes',
            'statuses'=>['scheduled'=>'Scheduled','interviewed'=>'Interviewed','shortlisted'=>'Shortlisted','selected'=>'Selected for HR review','rejected'=>'Not selected','cancelled'=>'Cancelled','no_show'=>'No show'],
            'open'=>['scheduled','interviewed','shortlisted'],'default'=>'scheduled','open_label'=>'Interviews in progress',
            'show_student'=>false,
            'extra'=>[
                'external_reference'=>['label'=>'Application / CV reference','type'=>'text','max'=>150],
                'communication_channel'=>['label'=>'Interview mode','type'=>'select','options'=>['in_person'=>'In person','online'=>'Online','phone'=>'Phone'],'default'=>'in_person','required'=>true],
                'destination'=>['label'=>'Venue / meeting details','type'=>'text','max'=>255],
                'completion_date'=>['label'=>'Interview / decision date','type'=>'date'],
            ],
        ],
        'vendor-enquiries' => [
            'title'=>'Vendor & Supplier Coordination','single'=>'Vendor Enquiry','icon'=>'building',
            'prefix'=>'VEN','date_label'=>'Contact date','time_label'=>null,
            'contact_label'=>'Vendor / supplier name','assigned_label'=>'Responsible staff / department',
            'subject_label'=>'Requirement / purpose','details_label'=>'Enquiry / discussion details','resolution_label'=>'Follow-up / closure notes',
            'statuses'=>['new'=>'New','follow_up'=>'Follow-up','referred'=>'Referred to Accounts / Purchase','closed'=>'Closed','cancelled'=>'Cancelled'],
            'open'=>['new','follow_up','referred'],'default'=>'new','open_label'=>'Open vendor enquiries',
            'show_student'=>false,
            'extra'=>[
                'external_reference'=>['label'=>'Quotation / enquiry reference','type'=>'text','max'=>150],
                'due_date'=>['label'=>'Follow-up date','type'=>'date'],
                'completion_date'=>['label'=>'Closed date','type'=>'date'],
            ],
        ],
        'communications' => [
            'title'=>'Notice & Communication Log','single'=>'Communication','icon'=>'megaphone',
            'prefix'=>'COM','date_label'=>'Logged date','time_label'=>null,
            'contact_label'=>'Sender / contact name','assigned_label'=>'Handled by / department',
            'subject_label'=>'Notice / communication subject','details_label'=>'Summary / message notes','resolution_label'=>'Action / dispatch outcome',
            'statuses'=>['logged'=>'Logged','action_required'=>'Action required','completed'=>'Completed / sent externally','closed'=>'Closed'],
            'open'=>['logged','action_required'],'default'=>'logged','open_label'=>'Open communications',
            'extra'=>[
                'direction'=>['label'=>'Communication direction','type'=>'select','options'=>self::DIRECTIONS,'default'=>'outgoing','required'=>true],
                'communication_channel'=>['label'=>'Channel','type'=>'select','options'=>['notice'=>'School notice','circular'=>'Circular','email'=>'Email','phone'=>'Telephone','sms'=>'SMS','whatsapp'=>'WhatsApp','other'=>'Other'],'default'=>'notice','required'=>true],
                'destination'=>['label'=>'Audience / recipient','type'=>'text','max'=>255,'required'=>true],
                'external_reference'=>['label'=>'Notice / dispatch reference','type'=>'text','max'=>150],
                'due_date'=>['label'=>'Follow-up date','type'=>'date'],
                'completion_date'=>['label'=>'Action completed date','type'=>'date'],
            ],
        ],
    ];

    public const PRIORITIES = ['low'=>'Low','normal'=>'Normal','high'=>'High','urgent'=>'Urgent'];
    public const DIRECTIONS = ['incoming'=>'Incoming','outgoing'=>'Outgoing'];

    public static function definition(string $kind): array
    {
        abort_unless(isset(self::KINDS[$kind]),404);
        return self::KINDS[$kind];
    }

    public static function reference(string $kind,int $id): string
    {
        return self::definition($kind)['prefix'].'/'.str_pad((string)$id,6,'0',STR_PAD_LEFT);
    }

    public static function extraValue(object $item,string $field,array $spec): ?string
    {
        $value=$item->$field??null;
        if($value===null || $value==='')return null;
        if($spec['type']==='select')return $spec['options'][$value]??$value;
        if($spec['type']==='datetime-local')return substr((string)$value,0,16);
        if($spec['type']==='number')return str_contains((string)$value,'.')?rtrim(rtrim((string)$value,'0'),'.'):(string)$value;
        return (string)$value;
    }

    public static function vendorAccess($u): bool
    {
        return $u && $u->status && $u->school_id && $u->can('accounts.view')
            && \Illuminate\Support\Facades\Route::has('accounts.vendors.index');
    }

    public static function noticeAccess($u): bool
    {
        return TeacherAccess::allows('teacher-notice.view',$u)
            && \Illuminate\Support\Facades\Route::has('teacher.student-notices.index');
    }

    public static function vendorQuery($u)
    {
        abort_unless(self::vendorAccess($u),403);
        return DB::table('account_vendors')->where('school_id',$u->school_id);
    }

    // Match the notice controller's ownership restrictions as well as its permission middleware.
    public static function noticeQuery($u)
    {
        abort_unless(self::noticeAccess($u),403);
        $manage=!$u->hasRole('Teacher') && $u->can('teacher-notice.manage');
        return DB::table('student_notices')->where('school_id',$u->school_id)
            ->when(!$manage,fn($q)=>$q->where('created_by',$u->id));
    }

    public static function relatedLinks(string $kind,$u): array
    {
        $links=[];
        $add=function($allowed,$route,$label)use(&$links){
            if($allowed && \Illuminate\Support\Facades\Route::has($route))$links[]=compact('route','label');
        };
        if($kind==='vendor-enquiries')$add(self::vendorAccess($u),'accounts.vendors.index','Vendor Accounts');
        if($kind==='communications')$add(self::noticeAccess($u),'teacher.student-notices.index','Student Notice Module');
        if($kind==='helpdesk')$add(TeacherAccess::allows('teacher-tickets.view',$u),'teacher.operations.tickets','Teacher Helpdesk');
        if($kind==='recruitment')$add(HrAccess::routeAllowed('hr-payroll.dashboard',$u),'hr-payroll.dashboard','HR & Payroll');
        return $links;
    }

    public static function query(int $school,string $kind)
    {
        self::definition($kind);
        return DB::table('front_office_work_items')->where('school_id',$school)->where('kind',$kind);
    }

    public static function summary(int $school,string $from,string $to): array
    {
        $result=[];
        foreach(self::KINDS as $kind=>$definition) {
            $q=self::query($school,$kind)->whereBetween('record_date',[$from,$to]);
            $counts=(clone $q)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total','status');
            $result[$kind]=[
                'definition'=>$definition,'total'=>(int)$counts->sum(),
                'open'=>(int)$counts->only($definition['open'])->sum(),
            ];
        }
        return $result;
    }
}
