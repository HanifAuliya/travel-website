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

    public function test_foto_besar_jadi_webp_1600px_lebih_ringan_aslinya_tetap(): void
    {
        $path = $this->fotoAcak('besar.jpg', 3200, 2400);
        $sebelum = filesize($path);

        $webp = Gambar::keWebp($path);

        $this->assertSame("{$this->folder}/besar.webp", $webp);
        [$w, $h, $tipe] = getimagesize($webp);
        $this->assertSame([1600, 1200, IMAGETYPE_WEBP], [$w, $h, $tipe]);
        $this->assertLessThan($sebelum, filesize($webp));
        $this->assertFileExists($path, 'file asli tidak dihapus tanpa diminta');
    }

    public function test_upload_hp_diganti_webp_dan_aslinya_dibuang(): void
    {
        $path = $this->fotoAcak('dari-hp.jpg', 1200, 900);

        $webp = Gambar::keWebp($path, hapusAsli: true);

        $this->assertFileExists($webp);
        $this->assertFileDoesNotExist($path);
    }

    public function test_situs_memakai_versi_webp_bila_ada(): void
    {
        $this->fotoAcak('a.jpg', 200, 200);
        $this->assertSame('a.jpg', Gambar::denganWebp('a.jpg', $this->folder));

        Gambar::keWebp("{$this->folder}/a.jpg");
        $this->assertSame('a.webp', Gambar::denganWebp('a.jpg', $this->folder));
        $this->assertSame('https://x.test/a.jpg', Gambar::denganWebp('https://x.test/a.jpg', $this->folder));
    }

    public function test_bukan_gambar_tidak_diapa_apakan(): void
    {
        $path = "{$this->folder}/catatan.jpg";
        file_put_contents($path, 'bukan gambar');

        $this->assertNull(Gambar::keWebp($path));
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
                ->assertDontSee('video/landing.mov', false)
                ->assertDontSee('alt="Trip geng kita"', false);
        } finally {
            if (! $adaSebelumnya) {
                unlink($mp4);
            }
        }
    }
}
