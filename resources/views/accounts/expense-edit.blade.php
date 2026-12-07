@extends('accounts.shell')
@section('accounts_content')
<div class="card card-body"><h4>Edit Expense #{{ $e->id }}</h4>
<a href="{{ route('accounts.expenses',['academic_year_id'=>$e->academic_year_id]) }}">Back to Expense Register</a>
@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<form method="POST" enctype="multipart/form-data" action="{{ route('accounts.expenses.update',$e->id) }}" onsubmit="return confirm('Save correction to expense and ledger?')">@csrf @method('PUT')
<input type="hidden" name="version" value="{{ hash('sha256',json_encode([$e,$p,$j,$d,$c])) }}">
<div class="row g-3 mt-2">
<div class="col-md-4"><label>Category</label><select class="form-select" name="category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id',$e->category_id)==$category->id)>{{ $category->name }}</option>@endforeach</select></div>
@foreach(['expense_date'=>'Date','payee'=>'Payee','amount'=>'Amount','invoice_reference'=>'Invoice reference'] as $field=>$label)<div class="col-md-4"><label>{{ $label }}</label><input class="form-control" name="{{ $field }}" type="{{ $field==='expense_date'?'date':($field==='amount'?'number':'text') }}" @if($field==='amount') min="0.01" step="0.01" @endif @if($field!=='invoice_reference') required @endif value="{{ old($field,$e->$field) }}"></div>@endforeach
<div class="col-md-8"><label>Description</label><textarea class="form-control" name="description" required>{{ old('description',$e->description) }}</textarea></div>
<div class="col-md-4"><label>Payment mode</label><select class="form-select" name="payment_mode" required>@foreach(['cash','upi','bank_transfer','cheque','card','other'] as $mode)<option @selected(old('payment_mode',$p->payment_mode)===$mode) value="{{ $mode }}">{{ ucfirst(str_replace('_',' ',$mode)) }}</option>@endforeach</select></div>
<div class="col-md-4"><label>Paid From</label><select class="form-select" name="payment_account_id" required><option value="">Select account</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected(old('payment_account_id',$c->account_id)==$a->id)>{{ $a->name }} ({{ $a->type }})</option>@endforeach</select></div>
<div class="col-md-4"><label>Payment reference</label><input class="form-control" name="reference" value="{{ old('reference',$p->reference) }}"></div>
<div class="col-md-12"><label>Replacement invoice (optional)</label><input class="form-control" type="file" name="invoice_file"><small>Current: {{ $e->invoice_name ?? 'None' }}. Leave blank to retain.</small></div>
<div><button class="btn btn-primary">Save Changes</button></div></div></form></div>
@endsection
