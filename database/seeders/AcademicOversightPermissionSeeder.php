<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\{Role,Permission};
use Spatie\Permission\PermissionRegistrar;
use App\Support\AcademicOversightAccess as Access;
class AcademicOversightPermissionSeeder extends Seeder {
 public function run(): void {
  app(PermissionRegistrar::class)->forgetCachedPermissions();
  $principal=['principal-dashboard.view','principal-analytics.view'];
  $coordinator=['academic-coordinator-dashboard.view','academic-coordinator-scope.view'];
  foreach(Access::SCOPE as $key) $coordinator[]='academic-coordinator-'.$key.'.view';
  $management=['academic-coordinator-management.view','academic-coordinator-management.save','academic-coordinator-management.status','academic-coordinator-teacher-monitoring.view'];
  foreach(array_merge($principal,$coordinator,$management) as $key) Permission::findOrCreate($key,'web');
  Role::findOrCreate('Principal','web')->givePermissionTo($principal);
  Role::findOrCreate('Teacher','web')->givePermissionTo($coordinator);
  Role::findOrCreate('Super Admin','web')->givePermissionTo(array_merge($principal,$coordinator,$management));
  app(PermissionRegistrar::class)->forgetCachedPermissions();
 }
}
