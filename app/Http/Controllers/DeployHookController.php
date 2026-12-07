<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DeployPackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Deploy hook untuk hosting tanpa SSH (mis. Hostinger paket biasa), dipanggil workflow "Test & Deploy":
 * status (versi terpasang) → package (ekstrak zip perubahan) → finish (migrasi + cache).
 *
 * Keamanan: hanya POST, wajib header X-Deploy-Token yang cocok dengan DEPLOY_TOKEN (min. 32 karakter),
 * dan menjawab 404 bila token tidak diatur atau salah (tidak membocorkan keberadaannya). Route ini berjalan
 * tanpa grup middleware web karena tabel sesi/cache belum ada sebelum migrasi pertama.
 */
class DeployHookController extends Controller
{
    public function __invoke(Request $request, string $action): JsonResponse
    {
        $expected = (string) config('app.deploy_token');
        abort_if(strlen($expected) < 32, 404);
        abort_unless(hash_equals($expected, (string) $request->header('X-Deploy-Token')), 404);

        set_time_limit(300);

        try {
            $result = match ($action) {
                'status' => $this->status(),
                'package' => $this->package($request),
                'down' => ['output' => $this->run('down', ['--retry' => 15])],
                'finish' => ['output' => $this->finish()],
                'seed' => ['output' => $this->seed()],
                'up' => ['output' => $this->run('up')],
            };
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            Log::error('Deploy hook gagal', ['action' => $action]);

            return response()->json(['ok' => false, 'action' => $action, 'error' => $e->getMessage()], 500);
        }

        Log::info('Deploy hook dijalankan', ['action' => $action]);

        return response()->json(['ok' => true, 'action' => $action, ...$result]);
    }

    /**
     * Versi yang terpasang di server, agar workflow hanya mengirim file yang berubah.
     *
     * @return array{sha: string|null, composer_lock: string|null}
     */
    private function status(): array
    {
        $state = $this->statePath();
        $lock = $this->basePath().'/composer.lock';

        return [
            'sha' => is_file($state) ? trim((string) file_get_contents($state)) ?: null : null,
            'composer_lock' => is_file($lock) ? hash_file('sha256', $lock) : null,
        ];
    }

    /**
     * Terima zip berisi file yang berubah, ekstrak, lalu catat commit yang kini terpasang.
     *
     * @return array{written: int, skipped: int, deleted: int, sha: string}
     */
    private function package(Request $request): array
    {
        $validated = $request->validate([
            'package' => ['required', 'file', 'mimes:zip'],
            'sha' => ['required', 'regex:/^[0-9a-f]{7,40}$/'],
        ]);

        $result = (new DeployPackage($this->basePath(), $this->publicPath()))
            ->extract($validated['package']->getRealPath());

        File::ensureDirectoryExists(dirname($this->statePath()));
        File::put($this->statePath(), $validated['sha']);
        $this->resetOpcache();

        return ['written' => $result['written'], 'skipped' => count($result['skipped']), 'deleted' => $result['deleted'], 'sha' => $validated['sha']];
    }

