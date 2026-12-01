<div class="menu-title">Front Office Management</div>
@can('front-office.view')
<a href="{{ route('front-office.index') }}" class="{{ request()->routeIs('front-office.index')?'active':'' }}"><i class="bi bi-speedometer2"></i> Front Office Dashboard</a>
<a href="{{ route('front-office.visitors') }}" class="{{ request()->routeIs('front-office.visitors','front-office.edit')?'active':'' }}"><i class="bi bi-people"></i> Visitor Management</a>
@endcan
@can('front-office.create')<a href="{{ route('front-office.create') }}" class="{{ request()->routeIs('front-office.create')?'active':'' }}"><i class="bi bi-person-plus"></i> New Visitor Entry</a>@endcan
@can('front-office.view')
@foreach(['Appointments & Meetings','Parent Support & Complaints','Telephone & Communication','Incoming Material & Receipt','Courier & Document Dispatch','Gate Pass & Entry / Exit'] as $label)
<div class="px-3 py-2 small text-white-50" aria-disabled="true">{{ $label }} <small>(Pending)</small></div>
@endforeach
@if(auth()->user()->hasAnyPermission(['admission-application.view','admission-candidate.view']) && \Illuminate\Support\Facades\Route::has('admission.dashboard'))<a href="{{ route('admission.dashboard') }}"><i class="bi bi-person-plus"></i> Enquiry & Admissions</a>@endif
@foreach(['Interview & Recruitment','Vendor & Supplier Management','Lost & Found','Helpdesk / Service Requests','Reception & Call Log','Notice & Communication'] as $label)
<div class="px-3 py-2 small text-white-50" aria-disabled="true">{{ $label }} <small>(Pending)</small></div>
@endforeach
<a href="{{ route('front-office.report') }}" class="{{ request()->routeIs('front-office.report')?'active':'' }}"><i class="bi bi-bar-chart"></i> Reports & Analytics</a>
@endcan
