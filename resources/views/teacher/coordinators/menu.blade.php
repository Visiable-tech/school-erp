@if(auth()->user()?->hasRole('Super Admin') && Route::has('teacher.coordinators.index'))
<a href="{{ route('teacher.coordinators.index') }}" class="{{ request()->routeIs('teacher.coordinators.index')?'active':'' }}"><i class="bi bi-people"></i><span>Coordinator Management</span></a>
@endif
@if(Route::has('teacher.coordinators.scope') && auth()->user()?->hasRole('Teacher') && \Illuminate\Support\Facades\Schema::hasTable('academic_coordinators') && \Illuminate\Support\Facades\DB::table('academic_coordinators')->where('school_id',auth()->user()->school_id)->where('teacher_user_id',auth()->id())->where('active',1)->exists())
<a href="{{ route('teacher.coordinators.scope') }}" class="{{ request()->routeIs('teacher.coordinators.scope')?'active':'' }}"><i class="bi bi-diagram-3"></i><span>My Coordinator Scope</span></a>
@endif

@if(Route::has('teacher.coordinator-monitoring.dashboard') && auth()->user()?->hasRole('Teacher') && auth()->user()->status && \Illuminate\Support\Facades\Schema::hasTable('academic_coordinators') && \Illuminate\Support\Facades\DB::table('academic_coordinators')->where('school_id',auth()->user()->school_id)->where('teacher_user_id',auth()->id())->where('active',1)->exists())
<a href="{{ route('teacher.coordinator-monitoring.dashboard') }}" class="{{ request()->routeIs('teacher.coordinator-monitoring.*')?'active':'' }}"><i class="bi bi-speedometer2"></i><span>Coordinator Dashboard</span></a>
@endif
