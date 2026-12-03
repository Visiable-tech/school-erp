@if(auth()->user()?->hasRole('Super Admin') && Route::has('teacher.coordinators.index'))
<a href="{{ route('teacher.coordinators.index') }}" class="{{ request()->routeIs('teacher.coordinators.index')?'active':'' }}"><i class="bi bi-people"></i><span>Coordinator Management</span></a>
@endif
@if(Route::has('teacher.coordinators.scope') && auth()->user()?->hasRole('Teacher') && \Illuminate\Support\Facades\Schema::hasTable('academic_coordinators') && \Illuminate\Support\Facades\DB::table('academic_coordinators')->where('school_id',auth()->user()->school_id)->where('teacher_user_id',auth()->id())->where('active',1)->exists())
<a href="{{ route('teacher.coordinators.scope') }}" class="{{ request()->routeIs('teacher.coordinators.scope')?'active':'' }}"><i class="bi bi-diagram-3"></i><span>My Coordinator Scope</span></a>
@endif

@if(Route::has('teacher.coordinator-monitoring.dashboard') && auth()->user()?->hasRole('Teacher') && auth()->user()->status && \Illuminate\Support\Facades\Schema::hasTable('academic_coordinators') && \Illuminate\Support\Facades\DB::table('academic_coordinators')->where('school_id',auth()->user()->school_id)->where('teacher_user_id',auth()->id())->where('active',1)->exists())
<a href="{{ route('teacher.coordinator-monitoring.dashboard') }}" class="{{ request()->routeIs('teacher.coordinator-monitoring.*')?'active':'' }}"><i class="bi bi-speedometer2"></i><span>Coordinator Dashboard</span></a>
@endif

@if(Route::has('teacher.activity-monitoring.index') && auth()->user()?->hasRole('Teacher') && auth()->user()->status && \Illuminate\Support\Facades\Schema::hasTable('academic_coordinators'))
@php $activityPermissions=\Illuminate\Support\Facades\DB::table('academic_coordinators')->where('school_id',auth()->user()->school_id)->where('teacher_user_id',auth()->id())->where('active',1)->pluck('permissions')->flatMap(fn($p)=>json_decode($p,true)??[])->unique(); @endphp
@foreach(['attendance'=>'Attendance Monitoring','homework'=>'Homework Monitoring','classwork'=>'Classwork Monitoring','notices'=>'Notice Monitoring'] as $kind=>$label)
@if($activityPermissions->contains($kind))<a href="{{ route('teacher.activity-monitoring.index',$kind) }}" class="{{ request()->routeIs('teacher.activity-monitoring.index') && request()->route('kind')===$kind?'active':'' }}"><i class="bi bi-clipboard-data"></i><span>{{ $label }}</span></a>@endif
@endforeach
@endif

@if(Route::has('teacher.progress-monitoring.index') && auth()->user()?->hasRole('Teacher') && !auth()->user()->hasRole('Super Admin') && auth()->user()->status && isset($activityPermissions))
@foreach(['assessments'=>'Assessment & Marks Monitoring','performance'=>'Teacher Activity Performance'] as $kind=>$label)
@if($activityPermissions->contains($kind))
<a href="{{ route('teacher.progress-monitoring.index',$kind) }}" class="{{ request()->routeIs('teacher.progress-monitoring.index') && request()->route('kind')===$kind?'active':'' }}"><i class="bi bi-graph-up"></i><span>{{ $label }}</span></a>
@endif
@endforeach
@endif
@if(Route::has('teacher.academic-planning.index') && auth()->user()?->hasRole('Teacher') && !auth()->user()->hasRole('Super Admin'))
<a href="{{ route('teacher.academic-planning.index') }}" class="{{ request()->routeIs('teacher.academic-planning.index')?'active':'' }}"><i class="bi bi-journal-bookmark"></i><span>My Lesson Plans & Syllabus</span></a>
@endif
@if(Route::has('teacher.academic-planning.monitor') && isset($activityPermissions) && $activityPermissions->contains('performance') && auth()->user()?->hasRole('Teacher') && !auth()->user()->hasRole('Super Admin'))
<a href="{{ route('teacher.academic-planning.monitor') }}" class="{{ request()->routeIs('teacher.academic-planning.monitor')?'active':'' }}"><i class="bi bi-journal-check"></i><span>Lesson & Syllabus Monitoring</span></a>
@endif
@if(Route::has('teacher.academic-tasks.index') && auth()->user()?->hasRole('Teacher') && !auth()->user()->hasRole('Super Admin'))
<a href="{{ route('teacher.academic-tasks.index') }}"><i class="bi bi-list-task"></i><span>My Academic Tasks</span></a>
<a href="{{ route('teacher.academic-tasks.reports') }}"><i class="bi bi-graph-up"></i><span>My Task Report</span></a>
@php $taskPermissions=\Illuminate\Support\Facades\DB::table('academic_coordinators')->where('school_id',auth()->user()->school_id)->where('teacher_user_id',auth()->id())->where('active',1)->pluck('permissions')->flatMap(fn($p)=>json_decode($p,true)??[]); @endphp
@if($taskPermissions->contains('tasks'))<a href="{{ route('teacher.academic-tasks.index',['mode'=>'monitor']) }}"><i class="bi bi-list-task"></i><span>Teacher Task Management</span></a>@endif
@if($taskPermissions->contains('reports'))<a href="{{ route('teacher.academic-tasks.reports',['mode'=>'monitor']) }}"><i class="bi bi-graph-up"></i><span>Academic Task Reports</span></a>@endif
@endif
