<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class InitialAccessSeeder extends Seeder
{
    /**
     * Akun akses awal untuk deployment baru. Aman dijalankan ulang karena password
     * hanya dibuat untuk akun yang belum ada.
     */
    public function run(): void
    {
        $users = [
            ['name' => 'Super Admin', 'email' => 'admin@jobfinance.test', 'role' => 'super-admin', 'department' => 'Management', 'position' => 'Super Admin'],
            ['name' => 'csrdx1', 'email' => 'csrdx1@jobfinance.org', 'role' => 'customer-service', 'department' => 'Customer Service', 'position' => 'Customer Service'],
            ['name' => 'csrdx2', 'email' => 'csrdx2@jobfinance.org', 'role' => 'customer-service', 'department' => 'Customer Service', 'position' => 'Customer Service'],
            ['name' => 'finrdx', 'email' => 'finrdx@jobfinance.org', 'role' => 'finance-manager', 'department' => 'Finance', 'position' => 'Finance Manager'],
            ['name' => 'finrdx1', 'email' => 'finrdx1@jobfinance.org', 'role' => 'finance', 'department' => 'Finance', 'position' => 'Finance'],
            ['name' => 'finrdx2', 'email' => 'finrdx2@jobfinance.org', 'role' => 'finance', 'department' => 'Finance', 'position' => 'Finance'],
            ['name' => 'salesrdx', 'email' => 'salesrdx@jobfinance.org', 'role' => 'sales-manager', 'department' => 'Sales', 'position' => 'Sales Manager'],
            ['name' => 'sales1rdx', 'email' => 'sales1rdx@jobfinance.org', 'role' => 'sales', 'department' => 'Sales', 'position' => 'Sales'],
            ['name' => 'sales2rdx', 'email' => 'sales2rdx@jobfinance.org', 'role' => 'sales', 'department' => 'Sales', 'position' => 'Sales'],
            ['name' => 'ppjk1rdx', 'email' => 'ppjk1rdx@jobfinance.org', 'role' => 'operational', 'department' => 'Operational', 'position' => 'Operational'],
            ['name' => 'Management', 'email' => 'management@jobfinance.test', 'role' => 'management', 'department' => 'Management', 'position' => 'Management'],
        ];

        foreach ($users as $attributes) {
            $role = Role::where('name', $attributes['role'])->firstOrFail();
            $user = User::firstOrNew(['email' => $attributes['email']]);
            $isNew = ! $user->exists;

            $user->fill([
                'name' => $attributes['name'],
                'department' => $attributes['department'],
                'position' => $attributes['position'],
                'is_active' => true,
            ]);
            $user->role()->associate($role);

            if ($isNew) {
                $user->password = 'JobFinance!2026';
            }

            $user->save();
        }
    }
}
