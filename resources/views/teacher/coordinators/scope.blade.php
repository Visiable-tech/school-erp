@extends('layouts.admin')
@section('title','Coordinator Scope')
@section('content')
<div class="container-fluid py-3"><h3>Coordinator Monitoring Scope</h3><p>{{ $a?->designation??'Super Admin' }}</p><a href="{{ route('teacher.dashboard') }}" class="btn btn-outline-success mb-3">My Teaching Dashboard</a><form method="GET" class="mb-3"><select name="academic_year_id" class="form-select" onchange="this.form.submit()">@foreach($years as $y)<option value="{{ $y->id }}" @selected($year==$y->id)>{{ $y->name }}</option>@endforeach</select></form><div class="card"><div class="card-body"><h5>Authorized sections ({{ $sections->count() }})</h5><table class="table table-striped"><thead><tr><th>Class</th><th>Section</th></tr></thead><tbody>@forelse($sections as $s)<tr><td>{{ $s->class_name }}</td><td>{{ $s->name }}</td></tr>@empty<tr><td colspan="2">No active sections in scope.</td></tr>@endforelse</tbody></table></div></div></div>
@endsection
