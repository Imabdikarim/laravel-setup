<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $email = trim((string) env('abdikarim@gmail.com', ''));
        $password = env('password');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Set a valid ADMIN_EMAIL before running the seeder.');
        }

        if (! is_string($password) || trim($password) === '') {
            throw new RuntimeException('Set ADMIN_PASSWORD before running the seeder.');
        }

        $user = User::firstOrNew(['email' => $email]);

        if (! $user->exists) {
            $user->forceFill([
                'name' => env('ADMIN_NAME', 'Admin'),
                'password' => Hash::make($password),
            ])->save();
        }

        $this->call(ProjectSeeder::class);
    }
}