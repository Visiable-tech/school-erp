{{-- Administration --}}

        <div class="menu-title">
            Administration
        </div>


        @if(\App\Support\SystemAccess::allows('user.view'))
        <a href="{{ route('access.users.index') }}"><i class="bi bi-person-gear"></i> Users</a>
        @endif


        @role('Super Admin')
        <a href="{{ route('access.roles.index') }}"><i class="bi bi-shield-lock"></i> Roles & Permissions</a>
        @endrole

        @if(\App\Support\SystemAccess::allows('audit.view') && auth()->user()->school_id)
        <a href="{{ route('user-activity-logs.index') }}"><i class="bi bi-person-badge"></i> User Activity</a>
        @endif


        <a href="#">

            <i class="bi bi-gear"></i>

            Settings

        </a>

