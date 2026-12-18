@extends('accounts.shell')
@section('accounts_content')
<h3>Fund Transfer / Contra Entry</h3>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ implode(' | ',$errors->all()) }}</div>@endif
<p class="text-muted">Balances are posted ERP ledger balances, not verified bank balances. Transfers require independent journal approval.</p>
<div class="row g-2 mb-3">@foreach($accounts as $a)<div class="col-md-3"><div class="card card-body"><small>{{ $a->name }}</small>
@if($hasSchoolBanks && !$selectable->has($a->id))
<small class="text-secondary">{{ $a->school_account_id ? 'Inactive linked account' : 'Unmapped ledger (not selectable for transfers)' }}</small>
@endif
<h5>₹{{ number_format($balances[$a->id]??0,2) }}</h5><a href="{{ route('accounts.ledger.book',$a->id) }}">View ledger</a></div></div>@endforeach</div>
@if($hasSchoolBanks && $accounts->where('type','bank')->whereNull('school_account_id')->isNotEmpty())
<div class="alert alert-warning">Unmapped bank ledgers remain in the register for reconciliation; they cannot be selected for new fund transfers.</div>
@endif
@if($hasSchoolBanks && $selectable->where('type','bank')->isEmpty())
<div class="alert alert-warning">No active linked school bank accounts. Ask your administrator to synchronize School Accounts with the ledger.</div>
@endif
@can('accounts.ledger.create')
<form class="card card-body mb-3" method="POST" enctype="multipart/form-data" action="{{ route('accounts.transfers.store') }}">@csrf<input type="hidden" name="token" value="{{ old('token',(string)\Illuminate\Support\Str::uuid()) }}"><h5>New Fund Transfer</h5><div class="row g-3">
<div class="col-md-3"><label>Transfer date</label><input class="form-control" type="date" name="transfer_date" value="{{ old('transfer_date',now()->toDateString()) }}" required></div>
@foreach(['from_account_id'=>'Transfer From','to_account_id'=>'Transfer To'] as $key=>$label)<div class="col-md-3"><label>{{ $label }}</label><select class="form-select" name="{{ $key }}" required><option value="">Select account</option>@foreach($selectable as $a)<option value="{{ $a->id }}" @selected(old($key)==$a->id)>{{ $a->name }} ({{ $a->code }})</option>@endforeach</select></div>@endforeach
<div class="col-md-3"><label>Amount (₹)</label><input class="form-control" name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount') }}" required></div><div class="col-md-3"><label>Mode</label><select name="mode" class="form-select">@foreach(['NEFT','RTGS','IMPS','UPI','Cheque','Cash','Internal'] as $m)<option @selected(old('mode')===$m)>{{ $m }}</option>@endforeach</select></div><div class="col-md-3"><label>UTR / Reference</label><input class="form-control" name="reference" maxlength="100" value="{{ old('reference') }}"></div><div class="col-md-6"><label>Remarks</label><input class="form-control" name="remarks" maxlength="180" value="{{ old('remarks') }}"></div><div class="col-md-6"><label>Supporting document (PDF / image)</label><input class="form-control" type="file" name="document" accept=".pdf,.jpg,.jpeg,.png"></div><div class="col-12"><button class="btn btn-primary">Submit for approval</button></div></div></form>
@endcan
<div class="card card-body"><h5>Transfer Register</h5><form class="row g-2 mb-3"><div class="col-md-3"><input type="date" name="from" class="form-control" value="{{ request('from') }}"></div><div class="col-md-3"><input type="date" name="to" class="form-control" value="{{ request('to') }}"></div><div class="col-md-3"><select name="account" class="form-select"><option value="">All accounts</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected(request('account')==$a->id)>{{ $a->name }}</option>@endforeach</select></div><div class="col"><button class="btn btn-primary">Filter</button></div></form><div class="table-responsive"><table class="table table-bordered table-striped"><thead><tr><th>Voucher</th><th>Date</th><th>From</th><th>To</th><th>Amount</th><th>Reference</th><th>Action</th></tr></thead><tbody>@forelse($rows as $t)<tr><td>CV-{{ $t->id }}</td><td>{{ $t->transfer_date }}</td><td>{{ $accounts[$t->from_account_id]->name??'Unavailable' }}</td><td>{{ $accounts[$t->to_account_id]->name??'Unavailable' }}</td><td>₹{{ number_format($t->amount,2) }}</td><td>{{ $t->reference }}</td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('accounts.transfers.show',$t->id) }}">Voucher / Status</a></td></tr>@empty<tr><td colspan="7" class="text-center">No transfers</td></tr>@endforelse</tbody></table></div>{{ $rows->links() }}</div>
@endsection
