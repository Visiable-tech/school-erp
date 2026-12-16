@extends('layouts.admin')
@section('title','Salary Structures')
@section('content')
@php
$salaryFields = ['basic'=>'Basic','hra'=>'HRA','allowance'=>'Allowances','other_earning'=>'Other Earnings','pf'=>'PF (manual)','professional_tax'=>'Professional Tax (manual)','tds'=>'TDS (manual)','other_deduction'=>'Other Deduction'];
@endphp
<div class="container-fluid"><div class="d-flex justify-content-between align-items-center mb-3"><h4>Employee Salary Structures</h4>@if(auth()->user()->hasRole('Super Admin'))<a href="{{ route('hr-payroll.gross-import') }}" class="btn btn-primary">Import Gross Salary CSV</a>@endif</div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ implode(' | ',$errors->all()) }}</div>@endif
<div class="card mb-3"><div class="card-header">Add / Update Salary Structure</div><div class="card-body">
@if(\App\Support\HrAccess::routeAllowed('hr-payroll.processing.profiles.save'))<form method="POST" action="{{ route('hr-payroll.processing.profiles.save') }}" class="row g-3">@csrf
<div class="col-md-6"><label>Employee</label><select name="employee_id" class="form-select" required><option value="">Select employee</option>
@foreach($staff as $person)<option value="{{ $person->id }}">{{ $person->name }} ({{ $person->employee_code }})</option>@endforeach
</select></div>
<div class="col-md-3"><label>Status</label><select name="is_active" class="form-select"><option value="1">Active</option><option value="0">Inactive</option></select></div>
@foreach($salaryFields as $field=>$label)
<div class="col-md-3"><label>{{ $label }} (₹ / month)</label><input type="number" name="{{ $field }}" value="{{ old($field,0) }}" min="0" step="0.01" class="form-control" required></div>
@endforeach
<div class="col-12"><button class="btn btn-primary">Save Structure</button></div>
</form>@endif</div></div>
<div class="table-responsive"><table class="table table-bordered table-striped"><thead><tr><th>Employee</th><th>Effective Gross (Current Month)</th><th>Basic</th><th>HRA</th><th>Allowances</th><th>Other Earnings</th><th>PF</th><th>PT</th><th>TDS</th><th>Other Ded.</th><th>Active</th></tr></thead><tbody>
@forelse($profiles as $p)<tr><td>{{ $p->name }}</td><td>@if($rate=$grossRates->get($p->employee_id))₹{{ $rate->gross_salary }}<br><small>From {{ $rate->effective_from }}</small>@else — @endif</td><td>{{ $p->basic }}</td><td>{{ $p->hra }}</td><td>{{ $p->allowance }}</td><td>{{ $p->other_earning }}</td><td>{{ $p->pf }}</td><td>{{ $p->professional_tax }}</td><td>{{ $p->tds }}</td><td>{{ $p->other_deduction }}</td><td>{{ $p->is_active?'Yes':'No' }}</td></tr>
@empty<tr><td colspan="11">No salary structures yet.</td></tr>@endforelse
</tbody></table></div>{{ $profiles->links() }}
<p class="text-muted small">Manual components remain available. Where an effective gross CSV rate exists for a payroll month, it overrides the sum of earning components; manual deductions still apply. Upload a new effective rate for a salary revision. Statutory deductions must be entered manually and independently verified.</p></div>
@endsection
