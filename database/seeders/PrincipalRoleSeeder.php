<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
class PrincipalRoleSeeder extends Seeder {
 public function run(): void { Role::findOrCreate('Principal','web'); }
}
