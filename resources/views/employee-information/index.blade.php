@extends('layouts.admin')
@section('content')
<div class="container-fluid py-3"><div class="d-flex justify-content-between mb-3"><h4>Employee List</h4><a href="{{ route('employee-info.create') }}" class="btn btn-primary">Add Employee</a></div>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
<form method="GET" class="row g-2 mb-3 align-items-end">
    <div class="col-md-4"><label class="form-label">Employee</label><input name="search" value="{{ request('search') }}" class="form-control" placeholder="Name or employee code"></div>
    <div class="col-md-3"><label class="form-label">Department</label><select name="department" class="form-select"><option value="">All Departments</option>@foreach($departments as $department)<option value="{{ $department }}" @selected(request('department') === $department)>{{ $department }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select"><option value="">All Statuses</option>@foreach(['active','suspended','relieved','resigned'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div>
    <div class="col-md-2 d-flex gap-2"><button class="btn btn-outline-primary">Search</button><a href="{{ url()->current() }}" class="btn btn-outline-secondary">Clear</a></div>
</form>
<div class="small text-muted mb-2">Total matching employees: {{ $employees->total() }}</div>
<div class="card"><div class="table-responsive"><table class="table table-bordered table-striped table-hover mb-0"><thead class="table-light"><tr><th>#</th><th>Code</th><th>Employee</th><th>Department</th><th>Designation</th><th>Gender</th><th>Joining</th><th>Status</th><th>Action</th></tr></thead><tbody>@forelse($employees as $e)<tr><td>{{ $employees->firstItem()+$loop->index }}</td><td>{{ $e->employee_code }}</td><td>{{ $e->name }}</td><td>{{ $e->department }}</td><td>{{ $e->designation }}</td><td>{{ $e->gender }}</td><td>{{ $e->joining_date?->format('d M Y') }}</td><td>{{ ucfirst($e->status) }}</td><td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="{{ route('employee-info.edit',$e->id) }}">Edit</a><form method="POST" action="{{ route('employee-info.destroy',$e->id) }}" class="d-inline" onsubmit="return confirm('Delete this employee?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>@empty<tr><td colspan="9" class="text-center text-muted">No employees found</td></tr>@endforelse</tbody></table></div></div><div class="mt-3">{{ $employees->links() }}</div></div>
@endsection
