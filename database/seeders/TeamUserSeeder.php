<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class TeamUserSeeder extends Seeder
{
    /**
     * Create the named workspace accounts for local/demo use.
     *
     * These credentials are intentionally limited to non-production environments.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $users = [
            ['name' => 'sales1rdx', 'email' => 'sales1rdx@jobfinance.org', 'role' => 'sales', 'department' => 'Sales', 'position' => 'Sales'],
            ['name' => 'sales12rdx', 'email' => 'sales12rdx@jobfinance.org', 'role' => 'sales', 'department' => 'Sales', 'position' => 'Sales'],
            ['name' => 'salesrdx', 'email' => 'salesrdx@jobfinance.org', 'role' => 'sales-manager', 'department' => 'Sales', 'position' => 'Sales Manager'],
            ['name' => 'csrdx2', 'email' => 'csrdx1@jobfinance.org', 'role' => 'customer-service', 'department' => 'Customer Service', 'position' => 'Customer Service'],
            ['name' => 'csrdx1', 'email' => 'csrdx2@jobfinance.org', 'role' => 'customer-service', 'department' => 'Customer Service', 'position' => 'Customer Service'],
            ['name' => 'ppjk1rdx', 'email' => 'ppjk1rdx@jobfinance.org', 'role' => 'operational', 'department' => 'Operational', 'position' => 'Operational'],
            ['name' => 'finrdx1', 'email' => 'finrdx1@jobfinance.org', 'role' => 'finance', 'department' => 'Finance', 'position' => 'Finance'],
            ['name' => 'finrdx2', 'email' => 'finrdx2@jobfinance.org', 'role' => 'finance', 'department' => 'Finance', 'position' => 'Finance'],
            ['name' => 'finrdx', 'email' => 'finrdx@jobfinance.org', 'role' => 'finance-manager', 'department' => 'Finance', 'position' => 'Finance Manager'],
        ];

        foreach ($users as $attributes) {
            $role = Role::where('name', $attributes['role'])->firstOrFail();
            $user = User::firstOrNew(['email' => $attributes['email']]);
            $isNew = ! $user->exists;

            $user->name = $attributes['name'];
            $user->department = $attributes['department'];
            $user->position = $attributes['position'];
            $user->role()->associate($role);
            $user->is_active = true;

            if ($isNew) {
                $user->password = 'JobFinance!2026';
            }

            $user->save();
        }
    }
}
