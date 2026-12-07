<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Ekstrak paket deploy (zip dari GitHub Actions) ke server tanpa SSH.
 *
 * - File "public/..." masuk ke folder publik (public_html/<subdomain>), sisanya ke folder aplikasi.
 * - Tidak pernah menimpa milik server: .env, storage/, database SQLite, public/index.php (versi khusus hosting),
 *   public/hot, dan public/storage.
 * - Path berbahaya (absolut, "..", byte nol, huruf drive) ditolak sehingga isi zip tidak bisa keluar dari folder tujuan.
 * - File yang dihapus dari repo dicantumkan di entri ".deploy/deleted.txt" (satu path per baris) dan ikut dihapus
 *   di server dengan aturan yang sama (path aman, bukan path yang dilindungi, hanya file).
 */
class DeployPackage
{
    /** @var array<int, string> pola path (relatif terhadap root proyek) yang tidak boleh ditimpa */
    private const PROTECTED = [
        '.env', '.env.*', 'storage/*', 'database/*.sqlite', 'database/*.sqlite-*',
        'public/index.php', 'public/hot', 'public/storage', 'public/storage/*', '.git/*',
    ];

    public const DELETED_MANIFEST = '.deploy/deleted.txt';

    public function __construct(
        private string $basePath,
        private string $publicPath,
    ) {}

    /**
     * @return array{written: int, skipped: array<int, string>, deleted: int}
     */
    public function extract(string $zipPath): array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Paket bukan file zip yang valid.');
        }

        $written = 0;
        $skipped = [];
        $deletions = [];

        try {
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $name = (string) $zip->getNameIndex($index);
                if (str_ends_with($name, '/')) {
                    continue;
                }
                if ($name === self::DELETED_MANIFEST) {
                    $deletions = preg_split('/\r?\n/', (string) $zip->getFromIndex($index), -1, PREG_SPLIT_NO_EMPTY);

                    continue;
                }

                $relative = $this->normalize($name);
                if ($relative === null) {
                    throw new RuntimeException("Path tidak diizinkan di paket: {$name}");
                }
                if ($this->isProtected($relative)) {
                    $skipped[] = $relative;

                    continue;
                }

                $this->write($zip, $index, $this->targetFor($relative));
                $written++;
            }
        } finally {
            $zip->close();
        }

        return ['written' => $written, 'skipped' => $skipped, 'deleted' => $this->delete($deletions)];
    }

    /**
     * Hapus file yang sudah tidak ada di repo. Path mencurigakan atau dilindungi dilewati.
     *
     * @param  array<int, string>  $paths
     */
    private function delete(array $paths): int
    {
        $deleted = 0;
        foreach ($paths as $path) {
            $relative = $this->normalize(trim($path));
            if ($relative === null || $this->isProtected($relative)) {
                continue;
            }

            $target = $this->targetFor($relative);
            if (is_file($target) && ! is_link($target) && @unlink($target)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /** Ubah nama entri zip menjadi path relatif yang aman, atau null bila mencurigakan. */
    private function normalize(string $name): ?string
    {
        $name = str_replace('\\', '/', $name);
        if ($name === '' || str_contains($name, "\0") || str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name)) {
            return null;
        }

        $parts = array_values(array_filter(explode('/', $name), fn (string $part): bool => $part !== '' && $part !== '.'));
        if ($parts === [] || in_array('..', $parts, true)) {
            return null;
        }

        return implode('/', $parts);
    }

    private function isProtected(string $relative): bool
    {
        foreach (self::PROTECTED as $pattern) {
            if (fnmatch($pattern, $relative, FNM_PATHNAME) || fnmatch($pattern, $relative)) {
                return true;
            }
        }

        return false;
    }

    private function targetFor(string $relative): string
    {
        return str_starts_with($relative, 'public/')
            ? rtrim($this->publicPath, '/\\').'/'.substr($relative, strlen('public/'))
            : rtrim($this->basePath, '/\\').'/'.$relative;
    }

    /** Tulis ke file sementara lalu rename, agar request yang sedang berjalan tidak membaca file setengah jadi. */
    private function write(ZipArchive $zip, int $index, string $target): void
    {
        $directory = dirname($target);
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException("Tidak bisa membuat folder: {$directory}");
        }

        $source = $zip->getStream((string) $zip->getNameIndex($index));
        $temporary = $target.'.deploy-tmp';
        $destination = fopen($temporary, 'wb');
        if ($source === false || $destination === false) {
            throw new RuntimeException("Tidak bisa menulis: {$target}");
        }

        stream_copy_to_stream($source, $destination);
        fclose($source);
        fclose($destination);

        if (! rename($temporary, $target)) {
            @unlink($temporary);
            throw new RuntimeException("Tidak bisa mengganti file: {$target}");
        }
    }
}
