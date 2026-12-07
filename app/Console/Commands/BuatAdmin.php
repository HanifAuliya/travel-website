<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class BuatAdmin extends Command
{
    protected $signature = 'kita:admin {--username= : Username admin}';

    protected $description = 'Buat akun admin geng atau ganti password-nya';

    public function handle(): int
    {
        $username = $this->option('username') ?: text('Username admin', default: 'admin', required: true);
        $pass = password('Password baru (min. 8 karakter)', required: true, validate: fn ($v) => strlen($v) < 8 ? 'Minimal 8 karakter.' : null);

        $user = User::query()->firstOrNew(['username' => $username]);
        $user->fill(['name' => $user->name ?? 'Admin Geng', 'password' => $pass]);
        $user->email ??= $username . '@kita-kita.test';
        $user->save();
        $this->info("Akun admin \"{$username}\" siap. Login di /admin");

        return self::SUCCESS;
    }
}
