<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('ADMIN_EMAIL', 'admin@tabkha.test');
        $password = (string) env('ADMIN_PASSWORD', 'password');

        if (app()->isProduction()
            && ($password === '' || $password === 'password' || str_starts_with($password, 'CHANGE_ME'))
        ) {
            throw new RuntimeException('ADMIN_PASSWORD must be set to a strong value in production.');
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => (string) env('ADMIN_NAME', 'Admin'),
                'email_verified_at' => now(),
                'password' => $password,
            ]
        );

        $user->role = 'admin';
        $user->save();
    }
}
