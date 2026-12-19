@extends('layouts.admin')
@section('title','Front Office Dashboard')
@section('content')
<style>
.fo-dash{--green:#087b42;--ink:#19382b;--muted:#657a6d;--line:#e1e9e4;color:var(--ink);background:#f5f8f6;padding:16px;border-radius:12px}
.fo-dash *{min-width:0}.fo-head h3{color:#143c2b;font-weight:800;font-size:clamp(1.35rem,2vw,1.8rem);margin:0}.fo-muted{font-size:.77rem;color:var(--muted)}
.fo-panel{background:#fff;border:1px solid var(--line);border-radius:12px;padding:14px;box-shadow:0 2px 7px #153e2310;height:100%;min-width:0}
.fo-title{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:12px}.fo-title h5{font-weight:750;color:#173c2a;font-size:.98rem;margin:0}.fo-title h5 i{color:var(--green);margin-right:5px}.fo-link{font-size:.75rem;color:var(--green);font-weight:650;text-decoration:none;white-space:nowrap}.fo-link:hover{text-decoration:underline}
.fo-filter{display:grid;grid-template-columns:minmax(145px,1.2fr) repeat(2,minmax(130px,1fr)) auto;gap:10px;align-items:end}.fo-filter label{font-size:.74rem;color:var(--muted);font-weight:650;margin-bottom:4px}.fo-filter .form-control,.fo-filter .form-select{font-size:.85rem}
.fo-kpis{display:grid;grid-template-columns:repeat(8,minmax(0,1fr));gap:9px}.fo-kpi{display:flex;flex-direction:column;gap:8px;background:var(--bg);border:1px solid var(--line);border-radius:12px;padding:11px;color:var(--ink);text-decoration:none;height:100%;transition:box-shadow .15s}.fo-kpi:hover{box-shadow:0 3px 10px #19382b20;color:var(--ink)}.fo-kpi-icon{width:38px;height:38px;border-radius:50%;display:grid;place-content:center;background:var(--accent);color:#fff;font-size:20px;flex-shrink:0}.fo-kpi-label{font-size:.72rem;font-weight:650;line-height:1.2}.fo-kpi-value{font-size:1.55rem;font-weight:800;line-height:1.15;color:#142c20}
.fo-ring-wrap{display:flex;align-items:center;gap:13px;flex-wrap:wrap}.fo-ring{width:126px;height:126px;border-radius:50%;display:grid;place-items:center;flex-shrink:0}.fo-ring>div{width:96px;height:96px;border-radius:50%;background:white;display:grid;place-content:center;text-align:center}.fo-ring strong{font-size:1.65rem;line-height:1.05}.fo-ring small{font-size:.68rem;color:var(--muted)}
.fo-legend{flex:1;min-width:130px}.fo-legend-line{display:flex;align-items:center;gap:7px;padding:5px 0;font-size:.76rem}.fo-dot{width:9px;height:9px;border-radius:50%;flex-shrink:0}.fo-legend-line b{margin-left:auto;white-space:nowrap}
.fo-chart{position:relative;display:flex;align-items:flex-end;gap:5px;min-height:150px;overflow-x:auto;padding-top:6px}.fo-chart-slot{flex:1 0 34px;text-align:center;display:flex;flex-direction:column;align-items:center;font-size:.67rem;gap:4px}.fo-chart-value{font-weight:700;font-size:.76rem}.fo-chart-track{display:flex;align-items:end;height:113px;width:100%;background:linear-gradient(to top,#e6ede8 1px,transparent 1px);background-size:100% 25%}.fo-chart-bar{width:65%;margin:0 auto;background:linear-gradient(180deg,#72cb6c,#087b42);border-radius:5px 5px 0 0;min-height:2px}.fo-chart-date{white-space:nowrap;color:var(--muted)}.fo-chart-line{position:absolute;left:0;top:0;pointer-events:none}.fo-chart.fo-line-ready .fo-chart-bar{visibility:hidden}
.fo-dash .table{font-size:.75rem;color:var(--ink);margin:0}.fo-dash .table th{background:#eff5f1;color:#234a34;white-space:nowrap;font-size:.72rem}.fo-dash .table td{vertical-align:middle}.fo-dash .table td,.fo-dash .table th{padding:7px 6px;border-color:#e8eeea}.fo-badge{display:inline-block;font-size:.65rem;line-height:1.15;font-weight:650;padding:4px 7px;border-radius:7px;background:#e4f5e8;color:#206737;white-space:normal}.fo-badge.open{background:#fff0cf;color:#825510}.fo-badge.neutral{background:#e9eef3;color:#46576c}.fo-empty{color:var(--muted);font-size:.79rem;padding:14px 0;text-align:center}
.fo-record{display:flex;align-items:flex-start;gap:8px;padding:9px 0;border-bottom:1px solid #edf1ee}.fo-record:last-child{border-bottom:0}.fo-record-icon{width:29px;height:29px;background:#edf8ef;color:var(--green);border-radius:8px;display:grid;place-content:center;flex-shrink:0;font-size:15px}.fo-record-main{flex:1}.fo-record-main a{display:block;font-size:.8rem;font-weight:650;color:#203b2b;text-decoration:none;overflow-wrap:anywhere}.fo-record-main a:hover{text-decoration:underline}.fo-record-sub{font-size:.7rem;color:var(--muted);overflow-wrap:anywhere}.fo-record-tail{text-align:right;max-width:95px}
.fo-owner{display:flex;justify-content:space-between;gap:8px;align-items:center;padding:9px 0;border-bottom:1px solid #edf1ee;font-size:.77rem}.fo-owner:last-child{border:0}.fo-owner b{background:#fce8e8;color:#9e3131;padding:3px 10px;border-radius:20px;flex-shrink:0}.fo-action-grid{display:grid;grid-template-columns:repeat(9,minmax(0,1fr));gap:8px}.fo-action{min-height:66px;border:1px solid var(--line);border-radius:10px;padding:8px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;color:#165d36;text-decoration:none;text-align:center;font-size:.72rem;font-weight:650;background:#fff}.fo-action i{font-size:21px;color:var(--green)}.fo-action:hover{background:#e9f8ed;color:#075b30;box-shadow:0 2px 5px #123b2010}.fo-summary-link{color:#234a34;font-weight:600;text-decoration:none}.fo-summary-link:hover{text-decoration:underline}
@media(min-width:1550px){.fo-kpi{flex-direction:row;align-items:center}.fo-kpi-icon{width:36px;height:36px}.fo-kpi-value{font-size:1.38rem}}
@media(max-width:1399px){.fo-kpis,.fo-action-grid{grid-template-columns:repeat(4,minmax(0,1fr))}.fo-kpi{flex-direction:row;align-items:center}}
@media(max-width:850px){.fo-filter{grid-template-columns:repeat(2,minmax(0,1fr))}.fo-kpis,.fo-action-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:470px){.fo-filter{grid-template-columns:1fr}.fo-dash{padding:8px}.fo-panel{padding:10px}.fo-kpi{padding:8px;gap:6px}.fo-kpi-icon{width:30px;height:30px;font-size:16px}}
</style>
@php
    $defs=\App\Support\FrontOfficeWorkflows::KINDS;
    $rangeLabel=\Carbon\Carbon::parse($from)->format('d M Y');
    if($from!==$to) $rangeLabel.=' – '.\Carbon\Carbon::parse($to)->format('d M Y');
    $filters=['from'=>$from,'to'=>$to];
    $register=fn($kind,$status=null)=>route('front-office.workflows.index',array_filter(['kind'=>$kind,'from'=>$from,'to'=>$to,'status'=>$status],fn($v)=>$v!==null));
    $dateLabel=fn($v)=>$v?\Carbon\Carbon::parse($v)->format('d M Y'):'—';
    $timeLabel=fn($v)=>$v?\Carbon\Carbon::parse($v)->format('h:i A'):'';
    $palette=['#079443','#168bdf','#efa916','#8854e5','#e75c93','#16a8a6','#547686'];
    $visitorLabels=$categories->map(fn($v,$k)=>['label'=>$k,'value'=>(int)$v])->values();
    $issueLabels=collect(['resolved'=>'Resolved','in_progress'=>'In progress','open'=>'Open','closed'=>'Closed'])->map(fn($label,$status)=>['label'=>$label,'value'=>(int)$issueCounts->get($status,0)])->values();
    $ringGradient=function($rows,$colors){
        $total=$rows->sum('value'); if(!$total)return '#e7eee9';
        $start=0;$parts=[];
        foreach($rows as $i=>$r){$end=$start+100*$r['value']/$total;if($end>$start)$parts[]=$colors[$i%count($colors)].' '.$start.'% '.$end.'%';$start=$end;}
        return count($parts)===1?$colors[$rows->search(fn($r)=>$r['value']>0)%count($colors)]:'conic-gradient('.implode(',',$parts).')';
    };
    $issuePalette=['#079443','#168bdf','#efa916','#84988b'];
    $cards=[
        ['Visitor Entries',$entries,'people','#eaf8ee','#079443',route('front-office.visitors',$filters),$people.' people'],
        ['Calls Received',$incomingCalls,'telephone','#eaf4FE','#168bdf',$register('calls'),'Incoming calls'],
        ['Pending Callbacks',$workflowSummary['calls']['open'],'telephone-forward','#f3edfd','#8854e5',$register('calls','callback_pending'),''],
        ['Parent Issues (Open)',$workflowSummary['complaints']['open'],'chat-dots','#fceef4','#e75c93',$register('complaints'),''],
        ['Material Receipts',$workflowSummary['materials']['total'],'box-seam','#fff7df','#e5a208',$register('materials'),'Receipt records'],
        ['Pending Handovers',$workflowSummary['materials']['open'],'truck','#e9f3fc','#168bdf',$register('materials'),''],
        ['Appointments',$workflowSummary['appointments']['total'],'calendar-check','#e6f8f6','#109b9c',$register('appointments'),$workflowSummary['appointments']['open'].' scheduled'],
        ['Interviews',$workflowSummary['recruitment']['total'],'briefcase','#f3edfd','#8854e5',$register('recruitment'),$workflowSummary['recruitment']['open'].' in progress'],
    ];
    $canCreate=auth()->user()->can('front-office.create');
    $quickLinks=[
        ['New Visitor Entry','person-plus',route('front-office.create'),$canCreate],
        ['Log a Call','telephone',route('front-office.workflows.create','calls'),$canCreate],
        ['Record Material','box-seam',route('front-office.workflows.create','materials'),$canCreate],
        ['Service Request','headset',route('front-office.workflows.create','helpdesk'),$canCreate],
        ['Create Appointment','calendar-plus',route('front-office.workflows.create','appointments'),$canCreate],
        ['Raise Parent Ticket','chat-dots',route('front-office.workflows.create','complaints'),$canCreate],
        ['Generate Gate Pass','person-badge',route('front-office.workflows.create','gate-pass'),$canCreate],
        ['Dispatch Courier','truck',route('front-office.workflows.create','courier'),$canCreate],
        ['Activity Report','bar-chart',route('front-office.report',$filters),true],
    ];
    $canAdmission=auth()->user()->hasAnyPermission(['admission-application.view','admission-candidate.view']) && \Illuminate\Support\Facades\Route::has('admission.dashboard');
@endphp
<div class="container-fluid fo-dash">
    <div class="fo-head d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div><h3>Front Office Management</h3><div class="fo-muted mt-1">{{ $year?->name ?? 'All academic years' }} · {{ $rangeLabel }}</div></div>
        @if($canCreate)<a class="btn btn-success btn-sm" href="{{ route('front-office.create') }}"><i class="bi bi-person-plus me-1"></i> New Visitor Entry</a>@endif
    </div>
    @include('front-office.messages')
    <form method="GET" action="{{ route('front-office.index') }}" class="fo-panel mb-3" id="fo-filter-form">
        <div class="fo-filter">
            <div><label for="fo-year">Academic Year</label><select name="academic_year_id" id="fo-year" class="form-select">
                <option value="all" @selected($yearId==='all')>All academic years</option>
                @foreach($years as $y)
                    <option value="{{ $y->id }}" data-start="{{ $y->start_date }}" data-end="{{ $y->end_date }}" @selected($yearId===(string)$y->id)>{{ $y->name }}</option>
                @endforeach
            </select></div>
            <div><label for="fo-from">From Date</label><input id="fo-from" name="from" type="date" class="form-control" value="{{ $from }}"></div>
            <div><label for="fo-to">To Date</label><input id="fo-to" name="to" type="date" class="form-control" value="{{ $to }}"></div>
            <div class="d-flex gap-2 flex-wrap"><button class="btn btn-success btn-sm"><i class="bi bi-funnel"></i> Apply</button><a class="btn btn-outline-secondary btn-sm" href="{{ route('front-office.index') }}">Reset</a></div>
        </div>
        <div class="d-flex align-items-center flex-wrap gap-2 mt-2">
            <span class="fo-muted me-1">Quick dates:</span>
            <button type="button" class="btn btn-sm btn-outline-success fo-preset" data-period="today">Today</button>
            <button type="button" class="btn btn-sm btn-outline-success fo-preset" data-period="yesterday">Yesterday</button>
            <button type="button" class="btn btn-sm btn-outline-success fo-preset" data-period="week">Last 7 days</button>
            <button type="button" class="btn btn-sm btn-outline-success fo-preset" data-period="month">This month</button>
            <button type="button" class="btn btn-sm btn-outline-success fo-preset" data-period="session">Session / YTD</button>
        </div>
        <div class="fo-muted mt-2">Counts and lists use the selected period. Pending counts represent the current status of records in that period. Quick dates stay within the selected session.</div>
    </form>
    <div class="fo-kpis mb-3">
        @foreach($cards as [$label,$count,$icon,$bg,$accent,$href,$foot])
            <a href="{{ $href }}" class="fo-kpi" style="--bg:{{ $bg }};--accent:{{ $accent }}">
                <span class="fo-kpi-icon"><i class="bi bi-{{ $icon }}"></i></span>
                <div><div class="fo-kpi-label">{{ $label }}</div><div class="fo-kpi-value">{{ number_format($count) }}</div>@if($foot)<div class="fo-muted">{{ $foot }}</div>@endif</div>
            </a>
        @endforeach
    </div>
    <div class="row g-3 mb-3">
        <div class="col-xl-4 col-lg-6">
            <section class="fo-panel">
                <div class="fo-title"><h5><i class="bi bi-pie-chart"></i>Activity Overview</h5></div>
                <div class="fo-ring-wrap">
                    <div class="fo-ring" style="background:{{ $ringGradient($visitorLabels,$palette) }}"><div><strong>{{ $entries }}</strong><small>Visit entries</small></div></div>
                    <div class="fo-legend">
                        @forelse($visitorLabels as $i=>$r)
                            <div class="fo-legend-line"><span class="fo-dot" style="background:{{ $palette[$i%count($palette)] }}"></span><span>{{ $r['label'] }}</span><b>{{ $r['value'] }} ({{ $entries?round(100*$r['value']/$entries):0 }}%)</b></div>
                        @empty
                            <p class="fo-empty mb-0">No visits recorded.</p>
                        @endforelse
                    </div>
                </div>
                <div class="fo-muted mt-3">{{ $people }} people · {{ $open }} entries still open · {{ $entries-$open }} checked out</div>
            </section>
        </div>
        <div class="col-xl-4 col-lg-6">
            <section class="fo-panel">
                <div class="fo-title"><h5><i class="bi bi-graph-up"></i>Visitor Trend</h5></div>
                <div class="fo-muted mb-1">{{ $monthly?'Monthly':'Daily' }} · {{ $dateLabel($trendFrom) }} – {{ $dateLabel($to) }}</div>
                <div class="fo-chart" id="fo-visitor-chart" aria-label="Visitor entries by date">
                    @foreach($days as $day)
                        <div class="fo-chart-slot" data-total="{{ $day['total'] }}"><div class="fo-chart-track"><div class="fo-chart-bar" style="height:{{ 100*$day['total']/max(1,$days->max('total')) }}%"></div></div><div class="fo-chart-value">{{ $day['total'] }}</div><div class="fo-chart-date">{{ $day['label'] }}</div></div>
                    @endforeach
                    <canvas class="fo-chart-line" aria-hidden="true" hidden></canvas>
                </div>
            </section>
        </div>
        <div class="col-xl-4 col-lg-12">
            <section class="fo-panel">
                <div class="fo-title"><h5><i class="bi bi-chat-dots"></i>Issue Status (Parent Support)</h5><a class="fo-link" href="{{ $register('complaints') }}">View all <i class="bi bi-arrow-right"></i></a></div>
                <div class="fo-ring-wrap">
                    <div class="fo-ring" style="background:{{ $ringGradient($issueLabels,$issuePalette) }}"><div><strong>{{ $workflowSummary['complaints']['total'] }}</strong><small>Total tickets</small></div></div>
                    <div class="fo-legend">
                        @foreach($issueLabels as $i=>$r)
                            <div class="fo-legend-line"><span class="fo-dot" style="background:{{ $issuePalette[$i] }}"></span><span>{{ $r['label'] }}</span><b>{{ $r['value'] }}</b></div>
                        @endforeach
                    </div>
                </div>
                <div class="fo-muted mt-3">Current status of parent requests logged in this period.</div>
            </section>
        </div>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-xl-5">
            <section class="fo-panel">
                <div class="fo-title"><h5><i class="bi bi-calendar-event"></i>Recent Visitor Log</h5><a class="fo-link" href="{{ route('front-office.visitors',$filters) }}">View all <i class="bi bi-arrow-right"></i></a></div>
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle"><thead><tr><th>Time In</th><th>Visitor / Category</th><th>Purpose / To Meet</th><th>Status</th></tr></thead><tbody>
                        @forelse($recent->take(5) as $v)
                            <tr><td class="text-nowrap">{{ $timeLabel($v->in_time) }}<div class="fo-muted">{{ $dateLabel($v->visit_date) }}</div></td><td><strong>{{ $v->visitor_name }}</strong><div class="fo-muted">{{ $v->visitor_type }} · {{ $v->team_size }} people</div></td><td>{{ $v->purpose }}<div class="fo-muted">{{ $v->meet_person }}</div></td><td><span class="fo-badge {{ $v->out_time?'':'open' }}">{{ $v->out_time?'Checked out':'Open' }}</span></td></tr>
                        @empty
                            <tr><td colspan="4" class="fo-empty">No visits recorded.</td></tr>
                        @endforelse
                    </tbody></table>
                </div>
            </section>
        </div>
        <div class="col-xl-4 col-lg-6">
            <section class="fo-panel">
                <div class="fo-title"><h5><i class="bi bi-telephone"></i>Call &amp; Callback Tracker</h5><a class="fo-link" href="{{ $register('calls') }}">View all <i class="bi bi-arrow-right"></i></a></div>
                <div class="d-flex gap-2 flex-wrap mb-1"><a class="fo-badge text-decoration-none" href="{{ $register('calls') }}">All ({{ $workflowSummary['calls']['total'] }})</a><a class="fo-badge open text-decoration-none" href="{{ $register('calls','callback_pending') }}">Callback pending ({{ $workflowSummary['calls']['open'] }})</a></div>
                @forelse($recentCalls as $item)
                    <div class="fo-record"><span class="fo-record-icon"><i class="bi bi-telephone"></i></span><div class="fo-record-main"><a href="{{ route('front-office.workflows.show',['calls',$item->id]) }}">{{ $item->contact_name }}</a><div class="fo-record-sub">{{ $item->subject }}</div><div class="fo-record-sub">{{ $dateLabel($item->record_date) }} {{ $timeLabel($item->record_time) }}</div></div><div class="fo-record-tail"><span class="fo-badge {{ in_array($item->status,$defs['calls']['open'],true)?'open':'neutral' }}">{{ $defs['calls']['statuses'][$item->status]??$item->status }}</span>@if($item->callback_date && $item->status==='callback_pending')<div class="fo-record-sub mt-1 {{ $item->callback_date<$today?'text-danger':'' }}">Due {{ $dateLabel($item->callback_date) }}</div>@endif</div></div>
                @empty
                    <div class="fo-empty">No calls logged.</div>
                @endforelse
            </section>
        </div>
        <div class="col-xl-3 col-lg-6">
            <section class="fo-panel">
                <div class="fo-title"><h5><i class="bi bi-box-seam"></i>Material &amp; Handover</h5><a class="fo-link" href="{{ $register('materials') }}">View all <i class="bi bi-arrow-right"></i></a></div>
                @forelse($recentMaterials as $item)
                    <div class="fo-record"><span class="fo-record-icon"><i class="bi bi-box-seam"></i></span><div class="fo-record-main"><a href="{{ route('front-office.workflows.show',['materials',$item->id]) }}">{{ $item->subject }}</a><div class="fo-record-sub">{{ $item->contact_name }} · {{ $dateLabel($item->record_date) }}</div><div class="fo-record-sub">{{ $item->assigned_to??'Unassigned' }}</div></div><div class="fo-record-tail"><span class="fo-badge {{ in_array($item->status,$defs['materials']['open'],true)?'open':'neutral' }}">{{ $defs['materials']['statuses'][$item->status]??$item->status }}</span></div></div>
                @empty
                    <div class="fo-empty">No material receipts recorded.</div>
                @endforelse
            </section>
        </div>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-xl-3 col-md-6">
            <section class="fo-panel"><div class="fo-title"><h5><i class="bi bi-calendar-check"></i>Appointments &amp; Meetings</h5><a class="fo-link" href="{{ $register('appointments') }}">View all</a></div>
                @forelse($appointments as $item)
                    <div class="fo-record"><span class="fo-record-icon"><i class="bi bi-calendar-check"></i></span><div class="fo-record-main"><a href="{{ route('front-office.workflows.show',['appointments',$item->id]) }}">{{ $item->subject }}</a><div class="fo-record-sub">{{ $dateLabel($item->record_date) }} {{ $timeLabel($item->record_time) }}</div><div class="fo-record-sub">{{ $item->contact_name }} · {{ $item->assigned_to }}</div></div><span class="fo-badge {{ $item->status==='scheduled'?'open':'neutral' }}">{{ $defs['appointments']['statuses'][$item->status]??$item->status }}</span></div>
                @empty
                    <div class="fo-empty">No appointments in this period.</div>
                @endforelse
            </section>
        </div>
        <div class="col-xl-3 col-md-6">
            <section class="fo-panel"><div class="fo-title"><h5><i class="bi bi-diagram-3"></i>Pending Requests by Assignee</h5></div><div class="fo-muted">Parent support and helpdesk · top 5 assignees</div>
                @forelse($pendingOwners as $owner)
                    <div class="fo-owner"><span><i class="bi bi-person-badge text-success me-2"></i>{{ $owner->owner }}</span><b>{{ $owner->total }}</b></div>
                @empty
                    <div class="fo-empty">No open requests in this period.</div>
                @endforelse
                <a class="fo-link" href="{{ $register('helpdesk') }}">Service requests <i class="bi bi-arrow-right"></i></a>
            </section>
        </div>
        <div class="col-xl-3 col-md-6">
            <section class="fo-panel"><div class="fo-title"><h5><i class="bi bi-megaphone"></i>Communication &amp; Follow-ups</h5><a class="fo-link" href="{{ $register('communications') }}">View all</a></div>
                @forelse($communications as $item)
                    <div class="fo-record"><span class="fo-record-icon"><i class="bi bi-megaphone"></i></span><div class="fo-record-main"><a href="{{ route('front-office.workflows.show',['communications',$item->id]) }}">{{ $item->subject }}</a><div class="fo-record-sub">{{ $dateLabel($item->record_date) }} · {{ $defs['communications']['extra']['communication_channel']['options'][$item->communication_channel]??'Other' }}</div>@if($item->due_date && in_array($item->status,$defs['communications']['open'],true))<div class="fo-record-sub {{ $item->due_date<$today?'text-danger':'' }}">Follow-up {{ $dateLabel($item->due_date) }}</div>@endif</div></div>
                @empty
                    <div class="fo-empty">No communications logged.</div>
                @endforelse
            </section>
        </div>
        <div class="col-xl-3 col-md-6">
            <section class="fo-panel"><div class="fo-title"><h5><i class="bi bi-link-45deg"></i>Enquiry &amp; Quick Links</h5></div>
                <div class="row g-2">
                    @if($canAdmission)<div class="col-6"><a class="fo-action" href="{{ route('admission.dashboard') }}"><i class="bi bi-mortarboard"></i>Admission Enquiry</a></div>@endif
                    <div class="col-6"><a class="fo-action" href="{{ $register('recruitment') }}"><i class="bi bi-briefcase"></i>Interview Register</a></div>
                    <div class="col-6"><a class="fo-action" href="{{ $register('vendor-enquiries') }}"><i class="bi bi-building"></i>Vendor Coordination</a></div>
                    <div class="col-6"><a class="fo-action" href="{{ $register('helpdesk') }}"><i class="bi bi-headset"></i>Service Requests</a></div>
                    <div class="col-6"><a class="fo-action" href="{{ $register('lost-found') }}"><i class="bi bi-search"></i>Lost &amp; Found</a></div>
                </div>
            </section>
        </div>
    </div>
    <section class="fo-panel mb-3"><div class="fo-title"><h5><i class="bi bi-lightning-charge-fill"></i>Quick Actions</h5></div><div class="fo-action-grid">
        @foreach($quickLinks as [$label,$icon,$href,$allowed])
            @if($allowed)<a class="fo-action" href="{{ $href }}"><i class="bi bi-{{ $icon }}"></i>{{ $label }}</a>@endif
        @endforeach
    </div></section>
    <section class="fo-panel"><div class="fo-title"><h5><i class="bi bi-list-check"></i>All Workflow Registers</h5><a class="fo-link" href="{{ route('front-office.report',$filters) }}">Reports &amp; Analytics <i class="bi bi-arrow-right"></i></a></div>
        <div class="table-responsive"><table class="table table-sm table-striped table-bordered align-middle"><thead><tr><th>Register</th><th class="text-end">Total records</th><th class="text-end">Currently open</th><th>Open status definition</th></tr></thead><tbody>
            @foreach($workflowSummary as $kind=>$summary)
                <tr><td><a class="fo-summary-link" href="{{ $register($kind) }}"><i class="bi bi-{{ $summary['definition']['icon'] }} me-2 text-success"></i>{{ $summary['definition']['title'] }}</a></td><td class="text-end">{{ $summary['total'] }}</td><td class="text-end">{{ $summary['open'] }}</td><td>{{ $summary['definition']['open_label'] }}</td></tr>
            @endforeach
        </tbody></table></div>
    </section>
</div>
<script>
(function(){
    const form=document.getElementById('fo-filter-form');
    const year=document.getElementById('fo-year'), from=document.getElementById('fo-from'), to=document.getElementById('fo-to');
    const today=@json($today);
    function bounds(){
        const option=year.options[year.selectedIndex];
        return [option.dataset.start||'',option.dataset.end||''];
    }
    function applyBounds(){
        const [start,end]=bounds();
        [from,to].forEach(el=>{if(start)el.min=start;else el.removeAttribute('min');if(end)el.max=end;else el.removeAttribute('max');});
    }
    function shift(date,n){
        const d=new Date(date+'T00:00:00Z'); d.setUTCDate(d.getUTCDate()+n); return d.toISOString().slice(0,10);
    }
    function session(){
        const [start,end]=bounds();
        if(!start||!end){from.value=today;to.value=today;return;}
        from.value=start;to.value=(today>=start&&today<=end)?today:end;
    }
    function periodRange(period){
        let start=today,end=today;
        if(period==='yesterday')start=end=shift(today,-1);
        if(period==='week')start=shift(today,-6);
        if(period==='month')start=today.slice(0,7)+'-01';
        return [start,end];
    }
    const buttons=form.querySelectorAll('.fo-preset');
    function updatePresets(){
        const [min,max]=bounds();
        buttons.forEach(button=>{
            const [start,end]=periodRange(button.dataset.period);
            button.disabled=button.dataset.period==='session'?(!min||!max):!!((min&&end<min)||(max&&start>max));
        });
    }
    year.addEventListener('change',()=>{applyBounds();session();updatePresets();});
    buttons.forEach(button=>button.addEventListener('click',()=>{
        if(button.dataset.period==='session'){session();form.requestSubmit();return;}
        let [start,end]=periodRange(button.dataset.period);
        const [min,max]=bounds();
        if(min&&start<min)start=min;
        if(max&&end>max)end=max;
        from.value=start;to.value=end;form.requestSubmit();
    }));
    applyBounds();updatePresets();

    // Draw a responsive line/area for short ranges, using the same real counts as the visible labels.
    // Keep the CSS bar chart for long ranges or if canvas is unavailable.
    const chart=document.getElementById('fo-visitor-chart');
    const canvas=chart.querySelector('canvas');
    const slots=Array.from(chart.querySelectorAll('.fo-chart-slot'));
    function drawTrend(){
        chart.classList.remove('fo-line-ready');canvas.hidden=true;
        if(slots.length<2||slots.length>14||chart.scrollWidth>chart.clientWidth+2||!canvas.getContext)return;
        const ctx=canvas.getContext('2d');if(!ctx)return;
        const bounds=chart.getBoundingClientRect();
        if(!bounds.width||!bounds.height)return;
        const ratio=window.devicePixelRatio||1;
        canvas.width=Math.round(bounds.width*ratio);canvas.height=Math.round(bounds.height*ratio);
        canvas.style.width=bounds.width+'px';canvas.style.height=bounds.height+'px';
        ctx.setTransform(ratio,0,0,ratio,0,0);
        const max=Math.max(1,...slots.map(slot=>Number(slot.dataset.total)));
        const points=slots.map(slot=>{
            const r=slot.querySelector('.fo-chart-track').getBoundingClientRect();
            const base=r.bottom-bounds.top-2;
            return {x:r.left-bounds.left+r.width/2,y:base-(r.height-10)*Number(slot.dataset.total)/max,base};
        });
        ctx.beginPath();ctx.moveTo(points[0].x,points[0].base);
        points.forEach(p=>ctx.lineTo(p.x,p.y));ctx.lineTo(points[points.length-1].x,points[points.length-1].base);ctx.closePath();
        const gradient=ctx.createLinearGradient(0,0,0,points[0].base);
        gradient.addColorStop(0,'rgba(9,148,67,.24)');gradient.addColorStop(1,'rgba(9,148,67,.03)');ctx.fillStyle=gradient;ctx.fill();
        ctx.beginPath();points.forEach((p,i)=>i?ctx.lineTo(p.x,p.y):ctx.moveTo(p.x,p.y));ctx.strokeStyle='#087b42';ctx.lineWidth=2;ctx.stroke();
        points.forEach(p=>{ctx.beginPath();ctx.arc(p.x,p.y,3.5,0,2*Math.PI);ctx.fillStyle='#fff';ctx.fill();ctx.stroke();});
        canvas.hidden=false;chart.classList.add('fo-line-ready');
    }
    if(window.ResizeObserver)new ResizeObserver(drawTrend).observe(chart);else window.addEventListener('resize',drawTrend);
    drawTrend();
})();
</script>
@endsection
