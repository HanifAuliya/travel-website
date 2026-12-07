<?php

namespace Tests\Feature;

use App\Support\Gambar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class KecilkanFotoTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = sys_get_temp_dir().'/kecilkan-'.uniqid();
        File::ensureDirectoryExists($this->folder);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    private function fotoAcak(string $nama, int $w, int $h): string
    {
        $img = imagecreatetruecolor($w, $h);
        for ($i = 0; $i < 4000; $i++) {
            imagefilledellipse($img, random_int(0, $w), random_int(0, $h), random_int(5, 80), random_int(5, 80), random_int(0, 0xFFFFFF));
        }
        $path = "{$this->folder}/{$nama}";
        imagejpeg($img, $path, 98);
        imagedestroy($img);

        return $path;
    }

    public function test_foto_besar_dikecilkan_ke_1600px_dan_lebih_ringan(): void
    {
        $path = $this->fotoAcak('besar.jpg', 3200, 2400);
        $sebelum = filesize($path);

        $this->assertTrue(Gambar::kecilkan($path));

        clearstatcache();
        [$w, $h] = getimagesize($path);
        $this->assertSame([1600, 1200], [$w, $h]);
        $this->assertLessThan($sebelum, filesize($path));
        $this->assertFileDoesNotExist($path.'.kecil');
    }

    public function test_foto_yang_sudah_kecil_dibiarkan(): void
    {
        $path = $this->fotoAcak('kecil.jpg', 400, 300);
        $hash = md5_file($path);

        $this->assertFalse(Gambar::kecilkan($path));
        $this->assertSame($hash, md5_file($path));
    }

    public function test_bukan_gambar_tidak_diapa_apakan(): void
    {
        $path = "{$this->folder}/catatan.jpg";
        file_put_contents($path, 'bukan gambar');

        $this->assertFalse(Gambar::kecilkan($path));
        $this->assertSame('bukan gambar', file_get_contents($path));
    }

    public function test_hero_memakai_versi_mp4_bila_ada_dan_video_tidak_dimuat_di_awal(): void
    {
        $this->seed();
        $mp4 = public_path('video/landing.mp4');
        $adaSebelumnya = is_file($mp4);
        if (! $adaSebelumnya) {
            file_put_contents($mp4, 'tes');
        }

        try {
            $this->get('/')->assertOk()
                ->assertSee('data-src="'.asset('video/landing.mp4').'"', false)
                ->assertSee('preload="none"', false)
                ->assertDontSee('video/landing.mov', false);
        } finally {
            if (! $adaSebelumnya) {
                unlink($mp4);
            }
        }
    }
}
