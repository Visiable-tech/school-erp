@extends('layouts.admin')
@section('title',$group[0])
@section('content')
<div class="container-fluid py-3"><div class="p-4 bg-white rounded-4 border mb-3"><a href="{{ route('academic-management.dashboard') }}" class="text-success">Academic Management</a><h3 class="mt-2">{{ $group[0] }}</h3><p class="text-muted mb-0">Open an existing academic workspace.</p></div><div class="row g-3">
@php $available=collect($group[1])->filter(fn($x)=>\Illuminate\Support\Facades\Route::has($x[0]) && (!$x[2] || auth()->user()->can($x[2]))); @endphp
@forelse($available as $entry)<div class="col-md-4"><a class="card h-100 p-4 text-decoration-none text-success border shadow-sm" href="{{ route($entry[0]) }}"><i class="bi bi-journal-bookmark fs-2"></i><strong>{{ $entry[1] }}</strong><small>Open workspace</small></a></div>@empty<div class="col-12"><div class="alert alert-light border">No accessible workflow is configured for this section yet.</div></div>@endforelse
</div></div>@endsection