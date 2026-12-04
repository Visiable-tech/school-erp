<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use App\Support\TransportAccess;
class TransportPermissionSeeder extends Seeder {
 public function run(): void {
  app(PermissionRegistrar::class)->forgetCachedPermissions();
  $names=['transport-dashboard.view','transport-fees.view'];
  foreach(TransportAccess::TYPES as $type) foreach(['view','create','edit'] as $action) $names[]='transport-'.$type.'.'.$action;
  foreach(['routes','stops','assignments'] as $type) foreach(['create','edit'] as $action) $names[]='transport-'.$type.'.'.$action;
  $permissions=collect($names)->map(fn($name)=>Permission::findOrCreate($name,'web'));
  foreach(Role::where('guard_name','web')->whereIn('name',['Admin','Super Admin'])->get() as $role) $role->givePermissionTo($permissions);
  app(PermissionRegistrar::class)->forgetCachedPermissions();
 }
}
