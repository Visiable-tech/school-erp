<?php
namespace App\Support;

use Illuminate\Support\Facades\Route;

class ModuleLanding
{
    public static function resolve($user): array
    {
        if (!$user || $user->hasAnyRole(['Admin', 'Super Admin'])) {
            return ['dashboard', 'administration'];
        }

        if ($user->hasRole('Principal') &&
            Route::has('principal.dashboard')) {

            return ['principal.dashboard', 'principal'];
        }
        // Only select destinations supported by existing access rules.
        $finance = $user->can('fee-head.view') ? 'fees.dashboard' : ($user->can('accounts.view') ? 'accounts.index' : null);
        $options = [
            [$user->hasRole('Accounts') && $finance, $finance, 'fees'],
            [$user->hasRole('Teacher'), 'teacher.dashboard', 'teacher'],
            [$finance !== null, $finance, 'fees'],
            [$user->can('admission-application.view') && $user->can('admission-enquiry.view'), 'admission.dashboard', 'admission'],
            [$user->can('front-office.view'), 'front-office.index', 'front-office'],
            [$user->can('student.view'), 'student-information.dashboard', 'students'],
            [$user->can('academic-year.view'), 'academic-years.index', 'academic'],
        ];
        foreach ($options as [$allowed, $route, $module]) {
            if ($allowed && $route && Route::has($route)) return [$route, $module];
        }
        return ['dashboard', 'administration'];
    }
}
