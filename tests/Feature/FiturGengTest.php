<?php

namespace Tests\Feature;

use App\Livewire\CuacaTujuan;
use App\Livewire\Galeri;
use App\Livewire\Kuis;
use App\Livewire\Voting;
use App\Models\Member;
use App\Models\Photo;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\QuizScore;
use App\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FiturGengTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    // ---------- Voting ----------

    public function test_voting_harus_pilih_nama_dulu(): void
    {
        $poll = Poll::query()->whereNotNull('trip_id')->first();

        Livewire::test(Voting::class, ['tripId' => Trip::next()->id])
            ->assertSee($poll->pertanyaan)
            ->assertSee('Tujuan trip Jilid 3?')     // voting umum ikut tampil
            ->call('vote', $poll->id, $poll->options->first()->id)
            ->assertDispatched('toast');

        $this->assertSame(5, $poll->votes()->count()); // tidak bertambah
    }

    public function test_satu_anggota_satu_suara_dan_bisa_ganti(): void
    {
        $poll = Poll::query()->whereNotNull('trip_id')->first();
        [$a, $b] = $poll->options->take(2)->all();
        $dimas = Member::query()->where('name', 'Imah')->first();

        Livewire::test(Voting::class, ['tripId' => Trip::next()->id])
            ->call('pilihAnggota', $dimas->id)
            ->call('vote', $poll->id, $a->id)
            ->call('vote', $poll->id, $b->id);

        $suara = PollVote::query()->where('poll_id', $poll->id)->where('member_id', $dimas->id)->get();
        $this->assertCount(1, $suara);
        $this->assertSame($b->id, $suara->first()->poll_option_id);
    }

    public function test_voting_ditutup_tidak_bisa_divote(): void
    {
        $poll = Poll::query()->whereNotNull('trip_id')->first();
        $poll->update(['ditutup' => true]);

        Livewire::test(Voting::class, ['tripId' => Trip::next()->id])
            ->call('pilihAnggota', Member::query()->first()->id)
            ->call('vote', $poll->id, $poll->options->first()->id)
            ->assertForbidden();
    }

    // ---------- Itinerary ----------

    public function test_itinerary_tampil_dengan_jam_wita(): void
    {
        $this->get('/next-trip')
            ->assertOk()
            ->assertSee('Jadwal')
            ->assertSee('JAM WITA')
            ->assertSee('Misi sate rembiga')
            ->assertSee('Hari 5');
    }

    // ---------- Cuaca ----------

    public function test_cuaca_belum_muncul_kalau_trip_masih_jauh(): void
    {
        $this->travelTo(Trip::next()->berangkat_at->copy()->subDays(60));
        Http::fake();

        Livewire::withoutLazyLoading()->test(CuacaTujuan::class, ['trip' => Trip::next()])
            ->assertSee('Masih kejauhan buat diramal');
        Http::assertNothingSent();
    }

    public function test_cuaca_tampil_saat_mendekati_hari_h(): void
    {
        $this->travelTo(Trip::next()->berangkat_at->copy()->subDays(3));
        $harian = fn ($kode, $maks) => ['daily' => [
            'time' => ['2027-03-20', '2027-03-21'],
            'weather_code' => [$kode, 3],
            'temperature_2m_max' => [$maks, 30.2],
            'temperature_2m_min' => [24.1, 23.8],
            'precipitation_probability_max' => [10, 60],
        ]];
        Http::fake(['api.open-meteo.com/*' => Http::response(array_fill(0, 5, $harian(0, 31.4)))]);

        Livewire::withoutLazyLoading()->test(CuacaTujuan::class, ['trip' => Trip::next()])
            ->assertSee('Gili Trawangan')
            ->assertSee('☀️')
            ->assertSee('31°');
    }

    // ---------- Upload foto ----------

    public function test_upload_foto_ke_galeri(): void
    {
        Storage::fake('public');

        Livewire::test(Galeri::class)
            ->set('foto', UploadedFile::fake()->image('sunset.jpg', 800, 600))
            ->set('pengirim', 'Hanif')
            ->set('judul', 'Sunset di Merese')
            ->set('kategori', 'Pantai & Sunset')
            ->call('upload')
            ->assertHasNoErrors()
            ->assertSee('Sunset di Merese');

        $foto = Photo::query()->where('title', 'Sunset di Merese')->first();
        $this->assertTrue($foto->isUpload());
        $this->assertStringEndsWith('.webp', $foto->image, 'foto dari HP disimpan sebagai WebP');
        Storage::disk('public')->assertExists($foto->image);
        $this->assertCount(1, Storage::disk('public')->allFiles(Photo::FOLDER), 'file asli tidak ditinggal');

        $foto->delete();
        Storage::disk('public')->assertMissing($foto->image);
    }

    public function test_filter_galeri_berdasarkan_tempat(): void
    {
        Storage::fake('public');
        Photo::query()->first()->update(['tempat' => 'Garassi Kopi']);

        $galeri = Livewire::test(Galeri::class)
            ->assertSee('Semua tempat')
            ->call('pilihTempat', 'Garassi Kopi')
            ->assertSet('tempat', 'Garassi Kopi');
        $this->assertCount(1, $galeri->get('photos'));

        // Upload dengan tempat baru langsung jadi pilihan filter
        $galeri->set('foto', UploadedFile::fake()->image('kcm.jpg', 800, 600))
            ->set('pengirim', 'Dita')
            ->set('judul', 'Antre tiket')
            ->set('tempatFoto', 'Kota Cinema Mall')
            ->call('upload')
            ->assertHasNoErrors()
            ->assertSet('tempat', '');
        $this->assertSame(['Kota Cinema Mall', 'Garassi Kopi'], array_keys(Photo::daftarTempat()));

        // Tempat yang tidak ada → kembali ke semua
        $galeri->call('pilihTempat', 'Bulan')->assertSet('tempat', '');
    }

    public function test_upload_menolak_file_bukan_gambar(): void
    {
        Storage::fake('public');

        Livewire::test(Galeri::class)
            ->set('foto', UploadedFile::fake()->create('virus.pdf', 100, 'application/pdf'))
            ->set('pengirim', 'Hanif')
            ->set('judul', 'Bukan foto')
            ->call('upload')
            ->assertHasErrors('foto');
    }

    // ---------- Kuis ----------

    public function test_kuis_dari_awal_sampai_skor_tersimpan(): void
    {
        $kuis = Livewire::test(Kuis::class)->call('mulai')->assertSet('fase', 'main');
        $this->assertCount(Kuis::JUMLAH_SOAL, $kuis->get('soal'));

        // Jawab semua soal dengan kunci yang benar (diambil dari sesi server)
        for ($i = 0; $i < Kuis::JUMLAH_SOAL; $i++) {
            $kuis->call('jawab', session('kuis.kunci')[$i])->call('lanjut');
        }

        $kuis->assertSet('fase', 'selesai')
            ->assertSet('skor', Kuis::JUMLAH_SOAL)
            ->set('nama', 'Layali')
            ->call('simpanSkor')
            ->assertSee('Layali');

        $this->assertDatabaseHas('quiz_scores', ['nama' => 'Layali', 'skor' => Kuis::JUMLAH_SOAL]);
    }

    public function test_kuis_tidak_bisa_menjawab_dua_kali(): void
    {
        $kuis = Livewire::test(Kuis::class)->call('mulai');
        $salah = (session('kuis.kunci')[0] + 1) % 4;

        $kuis->call('jawab', $salah)->call('jawab', session('kuis.kunci')[0])->assertSet('skor', 0);
    }

    public function test_kunci_jawaban_tidak_dikirim_ke_browser(): void
    {
        $kuis = Livewire::test(Kuis::class)->call('mulai');

        $this->assertArrayNotHasKey('kunci', $kuis->get('soal')[0]);
        $this->assertNull($kuis->get('kunciTerakhir'));
        $this->assertSame(0, QuizScore::query()->count());
    }
}
