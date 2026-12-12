<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RolesAndAdminSeeder extends Seeder
{
    public function run(): void
    {

        $roles = ['Super Admin', 'Company Admin', 'Employee', 'Candidate'];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $admin = User::firstOrCreate([
            'email' => 'admin@whexsoft.com'
        ], [
            'name' => 'Super Admin',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $admin->assignRole('Super Admin');
    }
}
