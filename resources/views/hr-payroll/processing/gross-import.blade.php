@extends('layouts.admin')
@section('title','Gross Salary Import')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between mb-3">
        <h4>Gross Salary CSV Import</h4>
        <a class="btn btn-outline-secondary" href="{{ route('hr-payroll.processing.profiles') }}">Salary Structures</a>
    </div>
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ implode(' | ', $errors->all()) }}</div>
    @endif
    <div class="card card-body mb-3">
        <form action="{{ route('hr-payroll.gross-import.preview') }}" method="POST" enctype="multipart/form-data" class="row g-3">
            @csrf
            <div class="col-md-6"><label class="form-label">Salary CSV files</label><input class="form-control" type="file" name="files[]" accept=".csv" multiple required><small class="text-muted">Required: Employee ID, Employee, Gross salary</small></div>
            <div class="col-md-3"><label class="form-label">Effective from</label><input class="form-control" type="date" name="effective_from" value="{{ $date }}" required></div>
            <div class="col-md-3 align-self-center"><button class="btn btn-primary">Preview Import</button></div>
        </form>
        <p class="text-muted mt-2 mb-0">Login accounts are optional. Only employee codes and gross rates are imported. No net salary or payments.</p>
    </div>
    @if($plan)
        <div class="row g-2 mb-3">
            <div class="col"><div class="card card-body"><small>CSV records in preview</small><h5>{{ count($plan['rows']) }}</h5></div></div>
            <div class="col"><div class="card card-body"><small>Ready</small><h5>{{ count($plan['rows'])-$plan['errors'] }}</h5></div></div>
            <div class="col"><div class="card card-body"><small>Blocked</small><h5>{{ $plan['errors'] }}</h5></div></div>
            <div class="col"><div class="card card-body"><small>Gross total</small><h5>₹{{ number_format(array_sum(array_column($plan['rows'],'gross')),2) }}</h5></div></div>
        </div>
        @if($plan['finalized'])
            <div class="alert alert-warning">Finalized months are unchanged: {{ implode(', ', $plan['finalized']) }}</div>
        @endif
        @if(!$reviewed)
            <div class="alert alert-info">Verify matches. Select an existing employee, skip a row, or explicitly select Create Employee and enter the actual joining date. New employees do not receive login accounts.</div>
            <form action="{{ route('hr-payroll.gross-import.preview') }}" method="POST">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <input id="grossRowsSearch" class="form-control" style="max-width:350px" placeholder="Search CSV name or employee code">
                    <button type="button" id="grossSelectReady" class="btn btn-outline-primary">Select ready rows only</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-bordered align-middle" id="grossRows">
                        <thead><tr><th>CSV employee</th><th>Code</th><th>Gross</th><th>Current match / status</th><th>Action / employee search</th><th>Joining date (new only)</th></tr></thead>
                        <tbody>
                        @foreach($plan['rows'] as $i=>$row)
                            <tr data-ready="{{ $row['error'] ? '0' : '1' }}" data-search="{{ mb_strtolower($row['name'].' '.$row['code']) }}">
                                <td>{{ $row['name'] }}</td><td>{{ $row['code'] }}</td><td>{{ $row['gross'] }}</td>
                                <td>{{ $row['employee_name'] ?? 'Not matched' }}<br><span class="badge bg-{{ $row['error'] ? 'danger' : 'success' }}">{{ $row['error'] ?? ($row['user_id'] ? 'Ready' : 'Ready — no login') }}</span></td>
                                <td style="min-width:250px">
                                    <input type="text" class="form-control form-control-sm employee-filter mb-1" placeholder="Search existing name/code">
                                    <select name="choices[{{ $i }}]" class="form-select form-select-sm employee-choice">
                                        <option value="skip" @selected($row['error'])>Skip</option>
                                        @if(!$row['error'])
                                            <option value="auto" selected>Use verified match</option>
                                        @endif
                                        <option value="create">Create new employee</option>
                                        @foreach($employees as $employee)
                                            <option value="{{ $employee->id }}">{{ $employee->name }} — {{ $employee->employee_code }}{{ $employee->status !== 'active' || $employee->skip_salary_generation ? ' (excluded)' : '' }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input class="form-control form-control-sm joining-date" type="date" name="joining[{{ $i }}]" disabled></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <button class="btn btn-primary">Review Selected Employees</button>
            </form>
            <script>
                document.querySelectorAll('.employee-filter').forEach(function(input){
                    const select=input.parentElement.querySelector('.employee-choice');
                    input.addEventListener('input',function(){
                        const term=input.value.toLowerCase();
                        Array.from(select.options).forEach(function(opt){
                            opt.hidden=/^\d+$/.test(opt.value)&&!opt.text.toLowerCase().includes(term)&&!opt.selected;
                        });
                    });
                });
                document.querySelectorAll('.employee-choice').forEach(function(select){
                    select.addEventListener('change',function(){
                        const field=select.closest('tr').querySelector('.joining-date');
                        field.disabled=select.value!=='create';field.required=!field.disabled;
                    });
                });
                document.getElementById('grossRowsSearch').addEventListener('input',function(){
                    const term=this.value.toLowerCase();
                    document.querySelectorAll('#grossRows tbody tr').forEach(function(row){row.hidden=!row.dataset.search.includes(term);});
                });
                document.getElementById('grossSelectReady').addEventListener('click',function(){
                    document.querySelectorAll('#grossRows tbody tr').forEach(function(row){
                        const select=row.querySelector('.employee-choice');
                        select.value=row.dataset.ready==='1'?'auto':'skip';select.dispatchEvent(new Event('change'));
                    });
                });
            </script>
        @else
            <div class="alert alert-info">{{ $skipped }} skipped records will not be changed. Effective date: {{ $date }}.</div>
            <div class="table-responsive"><table class="table table-striped table-bordered">
                <thead><tr><th>CSV name</th><th>ERP employee</th><th>Old code</th><th>New code</th><th>Old gross</th><th>New gross</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($plan['rows'] as $row)
                    <tr><td>{{ $row['name'] }}</td><td>{{ $row['employee_name'] ?? '—' }} @if($row['create']) (New, joined {{ $row['joining_date'] }}) @endif</td><td>{{ $row['old_code'] ?? '—' }}</td><td>{{ $row['code'] }}</td><td>{{ $row['old_gross'] ?? '—' }}</td><td>{{ $row['gross'] }}</td><td>{{ $row['error'] ?? ($row['change'] ? 'Ready' : 'Unchanged') }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
            @if($plan['errors'])
                <div class="alert alert-danger">Blocked selected rows remain. Upload again and resolve or skip them. No records have changed.</div>
            @elseif($plan['changes'])
                <form method="POST" action="{{ route('hr-payroll.gross-import.apply') }}" class="card card-body">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="form-check mb-2"><input type="checkbox" name="confirm" value="1" id="confirm" class="form-check-input" required><label for="confirm" class="form-check-label">I verified the selected employee matches, any new employee names and joining dates, codes, gross amounts and effective date {{ $date }}.</label></div>
                    <div><button class="btn btn-success">Confirm &amp; Apply Selected</button></div>
                </form>
            @endif
        @endif
    @endif
</div>
@endsection
