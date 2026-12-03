@if(auth()->user()?->hasRole('Super Admin') && Route::has('teacher.monitoring.dashboard'))
<a href="{{ route('teacher.monitoring.dashboard') }}" class="{{ request()->routeIs('teacher.monitoring.*')?'active':'' }}"><i class="bi bi-speedometer2"></i><span>Teacher Monitoring Dashboard</span></a>
@endif
