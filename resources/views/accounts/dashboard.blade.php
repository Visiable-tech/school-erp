@extends('accounts.shell')
@section('title','Financial Control Centre')
@section('accounts_content')
@php
$money=static fn($n)=>'₹'.number_format((float)$n,2);
$totalOut=$paid+$vendorPaid+$salaryPaid;
$cards=[['Total Fee Demand',$feeSummary->demand,'bi-database','#e8f7ef','#087b45'],['Fees Collected',$income,'bi-wallet2','#e8f8f5','#008577'],['Outstanding Fees',$feeSummary->outstanding,'bi-exclamation-triangle','#fff0f1','#c82d43'],['Recorded Payments',$totalOut,'bi-cash-stack','#edf5ff','#246bc2'],['Salary Paid',$salaryPaid,'bi-people','#f3edff','#7950c5'],['Ledger Cash & Bank',$bankRows->sum('balance'),'bi-bank','#fff6df','#a77900']];
@endphp
<div class="finance-centre">
<div class="mb-3"><h3 class="fw-bold mb-1">Financial Control Centre</h3><div class="text-muted">Accounts Dashboard / Income / Expenses / Payables</div></div>
@include('accounts.filters')
<div class="row g-2 mb-3">@foreach($cards as [$label,$value,$icon,$bg,$color])<div class="col-6 col-md-4 col-xxl-2"><div class="fc-kpi h-100" style="background:{{ $bg }};color:{{ $color }}"><i class="bi {{ $icon }} fs-4"></i><div class="small fw-semibold">{{ $label }}</div><div class="fs-5 fw-bold text-break">{{ $money($value) }}</div></div></div>@endforeach</div>
<div class="fc-panel mb-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h6 class="mb-0">Opening Balance &amp; Additional Receipts</h6>
        @can('accounts.ledger.view')
            <div class="d-flex gap-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('accounts.cash-documents.opening') }}">Opening Balances</a><a class="btn btn-sm btn-outline-success" href="{{ route('accounts.cash-documents.receipts') }}">Other Receipts</a></div>
        @endcan
    </div>
    <div class="row g-2 mt-2">
        @foreach(['Opening cash & bank (posted ledger)'=>$openingBalance,'Other income (net)'=>$extra->get('income',0),'Capital received (net)'=>$extra->get('capital',0),'Loans received (net)'=>$extra->get('loan',0)] as $label=>$value)
            <div class="col-md-3"><div class="bg-light rounded p-3"><small>{{ $label }}</small><div class="fw-bold fs-5">{{ $money($value) }}</div></div></div>
        @endforeach
    </div>
    <small class="text-muted">Net posted additional receipts less reversals, in selected dates and session. Opening is posted cash/bank ledger at the start of the selected period, including initial openings dated that day. Capital and loans are not income.</small>
