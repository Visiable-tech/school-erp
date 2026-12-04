@php
$cmUser=auth()->user();
$cmAppointment=null;
if($cmUser?->hasRole('Teacher') && !$cmUser->hasRole('Super Admin') && $cmUser->status && $cmUser->school_id && \Illuminate\Support\Facades\Schema::hasTable('academic_coordinators')){
    $cmAppointments=\Illuminate\Support\Facades\DB::table('academic_coordinators as ac')->join('academic_years as ay','ay.id','=','ac.academic_year_id')->where('ac.school_id',$cmUser->school_id)->where('ay.school_id',$cmUser->school_id)->where('ac.teacher_user_id',$cmUser->id)->where('ac.active',1)->orderByDesc('ay.is_current')->orderByDesc('ay.start_date')->select('ac.*','ay.name as year_name')->get();
    $cmAppointment=$cmAppointments->firstWhere('academic_year_id',request()->integer('academic_year_id')) ?? $cmAppointments->first();
}
$cmPermissions=$cmAppointment ? \App\Support\AcademicOversightAccess::effective($cmUser,json_decode($cmAppointment->permissions,true) ?: []) : [];
@endphp
@if($cmUser?->hasRole('Super Admin') && Route::has('teacher.coordinators.index'))
<a href="{{ route('teacher.coordinators.index') }}" class="{{ request()->routeIs('teacher.coordinators.index')?'active':'' }}"><i class="bi bi-people"></i><span>Coordinator Management</span></a>
@endif
@if($cmAppointment)
<div class="cm-navigation">
<div class="cm-role"><i class="bi bi-person-badge"></i> <strong>{{ $cmAppointment->designation }}</strong><small class="d-block">{{ $cmAppointment->year_name }}</small></div>
@php
$cmLinks=[
 ['teacher.academic-analytics.index','Academic Analytics','graph-up',['kind'=>'students'],'assessments'],
 ['teacher.academic-analytics.index','Academic Alerts','exclamation-triangle',['kind'=>'alerts'],'reports'],
 ['teacher.coordinator-monitoring.dashboard','Coordinator Dashboard','speedometer2',[],null],
 ['teacher.coordinators.scope','Classes & Sections','diagram-3',[],null],
 ['teacher.progress-monitoring.index','Teacher Monitoring','people',['kind'=>'performance'],'performance'],
 ['teacher.academic-planning.monitor','Academic Plan & Progress','journal-bookmark',[],'performance'],
 ['teacher.activity-monitoring.index','Homework Monitoring','book',['kind'=>'homework'],'homework'],
 ['teacher.activity-monitoring.index','Classwork Monitoring','journal-text',['kind'=>'classwork'],'classwork'],
 ['teacher.progress-monitoring.index','Assessments & Evaluation','clipboard-check',['kind'=>'assessments'],'assessments'],
 ['teacher.activity-monitoring.index','Attendance & Reports','calendar-check',['kind'=>'attendance'],'attendance'],
 ['teacher.activity-monitoring.index','Communication / Notices','chat-dots',['kind'=>'notices'],'notices'],
 ['teacher.academic-tasks.index','Teacher Task Management','list-task',['mode'=>'monitor'],'tasks'],
 ['teacher.academic-tasks.reports','Academic Task Reports','graph-up',['mode'=>'monitor'],'reports'],
];
@endphp
@foreach($cmLinks as [$cmRoute,$cmLabel,$cmIcon,$cmParams,$cmPermission])
@if(Route::has($cmRoute) && ($cmPermission===null ? \App\Support\AcademicOversightAccess::allows($cmUser,$cmRoute==='teacher.coordinators.scope'?'academic-coordinator-scope.view':'academic-coordinator-dashboard.view') : (in_array($cmPermission,$cmPermissions,true) && ($cmRoute!=='teacher.academic-analytics.index' || \App\Support\AcademicOversightAccess::allows($cmUser,'academic-coordinator-dashboard.view')))))
@php $cmActive=request()->routeIs($cmRoute) && collect($cmParams)->every(fn($v,$k)=>(string)(request()->route($k)??request()->query($k))===(string)$v); @endphp
<a href="{{ route($cmRoute,$cmParams+['academic_year_id'=>$cmAppointment->academic_year_id]) }}" class="{{ $cmActive?'active':'' }}"><i class="bi bi-{{ $cmIcon }}"></i><span>{{ $cmLabel }}</span></a>
@endif
@endforeach
</div>
<div class="menu-title">My Teaching Workspace</div>
@endif
@if($cmUser?->hasRole('Teacher') && !$cmUser->hasRole('Super Admin'))
@foreach([['teacher.academic-planning.index','My Lesson Plans & Syllabus','journal-bookmark'],['teacher.academic-tasks.index','My Academic Tasks','list-task'],['teacher.academic-tasks.reports','My Task Report','graph-up']] as [$cmRoute,$cmLabel,$cmIcon])
@if(Route::has($cmRoute))<a href="{{ route($cmRoute) }}" class="{{ request()->routeIs($cmRoute) && request()->query('mode')!=='monitor'?'active':'' }}"><i class="bi bi-{{ $cmIcon }}"></i><span>{{ $cmLabel }}</span></a>@endif
@endforeach
@endif
<style>.cm-navigation{background:linear-gradient(160deg,#052e1c,#07542b);border-radius:8px;padding:8px;margin:8px 0}.cm-navigation .cm-role{background:#c5f5c7;color:#124b28;padding:9px;border-radius:6px;margin-bottom:8px;font-size:12px}.cm-navigation>a{display:flex;align-items:center;gap:8px;color:#e2f4e8!important;padding:8px;border-radius:6px;font-size:12px;text-decoration:none}.cm-navigation>a:hover,.cm-navigation>a.active{background:#198754!important;color:white!important}</style>
