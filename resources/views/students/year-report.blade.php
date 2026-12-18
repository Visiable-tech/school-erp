@extends('layouts.admin')
@section('title', 'Year-wise Student Report')
@section('content')
<div class="container-fluid">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h4 class="mb-0">Year-wise Student Report</h4>
        <a class="btn btn-outline-secondary" href="{{ route('students.index') }}">Student List</a>
    </div>
    <form method="GET" action="{{ route('students.year-report') }}" class="card card-body mb-3">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="basis" class="form-label">Report Type</label>
                <select id="basis" name="basis" class="form-select">
                    <option value="enrollment" @selected($basis==='enrollment')>Enrollment Year</option>
                    <option value="admission" @selected($basis==='admission')>Admission Year</option>
                </select>
            </div>
            <div class="col-md-3">
                <label for="academic_year_id" class="form-label">Academic Year</label>
                <select id="academic_year_id" name="academic_year_id" class="form-select" required>
                    @foreach($years as $y)
                        <option value="{{ $y->id }}" @selected((int)$year->id === (int)$y->id)>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="school_class_id" class="form-label">Class</label>
                <select id="school_class_id" name="school_class_id" class="form-select">
                    <option value="">All Classes</option>
                    @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected((string)($filters['school_class_id']??'') === (string)$class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="search" class="form-label">Search</label>
                <input id="search" name="search" type="search" class="form-control" value="{{ $filters['search']??'' }}" placeholder="Name, admission no., roll no.">
            </div>
            <div class="col-12 d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit">View Students</button>
                <button class="btn btn-outline-success" name="format" value="csv" type="submit">Export CSV</button>
                <a href="{{ route('students.year-report') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </form>
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    <div class="alert alert-light border">
        @if($basis==='admission')
            Admission Year uses recorded admission numbers ({{ $admissionPrefix }}…). Class and section show the current enrollment, not the historical admission class. Unresolved admission numbers remain in their recorded year.
        @else
            Enrollment Year uses actual student enrollment records for the selected session, including historical records where they exist.
        @endif
    </div>
    <div class="card">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <strong>{{ $basis==='admission'?'Admission Year':'Enrollment Year' }}: {{ $year->name }}</strong>
                <div class="small text-muted">Showing {{ $rows->firstItem()??0 }}–{{ $rows->lastItem()??0 }} of {{ $rows->total() }} records</div>
            </div>
            <span class="badge bg-primary fs-6">{{ $rows->total() }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>#</th><th>Admission No.</th><th>Student Name</th><th>Gender</th><th>Admission Date</th>
                    @if($basis==='admission')
                        <th>Admission Year</th><th>Current Enrollment Year</th>
                    @else
                        <th>Enrollment Year</th>
                    @endif
                    <th>Class</th><th>Section</th><th>Roll</th><th>Enrollment Status</th><th>Student Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>{{ $rows->firstItem()+$loop->index }}</td>
                            <td><a href="{{ route('students.show',$row->student_id) }}">{{ $row->admission_no }}</a></td>
                            <td class="fw-semibold">{{ $row->student_name }}</td>
                            <td>{{ $row->gender??'—' }}</td>
                            <td>{{ $row->admission_date??'—' }}</td>
                            @if($basis==='admission')
                                <td>{{ $year->name }}</td>
                            @endif
                            <td>{{ $row->enrollment_year??'—' }}</td>
                            <td>{{ $row->class_name??'—' }}</td>
                            <td>{{ $row->section_name??'—' }}</td>
                            <td>{{ $row->roll_no??'—' }}</td>
                            <td>{{ $row->enrollment_status ? ucfirst($row->enrollment_status) : 'Not recorded' }}</td>
                            <td>@if($row->student_status)<span class="badge bg-success">Active</span>@else<span class="badge bg-secondary">Inactive</span>@endif</td>
                            <td><a class="btn btn-sm btn-outline-primary" href="{{ route('students.show',$row->student_id) }}">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $basis==='admission'?13:12 }}" class="text-center py-4 text-muted">No matching student records for this selection.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $rows->links() }}</div>
    </div>
</div>
@endsection
