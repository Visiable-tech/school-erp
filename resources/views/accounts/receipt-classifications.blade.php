@extends('accounts.shell')
@section('title','Receipt Classifications')
@section('accounts_content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h3 class="mb-0">Receipt Classifications</h3>
    <a href="{{ route('accounts.cash-documents.receipts') }}" class="btn btn-outline-secondary">Other Income &amp; Funding Receipts</a>
</div>
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
@can('accounts.ledger.create')
    @php
        $typeLocked = $edit && ($edit->system_key || $counts->get($edit->id,0)>0);
    @endphp
    <div class="card mb-3">
        <div class="card-header fw-bold">{{ $edit ? 'Edit Classification' : 'Add Classification' }}</div>
        <form method="POST" action="{{ $edit ? route('accounts.cash-documents.classifications.update',$edit->id) : route('accounts.cash-documents.classifications.store') }}" class="card-body">
            @csrf
            @if($edit)
                @method('PUT')
            @endif
            <div class="row g-3 align-items-start">
                <div class="col-md-5">
                    <label for="classification-name" class="form-label">Classification name *</label>
                    <input id="classification-name" name="name" class="form-control" maxlength="150" required value="{{ old('name',$edit?->name) }}" placeholder="e.g. Bank Interest">
                </div>
                <div class="col-md-4">
                    <label for="base-type" class="form-label">Accounting type *</label>
                    <select id="base-type" name="base_type" class="form-select" required @disabled($typeLocked)>
                        <option value="">Select type</option>
                        @foreach($types as $key=>$label)
                            <option value="{{ $key }}" @selected(($typeLocked ? $edit->base_type : old('base_type',$edit?->base_type))===$key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if($typeLocked)
                        <input type="hidden" name="base_type" value="{{ $edit->base_type }}">
                        <div class="form-text">Accounting type is locked for default or linked classifications.</div>
                    @endif
                </div>
                <div class="col-md-3">
                    <label class="form-label d-none d-md-block">&nbsp;</label>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary">{{ $edit ? 'Save Changes' : 'Add Classification' }}</button>
                        @if($edit)
                            <a class="btn btn-outline-secondary" href="{{ route('accounts.cash-documents.classifications') }}">Cancel</a>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>
@endcan
<div class="card">
    <div class="card-header fw-bold">Classifications</div>
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle mb-0">
            <thead><tr><th>#</th><th>Classification</th><th>Accounting type</th><th>Linked categories</th>
                @can('accounts.ledger.create')
                    <th>Action</th>
                @endcan
            </tr></thead>
            <tbody>
                @foreach($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row->name }}</td>
                        <td>{{ $types[$row->base_type] }}</td>
                        <td>{{ $counts->get($row->id,0) }}</td>
                        @can('accounts.ledger.create')
                            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('accounts.cash-documents.classifications',['edit'=>$row->id]) }}" aria-label="Edit {{ $row->name }}"><i class="bi bi-pencil"></i> Edit</a></td>
                        @endcan
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer text-muted small">Changes to classification names apply to future receipts. Existing receipts and journal entries are not rewritten.</div>
</div>
@endsection
