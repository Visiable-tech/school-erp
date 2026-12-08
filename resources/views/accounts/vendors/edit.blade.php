@extends('accounts.shell')
@section('accounts_content')
<a href="{{ route('accounts.vendors.index') }}">Back to Vendor List</a>
<h4>Edit Vendor</h4><div class="card card-body"><form method="POST" action="{{ route('accounts.vendors.update',$vendor->id) }}">@csrf @method('PUT') @include('accounts.vendors.form')</form></div>
@endsection
