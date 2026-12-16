@extends('layouts.admin')
@section('title','HR & Payroll Dashboard')
@section('content')
<style>
.hr-board{color:#172b23}.hr-board .hr-panel{background:#fff;border:1px solid #e1eae4;border-radius:14px;padding:15px;height:100%;box-shadow:0 2px 8px #123b2010}.hr-board h5{font-size:1rem;font-weight:750;margin-bottom:14px}.hr-board .hr-kpis{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px}.hr-board .hr-kpi{border-radius:12px;padding:13px;display:flex;align-items:center;gap:10px}.hr-board .hr-icon{border-radius:50%;width:40px;height:40px;display:grid;place-items:center;color:white;flex-shrink:0;font-size:20px}.hr-board .hr-number{font-size:24px;font-weight:800;line-height:1.1}.hr-board .hr-muted{font-size:12px;color:#64756b}.hr-board .hr-ring{width:126px;height:126px;border-radius:50%;display:grid;place-items:center;flex-shrink:0}.hr-board .hr-ring>div{width:100px;height:100px;border-radius:50%;background:white;display:grid;place-content:center;text-align:center}.hr-board .hr-line{display:flex;justify-content:space-between;gap:8px;padding:7px 0;border-bottom:1px soli
</style>
<?php
$money=fn($v)=>$v===null?'—':'₹ '.number_format($v,2);
$present=(int)$att->get('present',0)+(int)$att->get('late',0)+(int)$att->get('on_duty',0);$absent=(int)$att->get('absent',0);$leave=(int)$att->get('leave',0);$den=$present+$absent+$leave+(int)$att->get('half_day',0);$rate=$den?round(100*($present+0.5*(int)$att->get('half_day',0))/$den,1):null;
$cards=[['Total Employees',$staff->count(),'people','#148c3e','#edf9ef'],['Teaching Staff',$mix->get('Teaching',0),'mortarboard','#8955dc','#f3effc'],['Non-Teaching Staff',$mix->get('Non-teaching',0),'person-badge','#168cde','#eaf5fc'],['Active on Roll',$active->count(),'check-circle','#42aa30','#edf9ef'],['New Joinings (AY)',$join,'person-plus','#d99b13','#fff8e8'],['Exits / Relieved (AY)',$exit,'box-arrow-right','#df5281','#fdf0f4']];

$attendanceStats = ['Present / late / duty'=>$present,'On leave'=>$leave,'Absent'=>$absent,'Half day'=>$att->get('half_day',0),'Not marked'=>null];
$complianceItems = ['PF (EPF) Deposit','ESI Contribution','TDS Payment','Professional Tax','Payroll Statutory Filing'];
$lifecycleStats = ['On Probation'=>$prob->count(),'Confirmed'=>$confirmed,'Contractual'=>$contract,'Renewal Due'=>null,'Notice Period'=>null,'Exits (AY)'=>$exit];
$pendingActions = ['Probation review due / overdue'=>$due,'Pending leave requests'=>$pending,'Pending salary advances'=>$adv,'Contract renewal'=>null,'Document verification'=>null];
$quickActions = [
            ['employee-info.create','Add Employee','person-plus'],
            ['hr-payroll.processing.profiles','Salary Structures','cash-coin'],
            ['hr-payroll.attendance.daily','Mark Attendance','calendar-check'],
            ['teacher.staff-attendance.leaves','Review Leave','calendar-x'],
            ['hr-payroll.processing.runs','Process Payroll','cash-stack'],
            ['hr-payroll.processing.advances','Loans & Advances','wallet'],
            ['teacher.performance.team','Appraisal','graph-up'],
            ['employee-info.reports','HR Reports','file-earmark-bar-graph']
        ];
$max = max(1, $trend->max('total') ?? 0);
?>
<div class="container-fluid hr-board py-3">
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h3 class="fw-bold mb-1">HR &amp; Payroll Management</h3><div class="hr-muted">Recruitment • Employee Lifecycle • Attendance • Leave • Payroll • Compliance • Performance</div></div><form class="d-flex flex-wrap gap-2" method="GET"><select class="form-select w-auto" name="year_id" aria-label="Academic year">
@foreach($years as $y)<option value="{{ $y->id }}" @selected($year?->id==$y->id)>{{ $y->name }}</option>
@endforeach
</select><input class="form-control w-auto" type="month" name="month" value="{{ $month }}" aria-label="Payroll month"><button class="btn btn-success">Apply</button></form></div>
<div class="hr-kpis mb-3">
@foreach($cards as [$label,$value,$icon,$color,$bg])<div class="hr-kpi" style="background:{{ $bg }}"><div class="hr-icon" style="background:{{ $color }}"><i class="bi bi-{{ $icon }}"></i></div><div><div class="hr-muted">{{ $label }}</div><div class="hr-number">{{ $value }}</div></div></div>
@endforeach
</div>
<div class="hr-muted mb-2">Unclassified staff: {{ $mix->get('Unclassified',0) }}. Workforce figures use employee records; payroll, attendance and leave use the selected month independently.</div>
<div class="row g-3 mb-3">
<div class="col-xl-4"><div class="hr-panel"><h5><i class="bi bi-cash-stack text-success"></i> Payroll Overview — {{ $month }} 
@if(\App\Support\HrAccess::routeAllowed('hr-payroll.processing.runs'))<a class="float-end small text-success" href="{{ route('hr-payroll.processing.runs') }}">View payroll</a>
@endif
</h5><div class="d-flex flex-wrap align-items-center gap-3"><div class="hr-ring" style="background:#087b3c"><div><small>Net salary</small><strong>{{ $money($pay?->net) }}</strong></div></div><div class="flex-grow-1"><div class="hr-line">Adjusted earnings <b>{{ $money($pay?->gross) }}</b></div><div class="hr-line">Deductions & recovery <b>{{ $money($pay?->deductions) }}</b></div><div class="hr-line">Net salary <b>{{ $money($pay?->net) }}</b></div><div class="hr-line">Run status <b>{{ $run?->status ?? 'No run' }}</b></div></div></div><small class="hr-muted">Finalized does not confirm bank disbursement.</small></div></div>
<div class="col-xl-4"><div class="hr-panel"><h5>Employee Strength Trend</h5> 
@forelse($trend as $t)<div class="mb-2"><div class="d-flex justify-content-between"><small>{{ $t['year'] }}</small><b>{{ $t['total'] }}</b></div><div class="progress" style="height:12px"><div class="progress-bar bg-success" style="width:{{ 100*$t['total']/$max }}%"></div></div><small class="hr-muted">Teaching {{ $t['mix']->get('Teaching',0) }} · Non-teaching {{ $t['mix']->get('Non-teaching',0) }}</small></div>
@empty
<p>No historical employee records.</p>
@endforelse
<small class="hr-muted">Estimated from recorded joining and separation dates.</small></div></div>
<div class="col-xl-4"><div class="hr-panel"><h5>Attendance — {{ $month }}</h5><div class="d-flex flex-wrap gap-3 align-items-center"><div class="hr-ring" style="background:conic-gradient(#159b43 {{ $rate??0 }}%,#e4eae5 0)"><div><strong class="fs-4">{{ $rate===null?'—':$rate.'%' }}</strong><small>Recorded rate</small></div></div><div class="flex-grow-1">
@foreach($attendanceStats as $label=>$v)<div class="hr-line">{{ $label }} <b>{{ $v??'—' }}</b></div>
@endforeach
</div></div><small class="hr-muted">Recorded HR attendance only; excludes off/holiday. Half days count as 0.5.</small></div></div>
</div>
<div class="row g-3 mb-3"><div class="col-xl-3 col-md-6"><div class="hr-panel"><h5>Hiring & Recruitment</h5><p class="hr-muted">Recruitment pipeline not connected.</p>
@if(\App\Support\HrAccess::routeAllowed('employee-info.create'))<a class="btn btn-outline-success btn-sm" href="{{ route('employee-info.create') }}">Add employee</a>
@endif
</div></div><div class="col-xl-3 col-md-6"><div class="hr-panel"><h5>Leave Summary</h5>
@forelse($leaves as $label=>$v)<div class="hr-line">{{ $label }} <b>{{ $v }}</b></div>
@empty
<p class="hr-muted">No approved requests found.</p>
@endforelse
<small class="hr-muted">Approved requests overlapping month, not leave days.</small></div></div><div class="col-xl-3 col-md-6"><div class="hr-panel"><h5>Performance & Appraisal</h5><p class="hr-muted">Appraisal progress metrics not connected.</p>
@if(Route::has('teacher.performance.team'))
@if(\App\Support\HrAccess::routeAllowed('teacher.performance.team'))<a class="btn btn-outline-success btn-sm" href="{{ route('teacher.performance.team') }}">Employee assessment</a>
@endif

@endif
</div></div><div class="col-xl-3 col-md-6"><div class="hr-panel"><h5>Training & Development</h5><p class="hr-muted">Training tracker pending.</p></div></div></div>
<div class="row g-3 mb-3"><div class="col-xl-4"><div class="hr-panel"><h5>Statutory & Compliance</h5>
@foreach($complianceItems as $label)<div class="hr-line">{{ $label }} <span class="text-secondary">Not tracked</span></div>
@endforeach
</div></div><div class="col-xl-5"><div class="hr-panel"><h5>Employee Lifecycle</h5><div class="row g-2">
@foreach($lifecycleStats as $label=>$v)<div class="col-4"><div class="bg-light rounded p-3 text-center"><strong class="fs-4 text-success">{{ $v??'—' }}</strong><div class="hr-muted">{{ $label }}</div></div></div>
@endforeach
</div></div></div><div class="col-xl-3"><div class="hr-panel"><h5>Alerts & Pending Actions</h5>
@foreach($pendingActions as $label=>$v)<div class="hr-line">{{ $label }} <b>{{ $v??'—' }}</b></div>
@endforeach
</div></div></div>
<div class="hr-panel">
    <h5>Quick Actions</h5>
    <div class="row g-2">
        
@if(Route::has('hr-payroll.gross-import') && auth()->user()?->status && auth()->user()?->school_id && auth()->user()->hasRole('Super Admin'))
            <div class="col-6 col-md-3">
                <a class="hr-action" href="{{ route('hr-payroll.gross-import') }}">
                    <i class="bi bi-file-earmark-spreadsheet"></i>
                    Import Gross Salary
                </a>
            </div>
        
@endif


        
@foreach($quickActions as [$route,$label,$icon])
            
@if(Route::has($route) && \App\Support\HrAccess::routeAllowed($route))
                <div class="col-6 col-md-3">
                    <a class="hr-action" href="{{ route($route) }}">
                        <i class="bi bi-{{ $icon }}"></i>
                        {{ $label }}
                    </a>
                </div>
            
@endif

        
@endforeach
    </div>
</div>
</div>
@endsection
