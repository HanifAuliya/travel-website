<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * Ekstraksi paket deploy diarahkan ke folder sementara (bukan file proyek).
 */
class DeployPackageTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'uji-token-deploy-yang-panjangnya-lebih-dari-32-karakter';

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/kitakita-deploy-test-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->root.'/app');
        File::ensureDirectoryExists($this->root.'/public_html');

        config([
            'app.deploy_token' => self::TOKEN,
            'app.deploy_base_path' => $this->root.'/app',
            'app.deploy_public_path' => $this->root.'/public_html',
            'app.deploy_state_path' => $this->root.'/app/storage/app/deploy-sha',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    /**
     * @param  array<string, string>  $files
     */
    private function makeZip(array $files): UploadedFile
    {
        $path = $this->root.'/package-'.bin2hex(random_bytes(4)).'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        foreach ($files as $name => $contents) {
            $zip->addFromString($name, $contents);
        }
        $zip->close();

        return new UploadedFile($path, 'package.zip', 'application/zip', null, true);
    }

    private function upload(UploadedFile $package, string $sha = 'abc1234')
    {
        return $this->post('/_deploy/package', ['package' => $package, 'sha' => $sha], ['X-Deploy-Token' => self::TOKEN, 'Accept' => 'application/json']);
    }

    public function test_status_is_empty_before_the_first_package(): void
    {
        file_put_contents($this->root.'/app/composer.lock', '{"packages":[]}');

        $this->postJson('/_deploy/status', [], ['X-Deploy-Token' => self::TOKEN])
            ->assertOk()
            ->assertJson(['sha' => null, 'composer_lock' => hash('sha256', '{"packages":[]}')]);
    }

    public function test_package_is_extracted_to_app_and_public_folders(): void
    {
        file_put_contents($this->root.'/public_html/index.php', 'INDEX KHUSUS HOSTING');
        file_put_contents($this->root.'/app/.env', 'APP_KEY=rahasia');

        $this->upload($this->makeZip([
            'app/Baru.php' => '<?php // baru',
            'resources/views/halaman.blade.php' => 'halaman',
            'public/build/manifest.json' => '{}',
            'public/index.php' => 'index bawaan laravel',
            '.env' => 'APP_KEY=bocor',
            'storage/app/public/foto.jpg' => 'timpa',
        ]), 'abcdef1234567')
            ->assertOk()
            ->assertJson(['ok' => true, 'written' => 3, 'skipped' => 3, 'sha' => 'abcdef1234567']);

        $this->assertFileExists($this->root.'/app/app/Baru.php');
        $this->assertFileExists($this->root.'/app/resources/views/halaman.blade.php');
        $this->assertFileExists($this->root.'/public_html/build/manifest.json');
        $this->assertSame('INDEX KHUSUS HOSTING', file_get_contents($this->root.'/public_html/index.php'));
        $this->assertSame('APP_KEY=rahasia', file_get_contents($this->root.'/app/.env'));
        $this->assertFileDoesNotExist($this->root.'/app/storage/app/public/foto.jpg');

        $this->postJson('/_deploy/status', [], ['X-Deploy-Token' => self::TOKEN])->assertJsonPath('sha', 'abcdef1234567');
    }

    public function test_files_removed_from_the_repo_are_deleted_on_the_server(): void
    {
        File::ensureDirectoryExists($this->root.'/app/app/Lama');
        file_put_contents($this->root.'/app/app/Lama/Usang.php', '<?php // usang');
        file_put_contents($this->root.'/public_html/robots.txt', 'statis');
        file_put_contents($this->root.'/app/.env', 'APP_KEY=rahasia');

        $this->upload($this->makeZip([
            'app/Baru.php' => '<?php // baru',
            '.deploy/deleted.txt' => "app/Lama/Usang.php\npublic/robots.txt\n.env\n../keluar.php\n",
        ]))->assertOk()->assertJson(['written' => 1, 'deleted' => 2]);

        $this->assertFileDoesNotExist($this->root.'/app/app/Lama/Usang.php');
        $this->assertFileDoesNotExist($this->root.'/public_html/robots.txt');
        $this->assertSame('APP_KEY=rahasia', file_get_contents($this->root.'/app/.env'));
        $this->assertFileDoesNotExist($this->root.'/app/.deploy/deleted.txt');
    }

    public function test_existing_files_are_overwritten(): void
    {
        File::ensureDirectoryExists($this->root.'/app/config');
        file_put_contents($this->root.'/app/config/app.php', 'lama');

        $this->upload($this->makeZip(['config/app.php' => 'baru']))->assertOk();

        $this->assertSame('baru', file_get_contents($this->root.'/app/config/app.php'));
    }

    public function test_path_traversal_is_rejected(): void
    {
        $this->upload($this->makeZip(['../keluar.php' => '<?php evil();']))
            ->assertStatus(500)
            ->assertJson(['ok' => false]);

        $this->assertFileDoesNotExist($this->root.'/keluar.php');
        $this->assertFileDoesNotExist(dirname($this->root).'/keluar.php');
    }

    public function test_invalid_upload_is_rejected(): void
    {
        $this->upload(UploadedFile::fake()->create('bukan.txt', 1, 'text/plain'))->assertStatus(422);
        $this->post('/_deploy/package', ['sha' => 'abc1234'], ['X-Deploy-Token' => self::TOKEN, 'Accept' => 'application/json'])->assertStatus(422);
    }

    public function test_package_requires_the_token(): void
    {
        $this->post('/_deploy/package', ['package' => $this->makeZip(['app/X.php' => 'x']), 'sha' => 'abc1234'], ['X-Deploy-Token' => 'salah'])
            ->assertNotFound();

        $this->assertFileDoesNotExist($this->root.'/app/app/X.php');
    }
}