    /** Setelah upload: migrasi database, tautan storage, cache ulang, lalu keluar dari mode perawatan. */
    private function finish(): string
    {
        // Upload tidak selalu membuat folder kosong, jadi pastikan struktur storage tersedia.
        foreach (['app/public', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs'] as $directory) {
            File::ensureDirectoryExists(storage_path($directory));
        }

        // Untuk SQLite, buat file database bila belum ada (migrate tidak membuatnya secara non-interaktif).
        if (config('database.default') === 'sqlite') {
            $database = (string) config('database.connections.sqlite.database');
            if ($database !== ':memory:' && ! file_exists($database)) {
                File::ensureDirectoryExists(dirname($database));
                File::put($database, '');
            }
        }

        $output = 'Database: '.config('database.default').' ('.config('database.connections.'.config('database.default').'.database').")\n";
        $output .= $this->run('migrate', ['--force' => true]);

        $output .= $this->linkStorage();
        // Foto yang diunggah manual (File Manager) bisa berukuran asli kamera: kecilkan supaya situs ringan.
        $output .= $this->run('kita:kecilkan-foto');

        $output .= $this->run('optimize:clear')
            .$this->run('optimize')
            .$this->run('up');
        $this->resetOpcache();

        return $output;
    }

    /**
     * Pastikan setiap tautan di filesystems.links (public/storage) benar-benar symlink ke folder tujuannya.
     *
     * Instalasi lewat zip/File Manager sering menjadikan public/storage folder biasa berisi salinan file, sehingga
     * upload baru (disimpan di storage/app/public) tidak pernah tampil. Folder seperti itu digabung ke folder
     * tujuan, dipindah ke cadangan di storage/app, lalu diganti symlink; bila symlink gagal, folder dikembalikan.
     */
    private function linkStorage(): string
    {
        $output = '';

        foreach (config('filesystems.links', []) as $link => $target) {
            $link = (string) $link;
            $target = (string) $target;
            File::ensureDirectoryExists($target);

            if (is_link($link) && realpath($link) === realpath($target)) {
                continue;
            }

            $backup = null;
            if (is_link($link)) {
                $this->removeLink($link);
                $output .= "Tautan {$link} menunjuk ke lokasi lain: dibuat ulang.\n";
            } elseif (is_dir($link)) {
                $copied = $this->mergeDirectory($link, $target);
                $backup = dirname($target).'/'.basename($link).'-folder-lama-'.date('YmdHis');
                File::moveDirectory($link, $backup);
                $output .= "{$link} berupa folder biasa: {$copied} file digabung ke {$target}, folder lama dipindah ke {$backup}.\n";
            } elseif (file_exists($link)) {
                $output .= "Dilewati: {$link} berupa file.\n";

                continue;
            }

            File::link($target, $link);

            if (! file_exists($link)) {
                if ($backup !== null) {
                    File::moveDirectory($backup, $link);
                }
                throw new \RuntimeException("Gagal membuat symlink {$link} → {$target} (fungsi symlink mungkin dinonaktifkan hosting).");
            }

            $output .= "Symlink {$link} → {$target} dibuat.\n";
        }

        return $output;
    }

    /** Salin file yang belum ada di tujuan (file di tujuan tidak ditimpa). */
    private function mergeDirectory(string $from, string $to): int
    {
        $copied = 0;
        foreach (File::allFiles($from, true) as $file) {
            $destination = $to.'/'.str_replace('\\', '/', $file->getRelativePathname());
            if (! file_exists($destination)) {
                File::ensureDirectoryExists(dirname($destination));
                File::copy($file->getPathname(), $destination);
                $copied++;
            }
        }

        return $copied;
    }

    private function removeLink(string $link): void
    {
        // Di Windows, junction direktori dihapus dengan rmdir; di Linux symlink dihapus dengan unlink.
        if (! @unlink($link)) {
            @rmdir($link);
        }
    }

    /** Isi data awal hanya sekali, saat database masih kosong (seeder menimpa sebagian tabel). */
    private function seed(): string
    {
        if (User::query()->exists()) {
            return 'Dilewati: database sudah berisi data.';
        }

        return $this->run('db:seed', ['--force' => true]);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function run(string $command, array $parameters = []): string
    {
        Artisan::call($command, $parameters);

        return "$ php artisan {$command}\n".trim(Artisan::output())."\n";
    }

    private function basePath(): string
    {
        return (string) (config('app.deploy_base_path') ?? base_path());
    }

    private function publicPath(): string
    {
        return (string) (config('app.deploy_public_path') ?? public_path());
    }

    private function statePath(): string
    {
        return (string) (config('app.deploy_state_path') ?? storage_path('app/deploy-sha'));
    }

    /** Hosting sering memakai OPcache tanpa cek timestamp; kosongkan agar kode baru langsung dipakai. */
    private function resetOpcache(): void
    {
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }
}
