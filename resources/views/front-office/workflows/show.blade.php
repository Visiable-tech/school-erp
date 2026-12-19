@extends('layouts.admin')
@section('title',$def['single'].' Details')
@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between flex-wrap align-items-center gap-2 mb-3">
        <div>
            <h3 class="mb-1">{{ $def['single'] }} — {{ \App\Support\FrontOfficeWorkflows::reference($kind,$item->id) }}</h3>
            <span class="badge {{ in_array($item->status,$def['open'],true)?'bg-warning text-dark':'bg-secondary' }}">{{ $def['statuses'][$item->status]??$item->status }}</span>
        </div>
        <div class="d-flex gap-2">
            @can('front-office.edit')
                <a class="btn btn-success" href="{{ route('front-office.workflows.edit',[$kind,$item->id]) }}"><i class="bi bi-pencil"></i> Edit / Update Status</a>
            @endcan
            @if($kind==='gate-pass')
                <a class="btn btn-outline-primary" href="{{ route('front-office.workflows.print',[$kind,$item->id]) }}" target="_blank" rel="noopener"><i class="bi bi-printer"></i> Print Pass</a>
            @endif
            <a class="btn btn-outline-secondary" href="{{ route('front-office.workflows.index',$kind) }}">Back to register</a>
        </div>
    </div>
    @include('front-office.messages')
    @php
        $fields=[
            $def['date_label']=>$item->record_date,
            $def['contact_label']=>$item->contact_name,
            'Mobile number'=>$item->mobile,
            'Student name'=>$item->student_name,
            $def['assigned_label']=>$item->assigned_to,
            $def['subject_label']=>$item->subject,
        ];
        if($def['time_label'])$fields[$def['time_label']]=substr($item->record_time??'',0,5);
        if(($def['show_student']??true)===false)unset($fields['Student name']);
        foreach($def['extra']??[] as $field=>$spec)$fields[$spec['label']]=\App\Support\FrontOfficeWorkflows::extraValue($item,$field,$spec);
        if($kind==='complaints')$fields['Priority']=\App\Support\FrontOfficeWorkflows::PRIORITIES[$item->priority]??null;
        if($kind==='calls'){
            $fields['Direction']=\App\Support\FrontOfficeWorkflows::DIRECTIONS[$item->direction]??null;
            $fields['Callback date']=$item->callback_date;
        }
    @endphp
    <div class="card card-body mb-3">
        <div class="row g-3">
            @foreach($fields as $label=>$value)
                <div class="col-md-4"><div class="small text-muted">{{ $label }}</div><div class="fw-semibold">{{ $value?:'—' }}</div></div>
            @endforeach
            <div class="col-md-6"><div class="small text-muted">{{ $def['details_label'] }}</div><div style="white-space:pre-wrap">{{ $item->details??'—' }}</div></div>
            <div class="col-md-6"><div class="small text-muted">{{ $def['resolution_label'] }}</div><div style="white-space:pre-wrap">{{ $item->resolution??'—' }}</div></div>
        </div>
    </div>
    @if($linkedVendor || $linkedNotice)
        <div class="card card-body mb-3">
            <h6>Linked ERP record</h6>
            @if($linkedVendor && Route::has('accounts.vendors.ledger'))
                <a href="{{ route('accounts.vendors.ledger',$linkedVendor->id) }}">Vendor ledger: {{ $linkedVendor->name }}</a>
            @endif
            @if($linkedNotice && Route::has('teacher.student-notices.show'))
                <a href="{{ route('teacher.student-notices.show',$linkedNotice->id) }}">Notice: {{ $linkedNotice->title }}</a>
            @endif
        </div>
    @endif
    <div class="card">
        <div class="card-header fw-bold">Status History</div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped mb-0 align-middle">
                <thead><tr><th>Changed at</th><th>Previous status</th><th>New status</th><th>Changed by</th></tr></thead>
                <tbody>
                    @forelse($history as $h)
                        <tr><td>{{ $h->changed_at }}</td><td>{{ $def['statuses'][$h->from_status]??'—' }}</td><td>{{ $def['statuses'][$h->to_status]??$h->to_status }}</td><td>{{ $h->actor_name??('#'.$h->changed_by) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">No status changes recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
