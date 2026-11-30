@extends('layouts.admin')

@section('title', 'Edit Section Group')

@section('content')
@include('academic-management.page-style')


<div class="d-flex justify-content-between align-items-center mb-4">

    <div>

        <h4 class="mb-1">
            Edit Section Group
        </h4>

        <div class="text-muted">
            Update group and section assignments
        </div>

    </div>

    <a
        href="{{ route('section-groups.index') }}"
        class="btn btn-outline-secondary"
    >
        <i class="bi bi-arrow-left"></i>
        Back
    </a>

</div>


<div class="card border-0 shadow-sm">

    <div class="card-header bg-white py-3">
        <strong>Section Group Details</strong>
    </div>

    <div class="card-body">

        <form
            method="POST"
            action="{{ route(
                'section-groups.update',
                $sectionGroup
            ) }}"
        >

            @csrf
            @method('PUT')

            @include('section-groups._form')


            <div class="border-top pt-3 mt-4">

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    <i class="bi bi-check-lg"></i>
                    Update Section Group
                </button>

                <a
                    href="{{ route('section-groups.index') }}"
                    class="btn btn-light ms-2"
                >
                    Cancel
                </a>

            </div>

        </form>

    </div>

</div>


@include('section-groups._script')

@endsection