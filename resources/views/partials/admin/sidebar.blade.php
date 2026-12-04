<aside class="admin-sidebar" id="adminSidebar">
    <div class="sidebar-brand"><a href="{{ route(\App\Support\ModuleLanding::resolve(auth()->user())[0]) }}"><img src="/assets/images/logo.png" style="width:100%;"></a></div>
    <div class="sidebar-menu">
        <div class="menu-title">Navigation</div>
        @if(auth()->user() && auth()->user()->hasRole('Super Admin'))
            <a href="{{ route('dashboard') }}"><i class="bi bi-grid-3x3-gap"></i> Main Dashboard</a>
        @endif    
        @if(auth()->user() && \Illuminate\Support\Facades\Route::has('modules.index'))
            <a href="{{ route('modules.index') }}">
                <i class="bi bi-grid"></i> All Modules
            </a>
        @endif
        @php
            $routeName = \Illuminate\Support\Facades\Route::currentRouteName() ?? '';
            $path = request()->path();
            $module = 'administration';
            if (request()->routeIs('dashboard')) {
                [, $module] = \App\Support\ModuleLanding::resolve(auth()->user());
            }
            if (str_starts_with($routeName, 'principal.')) {
                $module = 'principal';
            } elseif (str_starts_with($routeName, 'library-centre.')) {
                $module = 'library-centre';
            } elseif (request()->is('accounts', 'accounts/*') || str_starts_with($routeName, 'accounts.')) {
                $module = 'fees';
            } elseif (str_starts_with($routeName, 'employee-info.') || str_starts_with($routeName, 'employee-information.') || request()->is('employee-information', 'employee-information/*')) {
                $module = 'employee';
            } elseif (str_starts_with($routeName, 'hr-payroll.') || str_starts_with($path, 'hr-payroll/') || str_starts_with($routeName, 'teacher.payroll.') || str_starts_with($routeName, 'teacher.staff-attendance.')) {
                $module = 'hr';
            } elseif (str_starts_with($routeName, 'teacher.') || str_starts_with($routeName, 'teacher-assignments.') || str_starts_with($path, 'teacher/')) {
                $module = 'teacher';
            } elseif (request()->is('fees', 'fees/*') || str_starts_with($routeName, 'fees.') || request()->routeIs('bank-masters.*', 'school-accounts.*', 'misc-fee-components.*', 'late-fee-fines.*', 'payment-modes.*', 'cheque-bounce-reasons.*') || preg_match('/^(fee-|fee_|fee\.|student-fee|optional-fee|concession-|fine-waiver|composite-concession|cheque-dd)/', $routeName)) {
                $module = 'fees';
            } elseif (str_starts_with($routeName, 'admission-') || str_starts_with($routeName, 'admission.') || str_starts_with($path, 'admission/')) {
                $module = 'admission';
            } elseif (str_starts_with($routeName, 'student') || str_starts_with($routeName, 'tc-') || str_starts_with($routeName, 'promotion-statuses.')) {
                $module = 'students';
            } elseif (str_starts_with($routeName, 'academic-management.') || preg_match('/^(academic-year|school|wing|section|subject|class-subject|section-group|calendar-event-types|school-calendar)/', $routeName)) {
                $module = 'academic';
            } elseif (str_starts_with($routeName, 'front-office.')) {
                $module = 'front-office';
            } elseif (str_starts_with($routeName, 'transport.')) {
                $module = 'transport';
            } elseif (request()->is('inventory-store', 'inventory-store/*') || str_starts_with($routeName, 'inventory-store.')) {
                $module = 'inventory-store';
            } elseif (preg_match('/^(inventory|communication|ticket|visitor)/', $routeName)) {
                $module = 'operations';
            }
        @endphp
        @php
            $currentUser = auth()->user();
            $permissionNames = $currentUser ? $currentUser->getAllPermissions()->pluck('name') : collect();
            $isAdministrator = $currentUser && $currentUser->hasAnyRole(['Super Admin', 'Admin']);
            $hasStudentMenuPermission = $isAdministrator || $permissionNames->contains(function ($permission) {
                return preg_match('/^(admission[.-]|student\.(?!fee)|student-admission\.|student-document\.|student-enrollment\.|student-promotion\.|student-attendance\.|promotion-status\.|tc-)/', $permission) === 1;
            });
            $hasAcademicMenuPermission = $isAdministrator || $permissionNames->contains(function ($permission) {
                return preg_match('/^(academic-year\.|school\.|wing\.|class\.|section\.|subject\.|class-subject\.|section-group\.|calendar-event-types\.|school-calendar\.)/', $permission) === 1;
            });
        @endphp
        @if($module === 'principal')
            @include('principal.sidebar')
        @elseif($module === 'employee')
            @include('partials.admin.menus.employee')
        @elseif($module === 'teacher')
            @include('partials.admin.menus.teacher')
        @elseif($module === 'academic')
            @if($hasAcademicMenuPermission)
                @include('partials.admin.menus.academic')
            @endif
        @elseif($module === 'admission')
            @include('partials.admin.menus.admission')
        @elseif($module === 'students')
            @if($hasStudentMenuPermission)
                @include('partials.admin.menus.students')
            @endif
        @elseif($module === 'fees')
            <div class="menu-title">Accounts &amp; Fee Management</div>
            @include('accounts.sidebar')
        @elseif($module === 'hr')
            @include('partials.admin.menus.hr')
        @elseif($module === 'library-centre')
            @include('partials.admin.menus.library-centre')
        @elseif($module === 'front-office')
            @include('partials.admin.menus.front-office')
        @elseif($module === 'transport')
            @include('partials.admin.menus.transport')
        @elseif($module === 'inventory-store')
            @include('partials.admin.menus.inventory-store')
        @elseif($module === 'operations')
            @include('partials.admin.menus.operations')
        @else
            @include('partials.admin.menus.administration')
        @endif
    </div>
</aside>
