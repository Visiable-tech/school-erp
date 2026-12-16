<?php

// Native PHP view, intentionally not a .blade.php file.
$user = auth()->user();
$access = \App\Support\HrAccess::class;

if (!$user || !($access::landing() || $access::allows('masters.view') || $user->hasAnyRole(['Admin', 'Super Admin']))) {
    return;
}

$canImport = $user->status && $user->school_id && $user->hasRole('Super Admin');

$allowed = static function (string $name) use ($access, $canImport): bool {
    if (!\Illuminate\Support\Facades\Route::has($name)) {
        return false;
    }

    return $name === 'hr-payroll.gross-import'
        ? (bool) $canImport
        : $access::routeAllowed($name);
};

$hrOpen = request()->routeIs('hr-payroll.*', 'teacher.staff-attendance.*', 'teacher.payroll.*', 'teacher.performance.team');
$masterCategories = [
    'statuses' => 'Statuses',
    'leave-types' => 'Leave Types',
    'designations' => 'Designations',
    'key-responsibility-areas' => 'Key Responsibility Areas',
    'other-income-heads' => 'Other Income Heads',
    'kra-sections' => 'KRA Sections',
];
$setupCategories = [
    'financial-years' => 'Financial Years',
    'loan-advance-types' => 'Loan/Adv. Types',
    'shifts' => 'Shifts',
    'leave-policies' => 'Leave Policies',
    'component-groups' => 'Component Groups',
    'salary-components' => 'Salary Components',
    'packages' => 'Packages',
    'configurations' => 'Configuration',
    'leave-approval-process' => 'Leave Approval Process',
    'attendance-change-approval' => 'Att. Ch. Approval Process',
    'kra-groups' => 'KRA Groups',
    'overtime-configurations' => 'Overtime Config.',
    'notification-configurations' => 'Auto Notification Config',
    'variable-compensation-rates' => 'Variable Comp. Rates',
    'increment-groups' => 'Increment Groups',
];

$masterOpen = request()->routeIs('hr-payroll.masters.*')
    && array_key_exists((string) request()->route('category'), $masterCategories);
$setupOpen = request()->routeIs('hr-payroll.masters.*') && !$masterOpen;

$link = static function (string $name, string $label, ?string $category = null, string $icon = '') use ($allowed): void {
    if (!$allowed($name)) {
        return;
    }

    if ($category !== null) {
        $url = route($name, $category);
        $active = request()->routeIs('hr-payroll.masters.*') && request()->route('category') === $category;
    } else {
        $url = route($name);
        $active = request()->routeIs($name === 'hr-payroll.gross-import' ? 'hr-payroll.gross-import*' : $name);
    }

    echo '<a href="', e($url), '" class="', $active ? 'active' : '', '">';
    if ($icon !== '') {
        echo '<i class="bi bi-', e($icon), ' me-2"></i>';
    }
    echo e($label), '</a>';
};

$startGroup = static function (string $id, string $label, string $icon, bool $open): void {
    echo '<a data-bs-toggle="collapse" href="#', e($id), '" role="button" aria-expanded="',
        $open ? 'true' : 'false', '" aria-controls="', e($id), '" class="', $open ? 'active' : '', '">';
    echo '<i class="bi bi-', e($icon), ' me-2"></i><span class="flex-grow-1">', e($label), '</span>';
    echo '<i class="bi bi-chevron-down sidebar-arrow"></i></a>';
    echo '<div id="', e($id), '" class="collapse ', $open ? 'show' : '', '"><div class="sidebar-submenu">';
};

$endGroup = static function (): void {
    echo '</div></div>';
};

echo '<div class="menu-title">HR &amp; Payroll</div>';
$startGroup('hrPayrollMain', 'HR & Payroll', 'person-badge', $hrOpen);
$link('hr-payroll.dashboard', 'HR & Payroll Dashboard');
echo '<span class="d-block px-3 py-2 text-white-50 small">Recruitment &amp; Hiring — Pending</span>';
$link('employee-info.create', 'Onboarding & Induction (Add Employee)');

$startGroup('hrMasters', 'Masters', 'asterisk', $masterOpen);
foreach ($masterCategories as $category => $label) {
    $link('hr-payroll.masters.index', $label, $category);
}
$endGroup();

$startGroup('hrSetup', 'Setup', 'gear', $setupOpen);
foreach ($setupCategories as $category => $label) {
    $link('hr-payroll.masters.index', $label, $category);
}
$endGroup();

$attendanceOpen = request()->routeIs('hr-payroll.attendance.*', 'teacher.staff-attendance.daily', 'teacher.staff-attendance.monthly', 'teacher.staff-attendance.changes');
$startGroup('hrAttendance', 'Attendance Management', 'calendar-check', $attendanceOpen);
$link('hr-payroll.attendance.daily', 'Daily Attendance');
$link('hr-payroll.attendance.shifts', 'Employee Shift Assignments');
$link('hr-payroll.attendance.overtime', 'Monthly Overtime');
$link('hr-payroll.attendance.paid-days', 'Salary Days Calculation');
$link('teacher.staff-attendance.monthly', 'Monthly Attendance Detail');
$link('teacher.staff-attendance.changes', 'Attendance Change Requests / Approval');
$endGroup();

$leaveOpen = request()->routeIs('teacher.staff-attendance.leaves', 'teacher.payroll.balances', 'teacher.payroll.resignations');
$startGroup('hrLeaves', 'Leave Management', 'calendar-x', $leaveOpen);
$link('teacher.staff-attendance.leaves', 'Leave Requests / Approve / Reject');
$link('teacher.payroll.balances', 'Leave Balances');
$link('teacher.payroll.resignations', 'Resignation Requests');
$endGroup();

$salaryOpen = request()->routeIs('teacher.payroll.*', 'hr-payroll.processing.*', 'hr-payroll.gross-import*');
$startGroup('hrSalary', 'Payroll & Salary', 'cash-stack', $salaryOpen);
$link('hr-payroll.gross-import', 'Import Gross Salary CSV');
$link('hr-payroll.processing.profiles', 'Employee Salary Structures');
$link('hr-payroll.processing.advances', 'Salary Advances');
$link('hr-payroll.processing.adjustments', 'Monthly Salary Adjustments');
$link('hr-payroll.processing.runs', 'Salary Months / Payroll Runs');
$link('hr-payroll.processing.slips', 'Payslips');
$link('teacher.payroll.summary', 'Attendance Payroll Summary');
$link('teacher.payroll.investments', 'Investment Declarations');
$endGroup();

$link('teacher.performance.team', 'Performance & Appraisal', null, 'mortarboard');
$link('hr-payroll.processing.advances', 'Loans & Advances');
$link('teacher.payroll.resignations', 'Resignation & Exit');
foreach (['Increments & Benefits', 'Training & Development', 'Policy & Compliance'] as $label) {
    echo '<span class="d-block px-3 py-2 text-white-50 small">', e($label), ' — Pending</span>';
}
$link('employee-info.reports', 'HR Reports & Analytics (Employee Reports)');
$endGroup();
