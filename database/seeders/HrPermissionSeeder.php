<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use App\Support\HrAccess;
class HrPermissionSeeder extends Seeder {
 public function run(): void {
  app(PermissionRegistrar::class)->forgetCachedPermissions();
  $groups=HrAccess::GROUPS;
  $permissions=collect();
  foreach($groups as $group=>$actions) foreach($actions as $action) $permissions->push(Permission::findOrCreate('hr-'.$group.'.'.$action,'web'));
  foreach(Role::where('guard_name','web')->whereIn('name',['Admin','Super Admin'])->get() as $role) $role->givePermissionTo($permissions);
  app(PermissionRegistrar::class)->forgetCachedPermissions();
 }
}
