<aside aria-label="Principal navigation">
    <a href="{{ route('principal.dashboard',['academic_year_id'=>$year->id]) }}" class="mb-2"><img src="{{ asset('assets/images/logo.png') }}" alt="School logo" style="max-width:100%;max-height:65px;object-fit:contain" onerror="this.hidden=true"><strong class="d-block mt-2">{{ $schoolName }}</strong></a>
    <div class="rounded p-2 mb-3" style="background:#c5f5c7;color:#124b28"><i class="bi bi-person-badge"></i> <strong>Principal</strong><br><small>School Overview</small></div>
    <a class="active" href="{{ route('principal.dashboard',['academic_year_id'=>$year->id]) }}"><i class="bi bi-speedometer2"></i> Principal Dashboard</a>
    @foreach(['overview'=>['school','Academic Overview'],'coordinators'=>['people','Coordinator Reports'],'performance'=>['graph-up','Academic Performance'],'attendance'=>['calendar-check','Attendance Overview'],'curriculum'=>['journal-bookmark','Curriculum & Planning'],'alerts'=>['exclamation-triangle','Key Alerts'],'events'=>['calendar-event','Activities & Events']] as $id=>[$icon,$label])
        <a href="#{{ $id }}"><i class="bi bi-{{ $icon }}"></i> {{ $label }}</a>
    @endforeach
    @if(Route::has('teacher.academic-analytics.index') && \App\Support\AcademicOversightAccess::allows(auth()->user(),'principal-analytics.view'))<a href="{{ route('teacher.academic-analytics.index',['academic_year_id'=>$year->id]) }}"><i class="bi bi-graph-up"></i> Detailed Academic Analytics</a>@endif
    @if(auth()->user()->hasRole('Super Admin') && Route::has('dashboard'))<a href="{{ route('dashboard') }}">Back to ERP</a>@endif
    @if(Route::has('logout'))<form method="POST" action="{{ route('logout') }}" class="mt-4">@csrf<button class="btn btn-outline-light btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</button></form>@endif
</aside>
