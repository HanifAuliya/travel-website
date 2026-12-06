<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class BuatAdmin extends Command
{
    protected $signature = 'kita:admin {--email= : Email admin}';

    protected $description = 'Buat akun admin geng atau ganti password-nya';

    public function handle(): int
    {
        $email = $this->option('email') ?: text('Email admin', default: config('kitakita.admin_email'), required: true);
        $pass = password('Password baru (min. 8 karakter)', required: true, validate: fn ($v) => strlen($v) < 8 ? 'Minimal 8 karakter.' : null);

        User::query()->updateOrCreate(['email' => $email], ['name' => 'Admin Geng', 'password' => $pass]);
        $this->info("Akun admin {$email} siap. Login di /admin");

        return self::SUCCESS;
    }
}
