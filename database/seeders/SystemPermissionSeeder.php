<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\{Role,Permission};
use Spatie\Permission\PermissionRegistrar;
class SystemPermissionSeeder extends Seeder {
 public function run(): void {
  app(PermissionRegistrar::class)->forgetCachedPermissions();
  $users=['user.view','user.create','user.edit','user.assign-role','user.status','user.reset-password'];
  $audit=['audit.view','audit.export'];
  $roles=['role.view','role.create','role.edit','role.delete'];
  foreach(array_merge($users,$audit,$roles) as $p) Permission::findOrCreate($p,'web');
  Role::findOrCreate('Super Admin','web')->givePermissionTo(array_merge($users,$audit,$roles));
  Role::findOrCreate('Admin','web')->givePermissionTo(array_merge($users,$audit));
  app(PermissionRegistrar::class)->forgetCachedPermissions();
 }
}
