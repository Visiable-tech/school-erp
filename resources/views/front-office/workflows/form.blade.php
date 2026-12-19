@extends('layouts.admin')
@section('title',($item?'Edit ':'Add ').$def['single'])
@section('content')
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
        <h3 class="mb-0">{{ $item?'Edit':'Add' }} {{ $def['single'] }}</h3>
        <a href="{{ route('front-office.workflows.index',$kind) }}" class="btn btn-outline-secondary">Back to register</a>
    </div>
    @include('front-office.messages')
    <form method="POST" class="card card-body" action="{{ $item?route('front-office.workflows.update',[$kind,$item->id]):route('front-office.workflows.store',$kind) }}">
        @csrf
        @if($item)
            @method('PUT')
            <input type="hidden" name="version" value="{{ old('version',$item->version) }}">
        @endif
        <div class="row g-3">
            <div class="col-md-4">
                <label for="record_date" class="form-label">{{ $def['date_label'] }} *</label>
                <input id="record_date" name="record_date" type="date" class="form-control" value="{{ old('record_date',$item->record_date??now('Asia/Kolkata')->toDateString()) }}" required @if(!in_array($kind,['appointments','gate-pass','recruitment'],true)) max="{{ now('Asia/Kolkata')->toDateString() }}" @endif>
            </div>
            @if($def['time_label'])
                <div class="col-md-4">
                    <label for="record_time" class="form-label">{{ $def['time_label'] }} *</label>
                    <input id="record_time" name="record_time" type="time" class="form-control" value="{{ old('record_time',substr($item->record_time??now('Asia/Kolkata')->format('H:i'),0,5)) }}" required>
                </div>
            @endif
            <div class="col-md-4"><label for="contact_name" class="form-label">{{ $def['contact_label'] }} *</label><input id="contact_name" name="contact_name" class="form-control" maxlength="150" value="{{ old('contact_name',$item->contact_name??'') }}" required></div>
            <div class="col-md-4"><label for="mobile" class="form-label">Mobile number</label><input id="mobile" name="mobile" type="tel" class="form-control" maxlength="30" value="{{ old('mobile',$item->mobile??'') }}"></div>
            @if($def['show_student']??true)
            <div class="col-md-4"><label for="student_name" class="form-label">Student name (if applicable)</label><input id="student_name" name="student_name" class="form-control" maxlength="150" value="{{ old('student_name',$item->student_name??'') }}"></div>
            @endif
            <div class="col-md-4"><label for="assigned_to" class="form-label">{{ $def['assigned_label'] }} {{ in_array($kind,['appointments','materials','recruitment'],true)?'*':'' }}</label><input id="assigned_to" name="assigned_to" class="form-control" maxlength="150" value="{{ old('assigned_to',$item->assigned_to??'') }}" @if(in_array($kind,['appointments','materials','recruitment'],true)) required @endif></div>
            <div class="col-md-8"><label for="subject" class="form-label">{{ $def['subject_label'] }} *</label><input id="subject" name="subject" class="form-control" maxlength="200" value="{{ old('subject',$item->subject??'') }}" required></div>
            @if($kind==='complaints')
                <div class="col-md-4"><label for="priority" class="form-label">Priority *</label><select id="priority" name="priority" class="form-select" required>
                    @foreach(\App\Support\FrontOfficeWorkflows::PRIORITIES as $key=>$label)
                        <option value="{{ $key }}" @selected(old('priority',$item->priority??'normal')===$key)>{{ $label }}</option>
                    @endforeach
                </select></div>
            @endif
            @if($kind==='calls')
                <div class="col-md-4"><label for="direction" class="form-label">Call direction *</label><select id="direction" name="direction" class="form-select" required>
                    @foreach(\App\Support\FrontOfficeWorkflows::DIRECTIONS as $key=>$label)
                        <option value="{{ $key }}" @selected(old('direction',$item->direction??'incoming')===$key)>{{ $label }}</option>
                    @endforeach
                </select></div>
                <div class="col-md-4"><label for="callback_date" class="form-label">Callback date</label><input id="callback_date" name="callback_date" type="date" class="form-control" value="{{ old('callback_date',$item->callback_date??'') }}"><small class="form-text">Required for callback pending.</small></div>
            @endif
            <div class="col-md-4"><label for="status" class="form-label">Status *</label><select id="status" name="status" class="form-select" required>
                @foreach($def['statuses'] as $key=>$label)
                    <option value="{{ $key }}" @selected(old('status',$item->status??$def['default'])===$key)>{{ $label }}</option>
                @endforeach
            </select></div>
            @if(isset($linkOptions['vendors']))
                <div class="col-md-6">
                    <label for="linked_vendor_id" class="form-label">Link existing vendor (optional)</label>
                    <select id="linked_vendor_id" name="linked_vendor_id" class="form-select">
                        <option value="">No linked vendor</option>
                        @foreach($linkOptions['vendors'] as $vendor)
                            <option value="{{ $vendor->id }}" @selected((string)old('linked_vendor_id',$item->linked_vendor_id??'')===(string)$vendor->id)>{{ $vendor->name }}{{ !$vendor->active?' (Inactive)':'' }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Accounts records and balances will not be modified.</div>
                </div>
            @endif
            @if(isset($linkOptions['notices']))
                <div class="col-md-6">
                    <label for="linked_notice_id" class="form-label">Link existing notice (optional)</label>
                    <select id="linked_notice_id" name="linked_notice_id" class="form-select">
                        <option value="">No linked notice</option>
                        @foreach($linkOptions['notices'] as $notice)
                            <option value="{{ $notice->id }}" @selected((string)old('linked_notice_id',$item->linked_notice_id??'')===(string)$notice->id)>#{{ $notice->id }} — {{ $notice->title }} ({{ $notice->status }})</option>
                        @endforeach
                    </select>
                    <div class="form-text">Recent accessible notices only. Linking does not publish or send a notice.</div>
                </div>
            @endif
            @foreach($def['extra']??[] as $field=>$spec)
                @php
                    $raw=$item->$field??($spec['default']??'');
                    if($spec['type']==='datetime-local' && $raw)$raw=str_replace(' ','T',substr($raw,0,16));
                    $value=old($field,$raw);
                @endphp
                <div class="col-md-4">
                    <label for="{{ $field }}" class="form-label">{{ $spec['label'] }} {{ !empty($spec['required'])?'*':'' }}</label>
                    @if($spec['type']==='select')
                        <select id="{{ $field }}" name="{{ $field }}" class="form-select" @if(!empty($spec['required'])) required @endif>
                            @foreach($spec['options'] as $key=>$label)
                                <option value="{{ $key }}" @selected($value===$key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @else
                        <input id="{{ $field }}" name="{{ $field }}" type="{{ $spec['type'] }}" value="{{ $value }}" class="form-control"
                            @if(!empty($spec['required'])) required @endif
                            @if(isset($spec['max'])) maxlength="{{ $spec['max'] }}" @endif
                            @if($spec['type']==='number') step="0.001" min="0.001" max="999999999.999" @endif>
                    @endif
                </div>
            @endforeach
            @if($kind==='recruitment')
                <div class="col-12"><div class="form-text">Reception interview scheduling only; selection records a recommendation for HR review, not employment or account creation. Do not enter confidential personnel information here.</div></div>
            @elseif($kind==='communications')
                <div class="col-12"><div class="form-text">This is a communication log. Use the existing authorised notice module to publish student notices.</div></div>
            @elseif($kind==='helpdesk')
                <div class="col-12"><div class="form-text">Set the responsible staff member or department, and enter resolution and completion date when closing a request.</div></div>
            @endif
            @if($kind==='gate-pass')
                <div class="col-12"><div class="alert alert-info mb-0">Record the name of the school official who actually authorized the pass. Exit and return times must be actual recorded times. This register is not itself permission to release a student.</div></div>
            @elseif(in_array($kind,['materials','courier','lost-found'],true))
                <div class="col-12"><div class="form-text">For completed handovers, returns or deliveries, record the actual date and receiving person where applicable. Record reasons for cancellation, return or closure where required.</div></div>
            @endif
            <div class="col-md-6"><label for="details" class="form-label">{{ $def['details_label'] }} {{ in_array($kind,['complaints','lost-found','helpdesk','communications'],true)?'*':'' }}</label><textarea id="details" name="details" class="form-control" rows="4" maxlength="4000" @if(in_array($kind,['complaints','lost-found','helpdesk','communications'],true)) required @endif>{{ old('details',$item->details??'') }}</textarea></div>
            <div class="col-md-6"><label for="resolution" class="form-label">{{ $def['resolution_label'] }}</label><textarea id="resolution" name="resolution" class="form-control" rows="4" maxlength="4000">{{ old('resolution',$item->resolution??'') }}</textarea>
                @if($kind==='complaints')<small class="form-text">Required to resolve or close a request.</small>@elseif($kind==='calls')<small class="form-text">Required when callback is completed.</small>@endif
            </div>
            <div class="col-12"><button class="btn btn-success">Save {{ $def['single'] }}</button> <a href="{{ $item?route('front-office.workflows.show',[$kind,$item->id]):route('front-office.workflows.index',$kind) }}" class="btn btn-outline-secondary">Cancel</a></div>
        </div>
    </form>
</div>
@endsection
