@extends('layouts.admin')
@section('title',$def['title'])
@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h3 class="mb-0">{{ $def['title'] }}</h3>
        @can('front-office.create')
            <a class="btn btn-success" href="{{ route('front-office.workflows.create',$kind) }}"><i class="bi bi-plus-circle"></i> Add {{ $def['single'] }}</a>
        @endcan
    </div>
    @include('front-office.messages')
    @php $relatedLinks=\App\Support\FrontOfficeWorkflows::relatedLinks($kind,auth()->user()); @endphp
    @if($relatedLinks)
        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach($relatedLinks as $moduleLink)
                <a class="btn btn-outline-secondary btn-sm" href="{{ route($moduleLink['route']) }}"><i class="bi bi-box-arrow-up-right"></i> {{ $moduleLink['label'] }}</a>
            @endforeach
        </div>
    @endif
    <form method="GET" class="card card-body mb-3" action="{{ route('front-office.workflows.index',$kind) }}">
        <div class="row g-2 align-items-end">
            <div class="col-md-2"><label for="from" class="form-label">From</label><input id="from" type="date" name="from" class="form-control" value="{{ $from }}"></div>
            <div class="col-md-2"><label for="to" class="form-label">To</label><input id="to" type="date" name="to" class="form-control" value="{{ $to }}"></div>
            <div class="col-md-2"><label for="status" class="form-label">Status</label><select id="status" name="status" class="form-select">
                <option value="">All</option>
                @foreach($def['statuses'] as $key=>$label)
                    <option value="{{ $key }}" @selected(($v['status']??'')===$key)>{{ $label }}</option>
                @endforeach
            </select></div>
            <div class="col-md-4"><label for="search" class="form-label">Search</label><input id="search" name="search" class="form-control" value="{{ $v['search']??'' }}" placeholder="Reference, name, mobile, tracking no."></div>
            <div class="col-md-2"><button class="btn btn-primary">Filter</button> <a class="btn btn-outline-secondary" href="{{ route('front-office.workflows.index',$kind) }}">Reset</a></div>
        </div>
    </form>
    <div class="card">
        <div class="card-header d-flex justify-content-between"><strong>{{ $def['single'] }} Register</strong><span>{{ $rows->total() }} records</span></div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle mb-0">
                <thead><tr><th>Reference</th><th>{{ $def['date_label'] }}</th><th>{{ $def['contact_label'] }}</th><th>{{ $def['subject_label'] }}</th><th>{{ $def['assigned_label'] }}</th>
                    @if($kind==='complaints')<th>Priority</th>@endif
                    @if($kind==='calls')<th>Direction / Callback date</th>@endif
                    @if(!empty($def['extra']))<th>Record details</th>@endif
                    <th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    @forelse($rows as $item)
                        <tr>
                            <td class="text-nowrap">{{ \App\Support\FrontOfficeWorkflows::reference($kind,$item->id) }}</td>
                            <td>{{ \Carbon\Carbon::parse($item->record_date)->format('d-m-Y') }} @if($item->record_time)<div class="small">{{ substr($item->record_time,0,5) }}</div>@endif</td>
                            <td>{{ $item->contact_name }}<div class="small text-muted">{{ $item->mobile }}</div>@if($item->student_name)<div class="small">Student: {{ $item->student_name }}</div>@endif</td>
                            <td>{{ $item->subject }}</td>
                            <td>{{ $item->assigned_to??'—' }}</td>
                            @if($kind==='complaints')<td>{{ \App\Support\FrontOfficeWorkflows::PRIORITIES[$item->priority]??'—' }}</td>@endif
                            @if($kind==='calls')
                                <td>{{ \App\Support\FrontOfficeWorkflows::DIRECTIONS[$item->direction]??'—' }}
                                    @if($item->callback_date)
                                        <div class="small {{ $item->status==='callback_pending' && $item->callback_date<now('Asia/Kolkata')->toDateString()?'text-danger':'' }}">Callback: {{ $item->callback_date }}</div>
                                    @endif
                                </td>
                            @endif
                            @if(!empty($def['extra']))
                                <td>
                                    @foreach($def['extra'] as $field=>$spec)
                                        @php $extraValue=\App\Support\FrontOfficeWorkflows::extraValue($item,$field,$spec); @endphp
                                        @if($extraValue!==null)
                                            <div class="small"><span class="text-muted">{{ $spec['label'] }}:</span> <span class="{{ $field==='due_date' && in_array($item->status,$def['open'],true) && $extraValue<now('Asia/Kolkata')->toDateString()?'text-danger fw-semibold':'' }}">{{ $extraValue }}</span></div>
                                        @endif
                                    @endforeach
                                </td>
                            @endif
                            <td><span class="badge {{ in_array($item->status,$def['open'],true)?'bg-warning text-dark':'bg-secondary' }}">{{ $def['statuses'][$item->status]??$item->status }}</span></td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('front-office.workflows.show',[$kind,$item->id]) }}" title="View"><i class="bi bi-eye"></i></a>
                                @can('front-office.edit')
                                    <a class="btn btn-sm btn-outline-success" href="{{ route('front-office.workflows.edit',[$kind,$item->id]) }}" title="Edit"><i class="bi bi-pencil"></i></a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ 7+(in_array($kind,['complaints','calls'],true)||!empty($def['extra'])?1:0) }}" class="text-center text-muted py-4">No records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer">{{ $rows->links() }}</div>
    </div>
</div>
@endsection
