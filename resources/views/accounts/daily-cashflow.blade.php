@extends('accounts.shell')
@section('accounts_content')
<style>@media print{body *{visibility:hidden} #daily-print,#daily-print *{visibility:visible} #daily-print{position:absolute;top:0;left:0;width:100%;background:white} @page{size:landscape}}</style>
<h4>Daily Income &amp; Expense Register</h4>
<form method="GET" action="{{ route('accounts.daily-cashflow') }}" class="row g-2 mb-3">
<div class="col-md-2"><label>From</label><input class="form-control" type="date" name="from" value="{{ $from }}" required></div>
<div class="col-md-2"><label>To</label><input class="form-control" type="date" name="to" value="{{ $to }}" required></div>
<div class="col-md-2"><label>Type</label><select class="form-select" name="type">@foreach(['all'=>'All','income'=>'Income','expense'=>'Outflow'] as $k=>$label)<option value="{{ $k }}" @selected(($v['type']??'all')===$k)>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-3"><label>Payment mode / recorded account</label><select class="form-select" name="mode"><option value="">All</option>@foreach($modes as $m)<option @selected(($v['mode']??'')===$m)>{{ $m }}</option>@endforeach</select></div>
<div class="col-md-3"><label>Search student / admission / reference / vendor</label><input class="form-control" name="search" value="{{ $v['search']??'' }}"></div>
<div class="col-12"><button class="btn btn-success">Filter</button> <a class="btn btn-outline-secondary" href="{{ route('accounts.daily-cashflow') }}">Today</a> <a class="btn btn-outline-secondary" href="{{ route('accounts.daily-cashflow',['from'=>now()->subDay()->toDateString(),'to'=>now()->subDay()->toDateString()]) }}">Yesterday</a> <a class="btn btn-outline-secondary" href="{{ route('accounts.daily-cashflow',['from'=>now()->startOfMonth()->toDateString(),'to'=>now()->toDateString()]) }}">This month</a> <button name="format" value="xlsx" class="btn btn-outline-success">Excel</button> <button type="button" onclick="window.print()" class="btn btn-outline-secondary">Print / Save PDF</button></div></form>
<div id="daily-print"><h5>{{ $from }} to {{ $to }}</h5><p class="small text-muted">{{ $note }}</p>
<div class="row g-3 mb-3">@foreach(['Total Income'=>$income,'Total Outflow'=>$expense,'Net Cash Flow'=>$income-$expense] as $label=>$n)<div class="col-md-4"><div class="card p-3"><small>{{ $label }}</small><h4>₹{{ number_format($n,2) }}</h4></div></div>@endforeach</div>
<div class="card p-3 mb-3"><h5>Date-wise Summary</h5><div class="table-responsive"><table class="table table-bordered table-sm"><thead><tr><th>Date</th><th>Income</th><th>Outflow</th><th>Net</th></tr></thead><tbody>@forelse($days as $date=>$d)<tr><td>{{ $date }}</td><td>{{ number_format($d['income'],2) }}</td><td>{{ number_format($d['expense'],2) }}</td><td>{{ number_format($d['income']-$d['expense'],2) }}</td></tr>@empty<tr><td colspan="4">No transactions</td></tr>@endforelse</tbody></table></div></div>
<div class="card p-3"><h5>Transactions</h5><div class="table-responsive"><table class="table table-bordered table-striped table-sm"><thead><tr><th>Date</th><th>Category</th><th>Reference</th><th>Student / Class &amp; Section</th><th>Fee Component / Expense Head / Vendor</th><th>Mode / Account</th><th>Income</th><th>Outflow</th></tr></thead><tbody>@forelse($rows as $x)<tr><td>{{ $x['date'] }}</td><td>{{ $x['category'] }}</td><td class="text-nowrap">{{ $x['reference'] }}</td>
<td>
    @if($x['student_name'] || $x['admission_no'] || $x['class_name'] || $x['section_name'])
        <div class="fw-semibold">{{ $x['student_name'] ?? 'Not recorded' }}</div>
        @if($x['admission_no'])
            <div class="small text-muted">{{ $x['admission_no'] }}</div>
        @endif
        <div class="small text-nowrap">Class: {{ $x['class_name'] ?? '—' }} / Sec: {{ $x['section_name'] ?? '—' }}</div>
    @elseif(in_array($x['category'],['Student fees','Fee refund'],true))
        <span class="text-muted">Not recorded</span>
    @else
        <span class="text-muted">—</span>
    @endif
</td>
<td>{{ $x['component'] }}</td><td>{{ $x['mode'] }}</td><td class="text-success">{{ number_format($x['income'],2) }}</td><td class="text-danger">{{ number_format($x['expense'],2) }}</td></tr>@empty<tr><td colspan="8">No transactions</td></tr>@endforelse</tbody><tfoot><tr><th colspan="6">Total</th><th>{{ number_format($income,2) }}</th><th>{{ number_format($expense,2) }}</th></tr></tfoot></table></div></div></div>
@endsection
