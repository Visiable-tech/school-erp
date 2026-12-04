<?php
namespace App\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModuleLanding
{
    public static function resolve($user): array
    {
        if (!$user || $user->hasAnyRole(['Admin', 'Super Admin'])) {
            return ['dashboard', 'administration'];
        }
        if ($user->hasRole('Principal') && AcademicOversightAccess::allows($user,'principal-dashboard.view') && Route::has('principal.dashboard')) {
            return ['principal.dashboard', 'principal'];
        }
        if ($user->hasRole('Teacher') && $user->status && $user->school_id
            && Route::has('teacher.coordinator-monitoring.dashboard')
            && Schema::hasTable('academic_coordinators')) {
            $appointed = DB::table('academic_coordinators as ac')
                ->join('academic_years as ay', 'ay.id', '=', 'ac.academic_year_id')
                ->where('ac.school_id', $user->school_id)
                ->where('ay.school_id', $user->school_id)
                ->where('ac.teacher_user_id', $user->id)
                ->where('ac.active', 1)->exists();
            if ($appointed && AcademicOversightAccess::allows($user,'academic-coordinator-dashboard.view')) return ['teacher.coordinator-monitoring.dashboard', 'teacher'];
        }
        // Only select destinations supported by existing access rules.
        $finance = $user->can('fee-head.view') ? 'fees.dashboard' : ($user->can('accounts.view') ? 'accounts.index' : null);
        $options = [
            [$user->hasRole('Accounts') && $finance, $finance, 'fees'],
            [$user->hasRole('Teacher') && TeacherAccess::allows('teacher-dashboard.view',$user), 'teacher.dashboard', 'teacher'],
            [$finance !== null, $finance, 'fees'],
            [$user->can('admission-application.view') && $user->can('admission-enquiry.view'), 'admission.dashboard', 'admission'],
            [$user->can('front-office.view'), 'front-office.index', 'front-office'],
            [$user->can('student.view'), 'student-information.dashboard', 'students'],
            [TransportAccess::allows('transport-dashboard.view',$user), 'transport.dashboard', 'transport'],
            [EmployeeAccess::landing($user) !== null, EmployeeAccess::landing($user), 'employee'],
            [HrAccess::landing($user) !== null, HrAccess::landing($user), 'hr'],
            [InventoryAccess::allows('inventory-dashboard.view',$user), 'inventory-store.dashboard', 'inventory-store'],
            [LibraryAccess::action('dashboard','view',$user), 'library-centre.dashboard', 'library-centre'],
            [$user->can('academic-year.view'), 'academic-years.index', 'academic'],
        ];
        foreach ($options as [$allowed, $route, $module]) {
            if ($allowed && $route && Route::has($route)) return [$route, $module];
        }
        return ['dashboard', 'administration'];
    }
}
