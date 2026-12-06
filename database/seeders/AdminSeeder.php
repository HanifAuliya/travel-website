<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Bikin ulang akun admin (sekali jalan, nggak pakai .env):
 *   php artisan db:seed --class=AdminSeeder
 * Email & password ditanya di terminal (password nggak kelihatan waktu diketik).
 * Semua akun admin lama dihapus dulu. Kosongkan password = dibuatkan acak & ditampilkan sekali.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = text('Email admin', default: 'admin@kita-kita.test', required: true,
            validate: fn ($v) => filter_var($v, FILTER_VALIDATE_EMAIL) ? null : 'Email-nya belum bener.');
        $pass = password('Password admin (min. 10 karakter, kosongkan = dibuatkan acak)',
            validate: fn ($v) => $v !== '' && strlen($v) < 10 ? 'Minimal 10 karakter.' : null);
        $acak = $pass === '';
        if ($acak) {
            $pass = Str::password(16, symbols: false);
        }

        User::query()->delete();
        User::query()->create(['email' => $email, 'name' => 'Admin Geng', 'password' => $pass]);

        $this->command?->info("Akun admin {$email} dibuat ulang. Login di /admin");
        if ($acak) {
            $this->command?->warn("Password: {$pass}  ← catat sekarang, nggak ditampilkan lagi.");
        }
    }
}
