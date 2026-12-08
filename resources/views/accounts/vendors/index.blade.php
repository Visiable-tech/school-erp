@extends('accounts.shell')
@section('accounts_content')
<h4>Vendor List</h4>
@can('accounts.vendor.manage')<div class="card card-body mb-3"><h5>Add vendor</h5><form method="POST" action="{{ route('accounts.vendors.store') }}">@csrf @include('accounts.vendors.form')</form></div>@endcan
<form class="d-flex gap-2 mb-3"><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search vendor"><button class="btn btn-outline-success">Search</button></form><div class="table-responsive"><table class="table table-bordered table-hover"><thead><tr><th>Name</th><th>Category</th><th>Phone</th><th>Status</th><th>Action</th></tr></thead><tbody>@forelse($vendors as $vendor)<tr><td>{{ $vendor->name }}</td><td>{{ $vendor->category }}</td><td>{{ $vendor->phone }}</td><td>{{ $vendor->active?'Active':'Inactive' }}</td><td>@can('accounts.vendor.manage')
<a class="btn btn-sm btn-outline-primary" href="{{ route('accounts.vendors.edit',$vendor->id) }}">Edit</a>
@if(!$vendor->invoice_count)<form class="d-inline" method="POST" action="{{ route('accounts.vendors.destroy',$vendor->id) }}" onsubmit="return confirm('Delete this vendor?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>@else<span class="text-muted small">History exists</span>@endif
@endcan</td></tr>@empty<tr><td colspan="5">No vendors.</td></tr>@endforelse</tbody></table></div>{{ $vendors->links() }}
@endsection
