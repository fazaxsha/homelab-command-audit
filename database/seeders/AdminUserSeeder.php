<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('AUDIT_ADMIN_PASSWORD');
        if (empty($password)) {
            $this->command?->warn('AUDIT_ADMIN_PASSWORD belum di-set di .env — seeder dilewati.');
            return;
        }

        User::updateOrCreate(
            ['username' => env('AUDIT_ADMIN_USERNAME', 'fagamby')],
            [
                'name' => 'Fagamby',
                'email' => 'admin@fagamby.local',
                'password' => Hash::make($password),
            ]
        );
    }
}
