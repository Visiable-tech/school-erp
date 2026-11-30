@php $amAdmin=auth()->user()?->hasAnyRole(['Admin','Super Admin']); @endphp
<div class="menu-title">Academic Management</div>
@if($amAdmin && \Illuminate\Support\Facades\Route::has('academic-management.dashboard'))
<div class="am-menu"><a href="{{ route('academic-management.dashboard') }}" class="{{ request()->routeIs('academic-management.dashboard')?'active':'' }}"><i class="bi bi-speedometer2"></i> Academic Dashboard</a>
@foreach(config('academic_management',[]) as $key=>$group)
<a href="{{ route('academic-management.workspace',$key) }}" class="{{ request()->route('page')===$key?'active':'' }}"><i class="bi bi-dot"></i>{{ $group[0] }}</a>
@endforeach</div>
@else
{{-- Academic Setup --}}

        <div class="menu-title">
            Academic
        </div>


        <a
            data-bs-toggle="collapse"
            href="#academicSetup">

            <i class="bi bi-building"></i>

            <span class="flex-grow-1">
                Academic Setup
            </span>

            <i class="bi bi-chevron-down"></i>

        </a>


        <div
            class="collapse
            {{ request()->routeIs(
                    'academic-years.*',
                    'wings.*',
                    'school-classes.*',
                    'sections.*',
                    'section-groups.*',
                    'subjects.*',
                    'sections.*',
                    'subjects.*',
                    'class-subjects.*',
                    'calendar-event-types.*',
                    'school-calendar.*'
            ) ? 'show' : '' }}"
            id="academicSetup">

            <div class="sidebar-submenu">

                @can('academic-year.view')

                    <a
                        href="{{ route('academic-years.index') }}"
                        class="{{ request()->routeIs('academic-years.*') ? 'active' : '' }}">

                        Academic Years

                    </a>

                @endcan


                @can('wing.view')

                    <a
                        href="{{ route('wings.index') }}"
                        class="{{ request()->routeIs('wings.*') ? 'active' : '' }}">

                        Wings

                    </a>

                @endcan


                @can('class.view')

                    <a
                        href="{{ route('school-classes.index') }}"
                        class="{{ request()->routeIs('school-classes.*') ? 'active' : '' }}"
                    >
                        Classes
                    </a>

                @endcan

                @can('section.view')

                    <a
                        href="{{ route('sections.index') }}"
                        class="{{ request()->routeIs('sections.*') ? 'active' : '' }}"
                    >
                        Sections
                    </a>

                @endcan

                @can('section-group.view')

                    <a
                        href="{{ route('section-groups.index') }}"
                        class="{{ request()->routeIs('section-groups.*') ? 'active' : '' }}"
                    >
                        Section Groups
                    </a>

                @endcan

                @can('subject.view')

                    <a
                        href="{{ route('subjects.index') }}"
                        class="{{ request()->routeIs('subjects.*') ? 'active' : '' }}"
                    >
                        Subjects
                    </a>

                @endcan

                @can('class-subject.view')

                    <a
                        href="{{ route('class-subjects.index') }}"
                        class="{{ request()->routeIs('class-subjects.*') ? 'active' : '' }}"
                    >
                        Class Subject Mapping
                    </a>

                @endcan

                @can('calendar.view')

                    <a
                        href="{{ route('calendar-event-types.index') }}"
                        class="{{ request()->routeIs('calendar-event-types.*') ? 'active' : '' }}"
                    >
                        Calendar Event Types
                    </a>

                @endcan

                @can('calendar.view')

                    <a
                        href="{{ route('school-calendar.index') }}"
                        class="{{ request()->routeIs('school-calendar.*') ? 'active' : '' }}"
                    >
                        School Calendar
                    </a>

                @endcan

            </div>

        </div>


        
@endif
<style>.admin-sidebar:has(.am-menu){background:#063d2b}.am-menu a{font-size:13px;padding:8px 10px}.am-menu a.active{background:#baf5cb!important;color:#073b23!important}</style>