@extends('accounts.shell')
@section('accounts_content')
<div class="container-fluid px-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h4 class="mb-0">Salary &amp; Payroll Payments</h4>
        <form class="d-flex gap-2" method="get">
            <input type="month" name="month" value="{{ $month }}" class="form-control w-auto" required>
            <button class="btn btn-success">Filter</button>
            <a class="btn btn-outline-success" href="{{ route('accounts.salary.export',['month'=>$month]) }}">Export Finalized CSV</a>
        </form>
    </div>
    @if($errors->any())
        <div class="alert alert-danger">{{ implode(' | ', $errors->all()) }}</div>
    @endif

    @can('accounts.salary.process')
        @if(!$run || $run->status==='draft')
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Monthly Salary Calculation — Upload Paid Days</div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data" action="{{ route('accounts.salary.paid-days.preview') }}" class="row g-3">
                        @csrf
                        <div class="col-md-3">
                            <label class="form-label">Salary Month</label>
                            <input type="month" class="form-control" name="month" value="{{ $month }}" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Working Days</label>
                            <input type="number" class="form-control" name="working_days" min="1" max="31" value="{{ $run->working_days ?? '' }}" placeholder="e.g. 26" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Paid Days CSV</label>
                            <input type="file" class="form-control" name="file" accept=".csv" required>
                        </div>
                        <div class="col-md-2 align-self-end">
                            <button class="btn btn-primary w-100">Preview Salary</button>
                        </div>
                    </form>
                    <p class="text-muted small mt-2 mb-1">CSV columns: Employee ID, Paid Days. Use current employee codes, include all eligible employees, and enter verified payable days (including paid leave/holidays as applicable). Decimal days such as 25.5 are supported.</p>
                    <a class="small" href="{{ route('accounts.salary.paid-days.template',['month'=>$month]) }}">Download employee-wise CSV template</a>
                    @if($run)
                        <p class="text-warning small mt-2 mb-0">An existing draft will be replaced only after confirmation. Finalized payroll and payments are locked.</p>
                    @endif
                </div>
            </div>
        @endif
    @endcan

    @if($run && $run->status==='draft')
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5>Calculated Salary — {{ $month }}</h5><span class="badge bg-warning text-dark">Draft / not payable yet</span>
        </div>
        <div class="row g-2 mb-3">
            <div class="col-md-3"><div class="card card-body"><small>Employees</small><h5>{{ $draft->count() }}</h5></div></div>
            <div class="col-md-3"><div class="card card-body"><small>Monthly Gross</small><h5>₹{{ number_format($draft->sum('gross_salary'),2) }}</h5></div></div>
            <div class="col-md-3"><div class="card card-body"><small>Payable Gross</small><h5>₹{{ number_format($draft->sum('prorated_earnings'),2) }}</h5></div></div>
            <div class="col-md-3"><div class="card card-body"><small>Total Net Salary</small><h5>₹{{ number_format($draft->sum('net_salary'),2) }}</h5></div></div>
        </div>
        <div class="card card-body mb-3">
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle">
                    <thead><tr><th>Employee ID</th><th>Employee</th><th>Gross</th><th>Working Days</th><th>Paid Days</th><th>Payable Gross</th><th>Extra Earnings</th><th>Deductions &amp; Recovery</th><th>Net Salary</th></tr></thead>
                    <tbody>
                        @forelse($draft as $p)
                            <tr><td>{{ $p->employee_code }}</td><td>{{ $p->name }}</td><td>{{ number_format($p->gross_salary,2) }}</td><td>{{ $p->working_days }}</td><td>{{ $p->paid_days }}</td><td>{{ number_format($p->prorated_earnings,2) }}</td><td>{{ number_format($p->adjustment_earnings,2) }}</td><td>{{ number_format($p->base_deductions+$p->adjustment_deductions+$p->advance_recovery,2) }}</td><td class="fw-semibold">{{ number_format($p->net_salary,2) }}</td></tr>
                        @empty
                            <tr><td colspan="9">No salary records in this draft.</td></tr>
                        @endforelse
                    </tbody><tfoot><tr><th colspan="8">Total Net Salary</th><th>₹{{ number_format($draft->sum('net_salary'),2) }}</th></tr></tfoot>
                </table>
            </div>
            @can('accounts.salary.finalize')
                @if($draft->isNotEmpty())
                    <form method="POST" action="{{ route('accounts.salary.finalize',$run->id) }}" class="mt-2">
                        @csrf
                        <input type="hidden" name="draft_hash" value="{{ $draftHash }}">
                        <div class="form-check mb-2"><input type="checkbox" id="confirm-final" name="confirm" value="1" class="form-check-input" required><label class="form-check-label" for="confirm-final">I verified paid days, gross salary, deductions and the total net salary for this month.</label></div>
                        <button class="btn btn-success">Finalize Payroll</button>
                    </form>
                @endif
            @else
                <small class="text-muted">Ask an authorized payroll approver to finalize this draft before recording payments.</small>
            @endcan
        </div>
    @endif

    <h5 class="mt-3">Finalized Salary Payments</h5>
    @php
        $paymentCards=['Net salary'=>$summary->total,'Paid'=>$summary->paid,'Outstanding'=>$summary->due];
    @endphp
    <div class="row g-3 mb-3">
        @foreach($paymentCards as $label=>$value)
            <div class="col-md-4"><div class="card card-body"><small>{{ $label }}</small><h3>₹{{ number_format($value,2) }}</h3></div></div>
        @endforeach
    </div>
    <div class="card card-body">
        <p class="text-muted">Payments can be recorded only after payroll is finalized and salary is actually disbursed.</p>
        <div class="table-responsive">
            <table class="table table-bordered align-middle">
                <thead><tr><th>Employee ID</th><th>Employee</th><th>Gross Salary</th><th>Net salary</th><th>Paid</th><th>Outstanding</th><th>Payment / History</th></tr></thead>
                <tbody>
                @forelse($rows as $p)
                    <tr>
                        <td>{{ $p->employee_code ?? '—' }}</td><td>{{ $p->name }}</td>
                        <td>{{ number_format($p->gross_salary,2) }}</td><td>{{ number_format($p->net_salary,2) }}</td><td>{{ number_format($p->paid,2) }}</td><td>{{ number_format(max(0,$p->net_salary-$p->paid),2) }}</td>
                        <td>
                            @can('accounts.salary.pay')
                                @if($p->net_salary>$p->paid)
                                    <form method="post" action="{{ route('accounts.salary.pay',$p->id) }}" class="d-flex flex-wrap gap-2 mb-2">
                                        @csrf
                                        <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
                                        <input class="form-control" type="number" name="amount" min="0.01" step="0.01" max="{{ number_format($p->net_salary-$p->paid,2,'.','') }}" value="{{ number_format($p->net_salary-$p->paid,2,'.','') }}" required>
                                        <input class="form-control" type="date" name="payment_date" value="{{ now()->toDateString() }}" required>
                                        <select class="form-select" name="payment_mode"><option value="bank_transfer">Bank transfer</option><option value="cash">Cash</option><option value="upi">UPI</option><option value="cheque">Cheque</option><option value="other">Other</option></select>
                                        <input class="form-control" name="reference" placeholder="Reference (required except cash)">
                                        <button class="btn btn-success btn-sm">Record payment</button>
                                    </form>
                                @endif
                            @endcan
                            @foreach($history->get($p->id,collect()) as $h)
                                <div>{{ $h->payment_date }} — ₹{{ number_format($h->amount,2) }} <a href="{{ route('accounts.salary.voucher',$h->id) }}">Voucher</a></div>
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">No finalized payroll for this month.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $rows->links() }}
    </div>
</div>
@endsection
