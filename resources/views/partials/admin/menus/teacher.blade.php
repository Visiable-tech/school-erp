@php
$tpUser=auth()->user(); $tpAccess=$tpUser?->hasAnyRole(['Teacher','Admin','Super Admin']) ?? false; $tpCore=$tpUser?->hasAnyRole(['Teacher','Super Admin']) ?? false; $tpAdmin=$tpUser?->hasAnyRole(['Admin','Super Admin']) ?? false;
$tpGroups=[
 ['My Classes & Students','people', [['teacher.students','My Students',[],$tpCore],['teacher-assignments.index','Teacher Assignments',[],$tpUser?->can('teacher-assignment.view')]]],
 ['Class Attendance','calendar-check',[['teacher.attendance.index','Day Wise Attendance',[],$tpCore],['teacher.period-attendance.index','Period Wise Attendance',[],$tpCore],['teacher.student-leaves.index','Student Leaves',[],$tpCore]]],
 ['Homework & Classwork','journal-text',[['teacher.classwork.index','Classwork / Homework'],['teacher.classwork.create','Create Work',[],$tpCore]]],
 ['Lesson Plan & Academic Plan','journal-bookmark',[['teacher.academic-planning.index','My Syllabus & Lesson Plans',[],$tpUser?->hasRole('Teacher')],['teacher.schedule.lessons','Lesson Planning'],['teacher.schedule.timetable','Teacher Timetable'],['teacher.schedule.substitutions','Substitutions']]],
 ['LMS Content & Resources','book',[['teacher.learning.resources','E-Learning Resources'],['teacher.learning.instructions','Teacher Instructions'],['teacher.library.search','Search Library'],['teacher.library.issued','Issued Resources'],['teacher.library.history','Issue / Return History'],['teacher.library.catalog','Manage Catalog',[],$tpAdmin],['teacher.library.issue','Issue Resource',[],$tpAdmin]]],
 ['Assessments & Marks','clipboard-check',[['teacher.examination.index','Assessment Activities'],['teacher.examination.create','Create Assessment'],['teacher.examination.remarks','Term Wise Remarks']]],
 ['Student & Parent Communication','chat-dots',[['teacher.student-notices.index','Notice Dashboard'],['teacher.student-notices.create','Create Notice'],['teacher.communication.inbox','Inbox'],['teacher.communication.sent','Sent'],['teacher.communication.compose','Compose'],['teacher.communication.notices','Circulars',['type'=>'circular']],['teacher.communication.notices','Newsletters',['type'=>'newsletter']],['teacher.communication.notices','Class Broadcasts',['type'=>'broadcast']],['teacher.communication.remarks','Student Remarks']]],
 ['Academic Reports & Analytics','graph-up',[['teacher.attendance.report','Monthly Attendance',[],$tpCore],['teacher.attendance.reports','Attendance Detail',['report'=>'detail'],$tpCore],['teacher.attendance.reports','Percentage Report',['report'=>'percentage'],$tpCore],['teacher.attendance.reports','Regular Absentees',['report'=>'absentees'],$tpCore],['teacher.examination.student-reports','Student Wise Reports']]],
 ['Events & Calendar','calendar-event',[['school-calendar.index','School Calendar',[],$tpUser?->can('calendar.view')],['teacher.learning.announcements','Announcements']]],
 ['Co-Scholastic & Activities','award',[['teacher.examination.skills','Skill Descriptors'],['teacher.operations.gallery','Image Gallery']]],
 ['Student Support & Remedial','heart-pulse',[['teacher.examination.health','Student Health Record'],['teacher.operations.tickets','Tickets / Tasks'],['teacher.operations.inventory','Inventory Requests']]],
 ['My Profile & Documents','person-vcard',[['teacher.profile','My Profile',[],$tpCore],['teacher.performance.self','Self Assessment'],['teacher.performance.team','Team Assessment',[],$tpAdmin]]]
];
@endphp
@if($tpAccess || ($tpUser?->can('teacher-assignment.view') ?? false))
<div class="menu-title">Teacher Portal (LMS)</div>
<div class="tp-sidebar-menu">

    @if($tpUser?->hasRole('Super Admin') && view()->exists('teacher.monitoring.menu') && \Illuminate\Support\Facades\Route::has('teacher.monitoring.dashboard'))
        @include('teacher.monitoring.menu')
    @elseif($tpCore && \App\Support\TeacherAccess::allows('teacher-dashboard.view',$tpUser) && \Illuminate\Support\Facades\Route::has('teacher.dashboard'))
        <a href="{{ route('teacher.dashboard') }}"
           class="{{ request()->routeIs('teacher.dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i>
            <span>Teacher Dashboard</span>
        </a>
    @endif

    {{-- Academic Coordinator Management --}}
    @if(view()->exists('teacher.coordinators.menu'))
        @include('teacher.coordinators.menu')
    @endif

    @foreach($tpGroups as $idx=>[$label,$icon,$entries])
@php
$entries=collect($entries)->filter(fn($e)=>($e[3]??$tpAccess) && \Illuminate\Support\Facades\Route::has($e[0]) && \App\Support\TeacherAccess::routeAllowed($e[0],$tpUser));
$active=fn($e)=>request()->routeIs($e[0]) && collect($e[2]??[])->every(fn($v,$k)=>(string)request()->route($k)===(string)$v);
$open=$entries->contains($active); $menuId='tpLmsGroup'.$idx;
@endphp
@if($entries->isNotEmpty())
<a data-bs-toggle="collapse" href="#{{ $menuId }}" role="button" aria-expanded="{{ $open?'true':'false' }}" aria-controls="{{ $menuId }}" class="{{ $open?'active':'' }}"><i class="bi bi-{{ $icon }}"></i><span class="flex-grow-1">{{ $label }}</span><i class="bi bi-chevron-down sidebar-arrow"></i></a>
<div id="{{ $menuId }}" class="collapse {{ $open?'show':'' }}"><div class="sidebar-submenu">@foreach($entries as $e)<a href="{{ route($e[0],$e[2]??[]) }}" class="{{ $active($e)?'active':'' }}">{{ $e[1] }}</a>@endforeach</div></div>
@endif
@endforeach
</div>
@endif
<style>.tp-sidebar-menu>a{font-size:13px;gap:8px}.tp-sidebar-menu>a.active{background:linear-gradient(90deg,#39c96a,#c6f7d5)!important;color:#073a22!important;border-radius:7px}.tp-sidebar-menu .sidebar-submenu a{font-size:12px}</style>


