@extends('accounts.shell')
@section('accounts_content')
<h4 class="mb-3">Expense Category Management</h4>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any() || $errors->categoryEdit->any())
<div class="alert alert-danger">@foreach(array_merge($errors->all(),$errors->categoryEdit->all()) as $error)<div>{{ $error }}</div>@endforeach</div>
@endif
<div class="card card-body mb-3">
<h5>Add expense category</h5>
<form method="POST" action="{{ route('accounts.categories.store') }}" class="d-flex gap-2">@csrf
<input class="form-control" name="name" required maxlength="150" placeholder="Electricity, stationery, maintenance..." value="{{ $errors->categoryEdit->any() ? '' : old('name') }}"><button class="btn btn-success text-nowrap">Add Category</button></form></div>
<div class="card card-body"><div class="table-responsive"><table class="table table-striped align-middle"><thead><tr><th>Sr. No.</th><th>Category</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($categories as $c)
<tr><td>{{ $loop->iteration }}</td><td>{{ $c->name }}</td><td><span class="badge {{ $c->active ? 'bg-success' : 'bg-secondary' }}">{{ $c->active ? 'Active' : 'Inactive' }}</span></td><td><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#category-edit-{{ $c->id }}" aria-expanded="false" aria-controls="category-edit-{{ $c->id }}">Edit</button></td></tr>
<tr><td colspan="4" class="p-0 border-0"><div class="collapse" id="category-edit-{{ $c->id }}"><form method="POST" action="{{ route('accounts.categories.update',$c->id) }}" class="p-3 row g-2 align-items-end">@csrf @method('PUT')
<div class="col-md-7"><label class="form-label" for="category-name-{{ $c->id }}">Category name</label><input id="category-name-{{ $c->id }}" name="name" class="form-control" value="{{ $c->name }}" required maxlength="150"></div>
<div class="col-md-3"><label class="form-label" for="category-status-{{ $c->id }}">Status</label><select id="category-status-{{ $c->id }}" name="active" class="form-select"><option value="1" @selected($c->active)>Active</option><option value="0" @selected(!$c->active)>Inactive</option></select></div>
<div class="col-md-2"><button class="btn btn-success">Save</button></div></form></div></td></tr>
@empty<tr><td colspan="4" class="text-center">No expense categories found.</td></tr>@endforelse
</tbody></table></div></div>
@endsection
