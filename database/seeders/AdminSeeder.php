<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Bikin ulang akun admin (sekali jalan, nggak pakai .env):
 *   php artisan db:seed --class=AdminSeeder
 * Semua akun admin lama dihapus, lalu dibuat: username "admin", password "password".
 * Ganti password-nya setelah deploy: php artisan kita:admin
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->delete();
        User::query()->create([
            'name' => 'Admin Geng', 'username' => 'admin', 'email' => 'admin@kita-kita.test', 'password' => 'password',
        ]);

        $this->command?->info('Akun admin dibuat ulang → username: admin, password: password. Login di /admin');
        $this->command?->warn('Password ini gampang ditebak — ganti setelah deploy: php artisan kita:admin');
    }
}
