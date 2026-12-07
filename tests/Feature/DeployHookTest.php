<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DeployHookTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'uji-token-deploy-yang-panjangnya-lebih-dari-32-karakter';

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.deploy_token' => self::TOKEN]);

        // finish() mengubah tautan storage: arahkan ke folder sementara, jangan sentuh public/storage proyek.
        $this->root = sys_get_temp_dir().'/kitakita-hook-test-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->root.'/public');
        config(['filesystems.links' => [$this->root.'/public/storage' => $this->root.'/storage/app/public']]);
    }

    protected function tearDown(): void
    {
        if (is_link($this->root.'/public/storage') || is_dir($this->root.'/public/storage')) {
            @unlink($this->root.'/public/storage') || @rmdir($this->root.'/public/storage');
        }
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    /** @var array<int, string> */
    private array $artisanCalls = [];

    /**
     * Perintah artisan di-mock (direkam, tidak dijalankan) agar tes tidak men-cache config/route lokal.
     */
    private function fakeArtisan(): void
    {
        Artisan::shouldReceive('call')->andReturnUsing(function (string $command): int {
            $this->artisanCalls[] = $command;

            return 0;
        });
        Artisan::shouldReceive('output')->andReturn('ok');
    }

    /**
     * storage:link boleh muncul atau tidak (tergantung tautan yang sudah ada); sisanya harus berurutan.
     *
     * @param  array<int, string>  $expected
     */
    private function assertArtisanCalls(array $expected): void
    {
        $this->assertSame($expected, array_values(array_diff($this->artisanCalls, ['storage:link'])));
    }

    public function test_hook_is_hidden_when_no_token_is_configured(): void
    {
        config(['app.deploy_token' => null]);

        $this->postJson('/_deploy/finish', [], ['X-Deploy-Token' => ''])->assertNotFound();
    }

    public function test_short_token_disables_the_hook(): void
    {
        config(['app.deploy_token' => 'pendek']);

        $this->postJson('/_deploy/finish', [], ['X-Deploy-Token' => 'pendek'])->assertNotFound();
    }

    public function test_wrong_token_is_rejected(): void
    {
        $this->postJson('/_deploy/finish', [], ['X-Deploy-Token' => 'salah'])->assertNotFound();
    }

    public function test_only_post_and_known_actions_are_allowed(): void
    {
        $this->getJson('/_deploy/finish', ['X-Deploy-Token' => self::TOKEN])->assertMethodNotAllowed();
        $this->postJson('/_deploy/hapus-semua', [], ['X-Deploy-Token' => self::TOKEN])->assertNotFound();
    }

    public function test_finish_migrates_caches_and_goes_live(): void
    {
        $this->fakeArtisan();

        $this->postJson('/_deploy/finish', [], ['X-Deploy-Token' => self::TOKEN])
            ->assertOk()
            ->assertJson(['ok' => true, 'action' => 'finish']);

        $this->assertArtisanCalls(['migrate', 'kita:kecilkan-foto', 'optimize:clear', 'optimize', 'up']);
        $this->assertFileExists($this->root.'/public/storage');
    }

    public function test_finish_replaces_a_copied_storage_folder_with_a_link(): void
    {
        $this->fakeArtisan();
        $link = $this->root.'/public/storage';
        $target = $this->root.'/storage/app/public';
        File::ensureDirectoryExists($link.'/berita');
        File::put($link.'/berita/lama.jpg', 'salinan dari zip');
        File::ensureDirectoryExists($target.'/pegawai');
        File::put($target.'/pegawai/baru.png', 'upload dari CMS');

        $this->postJson('/_deploy/finish', [], ['X-Deploy-Token' => self::TOKEN])->assertOk();

        $this->assertSame('upload dari CMS', File::get($link.'/pegawai/baru.png'));
        $this->assertSame('salinan dari zip', File::get($target.'/berita/lama.jpg'));
        $this->assertCount(1, File::glob($this->root.'/storage/app/storage-folder-lama-*'));

        // Dijalankan lagi: tautan yang sudah benar dibiarkan, tidak ada cadangan baru.
        $this->postJson('/_deploy/finish', [], ['X-Deploy-Token' => self::TOKEN])->assertOk();
        $this->assertCount(1, File::glob($this->root.'/storage/app/storage-folder-lama-*'));
        $this->assertSame('upload dari CMS', File::get($link.'/pegawai/baru.png'));
    }

    public function test_down_enables_maintenance_mode(): void
    {
        $this->fakeArtisan();

        $this->postJson('/_deploy/down', [], ['X-Deploy-Token' => self::TOKEN])->assertOk()->assertJson(['ok' => true]);
        $this->assertArtisanCalls(['down']);
    }

    public function test_seed_runs_only_on_an_empty_database(): void
    {
        $this->fakeArtisan();
        $this->postJson('/_deploy/seed', [], ['X-Deploy-Token' => self::TOKEN])->assertOk();
        $this->assertArtisanCalls(['db:seed']);

        User::factory()->create();
        $this->postJson('/_deploy/seed', [], ['X-Deploy-Token' => self::TOKEN])
            ->assertOk()
            ->assertJsonPath('output', 'Dilewati: database sudah berisi data.');
        $this->assertArtisanCalls(['db:seed']);
    }

    public function test_hook_runs_without_session_or_csrf_middleware(): void
    {
        $route = app('router')->getRoutes()->getByName('deploy.hook');

        $this->assertContains('web', $route->excludedMiddleware());
    }
}
