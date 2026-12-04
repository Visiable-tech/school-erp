<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use App\Support\EmployeeAccess;
class EmployeePermissionSeeder extends Seeder {
 public function run(): void {
  app(PermissionRegistrar::class)->forgetCachedPermissions();
  $groups=EmployeeAccess::GROUPS;
  foreach(EmployeeAccess::EVENTS as $event) $groups[$event]=['view','create','delete'];
  $permissions=collect();
  foreach($groups as $group=>$actions) foreach($actions as $action) $permissions->push(Permission::findOrCreate('employee-'.$group.'.'.$action,'web'));
  foreach(Role::where('guard_name','web')->whereIn('name',['Admin','Super Admin'])->get() as $role) $role->givePermissionTo($permissions);
  app(PermissionRegistrar::class)->forgetCachedPermissions();
 }
}
