@extends('accounts.shell')
@section('accounts_content')
<h4>Vendor Payment Register</h4>
<form class="row g-2 mb-3"><div class="col-md-3"><label>From</label><input type="date" class="form-control" name="from" value="{{ request('from') }}"></div><div class="col-md-3"><label>To</label><input type="date" class="form-control" name="to" value="{{ request('to') }}"></div><div class="col-md-3 align-self-end"><button class="btn btn-success">Filter</button></div></form>
<div class="table-responsive"><table class="table table-bordered table-hover"><thead><tr><th>Date</th><th>Vendor</th><th>Mode</th><th>Payment No.</th><th>Bank / Transaction Reference</th><th>Amount</th><th>Voucher</th></tr></thead><tbody>@forelse($payments as $p)<tr><td>{{ $p->payment_date }}</td><td>{{ $p->vendor_name ?? 'Vendor not recorded' }}</td><td>{{ strtoupper($p->payment_mode) }}</td><td>{{ $p->payment_no ?? ('Unnumbered #'.$p->id) }}</td><td>{{ $p->reference }}</td><td>{{ number_format($p->amount,2) }}</td><td><a href="{{ route('accounts.vendors.voucher',$p->id) }}">Print</a></td></tr>@empty<tr><td colspan="7">No payments.</td></tr>@endforelse</tbody></table></div>{{ $payments->links() }}
@endsection
