@extends('accounts.shell')
@section('accounts_content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4>Salary Calculation Preview — {{ $plan['month'] }}</h4>
        <a href="{{ route('accounts.salary.index',['month'=>$plan['month']]) }}" class="btn btn-outline-secondary">Back to Salary</a>
    </div>
    <div class="row g-2 mb-3">
        <div class="col"><div class="card card-body"><small>Eligible Employees</small><h5>{{ $plan['eligible'] }}</h5></div></div>
        <div class="col"><div class="card card-body"><small>Working Days</small><h5>{{ $plan['working_days'] }}</h5></div></div>
        <div class="col"><div class="card card-body"><small>Gross Salary</small><h5>₹{{ number_format($plan['totals']['gross'],2) }}</h5></div></div>
        <div class="col"><div class="card card-body"><small>Payable Gross</small><h5>₹{{ number_format($plan['totals']['prorated'],2) }}</h5></div></div>
        <div class="col"><div class="card card-body"><small>Total Net Salary</small><h5>₹{{ number_format($plan['totals']['net'],2) }}</h5></div></div>
    </div>
    @if($plan['errors'])
        <div class="alert alert-danger"><strong>Upload blocked. Correct these records and upload again. Totals below are incomplete.</strong><ul class="mb-0">
            @foreach($plan['errors'] as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul></div>
    @endif
    @if($plan['warnings'])
        <div class="alert alert-warning"><ul class="mb-0">
            @foreach($plan['warnings'] as $warning)
                <li>{{ $warning }}</li>
            @endforeach
        </ul></div>
    @endif
    @if($plan['existing_draft'])
        <div class="alert alert-warning">Confirming this preview replaces the existing draft for the selected month. Finalized payroll and actual payments are not changed.</div>
    @endif
    <div class="card card-body mb-3">
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead><tr><th>Employee ID</th><th>Employee</th><th>Monthly Gross</th><th>Paid Days</th><th>LOP Days</th><th>Payable Gross</th><th>Other Earnings</th><th>Deductions &amp; Recovery</th><th>Net Salary</th></tr></thead>
                <tbody>
                    @foreach($plan['rows'] as $p)
                        <tr><td>{{ $p['code'] }}</td><td>{{ $p['name'] }}</td><td>{{ number_format($p['gross_salary'],2) }}</td><td>{{ $p['paid_days'] }}</td><td>{{ number_format($plan['working_days']-$p['paid_days'],2) }}</td><td>{{ number_format($p['prorated_earnings'],2) }}</td><td>{{ number_format($p['adjustment_earnings'],2) }}</td><td>{{ number_format($p['base_deductions']+$p['adjustment_deductions']+$p['advance_recovery'],2) }}</td><td class="fw-semibold">{{ number_format($p['net_salary'],2) }}</td></tr>
                    @endforeach
                </tbody>
                <tfoot><tr><th colspan="8">Total Net Salary</th><th>₹{{ number_format($plan['totals']['net'],2) }}</th></tr></tfoot>
            </table>
        </div>
    </div>
    @if(!$plan['errors'])
        <form action="{{ route('accounts.salary.paid-days.apply') }}" method="POST" class="card card-body">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="form-check mb-2"><input id="verify-days" type="checkbox" name="confirm" value="1" class="form-check-input" required><label class="form-check-label" for="verify-days">I verified the employee codes, working days and paid days for {{ $plan['month'] }} and reviewed the salary calculation.</label></div>
            <div><button class="btn btn-success">Confirm &amp; Generate Draft Salary</button></div>
        </form>
    @endif
</div>
@endsection
