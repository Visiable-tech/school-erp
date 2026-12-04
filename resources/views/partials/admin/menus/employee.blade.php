<div class="menu-title"><i class="bi bi-people-fill"></i> Employee Management</div>
@php
$employeeMenu = [
 ['Employee Dashboard','employee-info.dashboard',[], 'speedometer2'],
 ['Employee Directory','employee-info.index',[], 'people'],
 ['Employee Profile (select employee)','employee-info.index',[], 'person-vcard'],
 ['Add / Onboard Employee','employee-info.create',[], 'person-plus'],
 ['Roles & Designations','hr-payroll.masters.index',['category'=>'designations'],'person-badge'],
 ['Departments & Categories (report)','employee-info.reports',[], 'diagram-3'],
 ['Service Records & History','employee-info.events',['type'=>'remark'],'journal-text'],
 ['Documents & Certificates','employee-info.certificates',[], 'file-earmark-check'],
 ['Transfers & Exits — Organization Mapping','employee-info.events',['type'=>'mapping'],'diagram-3'],
 ['Relieved Employees','employee-info.events',['type'=>'relieved'],'person-dash'],
 ['Resignation','employee-info.events',['type'=>'resignation'],'box-arrow-right'],
 ['Employee Suspension','employee-info.events',['type'=>'suspension'],'person-x'],
 ['Employee Holidays','employee-info.events',['type'=>'holiday'],'calendar-event'],
 ['Extra Duties','employee-info.events',['type'=>'extra_duty'],'clipboard-check'],
 ['Employee Reports','employee-info.reports',[], 'bar-chart'],
];
@endphp
@foreach($employeeMenu as $item)
 @if(\Illuminate\Support\Facades\Route::has($item[1]) && ($item[1]==='hr-payroll.masters.index' ? auth()->user()?->hasAnyRole(['Admin','Super Admin']) : \App\Support\EmployeeAccess::routeAllowed($item[1],$item[2])))
 @php $selected=request()->routeIs($item[1]) && (!$item[2] || collect($item[2])->every(fn($value,$key)=>request()->route($key)===$value)); if(in_array($item[0],['Employee Profile (select employee)','Departments & Categories (report)'])) $selected=$item[0]==='Employee Profile (select employee)' && request()->routeIs('employee-info.edit'); @endphp
 <a href="{{ route($item[1],$item[2]) }}" class="{{ $selected?'active':'' }}"><i class="bi bi-{{ $item[3] }}"></i> {{ $item[0] }}</a>
 @endif
@endforeach
@hasanyrole('Admin|Super Admin')
<div class="menu-title">HR & Payroll</div>
@foreach([['hr-payroll.attendance.daily','Employee Attendance','calendar-check'],['teacher.staff-attendance.leaves','Leave Management','calendar-x'],['hr-payroll.processing.runs','Salary & Payroll','wallet'],['teacher.performance.team','Performance Review','graph-up']] as $link)
@if(\Illuminate\Support\Facades\Route::has($link[0]))<a href="{{ route($link[0]) }}"><i class="bi bi-{{ $link[2] }}"></i> {{ $link[1] }}</a>@endif
@endforeach
@endhasanyrole
