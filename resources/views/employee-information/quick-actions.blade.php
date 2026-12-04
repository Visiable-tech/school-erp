@php $actions=[['employee-info.create','Add Employee','person-plus'],['employee-info.index','Employee Profiles','people'],['employee-info.certificates','Documents','file-earmark-check'],['employee-info.reports','HR Reports','bar-chart']]; @endphp
<div class="row g-2">@foreach($actions as $a) @if(\App\Support\EmployeeAccess::routeAllowed($a[0]))<div class="col-6"><a class="btn btn-outline-success w-100 action-tile" href="{{ route($a[0]) }}"><i class="bi bi-{{ $a[2] }}"></i> {{ $a[1] }}</a></div>@endif @endforeach
@hasanyrole('Admin|Super Admin')
@php $hrActions=[['hr-payroll.attendance.daily','Mark Attendance'],['teacher.staff-attendance.leaves','Leave Requests'],['hr-payroll.processing.runs','Process Payroll'],['teacher.performance.team','Performance']]; @endphp
@foreach($hrActions as $a) @if(Route::has($a[0]))<div class="col-6"><a class="btn btn-outline-success w-100 action-tile" href="{{ route($a[0]) }}">{{ $a[1] }}</a></div>@endif @endforeach
@endhasanyrole</div>