</div>
<div class="row g-3 mb-3">
<div class="col-xl-5"><div class="fc-panel h-100"><h6>Income vs Expense Trend</h6><div style="height:240px"><canvas id="fcTrend"></canvas></div><small class="text-muted">Gross fee receipts vs recorded payments</small></div></div>
<div class="col-xl-3"><div class="fc-panel h-100"><h6>Financial Summary</h6>@foreach(['Gross fee receipts'=>$income,'Recorded payments'=>$totalOut,'Receipts less payments'=>$income-$totalOut] as $label=>$value)<div class="bg-light rounded p-3 mb-2"><small>{{ $label }}</small><div class="fw-bold fs-5">{{ $money($value) }}</div></div>@endforeach</div></div>
<div class="col-xl-4"><div class="fc-panel h-100"><h6>Expense Breakdown</h6><div style="height:240px"><canvas id="fcExpenses"></canvas></div></div></div>
</div>
<div class="row g-3 mb-3"><div class="col-xl-7"><div class="fc-panel h-100"><h6>Fee Collection Summary — Full Academic Year</h6><div class="table-responsive"><table class="table table-sm table-hover align-middle"><thead><tr><th>Component</th><th class="text-end">Demand</th><th class="text-end">Paid</th><th class="text-end">Outstanding</th></tr></thead><tbody>@forelse($components as $c)<tr><td>{{ $c->fee_head_name }}</td><td class="text-end">{{ $money($c->demand) }}</td><td class="text-end text-success">{{ $money($c->collected) }}</td><td class="text-end">{{ $money($c->outstanding) }}</td></tr>@empty<tr><td colspan="4">No compiled fees.</td></tr>@endforelse</tbody><tfoot class="table-success"><tr><th>Total</th><th class="text-end">{{ $money($feeSummary->demand) }}</th><th class="text-end">{{ $money($feeSummary->collected) }}</th><th class="text-end">{{ $money($feeSummary->outstanding) }}</th></tr></tfoot></table></div></div></div>
<div class="col-xl-5"><div class="fc-panel mb-3"><h6>Bank & Cash Position — Posted Ledger</h6>@forelse($bankRows as $b)<div class="d-flex justify-content-between border-bottom py-2"><span>{{ $b->name }}</span><strong>{{ $money($b->balance) }}</strong></div>@empty<p class="text-muted">No ledger accounts configured.</p>@endforelse</div><div class="fc-panel"><h6>Vendor & Expense Alerts</h6><div class="d-flex justify-content-between py-2"><span>Vendor outstanding (full year)</span><strong>{{ $money($vendorDue) }}</strong></div><div class="d-flex justify-content-between py-2"><span>Unpaid expense requests</span><strong>{{ $money($pending) }}</strong></div></div></div></div>
<div class="row g-3 mb-3"><div class="col-lg-6"><div class="fc-panel h-100"><h6>Recent Fee Receipts</h6><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Date</th><th>Receipt</th><th class="text-end">Amount</th></tr></thead><tbody>@forelse($recentReceipts as $r)<tr><td>{{ $r->payment_date }}</td><td>{{ $r->receipt_no }}</td><td class="text-end text-success">{{ $money($r->total_amount) }}</td></tr>@empty<tr><td colspan="3">No receipts.</td></tr>@endforelse</tbody></table></div></div></div><div class="col-lg-6"><div class="fc-panel h-100"><h6>Recent Expense Payments</h6><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Date</th><th>Payee</th><th class="text-end">Amount</th></tr></thead><tbody>@forelse($recent as $p)<tr><td>{{ $p->payment_date }}</td><td><a href="{{ route('accounts.voucher',$p->expense_id) }}">{{ $p->payee }}</a></td><td class="text-end">{{ $money($p->amount) }}</td></tr>@empty<tr><td colspan="3">No payments.</td></tr>@endforelse</tbody></table></div></div></div></div>
<div class="fc-panel mb-3"><h6>Quick Actions</h6><div class="row g-2">@foreach([['New Receipt','fee-receipts.create','fee-collection.create','bi-receipt'],['Expenses','accounts.expenses','accounts.view','bi-wallet'],['Vendor Payments','accounts.vendors.index','accounts.view','bi-building'],['Salary Payments','accounts.salary.index','accounts.salary.view','bi-people'],['Ledger','accounts.ledger.index','accounts.ledger.view','bi-bank'],['Reports & MIS','accounts.reports.index','accounts.reports.view','bi-bar-chart']] as [$label,$route,$permission,$icon])@if(Route::has($route) && auth()->user()->can($permission))<div class="col-6 col-md-4 col-xl-2"><a class="btn btn-outline-success w-100 py-3" href="{{ route($route) }}"><i class="bi {{ $icon }} d-block fs-4"></i>{{ $label }}</a></div>@endif @endforeach</div></div>
<div class="alert alert-light border small">Fee demand and outstanding reflect current full-year compiled dues, not historical balances. Receipts and payments follow selected dates; the original fee/payment summary excludes refunds and additional receipts, which are shown separately. Ledger balances include posted manual journals through the end date and are not reconciled bank balances. Do not add ledger and operational totals.</div>
</div>
@endsection
@push('styles')
<style>.finance-centre .fc-panel,.finance-centre .fc-kpi{border:1px solid #e0e8e3;border-radius:12px;padding:16px;box-shadow:0 2px 5px #00000008}.finance-centre .fc-panel{background:#fff}.finance-centre h6{font-weight:700;color:#075a37;margin-bottom:14px}.finance-centre thead{background:#f1f5f3}.finance-centre td,.finance-centre th{font-size:.85rem}</style>
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js"></script>
<script>if(window.Chart){const trend=@json($trend);new Chart(document.getElementById('fcTrend'),{type:'bar',data:{labels:trend.map(x=>x.label),datasets:[{label:'Receipts',data:trend.map(x=>x.income),backgroundColor:'#078344'},{label:'Payments',data:trend.map(x=>x.expense),backgroundColor:'#efa126'}]},options:{responsive:true,maintainAspectRatio:false}});const heads=@json($heads);new Chart(document.getElementById('fcExpenses'),{type:'doughnut',data:{labels:[...heads.map(x=>x.name),'Vendor payments','Salary payments'],datasets:[{data:[...heads.map(x=>Number(x.total)),@json((float)$vendorPaid),@json((float)$salaryPaid)],backgroundColor:['#078344','#287ad7','#efa126','#8554d8','#e64c65','#008d80','#94a3b8']}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}}}});}</script>
@endpush
