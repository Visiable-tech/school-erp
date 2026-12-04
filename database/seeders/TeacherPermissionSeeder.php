<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\{Role,Permission};
use Spatie\Permission\PermissionRegistrar;
use App\Support\TeacherAccess;
class TeacherPermissionSeeder extends Seeder {
 public function run():void {
  app(PermissionRegistrar::class)->forgetCachedPermissions();
  foreach(TeacherAccess::PERMISSIONS as $name) Permission::findOrCreate($name,'web');
  foreach(Role::where('guard_name','web')->whereIn('name',['Teacher','Admin','Super Admin'])->get() as $role){
   $names=$role->name==='Teacher'?array_diff(TeacherAccess::PERMISSIONS,TeacherAccess::ADMIN_ONLY):TeacherAccess::PERMISSIONS;
   $role->givePermissionTo(array_values($names));
  }
  app(PermissionRegistrar::class)->forgetCachedPermissions();
 }
}
