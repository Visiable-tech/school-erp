<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\{Role,Permission};
use Spatie\Permission\PermissionRegistrar;
use App\Support\LibraryAccess;
class LibraryPermissionSeeder extends Seeder {
 public function run(): void {
  app(PermissionRegistrar::class)->forgetCachedPermissions();
  foreach(LibraryAccess::PERMISSIONS as $name) Permission::findOrCreate($name,'web');
  foreach(Role::where('guard_name','web')->whereIn('name',['Admin','Super Admin'])->get() as $role) $role->givePermissionTo(LibraryAccess::PERMISSIONS);
  app(PermissionRegistrar::class)->forgetCachedPermissions();
 }
}
