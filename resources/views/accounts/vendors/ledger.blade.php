@extends('accounts.shell')
@section('accounts_content')
<a href="{{ route('accounts.vendors.payments') }}">Back to Vendor Payments</a><h4>{{ $vendor->name }} — Vendor ledger</h4>
@can('accounts.vendor.manage')<details class="card card-body mb-3"><summary>Edit vendor</summary><form method="POST" action="{{ route('accounts.vendors.update',$vendor->id) }}">@csrf @method('PUT') @include('accounts.vendors.form')</form></details>@endcan
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="row g-3 mb-3">@foreach(['Total bills'=>$total,'Total paid'=>$paid,'Closing balance'=>$total-$paid] as $label=>$value)<div class="col-md-4"><div class="card card-body"><small>{{ $label }}</small><h4>₹{{ number_format(abs($value),2) }} @if($label==='Closing balance'){{ $value>0?'Cr':($value<0?'Dr':'') }}@endif</h4></div></div>@endforeach</div>
@php
$canBill = auth()->user()->can('accounts.vendor.invoice');
$canPay = auth()->user()->can('accounts.vendor.pay');
@endphp
@if($vendor->active && ($canBill || $canPay))
<div class="card card-body mb-3">
<h5>New Transaction</h5>
<form method="POST" id="vendor-transaction" action="{{ $canPay ? route('accounts.vendors.on-account',$vendor->id) : route('accounts.vendors.invoice',$vendor->id) }}" data-bill="{{ route('accounts.vendors.invoice',$vendor->id) }}" data-payment="{{ route('accounts.vendors.on-account',$vendor->id) }}">
@csrf
<input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
<div class="row g-3">
<div class="col-md-3"><label for="vendor-type">Transaction type</label><select id="vendor-type" class="form-select">@if($canPay)<option value="payment">Make Payment</option>@endif @if($canBill)<option value="bill">Add Bill</option>@endif</select></div>
<div class="col-md-3"><label>Academic year</label><select name="academic_year_id" class="form-select" required>@foreach($years as $y)<option value="{{ $y->id }}" @selected($y->is_current)>{{ $y->name }}</option>@endforeach</select></div>
<div class="col-md-3"><label>Transaction date</label><input id="vendor-date" class="form-control" type="date" name="{{ $canPay ? 'payment_date' : 'invoice_date' }}" value="{{ now()->toDateString() }}" required></div>
<div class="col-md-3"><label>Amount (₹)</label><input name="amount" class="form-control" type="number" min="0.01" step="0.01" required></div>
@if($canBill)
<div class="col-md-4" data-kind="bill"><label>Invoice number (optional)</label><input name="invoice_number" class="form-control"></div>
<div class="col-md-4" data-kind="bill"><label>Due date (optional)</label><input name="due_date" type="date" class="form-control"></div>
<div class="col-md-4" data-kind="bill"><label>Expense / asset ledger</label><select name="expense_account_id" class="form-select" required><option value="">Select ledger</option>@foreach($expenseAccounts as $a)<option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name }}</option>@endforeach</select></div>
@endif
@if($canPay)
<div class="col-md-4" data-kind="payment"><label>Payment method</label><select name="payment_mode" class="form-select" required>@foreach(['cash','upi','neft','rtgs','imps','bank_transfer','cheque','dd','card','other'] as $m)<option value="{{ $m }}">{{ strtoupper(str_replace('_',' ',$m)) }}</option>@endforeach</select></div>
<div class="col-md-4" data-kind="payment"><label>Paid from</label><select name="account_id" class="form-select" required><option value="">Select cash / bank</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }} ({{ $a->type }})</option>@endforeach</select></div>
<div class="col-md-4" data-kind="payment"><label>Reference (optional)</label><input name="reference" class="form-control"></div>
@endif
<div class="col-12"><label>Description / Narration</label><input id="vendor-narration" name="{{ $canPay ? 'narration' : 'description' }}" class="form-control"></div>
</div><button class="btn btn-success mt-3" id="vendor-save" type="submit">Save Transaction</button>
</form></div>
<script>
(function(){const form=document.getElementById('vendor-transaction'), type=document.getElementById('vendor-type');function sync(){const bill=type.value==='bill';form.action=bill?form.dataset.bill:form.dataset.payment;document.getElementById('vendor-date').name=bill?'invoice_date':'payment_date';document.getElementById('vendor-narration').name=bill?'description':'narration';form.querySelectorAll('[data-kind]').forEach(function(group){const show=group.dataset.kind===type.value;group.classList.toggle('d-none',!show);group.querySelectorAll('input,select').forEach(function(field){field.disabled=!show;});});document.getElementById('vendor-save').textContent=bill?'Save Bill':'Save Payment';}type.addEventListener('change',sync);sync();})();
</script>
@endif
<h5>Transaction Ledger (all years)</h5><div class="table-responsive"><table class="table table-bordered table-hover"><thead><tr><th>Date</th><th>Particulars</th><th>Payment Mode</th><th>Debit (Dr)</th><th>Credit (Cr)</th><th>Balance</th><th>Action</th></tr></thead><tbody>@php $balance=0; @endphp @forelse($entries as $e) @php $balance=round($balance+$e['cr']-$e['dr'],2); @endphp<tr><td>{{ $e['date'] }}</td><td>{{ $e['kind'] }} {{ $e['kind']==='Payment'?($e['payment_no']??('Unnumbered #'.$e['id'])):('#'.$e['id']) }}<br>{{ $e['text'] }}</td><td>{{ strtoupper($e['mode']) }}</td><td>{{ number_format($e['dr'],2) }}</td><td>{{ number_format($e['cr'],2) }}</td><td>{{ number_format(abs($balance),2) }} {{ $balance>0?'Cr':($balance<0?'Dr':'') }}</td><td>@if($e['kind']==='Payment')<a href="{{ route('accounts.vendors.voucher',$e['id']) }}">Print</a>@endif @php $isBill=$e['kind']==='Bill'; $tx=($isBill?$bills:$payments)->firstWhere('id',$e['id']); $url=route('accounts.vendors.transaction.change',[$vendor->id,$isBill?'bill':'payment',$e['id']]); @endphp
<details><summary class="btn btn-sm btn-outline-primary">Edit</summary><form method="POST" action="{{ $url }}">@csrf @method('PUT')
<label>Date</label><input class="form-control" type="date" name="date" value="{{ $e['date'] }}" required>
<label>Amount</label><input class="form-control" type="number" name="amount" min="0.01" step="0.01" value="{{ $tx->amount }}" required>
<label>Narration</label><input class="form-control" name="narration" value="{{ $isBill?$tx->description:$tx->narration }}">
@if(!$isBill)<label>Payment method</label><select class="form-select" name="payment_mode">@foreach(['cash','upi','neft','rtgs','imps','bank_transfer','cheque','dd','card','other'] as $m)<option value="{{ $m }}" @selected($tx->payment_mode===$m)>{{ strtoupper($m) }}</option>@endforeach</select><label>Paid from</label><select class="form-select" name="account_id">@foreach($accounts as $a)<option value="{{ $a->id }}" @selected($tx->account_id==$a->id)>{{ $a->name }}</option>@endforeach</select><label>Reference</label><input class="form-control" name="reference" value="{{ $tx->reference }}">@endif
<label>Reason</label><input class="form-control" name="reason" required><button class="btn btn-primary btn-sm mt-1">Update</button></form></details>
<details><summary class="btn btn-sm btn-outline-danger">Delete</summary><form method="POST" action="{{ $url }}" onsubmit="return confirm('Delete this transaction and its accounting journal?')">@csrf @method('DELETE')<input class="form-control" name="reason" placeholder="Reason for deletion" required><button class="btn btn-danger btn-sm mt-1">Confirm Delete</button></form></details></td></tr>@empty<tr><td colspan="7">No transactions.</td></tr>@endforelse</tbody><tfoot><tr><th colspan="3">Closing Balance</th><th>{{ number_format($paid,2) }}</th><th>{{ number_format($total,2) }}</th><th>{{ number_format(abs($total-$paid),2) }} {{ $total>$paid?'Cr':($total<$paid?'Dr':'') }}</th><th></th></tr></tfoot></table></div>
<p class="text-muted">Payments are on account; invoice-specific balances are not allocated automatically.</p>
<details class="mt-3"><summary>Existing invoice controls (optional)</summary>
<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Invoice / date</th><th>Due date</th><th>Amount</th><th>Paid</th><th>Balance</th><th>Payment Mode</th><th>Status / action</th></tr></thead><tbody>@forelse($bills as $b)<tr><td>{{ $b->invoice_number }}<br>{{ $b->invoice_date }}<br>{{ $b->description }}</td><td>{{ $b->due_date }} @if(in_array($b->status,['approved','partial']) && $b->due_date && $b->due_date<now()->toDateString())<span class="text-danger">Overdue</span>@endif</td><td>₹{{ number_format($b->amount,2) }}</td><td>₹{{ number_format($b->paid,2) }}</td><td>{{ in_array($b->status,['pending','rejected'])?'—':number_format($b->amount-$b->paid,2) }}</td><td>—</td>
<td>{{ ucfirst($b->status) }} {{ $b->review_note }}
@can('accounts.vendor.approve') @if($b->status==='pending')<form method="POST" action="{{ route('accounts.vendors.review',$b->id) }}">@csrf<select name="decision" class="form-select form-select-sm"><option value="approved">Approve</option><option value="rejected">Reject</option></select><label>Expense / asset ledger</label><select name="expense_account_id" class="form-select"><option value="">Select ledger</option>@foreach($expenseAccounts as $a)<option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name }}</option>@endforeach</select><input name="review_note" class="form-control form-control-sm" placeholder="Review note (required for rejection)"><button class="btn btn-sm btn-primary">Review</button></form>@endif @endcan
@include('accounts.vendors.invoice-actions')
@can('accounts.vendor.pay') @if(in_array($b->status,['approved','partial']))<details><summary class="btn btn-sm btn-primary">Pay Now</summary><form method="POST" action="{{ route('accounts.vendors.pay',$b->id) }}">@csrf<input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><label>Amount</label><input class="form-control" name="amount" type="number" step="0.01" min="0.01" max="{{ number_format($b->amount-$b->paid,2,'.','') }}" required><label>Payment date</label><input class="form-control" type="date" name="payment_date" value="{{ now()->toDateString() }}" required><select class="form-select" name="payment_mode">@foreach(['cash','upi','bank_transfer','cheque','card','other'] as $m)<option>{{ $m }}</option>@endforeach</select><label>Paid From</label><select name="account_id" class="form-select" required><option value="">Select cash / bank</option>@foreach($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }} ({{ $a->type }})</option>@endforeach</select><input class="form-control" name="reference" placeholder="Transaction reference"><button class="btn btn-success btn-sm mt-1">Record payment</button></form></details>@endif @endcan</td></tr>@empty<tr><td colspan="7">No invoices.</td></tr>@endforelse</tbody></table></div></details>
@endsection
