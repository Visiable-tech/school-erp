<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccountsPaidDaysPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $process=Permission::findOrCreate('accounts.salary.process','web');
        $finalize=Permission::findOrCreate('accounts.salary.finalize','web');
        foreach(['Accountant','Admin','Super Admin'] as $name) {
            $role=Role::where('name',$name)->where('guard_name','web')->first();
            if(!$role) continue;
            $role->givePermissionTo($process);
            if($name!=='Accountant') $role->givePermissionTo($finalize);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
