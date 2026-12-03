@if(auth()->user()?->hasRole('Super Admin') && Route::has('teacher.monitoring.dashboard'))
<a href="{{ route('teacher.monitoring.dashboard') }}" class="{{ request()->routeIs('teacher.monitoring.*')?'active':'' }}"><i class="bi bi-speedometer2"></i><span>Teacher Monitoring Dashboard</span></a>
@endif

@if(Route::has('teacher.activity-monitoring.index') && auth()->user()?->hasRole('Super Admin'))
@php $activityPermissions=collect(['attendance','homework','classwork','notices']); @endphp
@foreach(['attendance'=>'Attendance Monitoring','homework'=>'Homework Monitoring','classwork'=>'Classwork Monitoring','notices'=>'Notice Monitoring'] as $kind=>$label)
@if($activityPermissions->contains($kind))<a href="{{ route('teacher.activity-monitoring.index',$kind) }}" class="{{ request()->routeIs('teacher.activity-monitoring.index') && request()->route('kind')===$kind?'active':'' }}"><i class="bi bi-clipboard-data"></i><span>{{ $label }}</span></a>@endif
@endforeach
@endif

@if(Route::has('teacher.progress-monitoring.index') && auth()->user()?->hasRole('Super Admin'))
@foreach(['assessments'=>'Assessment & Marks Monitoring','performance'=>'Teacher Activity Performance'] as $kind=>$label)
<a href="{{ route('teacher.progress-monitoring.index',$kind) }}" class="{{ request()->routeIs('teacher.progress-monitoring.index') && request()->route('kind')===$kind?'active':'' }}"><i class="bi bi-graph-up"></i><span>{{ $label }}</span></a>
@endforeach
@endif
@if(Route::has('teacher.academic-planning.monitor') && auth()->user()?->hasRole('Super Admin'))
<a href="{{ route('teacher.academic-planning.monitor') }}" class="{{ request()->routeIs('teacher.academic-planning.monitor')?'active':'' }}"><i class="bi bi-journal-check"></i><span>Lesson & Syllabus Monitoring</span></a>
@endif
@if(Route::has('teacher.academic-tasks.index') && auth()->user()?->hasRole('Super Admin'))
<a href="{{ route('teacher.academic-tasks.index') }}"><i class="bi bi-list-task"></i><span>Teacher Task Management</span></a>
<a href="{{ route('teacher.academic-tasks.reports') }}"><i class="bi bi-graph-up"></i><span>Academic Task Reports</span></a>
@endif
