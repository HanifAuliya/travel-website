<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Membuat akun admin dari ADMIN_EMAIL & ADMIN_PASSWORD di .env (kalau diisi). */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('kitakita.admin_password');
        if (blank($password)) {
            $this->command?->warn('ADMIN_PASSWORD kosong, akun admin tidak dibuat. Jalankan: php artisan kita:admin');
            return;
        }

        User::query()->updateOrCreate(
            ['email' => config('kitakita.admin_email')],
            ['name' => 'Admin Geng', 'password' => $password],
        );
    }
}
