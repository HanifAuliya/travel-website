<?php

namespace Tests\Feature;

use App\Admin\Resources;
use App\Livewire\Game\Lobi;
use App\Livewire\Game\Main;
use App\Models\GamePemain;
use App\Models\GameRoom;
use App\Models\Member;
use App\Support\Skd\Karakter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GameKumpulTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /** @return array{0: GameRoom, 1: list<GamePemain>} */
    private function room(string $jenis, int $n, bool $online = false): array
    {
        $room = GameRoom::buat($jenis, $online);
        $orang = Member::query()->orderBy('urutan')->take($n)->get()->map(fn (Member $m) => GamePemain::create([
            'room_id' => $room->id, 'nama' => $m->name, 'karakter' => Karakter::kunci($m), 'terlihat_at' => now(),
        ]))->all();
        $room->update(['host_id' => $orang[0]->id]);

        return [$room->fresh(), $orang];
    }

    private function lihatSebagai(GameRoom $room, GamePemain $p): \Illuminate\Testing\TestResponse
    {
        session(["game.pemain.{$room->id}" => $p->id]);

        return $this->get('/game/' . $room->kode);
    }

    public function test_menu_game_bikin_room_dan_gabung(): void
    {
        $this->get('/')->assertOk()->assertSee(route('game'));
        $this->get('/game')->assertOk()->assertSee('Penyusup')->assertSee('Malam di Desa')->assertSee('Tebak Gaya');

        $hanif = Member::query()->where('name', 'Hanif')->first();
        Livewire::test(Lobi::class)->set('karakter', Karakter::kunci($hanif))->set('jenis', 'desa')->call('buat')->assertHasNoErrors()->assertRedirect();
        $room = GameRoom::query()->latest('id')->first();
        $this->assertSame('desa', $room->jenis);
        $this->assertSame('Hanif', $room->pemain()->first()->nama);

        Livewire::test(Lobi::class)->set('kodeGabung', strtolower($room->kode))->call('gabung')->assertRedirect(route('game.room', $room->kode));
        Livewire::test(Lobi::class)->set('kodeGabung', 'ZZZZ')->call('gabung')->assertHasErrors('kodeGabung');
        Livewire::test(Lobi::class)->set('karakter', '')->set('jenis', 'desa')->call('buat')->assertHasErrors('karakter');

        // Orang lain masuk room pakai karakternya sendiri
        session()->forget("game.pemain.{$room->id}"); // HP lain
        $dita = Member::query()->where('name', 'Dita')->first();
        Livewire::test(Main::class, ['room' => $room])->set('karakter', Karakter::kunci($dita))->call('masuk')->assertHasNoErrors();
        $this->assertSame(2, $room->aktif()->count());
        $this->assertNotNull(Resources::find('game-kata'));
    }

    public function test_ganti_game_di_room_yang_sama(): void
    {
        [$room, $o] = $this->room('kursi', 6);
        [$host, $lain] = $o;
        $this->lihatSebagai($room, $lain)->assertOk()->assertDontSee('Ganti game');
        $this->lihatSebagai($room, $host)->assertOk()->assertSee('Ganti game');
        Livewire::test(Main::class, ['room' => $room])->call('gantiGame', 'ngawur');
        $this->assertSame('kursi', $room->fresh()->jenis);

        // Lagi main: nggak bisa. Selesai: pindah ke lobi game baru, orang & skornya tetap
        $this->assertNull($room->mulai());
        $this->assertFalse($room->fresh()->gantiGame('sandi'));
        $host->update(['skor' => 3]);
        $room->fresh()->update(['status' => 'selesai']);
        Livewire::test(Main::class, ['room' => $room->fresh()])->call('gantiGame', 'sandi')->assertSee('Sandi Kata');
        $room = $room->fresh();
        $this->assertSame(['sandi', 'lobi', null, 6, 3], [$room->jenis, $room->status, $room->fase, $room->aktif()->count(), $host->fresh()->skor]);

        // Semua game bisa disambung satu sama lain di room yang sama
        foreach (array_keys(GameRoom::JENIS) as $jenis) {
            $this->assertTrue($room->gantiGame($jenis));
            $this->assertNull($room->mulai(), $jenis);
            $this->lihatSebagai($room->fresh(), $host)->assertOk();
            $room->fresh()->update(['status' => 'selesai']);
            $room->refresh();
        }

        // Yang bukan host ditolak
        session(["game.pemain.{$room->id}" => $lain->id]);
        Livewire::test(Main::class, ['room' => $room])->call('gantiGame', 'kursi')->assertForbidden();
    }

    public function test_menu_game_pilih_jenis_dulu_baru_bikin_ruangan(): void
    {
        // Langkah 1: daftar game lengkap dengan "mirip apa", belum ada form bikin ruangan
        $this->get('/game')->assertOk()
            ->assertSee('MAU MAIN APA?')->assertSee('mirip UNO')->assertSee('mirip Werewolf / Mafia')
            ->assertSee('Gabung Ruangan')->assertDontSee('Buat Ruangan');

        // Klik game → langkah 2: cara main + form, tersimpan di URL
        Livewire::test(Lobi::class)
            ->call('pilihJenis', 'habisin')
            ->assertSet('jenis', 'habisin')
            ->assertSee('Bikin Ruangan Habisin!')->assertSee('Sisa satu kartu wajib teriak')->assertDontSee('Main bareng')
            ->call('gantiGame')->assertSet('jenis', '')->assertSee('mirip UNO');
        Livewire::withQueryParams(['main' => 'penyusup'])->test(Lobi::class)
            ->assertSee('Bikin Ruangan Penyusup')->assertSee('Main bareng');
        Livewire::withQueryParams(['main' => 'ngawur'])->test(Lobi::class)->assertSet('jenis', '');
        Livewire::test(Lobi::class)->call('pilihJenis', 'ngawur')->assertSet('jenis', '');

        // Belum pilih game → nggak bisa bikin ruangan
        $hanif = Member::query()->where('name', 'Hanif')->first();
        Livewire::test(Lobi::class)->set('karakter', Karakter::kunci($hanif))->call('buat')->assertHasErrors('jenis');
    }

    public function test_belum_cukup_orang_nggak_bisa_mulai(): void
    {
        [$room] = $this->room('desa', 4);
        $this->assertStringContainsString('minimal 5', $room->mulai());
        $this->assertSame('lobi', $room->fresh()->status);
    }

    public function test_penyusup_satu_orang_beda_kata_dan_warga_menang_kalau_ketahuan(): void
    {
        [$room, $orang] = $this->room('penyusup', 4);
        $this->assertNull($room->mulai());
        $room->refresh();
        $this->assertSame('jelaskan', $room->fase);

        $pemain = $room->pemain()->get();
        $penyusup = $pemain->firstWhere('peran', 'penyusup');
        $this->assertSame(1, $pemain->where('peran', 'penyusup')->count());
        $this->assertSame($room->isi('penyusup'), $penyusup->kata);
        $this->assertCount(1, $pemain->where('peran', 'warga')->pluck('kata')->unique());
        $this->assertNotSame($room->isi('warga'), $room->isi('penyusup'));

        // Tiap HP cuma lihat katanya sendiri
        $warga = $pemain->firstWhere('peran', 'warga');
        $this->lihatSebagai($room, $warga)->assertSee($room->isi('warga'))->assertDontSee($room->isi('penyusup'));

        $room->lanjut(); // host buka voting
        $this->assertSame('vote', $room->fresh()->fase);
        foreach ($pemain as $p) {
            $room->fresh()->aksi($p, 'vote', $p->id === $penyusup->id ? $warga->id : $penyusup->id);
        }

        $room->refresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame('warga', $room->isi('pemenang'));
        $this->assertFalse($penyusup->fresh()->hidup);
        $this->assertSame(1, $warga->fresh()->skor);
        $this->assertSame(0, $penyusup->fresh()->skor);
        $this->lihatSebagai($room, $warga)->assertSee('Warga menang')->assertSee($room->isi('penyusup'));

        // Main lagi: peran diacak ulang, semua hidup lagi
        $room->mulai();
        $this->assertSame('main', $room->fresh()->status);
        $this->assertSame(4, $room->hidup()->count());
    }

    public function test_penyusup_bisa_ganti_kata_yang_udah_pernah(): void
    {
        [$room, [$a]] = $this->room('penyusup', 4);
        $room->mulai();
        $room->refresh();
        $lama = $room->isi('kata_dipakai');
        $this->lihatSebagai($room, $a)->assertSee('Udah pernah kata ini?');
        $room->aksi($a, 'ganti_kata');
        $this->lihatSebagai($room, $a)->assertSee('minta ganti');
        $room->refresh();
        $this->assertCount(count($lama) + 1, array_unique($room->isi('kata_dipakai')));
        $this->assertSame('jelaskan', $room->fase);
        $this->assertSame(1, $room->pemain()->where('peran', 'penyusup')->where('kata', $room->isi('penyusup'))->count());
        $this->assertSame(3, $room->pemain()->where('peran', 'warga')->where('kata', $room->isi('warga'))->count());

        $kata = $room->isi('kata_dipakai');
        $room->lanjut(); // sudah voting: nggak bisa ganti lagi
        $this->lihatSebagai($room, $a)->assertDontSee('Udah pernah kata ini?');
        $room->fresh()->aksi($a, 'ganti_kata');
        $this->assertSame($kata, $room->refresh()->isi('kata_dipakai'));
        $this->assertGreaterThan(600, \App\Models\GameKata::where('jenis', 'penyusup')->count());
    }

    public function test_penyusup_menang_kalau_bertahan_sampai_tinggal_dua(): void
    {
        [$room] = $this->room('penyusup', 3);
        $room->mulai();
        $pemain = $room->pemain()->get();
        $penyusup = $pemain->firstWhere('peran', 'penyusup');
        [$w1, $w2] = $pemain->where('peran', 'warga')->values()->all();

        $room->lanjut();
        // Nggak boleh milih diri sendiri
        $room->fresh()->aksi($w1, 'vote', $w1->id);
        $this->assertSame([], $room->fresh()->suaraFase('vote'));

        // Seri (masing-masing 1 suara) → nggak ada yang keluar
        $room->fresh()->aksi($w1, 'vote', $w2->id);
        $room->fresh()->aksi($w2, 'vote', $penyusup->id);
        $room->fresh()->aksi($penyusup, 'vote', $w1->id);
        $room->refresh();
        $this->assertSame('hasil', $room->fase);
        $this->assertNull($room->isi('terakhir')['id']);
        $this->assertSame(3, $room->hidup()->count());

        // Ronde 2: satu warga tersingkir → sisa 2 orang & penyusup masih hidup → penyusup menang
        $room->lanjut();
        $this->assertSame(2, $room->fresh()->ronde);
        $room->fresh()->lanjut();
        $room->fresh()->aksi($w1, 'vote', $w2->id);
        $room->fresh()->aksi($penyusup, 'vote', $w2->id);
        $room->fresh()->aksi($w2, 'vote', $penyusup->id);
        $room->refresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame('penyusup', $room->isi('pemenang'));
        $this->assertSame(1, $penyusup->fresh()->skor);
    }

    public function test_malam_di_desa_peran_aksi_malam_dan_voting(): void
    {
        [$room] = $this->room('desa', 5);
        $room->mulai();
        $room->refresh();
        $pemain = $room->pemain()->get();
        $this->assertSame(['pengkhianat' => 1, 'peramal' => 1, 'penjaga' => 1, 'warga' => 2], collect(['pengkhianat', 'peramal', 'penjaga', 'warga'])->mapWithKeys(fn ($p) => [$p => $pemain->where('peran', $p)->count()])->all());
        $this->assertSame('malam', $room->fase);

        $jahat = $pemain->firstWhere('peran', 'pengkhianat');
        $peramal = $pemain->firstWhere('peran', 'peramal');
        $penjaga = $pemain->firstWhere('peran', 'penjaga');
        $warga = $pemain->where('peran', 'warga')->values();

        // Warga cuma tahu perannya sendiri
        $this->lihatSebagai($room, $warga[0])->assertSee('Warga')->assertDontSee('Pengkhianat</div>', false)->assertDontSee('Temanmu sesama');

        // Aksi yang bukan perannya diabaikan
        $room->aksi($warga[0], 'bunuh', $warga[1]->id);
        $this->assertSame([], $room->fresh()->suaraFase('bunuh'));

        // Malam 1: incar warga[0], tapi dijaga → selamat; peramal menerawang si pengkhianat
        $room->fresh()->aksi($jahat, 'bunuh', $warga[0]->id);
        $room->fresh()->aksi($penjaga, 'jaga', $warga[0]->id);
        $room->fresh()->aksi($peramal, 'terawang', $jahat->id);
        $room->refresh();
        $this->assertSame('pagi', $room->fase);
        $this->assertNull($room->isi('malam')['korban']);
        $this->assertTrue($room->isi('malam')['selamat']);
        $this->assertTrue($room->isi('terawang')[0]['pengkhianat']);
        $this->lihatSebagai($room, $peramal)->assertSee('ADALAH PENGKHIANAT');

        // Siang: semua usir si pengkhianat → warga menang
        $room->lanjut();
        foreach ($room->hidup()->get() as $p) {
            $room->fresh()->aksi($p, 'vote', $p->id === $jahat->id ? $warga[0]->id : $jahat->id);
        }
        $room->refresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame('warga', $room->isi('pemenang'));
        $this->assertSame(0, $jahat->fresh()->skor);
        $this->assertSame(1, $peramal->fresh()->skor);
    }

    public function test_malam_di_desa_pengkhianat_menang_kalau_jumlahnya_imbang(): void
    {
        [$room] = $this->room('desa', 5);
        $room->mulai();
        $pemain = $room->pemain()->get();
        $jahat = $pemain->firstWhere('peran', 'pengkhianat');
        $korban = $pemain->where('peran', '!=', 'pengkhianat')->values();

        // Malam 1: korban[0] mati (penjaga jaga orang lain), host paksa pagi tanpa nunggu peramal
        $room->fresh()->aksi($jahat, 'bunuh', $korban[0]->id);
        $room->fresh()->aksi($pemain->firstWhere('peran', 'penjaga'), 'jaga', $jahat->id);
        $room->fresh()->lanjut();
        $room->refresh();
        $this->assertSame('pagi', $room->fase);
        $this->assertFalse($korban[0]->fresh()->hidup);

        // Siang: semua lewati → nggak ada yang diusir
        $room->lanjut();
        foreach ($room->hidup()->get() as $p) {
            $room->fresh()->aksi($p, 'vote', null);
        }
        $room->refresh();
        $this->assertSame('hasil', $room->fase);
        $this->assertNull($room->isi('terakhir')['id']);

        // Malam 2 & 3: tinggal 1 pengkhianat vs 1 warga → pengkhianat menang
        foreach ([1, 2] as $i) {
            $room->lanjut();
            $sasaran = $room->hidup()->where('peran', '!=', 'pengkhianat')->where('peran', '!=', 'penjaga')->first()
                ?? $room->hidup()->where('peran', '!=', 'pengkhianat')->first();
            $room->fresh()->aksi($jahat, 'bunuh', $sasaran->id);
            $room->fresh()->lanjut();
            $room->refresh();
            if ($room->status === 'selesai') {
                break;
            }
            $room->lanjut();
            $room->lanjut(); // voting ditutup tanpa suara
        }
        $this->assertSame('selesai', $room->status);
        $this->assertSame('pengkhianat', $room->isi('pemenang'));
        $this->assertSame(1, $jahat->fresh()->skor);
    }

    public function test_tebak_gaya_dua_tim_gantian_dan_kata_cuma_di_hp_yang_memperagakan(): void
    {
        [$room, $orang] = $this->room('gaya', 4);
        $room->mulai();
        $room->refresh();
        $pemain = $room->pemain()->get();
        $this->assertSame(2, $pemain->where('tim', 1)->count());
        $this->assertSame(2, $pemain->where('tim', 2)->count());
        $antrian = $room->isi('antrian');
        $this->assertCount(4, $antrian);
        $this->assertSame([1, 2, 1, 2], array_map(fn ($id) => $pemain->firstWhere('id', $id)->tim, $antrian));

        $peraga = $pemain->firstWhere('id', $antrian[0]);
        $lain = $pemain->firstWhere('id', $antrian[1]);
        $room->aksi($lain, 'mulai'); // bukan gilirannya
        $this->assertSame('siap', $room->fresh()->fase);

        $room->aksi($peraga, 'mulai');
        $room->refresh();
        $this->assertSame('main', $room->fase);
        $kata = $room->isi('kata');
        $this->lihatSebagai($room, $peraga)->assertSee($kata)->assertSee('Benar!');
        $this->lihatSebagai($room, $lain)->assertDontSee($kata)->assertSee('lagi memperagakan');

        $room->aksi($peraga, 'benar');
        $room->fresh()->aksi($peraga, 'benar');
        $room->fresh()->aksi($peraga, 'lewat');
        $room->refresh();
        $this->assertSame(2, $room->isi('skor')[1]);
        $this->assertCount(2, $room->isi('benar'));

        // Waktu habis → giliran berikutnya (tim 2)
        $this->travel(61)->seconds();
        $room->periksa();
        $room->refresh();
        $this->assertSame('siap', $room->fase);
        $this->assertSame(1, $room->isi('giliran'));
        $this->assertSame(2, count($room->isi('riwayat')[0]['benar']));

        // Host lewati sisa giliran → selesai, tim 1 menang
        $room->lanjut();
        $room->lanjut();
        $room->lanjut();
        $room->refresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame('tim1', $room->isi('pemenang'));
        $this->assertSame(1, $peraga->fresh()->skor);
        $this->lihatSebagai($room, $lain)->assertSee('Tim 1 menang');
    }

    public function test_truth_or_dare_putar_pilih_saksi_dan_pemenang(): void
    {
        [$room, $orang] = $this->room('truthdare', 3);
        $this->assertNull($room->mulai());
        $room->refresh();
        $this->assertSame('putar', $room->fase);
        $this->assertSame(9, $room->isi('total'));
        $this->get('/game')->assertSee('Truth or Dare');

        // Siapa aja boleh putar
        $room->aksi($orang[2], 'putar');
        $room->refresh();
        $this->assertSame('pilih', $room->fase);
        $kena = $room->pemain()->find($room->isi('giliran'));
        $lain = collect($orang)->first(fn ($p) => $p->id !== $kena->id);

        // Yang bukan giliran nggak bisa milih
        $room->aksi($lain, 'dare');
        $this->assertSame('pilih', $room->fresh()->fase);

        $room->fresh()->aksi($kena, 'truth');
        $room->refresh();
        $this->assertSame('tantangan', $room->fase);
        $soal = $room->isi('soal');
        $this->assertTrue(\App\Models\GameKata::query()->where('jenis', 'truth')->where('kata', $soal)->exists());
        $this->lihatSebagai($room, $lain)->assertSee($soal)->assertSee('Sah, udah dijawab');
        $this->lihatSebagai($room, $kena)->assertSee('Ganti soal')->assertDontSee('Sah, udah dijawab');

        // Ganti soal cuma sekali
        $room->aksi($kena, 'ganti');
        $room->refresh();
        $this->assertTrue($room->isi('diganti'));
        $soal2 = $room->isi('soal');
        $room->aksi($kena, 'ganti');
        $this->assertSame($soal2, $room->fresh()->isi('soal'));

        // Yang kena nggak bisa ngesahin dirinya sendiri; saksi yang ngesahin
        $room->aksi($kena, 'sah');
        $this->assertSame('tantangan', $room->fresh()->fase);
        $room->fresh()->aksi($lain, 'sah');
        $room->refresh();
        $this->assertSame('putar', $room->fase);
        $this->assertSame(1, $room->isi('poin')[$kena->id]);
        $this->assertSame(1, $room->isi('putaran'));

        // Putaran berikut: nggak kena orang yang sama dua kali berturut-turut
        $room->aksi($lain, 'putar');
        $room->refresh();
        $this->assertNotSame($kena->id, $room->isi('giliran'));
        $kena2 = $room->pemain()->find($room->isi('giliran'));
        $room->aksi($kena2, 'dare');
        $room->fresh()->aksi($kena2, 'nyerah');
        $room->refresh();
        $this->assertSame(1, $room->isi('nyerah')[$kena2->id]);
        $this->assertSame(0, $room->isi('poin')[$kena2->id]);

        // Host akhiri game → yang poinnya paling banyak menang
        $room->lanjut();
        $room->refresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame([$kena->id], $room->isi('pemenang_ids'));
        $this->assertSame(1, $kena->fresh()->skor);
        $this->lihatSebagai($room, $lain)->assertSee('paling berani')->assertSee($soal2);
    }

    public function test_truth_or_dare_selesai_sendiri_setelah_semua_putaran(): void
    {
        [$room, $orang] = $this->room('truthdare', 3);
        $room->mulai();
        for ($i = 0; $i < 9; $i++) {
            $room->fresh()->aksi($orang[0], 'putar');
            $room->refresh();
            $this->assertSame('pilih', $room->fase);
            $room->lanjut(); // host acakin pilihan
            $this->assertSame('tantangan', $room->fresh()->fase);
            $room->fresh()->lanjut(); // host lewati
        }
        $room->refresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame('seri', $room->isi('pemenang'));
        $this->assertCount(9, $room->isi('riwayat'));
        // Tiap orang kebagian rata: 3 kali
        $this->assertSame([3, 3, 3], collect($room->isi('riwayat'))->countBy('pemain')->values()->all());
    }

    public function test_penyusup_online_gantian_ngetik_petunjuk_lalu_voting(): void
    {
        // Pilih mode online waktu bikin room
        $hanif = Member::query()->where('name', 'Hanif')->first();
        Livewire::test(Lobi::class)->set('karakter', Karakter::kunci($hanif))->set('jenis', 'penyusup')
            ->assertSee('Online')->set('online', true)->call('buat')->assertRedirect();
        $this->assertTrue(GameRoom::query()->latest('id')->first()->online);
        // Game lain nggak bisa online
        $this->assertFalse(GameRoom::buat('desa', true)->online);

        [$room] = $this->room('penyusup', 3, true);
        $room->mulai();
        $room->refresh();
        $urutan = $room->isi('urutan');
        $pemain = $room->pemain()->get()->keyBy('id');
        [$a, $b, $c] = array_map(fn ($id) => $pemain[$id], $urutan);
        $this->assertSame($a->id, \App\Support\Game\Penyusup::penulis($room));
        $this->lihatSebagai($room, $a)->assertSee('Gantian tulis petunjuk')->assertSee('Petunjuk buat katamu');
        $this->lihatSebagai($room, $b)->assertDontSee('Petunjuk buat katamu')->assertSee('lagi ngetik');

        // Bukan giliran → ditolak; sebut kata sendiri → ditolak
        $this->assertNotNull($room->tulis($b, 'halo'));
        $this->assertSame('Jangan sebut katamu langsung 😉', $room->tulis($a, 'pokoknya ' . mb_strtoupper($a->kata) . ' deh'));
        $this->assertNull($room->tulis($a, 'enak dimakan'));
        $room->refresh();
        $this->assertSame($b->id, \App\Support\Game\Penyusup::penulis($room));

        // Lewat 60 detik → giliran b dilewati otomatis
        $this->travel(61)->seconds();
        $room->periksa();
        $room->refresh();
        $this->assertSame($c->id, \App\Support\Game\Penyusup::penulis($room));

        // Lewat Livewire: c ngetik petunjuk, semua sudah → voting kebuka sendiri
        session(['skd.token' => 'hp-c', "game.pemain.{$room->id}" => $c->id]);
        $c->update(['sesi' => 'hp-c']);
        Livewire::test(Main::class, ['room' => $room])->call('tulisPetunjuk', 'sering ketemu')->assertReturned(true);
        $room->refresh();
        $this->assertSame('vote', $room->fase);
        $this->assertSame([[1, $a->id, 'enak dimakan'], [1, $b->id, null], [1, $c->id, 'sering ketemu']],
            array_map(fn ($t) => [$t['ronde'], $t['pemain'], $t['isi']], $room->isi('petunjuk')));
        $this->lihatSebagai($room, $b)->assertSee('enak dimakan')->assertSee('sering ketemu')->assertSee('Obrolan room');

        // Obrolan
        Livewire::test(Main::class, ['room' => $room])->call('kirimObrolan', '  kayaknya   si A deh ')->assertReturned(true);
        $this->assertSame('kayaknya si A deh', $room->obrolan()->first()->isi);
        $this->lihatSebagai($room, $a)->assertSee('kayaknya si A deh');

        // Ronde 2 setelah seri: urutan baru, petunjuk ronde 1 tetap ada
        foreach ([$a, $b, $c] as $i => $p) {
            $room->fresh()->aksi($p, 'vote', [$b, $c, $a][$i]->id);
        }
        $room->refresh();
        $this->assertSame('hasil', $room->fase);
        $room->lanjut();
        $room->refresh();
        $this->assertSame(2, $room->ronde);
        $this->assertSame('jelaskan', $room->fase);
        $this->assertNotNull(\App\Support\Game\Penyusup::penulis($room));
        $this->assertCount(3, $room->isi('petunjuk'));
    }

    public function test_mode_online_bisa_diganti_host_di_lobi_dan_obrolan_cuma_di_mode_online(): void
    {
        [$room, [$hanif, $layali]] = $this->room('penyusup', 3);
        session(['skd.token' => 'hp-hanif', "game.pemain.{$room->id}" => $hanif->id]);
        $hanif->update(['sesi' => 'hp-hanif']);
        Livewire::test(Main::class, ['room' => $room])->call('kirimObrolan', 'halo')->assertReturned(false)
            ->call('gantiMode')->assertSee('Mode online');
        $this->assertTrue($room->fresh()->online);
        $this->assertTrue(Livewire::test(Main::class, ['room' => $room])->call('kirimObrolan', 'halo')->effects['returns'][0]);
    }

    /** Atur meja Habisin! secara manual biar bisa dites pasti. */
    private function mejaHabisin(GameRoom $room, array $tangan, int $atas, string $warna, int $giliran, array $dek = [], array $urutan = []): GameRoom
    {
        $room->forceFill(['data' => array_merge($room->data, [
            'tangan' => $tangan, 'buang' => [$atas], 'warna' => $warna, 'giliran' => $giliran, 'arah' => 1,
            'dek' => $dek ?: [80, 81, 82, 83, 84, 85, 86, 87], 'sudah_ambil' => false, 'teriak' => [], 'lupa' => null,
            'urutan' => $urutan ?: array_keys($tangan), 'giliran_at' => now()->toIso8601String(),
        ])])->save();

        return $room->fresh();
    }

    public function test_habisin_dek_dan_pembagian_kartu(): void
    {
        $H = \App\Support\Game\Habisin::class;
        $isi = collect(range(0, 103))->map(fn ($id) => $H::kartu($id));
        $this->assertSame(8, $isi->whereNull('warna')->count());
        $this->assertSame(24, $isi->where('warna', 'sambal')->count());
        $this->assertSame(8, $isi->where('nilai', 'tambah2')->count());
        $this->assertSame(['warna' => 'sambal', 'nilai' => '1'], $H::kartu(0));
        $this->assertSame(['warna' => 'daun', 'nilai' => 'lompat'], $H::kartu(42));

        [$room, $orang] = $this->room('habisin', 3);
        $this->assertNull($room->mulai());
        $room->refresh();
        $tangan = $room->isi('tangan');
        $this->assertCount(3, $tangan);
        foreach ($tangan as $k) {
            $this->assertCount(7, $k);
        }
        $semua = array_merge($room->isi('dek'), $room->isi('buang'), ...array_values($tangan));
        sort($semua);
        $this->assertSame(range(0, 103), $semua);
        $this->assertTrue(ctype_digit($H::kartu($room->isi('buang')[0])['nilai']));

        // Tiap HP cuma lihat kartunya sendiri
        $html = $this->lihatSebagai($room, $orang[0])->getContent();
        $this->assertSame(7, substr_count($html, 'wire:key="tangan-'));
        $this->get('/game')->assertSee('Habisin!');
    }

    public function test_habisin_buang_kartu_cocok_dan_kartu_aksi(): void
    {
        [$room, [$a, $b, $c]] = $this->room('habisin', 3);
        $room->mulai();
        // a: sambal-3 (2), daun-3 (26), sambal +2 (22), bebas (96); b & c kartu bebas
        $room = $this->mejaHabisin($room, [$a->id => [2, 26, 22, 96, 50], $b->id => [27, 28, 29], $c->id => [30, 31, 32]], 0, 'sambal', $a->id);

        // Bukan giliran / kartu nggak cocok → diabaikan
        $room->aksi($b, 'main', 27);
        $room->fresh()->aksi($a, 'main', 50); // 50 = mentari-3: beda warna & nilai dari sambal-1
        $this->assertSame([0], $room->fresh()->isi('buang'));

        // Cocok warna → kebuang, giliran pindah ke b
        $room->fresh()->aksi($a, 'main', 2);
        $room->refresh();
        $this->assertSame([0, 2], $room->isi('buang'));
        $this->assertSame($b->id, $room->isi('giliran'));
        $this->assertSame('buang', $room->isi('kejadian')['jenis']);

        // b: daun-4 (27) nggak cocok sama sambal-3; b ambil kartu
        $room->aksi($b, 'main', 27);
        $this->assertSame([0, 2], $room->fresh()->isi('buang'));
        $room->fresh()->aksi($b, 'ambil');
        $room->refresh();
        $this->assertCount(4, $room->isi('tangan')[$b->id]);
        $this->assertSame($c->id, $room->isi('giliran')); // kartu ambilan (87 = ombak-7) nggak cocok → langsung lewat

        // c lewat paksa oleh host (waktu) → ambil 1, giliran ke a
        $room->lanjut();
        $room->refresh();
        $this->assertSame($a->id, $room->isi('giliran'));
        $this->assertCount(4, $room->isi('tangan')[$c->id]);

        // a: +2 sambal → b ambil 2 & dilompati, giliran ke c
        $sebelumB = count($room->isi('tangan')[$b->id]);
        $room->aksi($a, 'main', 22);
        $room->refresh();
        $this->assertSame($sebelumB + 2, count($room->isi('tangan')[$b->id]));
        $this->assertSame($c->id, $room->isi('giliran'));
        $this->assertSame(['tambah2', $b->id, 2], [\App\Support\Game\Habisin::kartu($room->isi('kejadian')['kartu'])['nilai'], $room->isi('kejadian')['target'], $room->isi('kejadian')['n']]);
        $this->lihatSebagai($room, $c)->assertSee('+2 buat');
    }

    public function test_habisin_bebas_wajib_pilih_warna_dan_balik_arah(): void
    {
        [$room, [$a, $b, $c]] = $this->room('habisin', 3);
        $room->mulai();
        // a: bebas (96), sambal balik (20); atas sambal-1
        $room = $this->mejaHabisin($room, [$a->id => [96, 20, 5], $b->id => [27, 28], $c->id => [30, 31]], 0, 'sambal', $a->id);

        $room->aksi($a, 'main', 96); // tanpa warna → ditolak
        $this->assertSame([0], $room->fresh()->isi('buang'));
        $room->fresh()->aksi($a, 'main-ombak', 96);
        $room->refresh();
        $this->assertSame('ombak', $room->isi('warna'));
        $this->assertSame($b->id, $room->isi('giliran'));

        // Balik arah: urutan a → b → c; setelah a balik, giliran ke c (bukan b)
        $room = $this->mejaHabisin($room, [$a->id => [20, 5], $b->id => [27, 28], $c->id => [30, 31]], 0, 'sambal', $a->id);
        $room->aksi($a, 'main', 20);
        $room->refresh();
        $this->assertSame(-1, $room->isi('arah'));
        $this->assertSame($c->id, $room->isi('giliran'));
    }

    public function test_habisin_lupa_teriak_ketangkep_dan_menang(): void
    {
        [$room, [$a, $b]] = $this->room('habisin', 2);
        $room->mulai();
        $room = $this->mejaHabisin($room, [$a->id => [1, 2], $b->id => [30, 31, 32]], 0, 'sambal', $a->id);

        // a buang sisa satu tanpa teriak → bisa ditangkap b
        $room->aksi($a, 'main', 1);
        $room->refresh();
        $this->assertSame($a->id, $room->isi('lupa'));
        $this->lihatSebagai($room, $b)->assertSee('Tangkap');
        $room->aksi($b, 'tangkap');
        $room->refresh();
        $this->assertCount(3, $room->isi('tangan')[$a->id]);
        $this->assertNull($room->isi('lupa'));

        // Kali ini teriak dulu, lalu habiskan kartu → menang
        $room = $this->mejaHabisin($room, [$a->id => [3, 4], $b->id => [30, 31, 32]], 0, 'sambal', $a->id);
        $this->lihatSebagai($room, $a)->assertSee('SISA SATU!');
        $room->aksi($a, 'sisa1');
        $room->fresh()->aksi($a, 'main', 3);
        $room->refresh();
        $this->assertNull($room->isi('lupa'));
        $room = $this->mejaHabisin($room, [$a->id => [4], $b->id => [30, 31, 32]], 3, 'sambal', $a->id);
        $room->aksi($a, 'main', 4);
        $room->refresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame([$a->id], $room->isi('pemenang_ids'));
        $this->assertSame(1, $a->fresh()->skor);
        $this->lihatSebagai($room, $b)->assertSee('habis duluan')->assertSee('Sisa kartu masing-masing');
    }

    public function test_habisin_waktu_habis_ambil_satu_dan_lewat(): void
    {
        [$room, [$a, $b]] = $this->room('habisin', 2);
        $room->mulai();
        $room = $this->mejaHabisin($room, [$a->id => [30, 31], $b->id => [32, 33]], 0, 'sambal', $a->id);
        $this->travel(\App\Support\Game\Habisin::WAKTU_GILIRAN + 1)->seconds();
        $room->periksa();
        $room->refresh();
        $this->assertSame($b->id, $room->isi('giliran'));
        $this->assertCount(3, $room->isi('tangan')[$a->id]);
        $this->assertSame('waktu', $room->isi('kejadian')['jenis']);
    }

    public function test_polling_tanpa_perubahan_nggak_render_ulang_dan_habisin_punya_chat(): void
    {
        [$room, [$a, $b]] = $this->room('habisin', 2);
        session(['skd.token' => 'hp-a', "game.pemain.{$room->id}" => $a->id]);
        $a->update(['sesi' => 'hp-a']);
        $room->mulai();

        $hp = Livewire::test(Main::class, ['room' => $room])->assertSeeLivewire(\App\Livewire\Game\Obrolan::class);
        $this->assertNotSame('', $hp->get('versi'));

        // Nggak ada yang berubah → polling nggak render ulang
        $hp->call('segarkan');
        $this->assertArrayNotHasKey('html', $hp->effects);

        // Ada yang berubah (b ambil kartu dari luar) → polling render ulang
        $room->refresh();
        $giliran = $room->pemain()->find($room->isi('giliran'));
        $room->aksi($giliran, 'ambil');
        $hp->call('segarkan');
        $this->assertArrayHasKey('html', $hp->effects);

        // Chat melayang: kirim & ambil
        $chat = Livewire::test(\App\Livewire\Game\Obrolan::class, ['roomId' => $room->id]);
        $chat->call('kirim', '  Awas   +4! 💥 ');
        $this->assertSame('Awas +4! 💥', $chat->call('ambil', 0)->effects['returns'][0][0]['isi']);

        // Penyusup biasa (nggak online) juga punya chat
        [$lain] = $this->room('penyusup', 3);
        session(["game.pemain.{$lain->id}" => $lain->pemain()->first()->id]);
        Livewire::test(Main::class, ['room' => $lain])->assertSeeLivewire(\App\Livewire\Game\Obrolan::class);
    }

    public function test_hanya_host_yang_bisa_mulai_dan_lanjut(): void
    {
        [$room, [$hanif, $layali]] = $this->room('penyusup', 3);
        session(['skd.token' => 'hp-layali', "game.pemain.{$room->id}" => $layali->id]);
        $layali->update(['sesi' => 'hp-layali']);
        Livewire::test(Main::class, ['room' => $room])->call('mulai')->assertForbidden();
        Livewire::test(Main::class, ['room' => $room])->call('lanjut')->assertForbidden();
        $this->assertSame('lobi', $room->fresh()->status);
    }

    // ---------------------------------------------------------------- Ular Tangga

    /** Atur posisi & giliran langsung, lalu lempar dadu dengan angka tertentu. */
    private function lemparUT(GameRoom $room, int $id, int $dadu, ?int $dari = null): GameRoom
    {
        $room->refresh();
        if ($dari !== null) {
            $room->forceFill(['data' => array_merge($room->data, ['posisi' => array_replace($room->data['posisi'], [$id => $dari]), 'giliran' => $id])])->save();
        }
        (new \App\Support\Game\UlarTangga)->lempar($room, $id, 'lempar', $dadu);

        return $room->fresh();
    }

    public function test_ular_tangga_papan_dan_aturan(): void
    {
        $U = \App\Support\Game\UlarTangga::class;
        // Papan: kotak 1 kiri bawah, 10 kanan bawah, 11 kanan baris kedua, 100 kiri atas
        $this->assertSame([5, 95], $U::titik(1));
        $this->assertSame([95, 95], $U::titik(10));
        $this->assertSame([95, 85], $U::titik(11));
        $this->assertSame([5, 5], $U::titik(100));
        // Tangga selalu naik, ular selalu turun, nggak ada yang tabrakan
        foreach ($U::TANGGA as $a => $b) {
            $this->assertGreaterThan($a, $b);
        }
        foreach ($U::ULAR as $a => $b) {
            $this->assertLessThan($a, $b);
        }
        $awal = array_merge(array_keys($U::TANGGA), array_keys($U::ULAR));
        $this->assertSame(count($awal), count(array_unique($awal)));
        $this->assertEmpty(array_intersect($awal, array_merge($U::TANGGA, $U::ULAR)));
        $this->assertStringStartsWith('M' . implode(' ', $U::titik(40)), $U::jalurUlar(40, 3));

        [$room, [$a, $b, $c]] = $this->room('ulartangga', 3);
        $this->assertNull($room->mulai());
        $room->refresh();
        $this->assertSame([$a->id => 1, $b->id => 1, $c->id => 1], array_replace(array_fill_keys([$a->id, $b->id, $c->id], 0), $room->isi('posisi')));
        $pertama = $room->isi('giliran');
        $urutan = $room->isi('urutan');

        // Bukan giliran → lempar ditolak
        $bukan = collect([$a, $b, $c])->firstWhere('id', '!=', $pertama);
        $room->aksi($bukan, 'lempar');
        $this->assertSame(0, $room->fresh()->isi('seq'));

        // Jalan biasa 1 → 3, giliran pindah
        $room = $this->lemparUT($room, $pertama, 2, 1);
        $this->assertSame(3, $room->isi('posisi')[$pertama]);
        $this->assertSame(['jalan', [2, 3]], [$room->isi('kejadian')['jenis'], $room->isi('kejadian')['langkah']]);
        $this->assertSame($urutan[1], $room->isi('giliran'));

        // Kena kaki tangga 13 → 46
        $room = $this->lemparUT($room, $urutan[1], 3, 10);
        $this->assertSame(46, $room->isi('posisi')[$urutan[1]]);
        $this->assertSame('tangga', $room->isi('kejadian')['jenis']);

        // Kena kepala ular 99 → 41
        $room = $this->lemparUT($room, $urutan[2], 4, 95);
        $this->assertSame(['ular', 99, 41], [$room->isi('kejadian')['jenis'], $room->isi('kejadian')['mendarat'], $room->isi('posisi')[$urutan[2]]]);

        // Dapat 6 → lempar lagi (giliran tetap)
        $room = $this->lemparUT($room, $urutan[0], 6, 3);
        $this->assertSame(9, $room->isi('posisi')[$urutan[0]]);
        $this->assertTrue($room->isi('kejadian')['lagi']);
        $this->assertSame($urutan[0], $room->isi('giliran'));

        // Kelebihan → mantul: 97 + 5 = 98, 99, 100, 99, 98 (98 kotak biasa)
        $room = $this->lemparUT($room, $urutan[0], 5, 97);
        $this->assertSame([98, 99, 100, 99, 98], $room->isi('kejadian')['langkah']);
        $this->assertSame(['mantul', 98], [$room->isi('kejadian')['jenis'], $room->isi('posisi')[$urutan[0]]]);

        // Kelamaan → dadu dilempar otomatis
        $room->forceFill(['data' => array_merge($room->data, ['giliran_at' => now()->subMinute()->toIso8601String()])])->save();
        $sebelum = $room->isi('seq');
        $siapa = $room->isi('giliran');
        $room->periksa();
        $room->refresh();
        $this->assertSame($sebelum + 1, $room->isi('seq'));
        $this->assertSame(['waktu', $siapa], [$room->isi('kejadian')['sebab'], $room->isi('kejadian')['pemain']]);

        // Pas di 100 → menang
        $room = $this->lemparUT($room, $urutan[1], 4, 96);
        $this->assertSame('selesai', $room->status);
        $this->assertSame([$urutan[1]], $room->isi('pemenang_ids'));
        $this->assertSame(1, GamePemain::find($urutan[1])->skor);
    }

    public function test_ular_tangga_senggol_dan_gambar_ular(): void
    {
        $U = \App\Support\Game\UlarTangga::class;
        // Tiap ular punya gaya sendiri & badannya nggak keluar papan
        $this->assertSame(count($U::GAYA_ULAR), count(array_unique(array_map('serialize', $U::GAYA_ULAR))));
        $this->assertGreaterThanOrEqual(count($U::ULAR), count($U::GAYA_ULAR));
        foreach ($U::ULAR as $kepala => $ekor) {
            foreach ($U::badanUlar($kepala, $ekor) as [$x, $y]) {
                $this->assertTrue($x >= 4.6 && $x <= 95.4 && $y >= 4.6 && $y <= 95.4, "ular {$kepala} keluar papan");
            }
        }

        [$room, [$a, $b, $c]] = $this->room('ulartangga', 3);
        $room->mulai();
        $room = $this->mejaJuragan($room, ['posisi' => [$a->id => 8, $b->id => 10, $c->id => 10], 'urutan' => [$a->id, $b->id, $c->id]]);

        // A mendarat di 10 → B & C (yang duluan di situ) mundur ke 9
        $room = $this->lemparUT($room, $a->id, 2, 8);
        $this->assertSame([10, 9, 9], [$room->isi('posisi')[$a->id], $room->isi('posisi')[$b->id], $room->isi('posisi')[$c->id]]);
        $this->assertSame([$b->id, $c->id], array_column($room->isi('kejadian')['geser'], 'pemain'));
        $this->assertSame([$b->id, $c->id], $room->isi('riwayat')[0]['geser']);

        // Mendarat di kotak kosong → nggak ada yang kesenggol
        $room = $this->lemparUT($room, $b->id, 2, 9);
        $this->assertSame(11, $room->isi('posisi')[$b->id]);
        $this->assertSame([], $room->isi('kejadian')['geser']);

        session(["game.pemain.{$room->id}" => $a->id]);
        $this->lihatSebagai($room->fresh(), $a)->assertOk()->assertSee('nyenggol');
    }

    public function test_ular_tangga_tampil_dan_lempar_lewat_hp(): void
    {
        [$room, [$a, $b]] = $this->room('ulartangga', 2);
        $room->mulai();
        $room->refresh();
        $giliran = collect([$a, $b])->firstWhere('id', $room->isi('giliran'));
        $lain = collect([$a, $b])->firstWhere('id', '!=', $giliran->id);

        $this->lihatSebagai($room, $giliran)->assertOk()->assertSee('Lempar dadu!')->assertSee('FINIS')->assertSee('ut-jalur-99', false)
            ->assertSee('Ayo 6!');
        $this->lihatSebagai($room, $lain)->assertOk()->assertDontSee('Lempar dadu!')->assertSee('Giliran ' . $giliran->nama);

        session(["game.pemain.{$room->id}" => $giliran->id]);
        Livewire::test(Main::class, ['room' => $room])->call('aksi', 'lempar')->assertSee('Lemparan terakhir');
        $this->assertSame(1, $room->fresh()->isi('seq'));

        // Dua orang, satu keluar → sisanya menang
        $room->refresh();
        $lain->update(['keluar' => true]);
        $room->periksa();
        $this->assertSame('selesai', $room->fresh()->status);
    }

    // ---------------------------------------------------------------- Juragan Nusantara

    /** Atur papan langsung (posisi/uang/milik/giliran) lalu kembalikan room segar. */
    private function mejaJuragan(GameRoom $room, array $ubah): GameRoom
    {
        $room->refresh();
        $room->forceFill(['data' => array_replace($room->data, $ubah)])->save();

        return $room->fresh();
    }

    private function lemparJR(GameRoom $room, int $id, array $dadu): GameRoom
    {
        (new \App\Support\Game\Juragan)->lempar($room->fresh(), $id, 'lempar', $dadu);

        return $room->fresh();
    }

    public function test_juragan_papan_dan_hitungan(): void
    {
        $J = \App\Support\Game\Juragan::class;
        $this->assertCount(28, $J::PAPAN);
        $this->assertSame([8, 8], $J::letak(0));
        $this->assertSame([8, 1], $J::letak(7));
        $this->assertSame([1, 1], $J::letak(14));
        $this->assertSame([1, 8], $J::letak(21));
        $this->assertSame([7, 8], $J::letak(27));
        // Semua letak beda, semua di pinggir
        $letak = collect(range(0, 27))->map(fn ($i) => implode(',', $J::letak($i)));
        $this->assertSame(28, $letak->unique()->count());
        // Tiap pulau punya kota; harga naik searah papan
        $harga = collect($J::PAPAN)->filter(fn ($k) => $k[0] === 'kota')->pluck(3)->values()->all();
        $urut = $harga;
        sort($urut);
        $this->assertSame($urut, $harga);
        foreach (array_keys($J::PULAU) as $pulau) {
            $this->assertGreaterThanOrEqual(2, collect($J::PAPAN)->where(2, $pulau)->count());
        }
        $this->assertSame(60 + 30 + 30 + 30 + 60, $J::nilai(1, 4));
    }

    public function test_juragan_beli_sewa_bangun_ambil_alih(): void
    {
        $J = \App\Support\Game\Juragan::class;
        [$room, [$a, $b]] = $this->room('juragan', 2);
        $room->mulai();
        $room = $this->mejaJuragan($room, ['urutan' => [$a->id, $b->id], 'giliran' => $a->id, 'posisi' => [$a->id => 0, $b->id => 0]]);

        // a jalan 1+3 = 4 (Palembang) → ditawari beli
        $room = $this->lemparJR($room, $a->id, [1, 3]);
        $this->assertSame(4, $room->isi('posisi')[$a->id]);
        $this->assertSame(['tawar', 'beli', 90], [$room->isi('tahap'), $room->isi('tawaran')['jenis'], $room->isi('tawaran')['ongkos']]);
        $this->assertSame([1, 3], $room->isi('kejadian')['dadu']);
        $room->aksi($a, 'ya');
        $room->refresh();
        $this->assertSame(['pemain' => $a->id, 'level' => 0], $room->isi('milik')[4]);
        $this->assertSame(1500 - 90, $room->isi('uang')[$a->id]);
        $this->assertSame($b->id, $room->isi('giliran'));

        // b mampir ke Palembang → bayar sewa ke a, lalu ditawari ambil alih
        $room = $this->lemparJR($room, $b->id, [1, 3]);
        $sewa = (int) round(90 * $J::SEWA[0]);
        $this->assertSame(1500 - $sewa, $room->isi('uang')[$b->id]);
        $this->assertSame(1500 - 90 + $sewa, $room->isi('uang')[$a->id]);
        $this->assertSame(['ambil', 180], [$room->isi('tawaran')['jenis'], $room->isi('tawaran')['ongkos']]);
        $room->aksi($b, 'ya');
        $room->refresh();
        $this->assertSame($b->id, $room->isi('milik')[4]['pemain']);
        $this->assertSame(1500 - 90 + $sewa + 180, $room->isi('uang')[$a->id]);

        // a mampir lagi → sewa ke b; b balik ke kotanya sendiri → tawaran bangun Rumah
        $room = $this->mejaJuragan($room, ['giliran' => $b->id, 'posisi' => [$a->id => 4, $b->id => 0], 'tahap' => 'lempar']);
        $room = $this->lemparJR($room, $b->id, [2, 2]); // dobel
        $this->assertSame(['bangun', 1, true], [$room->isi('tawaran')['jenis'], $room->isi('tawaran')['level'], $room->isi('tawaran')['lagi']]);
        $room->aksi($b, 'ya');
        $room->refresh();
        $this->assertSame(1, $room->isi('milik')[4]['level']);
        $this->assertSame(['lempar', $b->id], [$room->isi('tahap'), $room->isi('giliran')]); // dobel → lempar lagi

        // Kuasai satu pulau → sewa 2×
        $data = $room->data;
        $data['milik'] = [4 => ['pemain' => $b->id, 'level' => 1], 5 => ['pemain' => $b->id, 'level' => 0], 6 => ['pemain' => $b->id, 'level' => 0]];
        $this->assertSame((int) round(90 * $J::SEWA[1]) * 2, $J::sewa($data, 4));
        unset($data['milik'][6]);
        $this->assertSame((int) round(90 * $J::SEWA[1]), $J::sewa($data, 4));

        // Ikon Kota nggak bisa diambil alih
        $room = $this->mejaJuragan($room, ['milik' => [4 => ['pemain' => $b->id, 'level' => 4]], 'giliran' => $a->id, 'tahap' => 'lempar', 'posisi' => [$a->id => 0, $b->id => 10], 'uang' => [$a->id => 5000, $b->id => 100]]);
        $room = $this->lemparJR($room, $a->id, [1, 3]);
        $this->assertSame($b->id, $room->isi('giliran'));
        $this->assertSame(100 + (int) round(90 * $J::SEWA[4]), $room->isi('uang')[$b->id]);
    }

    public function test_juragan_petak_khusus_gaji_bangkrut_dan_pemenang(): void
    {
        [$room, [$a, $b, $c]] = $this->room('juragan', 3);
        $room->mulai();
        $room = $this->mejaJuragan($room, ['urutan' => [$a->id, $b->id, $c->id], 'giliran' => $a->id, 'posisi' => [$a->id => 24, $b->id => 0, $c->id => 0]]);

        // 24 + 1+3 = 28 → lewat MULAI: gaji
        $room = $this->lemparJR($room, $a->id, [1, 3]);
        $this->assertSame(0, $room->isi('posisi')[$a->id]);
        $this->assertSame(1500 + 200, $room->isi('uang')[$a->id]);

        // Pajak 10% (min 50) masuk kas, Pesta Rakyat ambil kas
        $room = $this->mejaJuragan($room, ['giliran' => $b->id, 'posisi' => [$a->id => 0, $b->id => 21, $c->id => 0], 'tahap' => 'lempar']);
        $room = $this->lemparJR($room, $b->id, [1, 3]);
        $this->assertSame([1350, 150], [$room->isi('uang')[$b->id], $room->isi('kas')]);
        $room = $this->mejaJuragan($room, ['giliran' => $c->id, 'posisi' => [$a->id => 0, $b->id => 25, $c->id => 9], 'tahap' => 'lempar']);
        $room = $this->lemparJR($room, $c->id, [2, 3]);
        $this->assertSame([1650, 0], [$room->isi('uang')[$c->id], $room->isi('kas')]);

        // Macet: giliran berikutnya hangus
        $room = $this->mejaJuragan($room, ['giliran' => $a->id, 'posisi' => [$a->id => 3, $b->id => 25, $c->id => 14], 'tahap' => 'lempar']);
        $room = $this->lemparJR($room, $a->id, [1, 3]);
        $this->assertSame(7, $room->isi('posisi')[$a->id]);
        $room = $this->mejaJuragan($room, ['giliran' => $c->id]);
        (new \App\Support\Game\Juragan)->aksi($room, $c, 'tidak', null); // bukan tahap tawar → diabaikan
        $room = $this->mejaJuragan($room, ['giliran' => $c->id, 'posisi' => [$a->id => 7, $b->id => 25, $c->id => 0], 'tahap' => 'lempar']);
        $room = $this->lemparJR($room, $c->id, [1, 2]); // c ke 3 (Kejutan) — apa pun isinya, giliran lanjut
        if ($room->isi('tahap') === 'tawar') {
            $room->aksi(GamePemain::find($c->id), 'tidak');
            $room->refresh();
        }
        $this->assertNotSame($a->id, $room->isi('giliran')); // a kena macet → dilewati
        $this->assertSame(0, $room->isi('macet')[$a->id]);
        $this->assertNotEmpty(collect($room->isi('riwayat'))->where('jenis', 'kejutan'));

        // Bandara: giliran berikutnya bisa terbang ke kota mana aja
        $room = $this->mejaJuragan($room, ['giliran' => $b->id, 'posisi' => [$a->id => 7, $b->id => 17, $c->id => 3], 'tahap' => 'lempar', 'macet' => []]);
        $room = $this->lemparJR($room, $b->id, [1, 3]);
        $this->assertTrue($room->isi('terbang')[$b->id]);
        $room = $this->mejaJuragan($room, ['giliran' => $b->id, 'tahap' => 'terbang']);
        $room->aksi(GamePemain::find($b->id), 'terbang', 27);
        $room->refresh();
        $this->assertSame([27, 'tawar', 'beli'], [$room->isi('posisi')[$b->id], $room->isi('tahap'), $room->isi('tawaran')['jenis']]);
        $this->assertTrue($room->isi('kejadian')['jalan'][0]['terbang']);

        // Bangkrut: uang kurang → kota dijual dulu, masih kurang → bangkrut; tinggal satu → yang paling kaya menang
        $room = $this->mejaJuragan($room, [
            'urutan' => [$a->id, $b->id, $c->id], 'giliran' => $a->id, 'tahap' => 'lempar', 'bangkrut' => [$c->id => true],
            'posisi' => [$a->id => 23, $b->id => 0, $c->id => 0], 'uang' => [$a->id => 10, $b->id => 100, $c->id => 0],
            'milik' => [1 => ['pemain' => $a->id, 'level' => 0], 27 => ['pemain' => $b->id, 'level' => 4]],
        ]);
        $room = $this->lemparJR($room, $a->id, [1, 3]);
        $this->assertTrue($room->isi('bangkrut')[$a->id]);
        $this->assertArrayNotHasKey(1, $room->isi('milik'));
        $this->assertSame('selesai', $room->status);
        $this->assertSame([$b->id], $room->isi('pemenang_ids'));
    }

    public function test_juragan_batas_putaran_dan_tampilan(): void
    {
        [$room, [$a, $b]] = $this->room('juragan', 2);
        $room->mulai();
        $room->refresh();
        $giliran = collect([$a, $b])->firstWhere('id', $room->isi('giliran'));
        $lain = collect([$a, $b])->firstWhere('id', '!=', $giliran->id);

        $this->lihatSebagai($room, $giliran)->assertOk()->assertSee('Lempar dadu!')->assertSee('Juragan')->assertSee('Jakarta')
            ->assertSee('Dompet para juragan')->assertSee('Bayar sewa sana')->assertSee('data-obrolan-panel', false)->assertSee('lg:max-w-[96rem]', false)->assertSee('meja-jr', false);
        $this->lihatSebagai($room, $lain)->assertOk()->assertDontSee('Lempar dadu!')->assertSee('Giliran ' . $giliran->nama);

        session(["game.pemain.{$room->id}" => $giliran->id]);
        $hp = Livewire::test(Main::class, ['room' => $room])->call('aksi', 'lempar');
        $room->refresh();
        $this->assertSame(1, $room->isi('seq') >= 1 ? 1 : 0);
        if ($room->isi('tahap') === 'tawar') {
            $hp->assertSee('Pilih di kartu');
        }

        // Kelamaan → otomatis
        $room = $this->mejaJuragan($room, ['giliran_at' => now()->subMinute()->toIso8601String()]);
        $seq = $room->isi('seq');
        $room->periksa();
        $this->assertGreaterThan($seq - 1, $room->fresh()->isi('seq'));

        // Lewat batas putaran → yang paling kaya menang
        $room = $this->mejaJuragan($room, ['putaran' => \App\Support\Game\Juragan::BATAS_PUTARAN, 'giliran' => $b->id, 'urutan' => [$a->id, $b->id], 'tahap' => 'tawar', 'tawaran' => ['jenis' => 'beli', 'kotak' => 1, 'ongkos' => 60, 'lagi' => false],
            'uang' => [$a->id => 900, $b->id => 2000], 'milik' => []]);
        $room->aksi(GamePemain::find($b->id), 'tidak');
        $this->assertSame('lelang', $room->fresh()->isi('tahap'));
        $room = $this->mejaJuragan($room->fresh(), ['lelang' => array_merge($room->fresh()->isi('lelang'), ['batas' => now()->subSecond()->toIso8601String()])]);
        $room->periksa();
        $room->refresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame([$b->id], $room->isi('pemenang_ids'));
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('jadi Juragan Nusantara');
    }

    public function test_juragan_macet_dan_kapan_bebas(): void
    {
        $J = \App\Support\Game\Juragan::class;
        [$room, $a, $b] = $this->ruangJuraganBaru();
        $c = GamePemain::find($room->isi('urutan')[2]);
        $urutan = [$a->id, $b->id, $c->id];

        // A mendarat di Macet (petak 7) → giliran pindah ke B, A nunggu: sisa giliran B, C, (A hangus), B, C = 4
        $room = $this->mejaJuragan($room, ['giliran' => $a->id, 'posisi' => [$a->id => 3, $b->id => 0, $c->id => 0]]);
        $room = $this->lemparJR($room, $a->id, [1, 3]);
        $this->assertSame(1, $room->isi('macet')[$a->id]);
        $this->assertSame($b->id, $room->isi('giliran'));
        $this->assertSame(4, $J::sisaMacet($room->data, $urutan, $a->id));
        $this->assertNull($J::sisaMacet($room->data, $urutan, $b->id));
        $this->assertSame('masuk-macet', $room->isi('riwayat')[0]['jenis']);

        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Kamu kejebak macet!')->assertSee('4 giliran')->assertSee('giliran berikutnya hangus');
        $this->lihatSebagai($room, $b)->assertOk()->assertSee('bebas 4 giliran lagi')->assertDontSee('Kamu kejebak macet!');

        // Giliran C habis → giliran A dilewati, langsung B; A udah bebas
        $room = $this->mejaJuragan($room, ['giliran' => $c->id, 'tahap' => 'lempar']);
        $room = $this->lemparJR($room, $c->id, [1, 2]);
        if ($room->isi('tahap') === 'tawar') {
            $room->aksi($c, 'ya');
            $room = $room->fresh();
        }
        $this->assertSame($b->id, $room->isi('giliran'));
        $this->assertSame(0, $room->isi('macet')[$a->id]);
        $this->assertNull($J::sisaMacet($room->data, $urutan, $a->id));
    }

    public function test_juragan_lelang_kota(): void
    {
        [$room, $a, $b] = $this->ruangJuraganBaru();
        $c = GamePemain::find($room->isi('urutan')[2]);
        $room = $this->mejaJuragan($room, ['giliran' => $a->id, 'tahap' => 'tawar', 'tawaran' => ['jenis' => 'beli', 'kotak' => 4, 'ongkos' => 100, 'lagi' => false], 'milik' => []]);

        $room->aksi($a, 'tidak');
        $room->refresh();
        $this->assertSame('lelang', $room->isi('tahap'));
        $this->assertSame(4, $room->isi('lelang')['kotak']);

        // Nawar: harus naik, minimal 10, nggak boleh lebih dari uang sendiri
        $room->aksi($b, 'tawar-lelang', 5);
        $this->assertNull($room->fresh()->isi('lelang')['penawar']);
        $room->aksi($b, 'tawar-lelang', 50);
        $room->aksi($c, 'tawar-lelang', 40);
        $this->assertSame($b->id, $room->fresh()->isi('lelang')['penawar']);
        $room->aksi($c, 'tawar-lelang', 80);
        $room->aksi($a, 'tawar-lelang', 999999);
        $this->assertSame([$c->id, 80], [$room->fresh()->isi('lelang')['penawar'], $room->fresh()->isi('lelang')['harga']]);

        // Waktu habis → pemenang bayar & dapat kota, giliran lanjut
        $uangC = $room->fresh()->isi('uang')[$c->id];
        $room = $this->mejaJuragan($room->fresh(), ['lelang' => array_merge($room->fresh()->isi('lelang'), ['batas' => now()->subSecond()->toIso8601String()])]);
        $room->periksa();
        $room->refresh();
        $this->assertSame($c->id, $room->isi('milik')[4]['pemain']);
        $this->assertSame($uangC - 80, $room->isi('uang')[$c->id]);
        $this->assertSame($b->id, $room->isi('giliran'));
        $this->assertSame('lempar', $room->isi('tahap'));
    }

    public function test_juragan_tukar_kota(): void
    {
        [$room, $a, $b] = $this->ruangJuraganBaru();
        $room = $this->mejaJuragan($room, ['giliran' => $a->id, 'tahap' => 'lempar',
            'milik' => [1 => ['pemain' => $a->id, 'level' => 1], 4 => ['pemain' => $b->id, 'level' => 0], 5 => ['pemain' => $b->id, 'level' => 2]]]);
        $uang = $room->isi('uang');

        // Kota yang bukan miliknya diabaikan; bukan giliranmu → nggak bisa usul
        $room->aksi($b, 'usul-tukar', null, ['ke' => $a->id, 'beri_kota' => [4], 'minta_kota' => [1]]);
        $this->assertNull($room->fresh()->isi('tukar'));
        $room->aksi($a, 'usul-tukar', null, ['ke' => $b->id, 'beri_kota' => [1, 5], 'minta_kota' => [4], 'beri_uang' => 100]);
        $t = $room->fresh()->isi('tukar');
        $this->assertSame([[1], [4], 100], [$t['beri_kota'], $t['minta_kota'], $t['beri_uang']]);

        // Selama nunggu jawaban nggak bisa lempar; yang bukan dituju nggak bisa jawab
        $room->aksi($a, 'lempar');
        $this->assertSame(0, $room->fresh()->isi('seq'));
        $room->aksi($a, 'terima-tukar');
        $this->assertNotNull($room->fresh()->isi('tukar'));

        $room->aksi($b, 'terima-tukar');
        $room->refresh();
        $this->assertNull($room->isi('tukar'));
        $this->assertSame($b->id, $room->isi('milik')[1]['pemain']);
        $this->assertSame(1, $room->isi('milik')[1]['level']);
        $this->assertSame($a->id, $room->isi('milik')[4]['pemain']);
        $this->assertSame($uang[$a->id] - 100, $room->isi('uang')[$a->id]);
        $this->assertSame($uang[$b->id] + 100, $room->isi('uang')[$b->id]);

        // Ditolak / kelamaan → nggak ada yang berubah, masih bisa lempar
        $room->aksi($a, 'usul-tukar', null, ['ke' => $b->id, 'beri_kota' => [4], 'minta_kota' => [5]]);
        $room = $this->mejaJuragan($room->fresh(), ['tukar' => array_merge($room->fresh()->isi('tukar'), ['batas' => now()->subSecond()->toIso8601String()])]);
        $room->periksa();
        $room->refresh();
        $this->assertNull($room->isi('tukar'));
        $this->assertSame($b->id, $room->isi('milik')[5]['pemain']);
        session(["game.pemain.{$room->id}" => $a->id]);
        $this->lihatSebagai($room->fresh(), $a)->assertSee('Tukar kota dulu');
        $room->aksi($a, 'lempar');
        $this->assertGreaterThan(0, $room->fresh()->isi('seq'));
    }

    /** @return array{GameRoom, GamePemain, GamePemain} */
    public function test_juragan_mode_auto_dan_ditinggal(): void
    {
        $J = \App\Support\Game\Juragan::class;
        [$room, $a, $b] = $this->ruangJuraganBaru();
        $c = GamePemain::find($room->isi('urutan')[2]);

        // Nyalain auto lewat tombol → tampil di layar
        $room->aksi($a, 'auto');
        $room = $room->fresh();
        $this->assertTrue($room->isi('auto')[$a->id]);
        $this->assertSame([$a->id], $J::pemainAuto($room, $room->data));
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Mode auto NYALA')->assertSee('data-tombol-auto', false);
        $this->lihatSebagai($room, $b)->assertOk()->assertSee('🤖 auto');

        // Giliran A (auto): belum jalan sebelum jeda, habis jeda lempar sendiri
        $room = $this->mejaJuragan($room, ['giliran' => $a->id, 'tahap' => 'lempar', 'giliran_at' => now()->toIso8601String(),
            'posisi' => [$a->id => 0, $b->id => 0, $c->id => 0], 'uang' => [$a->id => 1500, $b->id => 1500, $c->id => 1500]]);
        $room->periksa();
        $this->assertSame(0, $room->fresh()->isi('posisi')[$a->id]);
        $this->travel($J::JEDA_AUTO + 1)->seconds();
        $room->fresh()->periksa();
        $room = $room->fresh();
        // Posisinya nggak dicek: kartu "Naik ojek ke MULAI" bisa bikin dia balik ke kotak 0
        $this->assertSame('auto', collect($room->isi('riwayat'))->firstWhere('jenis', 'lempar')['sebab']);
        // Kalau dapat tawaran beli dengan duit banyak → dibeli sendiri, giliran lanjut
        if ($room->isi('tahap') === 'tawar') {
            $this->travel($J::JEDA_AUTO + 1)->seconds();
            $room->periksa();
            $room = $room->fresh();
        }
        $this->assertNotSame('tawar', $room->isi('tahap'));

        // Matikan auto lagi
        $room->aksi($a, 'auto');
        $this->assertFalse($room->fresh()->isi('auto')[$a->id]);
        $this->assertSame([], $J::pemainAuto($room->fresh(), $room->fresh()->data));

        // Ditinggal (nggak buka room > 45 detik) → ikut dijalankan otomatis
        $c->forceFill(['terlihat_at' => now()->subSeconds($J::BATAS_DITINGGAL + 5)])->save();
        $this->assertSame([$c->id], $J::pemainAuto($room->fresh(), $room->fresh()->data));
        $this->lihatSebagai($room->fresh(), $a)->assertSee('Mode auto mati');
    }

    public function test_kapal_hantu_alur_lengkap(): void
    {
        $K = \App\Support\Game\Kapal::class;
        [$room3] = $this->room('kapal', 3);
        $this->assertNotNull($room3->mulai()); // minimal 4 orang
        [$room, $orang] = $this->room('kapal', 5);
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        $this->assertSame('jalan', $room->fase);
        $penyusup = GamePemain::find($room->isi('penyusup')[0]);
        $awak = $room->hidup()->whereNotIn('id', $room->isi('penyusup'))->orderBy('id')->get();
        $this->assertCount(1, $room->isi('penyusup'));
        $this->assertSame('penyusup', $penyusup->peran);
        $this->assertCount($K::TUGAS_PER_AWAK, $room->isi('tugas')[$awak[0]->id]);
        // Semua dikumpulkan di sekeliling meja
        $pos = $K::posisi($room->id, $room->isi('urutan'));
        $this->assertCount(5, $pos);

        // Tampilan: peran cuma kelihatan ke yang bersangkutan
        $this->lihatSebagai($room, $penyusup)->assertOk()->assertSee('Kamu Penyusup')->assertSee('kapalHantu', false);
        $this->lihatSebagai($room, $awak[0])->assertOk()->assertSee('Kamu Awak Kapal')->assertDontSee('Kamu Penyusup');

        // Endpoint gerak: token salah ditolak, token benar simpan posisi (kalau cap server sudah diketahui)
        $this->postJson('/game/kapal/gerak', ['t' => 'ngawur'])->assertForbidden();
        $tok = $K::token($room, $awak[0]->id);
        $awal = $this->postJson('/game/kapal/gerak', ['t' => $tok])->assertOk()->json('s');
        $this->assertCount(5, $awal);
        $cap = $awal[$awak[0]->id][5];
        $this->postJson('/game/kapal/gerak', ['t' => $tok, 'x' => 999, 'y' => 333, 'a' => -1, 'g' => 1, 'p' => 'basi'])->assertOk();
        $this->assertNotSame(999.0, (float) $K::posisi($room->id, [$awak[0]->id])[$awak[0]->id]['x']);
        $this->postJson('/game/kapal/gerak', ['t' => $tok, 'x' => 999, 'y' => 333, 'a' => -1, 'g' => 1, 'p' => $cap])->assertOk();
        $this->assertEquals(999, $K::posisi($room->id, [$awak[0]->id])[$awak[0]->id]['x']);

        // Tugas: harus dekat stasiunnya
        $kunci = array_key_first($room->isi('tugas')[$awak[0]->id]);
        [, , $tx, $ty] = $K::peta()['tugas'][$kunci];
        $K::simpanPosisi($room->id, $awak[0]->id, ['x' => $tx < 1200 ? 2200 : 200, 'y' => 500, 'a' => 1, 'g' => 0, 'v' => 0, 'p' => $cap]);
        $room->aksi($awak[0], 'tugas', null, ['kunci' => $kunci]);
        $this->assertFalse($room->fresh()->isi('tugas')[$awak[0]->id][$kunci]);
        $K::simpanPosisi($room->id, $awak[0]->id, ['x' => $tx, 'y' => $ty, 'a' => 1, 'g' => 0, 'v' => 0, 'p' => $cap]);
        $room->fresh()->aksi($awak[0], 'tugas', null, ['kunci' => $kunci]);
        $this->assertTrue($room->fresh()->isi('tugas')[$awak[0]->id][$kunci]);
        $this->assertSame((int) floor(1 / 20 * 100), $K::progres($room->fresh()->data));
        // Penyusup nggak bisa ngerjain tugas
        $kp = array_key_first($room->isi('tugas')[$penyusup->id]);
        [, , $px, $py] = $K::peta()['tugas'][$kp];
        $K::simpanPosisi($room->id, $penyusup->id, ['x' => $px, 'y' => $py, 'a' => 1, 'g' => 0, 'v' => 0]);
        $room->fresh()->aksi($penyusup, 'tugas', null, ['kunci' => $kp]);
        $this->assertFalse($room->fresh()->isi('tugas')[$penyusup->id][$kp]);

        // Bunuh: masih jeda di awal, lalu bisa kalau dekat
        $K::simpanPosisi($room->id, $penyusup->id, ['x' => 1300, 'y' => 500, 'a' => 1, 'g' => 0, 'v' => 0]);
        $K::simpanPosisi($room->id, $awak[1]->id, ['x' => 1350, 'y' => 500, 'a' => 1, 'g' => 0, 'v' => 0]);
        $room->fresh()->aksi($penyusup, 'bunuh', $awak[1]->id);
        $this->assertTrue($awak[1]->fresh()->hidup);
        $this->travel(16)->seconds();
        $K::simpanPosisi($room->id, $penyusup->id, ['x' => 1300, 'y' => 500, 'a' => 1, 'g' => 0, 'v' => 0]);
        $K::simpanPosisi($room->id, $awak[1]->id, ['x' => 1350, 'y' => 500, 'a' => 1, 'g' => 0, 'v' => 0]);
        $room->fresh()->aksi($penyusup, 'bunuh', $awak[1]->id);
        $this->assertFalse($awak[1]->fresh()->hidup);
        $room = $room->fresh();
        $this->assertCount(1, $room->isi('mayat'));
        // Yang tumbang jadi penonton: tugasnya nggak dihitung (tinggal 3 awak × 5 = 15) & nggak bisa ngerjain
        $this->assertSame((int) floor(1 / 15 * 100), $K::progres($room->data));
        $kh = array_key_first($room->isi('tugas')[$awak[1]->id]);
        [, , $hx, $hy] = $K::peta()['tugas'][$kh];
        $K::simpanPosisi($room->id, $awak[1]->id, ['x' => $hx, 'y' => $hy, 'a' => 1, 'g' => 0, 'v' => 0]);
        $room->aksi($awak[1]->fresh(), 'tugas', null, ['kunci' => $kh]);
        $this->assertFalse($room->fresh()->isi('tugas')[$awak[1]->id][$kh]);
        $room = $room->fresh();
        $this->assertSame('bunuh', $room->isi('kejadian')['jenis']);
        // Langsung lagi → masih jeda
        $room->aksi($penyusup, 'bunuh', $awak[2]->id);
        $this->assertTrue($awak[2]->fresh()->hidup);

        // Lapor mayat → rapat
        $K::simpanPosisi($room->id, $awak[0]->id, ['x' => 1400, 'y' => 520, 'a' => 1, 'g' => 0, 'v' => 0]);
        $room->fresh()->aksi($awak[0], 'lapor');
        $room = $room->fresh();
        $this->assertSame('rapat', $room->fase);
        $this->assertSame($awak[1]->id, $room->isi('rapat')['mayat']);
        $this->lihatSebagai($room, $awak[0])->assertOk()->assertSee('Mayat ditemukan!');
        // Voting belum boleh saat diskusi
        $room->aksi($awak[0], 'pilih', $penyusup->id);
        $this->assertSame([], $room->fresh()->suaraFase('rapat'));
        $room->fresh()->lanjut(); // host juga belum bisa menutup voting
        $this->assertSame('rapat', $room->fresh()->fase);
        $this->lihatSebagai($room->fresh(), $awak[0])->assertSee('Voting masih dikunci')->assertDontSee("aksi('pilih'", false)->assertDontSee('Tutup voting');
        $this->travel($K::WAKTU_DISKUSI + 1)->seconds();
        $this->lihatSebagai($room->fresh(), $awak[0])->assertDontSee('Voting masih dikunci')->assertSee("aksi('pilih'", false);
        foreach ($room->hidup()->get() as $p) {
            $room->fresh()->aksi($p, 'pilih', $p->id === $penyusup->id ? $awak[0]->id : $penyusup->id);
        }
        $room = $room->fresh();
        $this->assertSame('usir', $room->fase);
        $this->assertSame($penyusup->id, $room->isi('usir')['id']);
        $this->assertTrue($room->isi('usir')['penyusup']);
        $this->lihatSebagai($room, $awak[0])->assertOk()->assertSee('adalah Penyusup.');
        // Habis animasi → awak menang
        $this->travel($K::WAKTU_USIR + 1)->seconds();
        $room->periksa();
        $room = $room->fresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame('awak', $room->isi('pihak'));
        $this->lihatSebagai($room, $awak[0])->assertOk()->assertSee('Awak Kapal Menang');
    }

    public function test_kapal_hantu_sabotase_darurat_dan_penyusup_menang(): void
    {
        $K = \App\Support\Game\Kapal::class;
        [$room, $orang] = $this->room('kapal', 4);
        $room->mulai();
        $room = $room->fresh();
        $penyusup = GamePemain::find($room->isi('penyusup')[0]);
        $awak = $room->hidup()->whereNotIn('id', $room->isi('penyusup'))->orderBy('id')->get();

        // Rapat darurat: harus dekat meja, cuma sekali
        $K::simpanPosisi($room->id, $awak[0]->id, ['x' => $K::peta()['meja'][0] + 30, 'y' => $K::peta()['meja'][1], 'a' => 1, 'g' => 0, 'v' => 0]);
        $room->aksi($awak[0], 'darurat');
        $room = $room->fresh();
        $this->assertSame('rapat', $room->fase);
        $this->travel($K::WAKTU_RAPAT + 1)->seconds();
        $room->periksa();
        $this->assertSame('usir', $room->fresh()->fase);
        $this->assertNull($room->fresh()->isi('usir')['id']);
        $this->travel($K::WAKTU_USIR + 1)->seconds();
        $room->fresh()->periksa();
        $room = $room->fresh();
        $this->assertSame('jalan', $room->fase);
        $this->assertSame(2, $room->isi('kumpul'));
        $K::simpanPosisi($room->id, $awak[0]->id, ['x' => $K::peta()['meja'][0] + 30, 'y' => $K::peta()['meja'][1], 'a' => 1, 'g' => 0, 'v' => 0]);
        $room->aksi($awak[0], 'darurat');
        $this->assertSame('jalan', $room->fresh()->fase);

        // Sabotase gelap → diperbaiki di panel
        $this->travel($K::JEDA_SABOTASE + 1)->seconds();
        $room->fresh()->aksi($penyusup, 'sabotase', null, ['kunci' => 'gelap']);
        $this->assertSame('gelap', $room->fresh()->isi('sabotase')['jenis']);
        [, , $sx, $sy] = $K::peta()['perbaiki']['saklar'];
        $K::simpanPosisi($room->id, $awak[1]->id, ['x' => $sx, 'y' => $sy, 'a' => 1, 'g' => 0, 'v' => 0]);
        $room->fresh()->aksi($awak[1], 'perbaiki', null, ['kunci' => 'saklar']);
        $this->assertNull($room->fresh()->isi('sabotase'));

        // Sabotase bocor nggak ditambal → penyusup menang
        $this->travel($K::JEDA_SABOTASE + 1)->seconds();
        $room->fresh()->aksi($penyusup, 'sabotase', null, ['kunci' => 'bocor']);
        $this->assertNotNull($room->fresh()->isi('sabotase')['batas']);
        $this->lihatSebagai($room->fresh(), $awak[0])->assertOk();
        $this->travel($K::WAKTU_BOCOR + 1)->seconds();
        $room->fresh()->periksa();
        $room = $room->fresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame('penyusup', $room->isi('pihak'));
        $this->assertSame([$penyusup->id], $room->isi('pemenang_ids'));
    }

    public function test_penyusup_kata_nggak_keulang_di_room_yang_sama(): void
    {
        $total = \App\Models\GameKata::query()->where('jenis', 'penyusup')->where('aktif', true)->count();
        $this->assertGreaterThanOrEqual(250, $total);

        [$room] = $this->room('penyusup', 3);
        $keluar = [];
        for ($i = 0; $i < 40; $i++) {
            $this->assertNull($room->fresh()->mulai());
            $room = $room->fresh();
            $keluar[] = $room->isi('kata_dipakai')[count($room->isi('kata_dipakai')) - 1];
            $room->update(['status' => 'selesai']); // anggap selesai, lalu "Main lagi"
        }
        $this->assertCount(40, array_unique($keluar), 'Ada kata yang keulang di room yang sama');
        $this->assertCount(40, $room->fresh()->isi('kata_dipakai'));

        // Room baru: kata yang barusan dipakai nggak langsung keluar lagi (yang belum pernah dipakai didahulukan)
        [$baru] = $this->room('penyusup', 3);
        $baru->mulai();
        $this->assertNotContains($baru->fresh()->isi('kata_dipakai')[0], $keluar);
    }

    public function test_angka_nol_delapan_alur_lengkap(): void
    {
        $A = \App\Support\Game\Angka::class;
        [$room, $o] = $this->room('angka', 3);
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('Pilih angka')->assertSee('angkaPilih')->assertSee('❓ Cara main')->assertSee('Cara main Angka 0,8')->assertSee('Target = rata-rata semua angka × 0,8.');

        // Ronde 1: 10, 20, 60 → rata 30 × 0,8 = 24 → 20 menang, sisanya −1 (angka di luar 0–100 ditolak)
        $room->aksi($o[0], 'pilih', 101);
        $this->assertSame([], $room->fresh()->isi('pilihan'));
        foreach ([10, 20, 60] as $i => $a) {
            $room->fresh()->aksi($o[$i], 'pilih', $a);
        }
        $room = $room->fresh();
        $this->assertSame('buka', $room->fase);
        $h = $room->isi('hasil');
        $this->assertEquals(24, $h['target']);
        $this->assertSame([$o[1]->id], $h['menang']);
        $this->assertSame([$o[0]->id => -1, $o[1]->id => 0, $o[2]->id => -1], $room->isi('nyawa'));
        $this->lihatSebagai($room, $o[2])->assertOk()->assertSee('ANGKA DIBUKA')->assertSee('angkaBuka');

        // Bikin o[2] hampir tumbang, lalu ronde 2 dia kalah → tersingkir, aturan 1 & 3 (tinggal berdua) berlaku
        $data = $room->data;
        $data['nyawa'][$o[2]->id] = -9;
        $room->forceFill(['data' => $data])->save();
        $room->lanjut();
        $room = $room->fresh();
        $this->assertSame('pilih', $room->fase);
        foreach ([0, 1, 100] as $i => $a) {
            $room->fresh()->aksi($o[$i], 'pilih', $a);
        }
        $room = $room->fresh();
        $h = $room->isi('hasil');
        $this->assertSame([$o[2]->id], $h['keluar']);
        $this->assertSame([1, 3], $h['aturanBaru']);
        $this->assertSame([1, 3], $room->isi('aturan'));
        $room->lanjut();
        $room = $room->fresh();
        $this->assertCount(2, $A::peserta($room));

        // Aturan 3: 0 vs 100 → 100 menang
        $room->aksi($o[0], 'pilih', 0);
        $room->fresh()->aksi($o[1], 'pilih', 100);
        $room = $room->fresh();
        $this->assertSame([$o[1]->id], $room->isi('hasil')['menang']);
        $this->assertSame('nol-seratus', $room->isi('hasil')['sebab']);
        $room->lanjut();

        // Aturan 1: angka kembar nggak sah → dua-duanya kena; o[0] sampai −10 → o[1] menang game
        $data = ($room = $room->fresh())->data;
        $data['nyawa'][$o[0]->id] = -9;
        $room->forceFill(['data' => $data])->save();
        $room->aksi($o[0], 'pilih', 30);
        $room->fresh()->aksi($o[1], 'pilih', 30);
        $room = $room->fresh();
        $this->assertSame([], $room->isi('hasil')['sah']);
        $this->assertSame([], $room->isi('hasil')['menang']);
        $room->lanjut();
        $room = $room->fresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame([$o[1]->id], $room->isi('pemenang_ids'));
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('bertahan!');
    }

    public function test_angka_tepat_sasaran_bikin_minus_dua(): void
    {
        [$room, $o] = $this->room('angka', 3);
        $room->mulai();
        $room = $room->fresh();
        $data = $room->data;
        $data['aturan'] = [1, 2];
        $room->forceFill(['data' => $data])->save();
        // 0, 25, 50 → rata 25 × 0,8 = 20... pakai 20, 30, 25: rata 25 → target 20 → 20 tepat
        foreach ([20, 30, 25] as $i => $a) {
            $room->fresh()->aksi($o[$i], 'pilih', $a);
        }
        $h = $room->fresh()->isi('hasil');
        $this->assertTrue($h['tepat']);
        $this->assertSame([$o[1]->id => 2, $o[2]->id => 2], $h['kurang']);
    }

    public function test_petak_umpet_semua_peta_layak_main(): void
    {
        $P = \App\Support\Game\UmpetPeta::class;
        $this->assertGreaterThanOrEqual(8, count($P::PETA));
        foreach ($P::PETA as $kunci => $info) {
            [$l, $d] = $info['ukuran'];
            [$mx, $mz] = $info['mulai'];
            $this->assertTrue($P::kosong($kunci, $mx, $mz, 1.25), "$kunci: tempat mulai ketutup perabot");
            // Ruangan nutup seluruh lantai, perabot nggak nembus dinding, pintu nggak kehalang
            $this->assertEqualsWithDelta($l * $d, collect($info['ruang'])->sum(fn ($r) => ($r[2] - $r[0]) * ($r[3] - $r[1])), 0.01, "$kunci: ruangan bolong / tumpuk");
            $perabot = array_slice($P::halangan($kunci), 0, count($info['perabot']));
            foreach ($P::tembok($kunci) as [$a, $b, $c, $e]) {
                foreach ($perabot as $n => [$a2, $b2, $c2, $e2]) {
                    $this->assertFalse($a < $c2 && $c > $a2 && $b < $e2 && $e > $b2, "$kunci: {$info['perabot'][$n][0]} nembus dinding");
                }
            }
            $sambung = [];
            foreach ($info['pintu'] as [$x, $z]) {
                $this->assertTrue($P::kosong($kunci, $x, $z, 0.6), "$kunci: pintu $x,$z kehalang");
                $sambung[] = array_keys(array_filter($info['ruang'], fn ($r) => $x >= $r[0] - 0.01 && $x <= $r[2] + 0.01 && $z >= $r[1] - 0.01 && $z <= $r[3] + 0.01));
                $this->assertCount(2, end($sambung), "$kunci: pintu $x,$z nggak nyambungin 2 ruangan");
            }
            // Selalu ada jalan memutar: satu pintu dijaga pun semua ruangan masih bisa didatangi
            foreach (array_keys($sambung) as $jaga) {
                $kena = [0];
                for ($k = 0; $k < count($info['ruang']); $k++) {
                    foreach ($sambung as $n => $dua) {
                        if ($n !== $jaga && array_intersect($dua, $kena)) {
                            $kena = array_unique([...$kena, ...$dua]);
                        }
                    }
                }
                $this->assertCount(count($info['ruang']), $kena, "$kunci: pintu ke-$jaga satu-satunya jalan");
            }
            // Telusuri lantai dari tempat mulai: semua lantai kosong harus bisa didatangi
            $s = 0.2;
            $bisa = [];
            $antri = [[(int) round($mx / $s), (int) round($mz / $s)]];
            while ($antri) {
                [$i, $j] = array_pop($antri);
                if (isset($bisa["$i,$j"]) || ! $P::kosong($kunci, $i * $s, $j * $s, $P::JARI)) {
                    continue;
                }
                $bisa["$i,$j"] = true;
                array_push($antri, [$i + 1, $j], [$i - 1, $j], [$i, $j + 1], [$i, $j - 1]);
            }
            $barang = $P::tebar($kunci);
            // Tata letak masuk akal: kursi selalu menghadap meja, nggak ada yang ngalangin pintu, tiap barang punya petunjuk
            foreach ($barang as [$jenis, $x, $z, $a]) {
                foreach ($info['pintu'] as [$px, $pz]) {
                    $this->assertGreaterThan(0.95, hypot($x - $px, $z - $pz), "$kunci: $jenis ngalangin pintu");
                }
                if ($jenis === 'kursi') {
                    [$dx, $dz] = [$x + sin($a) * 0.75, $z + cos($a) * 0.75];
                    $this->assertNotEmpty(array_filter($perabot, fn ($q, $n) => str_starts_with($info['perabot'][$n][0], 'meja') && $dx > $q[0] && $dx < $q[2] && $dz > $q[1] && $dz < $q[3], ARRAY_FILTER_USE_BOTH), "$kunci: kursi $x,$z nggak menghadap meja");
                }
            }
            foreach ($info['barang'] as $jenis) {
                $this->assertNotSame('', $P::cocok($kunci, $jenis));
            }
            $this->assertGreaterThanOrEqual($info['jumlah'] * 0.85, count($barang), "$kunci: barangnya kurang");
            $this->assertCount(count($info['barang']), array_unique(array_column($barang, 0)));
            foreach ($barang as [$jenis, $x, $z]) {
                $dekat = false;
                foreach (array_keys($bisa) as $titik) {
                    [$i, $j] = explode(',', $titik);
                    if (hypot($i * $s - $x, $j * $s - $z) < 1.5) {
                        $dekat = true;
                        break;
                    }
                }
                $this->assertTrue($dekat, "$kunci: $jenis di $x,$z nggak bisa didatangi");
            }
        }
    }

    public function test_petak_umpet_pajang_foto_galeri(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::fake('local');
        $buat = fn ($image) => \App\Models\Photo::create(['title' => 'x', 'tab' => 'Candid & Aib', 'image' => $image, 'handnote' => '', 'credit' => '', 'date_label' => '', 'story' => '']);
        \Illuminate\Support\Facades\Storage::disk('public')->put('galeri/a.jpg', \Illuminate\Http\UploadedFile::fake()->image('a.jpg', 900, 1200)->get());
        $ada = $buat('galeri/a.jpg');
        $luar = $buat('https://contoh.test/b.jpg');
        $hilang = $buat('galeri/hilang.jpg');

        $kecil = $this->get("/game/umpet/foto/{$ada->id}")->assertOk()->assertHeader('Content-Type', 'image/webp')->getContent();
        $this->assertSame([384, 384], array_slice(getimagesizefromstring($kecil), 0, 2));
        $this->get("/game/umpet/foto/{$luar->id}")->assertNotFound();
        $this->get("/game/umpet/foto/{$hilang->id}")->assertNotFound();
        $this->get('/game/umpet/foto/999999')->assertNotFound();

        [$room, $o] = $this->room('umpet', 3);
        \App\Support\Game\Umpet::pilihPeta($room, 'galeri');
        $room->fresh()->mulai();
        $room = $room->fresh();
        $this->assertSame('galeri', $room->isi('peta'));
        $foto = \App\Support\Game\Umpet::foto($room);
        $this->assertStringContainsString("/game/umpet/foto/{$ada->id}?", implode(' ', $foto));
        $this->assertStringNotContainsString("/foto/{$luar->id}?", implode(' ', $foto));
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('?v=' . $ada->updated_at->timestamp, false);
    }

    public function test_petak_umpet_alur_lengkap(): void
    {
        $U = \App\Support\Game\Umpet::class;
        [$room, $o] = $this->room('umpet', 3);
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        $o = collect($o)->keyBy('id');
        $this->assertCount(1, $room->isi('pencari'));
        $pencari = $o[$room->isi('pencari')[0]];
        [$a, $b] = $o->except($pencari->id)->values()->all();
        $this->lihatSebagai($room, $pencari)->assertOk()->assertSee('petakUmpet', false)->assertSee('tutup mata dulu');
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Pilih mau jadi apa')->assertDontSee('tutup mata dulu')->assertSee('Cara main Petak Umpet Kantor');

        // Endpoint gerak: token salah ditolak; pencari yang tutup mata nggak bisa gerak & nggak lihat yang sembunyi
        $gerak = fn ($p, array $isi = []) => $this->postJson('/game/umpet/gerak', ['t' => $U::token($room, $p->id), 'r' => $room->fresh()->ronde, ...$isi]);
        $this->postJson('/game/umpet/gerak', ['t' => 'ngawur'])->assertForbidden();
        $this->postJson('/game/umpet/gerak', ['t' => ['x']])->assertForbidden();
        $this->assertSame([$pencari->id], array_keys($gerak($pencari, ['x' => 1, 'z' => 1])->assertOk()->json('s')));
        $this->assertNotEquals(1, $U::posisi($room->id, [$pencari->id])[$pencari->id]['x']);
        $this->assertCount(3, $gerak($a, ['x' => 5, 'z' => 5, 'a' => 1, 'g' => 1])->json('s'));
        $this->assertEquals(5, $U::posisi($room->id, [$a->id])[$a->id]['x']);
        $gerak($a, ['r' => 99, 'x' => 7, 'z' => 7]); // kiriman ronde lain diabaikan
        $this->assertEquals(5, $U::posisi($room->id, [$a->id])[$a->id]['x']);

        // Samaran: cuma barang di peta ini, bebas dipilih pas sembunyi, terkunci pas dicari
        $jenis = \App\Support\Game\UmpetPeta::PETA[$room->isi('peta')]['barang'];
        $room->aksi($a, 'samar', null, ['jenis' => 'naga']);
        $this->assertContains($room->fresh()->isi('samar')[$a->id], $jenis);
        foreach ([0, 1, 2, 3] as $i) {
            $room->fresh()->aksi($a, 'samar', null, ['jenis' => $jenis[$i]]);
        }
        $this->assertSame($jenis[3], $room->fresh()->isi('samar')[$a->id]);
        $room->fresh()->aksi($pencari, 'tebak', $a->id, ['jenis' => 'orang']); // belum waktunya
        $this->assertSame([], $room->fresh()->isi('ketemu'));
        $room->fresh()->lanjut();
        $this->assertSame('cari', $room->fresh()->fase);
        foreach ([0, 1, 2] as $i) {
            $room->fresh()->aksi($a, 'samar', null, ['jenis' => $jenis[$i]]);
        }
        $this->assertSame($jenis[3], $room->fresh()->isi('samar')[$a->id]);
        $this->assertSame($jenis[3], $gerak($pencari)->json('s')[$a->id][5]);

        // Tiap menit berubah sendiri jadi bentuk yang sudah diumumkan (cuma ke orangnya)
        $berikut = $room->fresh()->isi('berikut')[$a->id];
        $this->assertNotSame($jenis[3], $berikut);
        $room->fresh()->periksa();
        $this->assertSame($jenis[3], $room->fresh()->isi('samar')[$a->id]);
        $this->travel($U::JEDA_UBAH + 1)->seconds();
        $room->fresh()->periksa();
        $room->fresh()->periksa();
        $this->assertSame($berikut, $room->fresh()->isi('samar')[$a->id]);
        $this->assertSame($berikut, $gerak($pencari)->json('s')[$a->id][5]);
        $this->assertSame(1, $room->fresh()->isi('ubah_ke'));

        // Nebak: barang asli bikin nunggu (jeda), termasuk buat nangkep orang, orang harus dekat
        $room->fresh()->aksi($pencari, 'tebak', 0, ['jenis' => 'barang']);
        $room->fresh()->aksi($pencari, 'tebak', 0, ['jenis' => 'barang']);
        $room->fresh()->aksi($b, 'tebak', 1, ['jenis' => 'barang']); // bukan pencari
        $this->assertSame([0], $room->fresh()->isi('tebakan'));
        $this->assertGreaterThan($U::JEDA_TEBAK - 2, $U::sisaJeda($room->fresh(), $pencari->id));
        $gerak($pencari, ['x' => 6, 'z' => 5]);
        $room->fresh()->aksi($pencari, 'tebak', 1, ['jenis' => 'barang']);
        $room->fresh()->aksi($pencari, 'tebak', $a->id, ['jenis' => 'orang']);
        $this->assertSame([[0], []], [$room->fresh()->isi('tebakan'), $room->fresh()->isi('ketemu')]);
        $this->travel($U::JEDA_TEBAK + 1)->seconds();
        $gerak($pencari, ['x' => 15, 'z' => 12]);
        $room->fresh()->aksi($pencari, 'tebak', $a->id, ['jenis' => 'orang']);
        $this->assertSame([], $room->fresh()->isi('ketemu'));
        $gerak($pencari, ['x' => 6, 'z' => 5]);
        $room->fresh()->aksi($pencari, 'tebak', $a->id, ['jenis' => 'orang']);
        $this->assertSame([$a->id], array_keys($room->fresh()->isi('ketemu')));
        $this->assertArrayNotHasKey($a->id, $gerak($pencari)->json('s'));

        // Waktu habis → yang selamat menang, dan game langsung selesai (sekali main satu ronde)
        $this->travel($U::WAKTU_CARI + 1)->seconds();
        $room->fresh()->periksa();
        $room = $room->fresh();
        $this->assertSame('hasil', $room->fase);
        $this->assertSame([$b->id], $room->isi('hasil')['selamat']);
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Waktu habis!')->assertSee('selamat jadi');
        $room->lanjut();
        $room = $room->fresh();
        $this->assertSame(['selesai', 'sembunyi', [$b->id]], [$room->status, $room->isi('pemenang'), $room->isi('pemenang_ids')]);
        $this->lihatSebagai($room, $a)->assertOk()->assertSee("{$b->nama} menang!");

        // Main lagi: salah tebak berkali-kali nggak bikin kalah
        $room->mulai();
        $room = $room->fresh();
        $room->lanjut();
        for ($i = 0; $i < 10; $i++) {
            $this->travel($U::JEDA_TEBAK + 1)->seconds();
            $room->fresh()->aksi($o[$room->isi('pencari')[0]], 'tebak', $i, ['jenis' => 'barang']);
        }
        $this->assertCount(10, $room->fresh()->isi('tebakan'));
        $this->assertSame('cari', $room->fresh()->fase);
        $room->fresh()->lanjut();
        $room->fresh()->lanjut();

        // Semua yang sembunyi ketemu → pencari menang
        $room->fresh()->mulai();
        $room->fresh()->lanjut();
        $room = $room->fresh();
        $cari = $o[$room->isi('pencari')[0]];
        foreach ($o->except($cari->id) as $p) {
            $U::simpanPosisi($room->id, $p->id, $U::posisi($room->id, [$cari->id])[$cari->id]);
            $room->fresh()->aksi($cari, 'tebak', $p->id, ['jenis' => 'orang']);
        }
        $this->assertSame('habis', $room->fresh()->isi('hasil')['sebab']);
        $room->fresh()->lanjut();
        $this->assertSame(['pencari', [$cari->id]], [$room->fresh()->isi('pemenang'), $room->fresh()->isi('pemenang_ids')]);
        // Tiga kali main, tiga orang berbeda yang jadi pencari
        $this->assertEquals([1, 1, 1], array_values($room->fresh()->isi('umpet')['kali']));
    }

    public function test_dapur_kacau_alur_lengkap(): void
    {
        $U = \App\Support\Game\Dapur::class;
        [$room, $o] = $this->room('dapur', 4);
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        $tim = $room->isi('tim');
        $this->assertSame([1 => 2, 2 => 2], collect($tim)->countBy()->sortKeys()->all());
        foreach ($o as $p) {
            $this->lihatSebagai($room, $p)->assertOk()->assertSee('Cara main Dapur Kacau')->assertSee('Kamu Tim ' . $U::TIM[$tim[$p->id]]);
        }
        $a = collect($o)->first(fn ($p) => $tim[$p->id] === 1);
        $b = collect($o)->first(fn ($p) => $tim[$p->id] === 2);
        $gerak = fn ($p, array $isi = []) => $this->postJson('/game/dapur/gerak', ['t' => $U::token($room, $p->id), ...$isi]);
        $this->postJson('/game/dapur/gerak', ['t' => 'ngawur'])->assertForbidden();
        $this->postJson('/game/dapur/gerak', ['t' => ['x']])->assertForbidden();

        $meja = $U::meja();
        $cari = fn (string $jenis, int $t = 1, int $ke = 0) => collect($meja)->filter(fn ($m) => $m[0] === $jenis && $m[4] === $t)->keys()[$ke];
        $di = fn ($p, int $i, string $aksi = 'e') => $gerak($p, ['x' => $meja[$i][1], 'z' => $meja[$i][2] + ($meja[$i][2] > 5 ? -0.9 : 0.9), 'aksi' => $aksi, 'i' => $i])->assertOk()->json('k');

        // Belum buka: nggak bisa ngapa-ngapain
        $this->assertEmpty($di($a, $cari('nasi'))['pegang']);
        $this->travel(16)->seconds();
        $room->fresh()->periksa();
        $this->assertSame('masak', $room->fresh()->fase);
        $k = $gerak($a)->json('k');
        $this->assertSame(['nasitelur', 'mietelur'], array_column($k['t'][1]['antri'], 1));
        $this->assertSame($k['t'][1]['antri'], $k['t'][2]['antri']);
        // Keadaan yang sama nggak dikirim dua kali
        $v = $gerak($a)->json('v');
        $this->assertNull($gerak($a, ['v' => $v])->json('k'));

        // Kejauhan: ditolak
        $this->assertEmpty($gerak($a, ['x' => 21, 'z' => 5, 'aksi' => 'e', 'i' => $cari('nasi')])->json('k.pegang'));
        // Nasi & telur dimasak; belum matang nggak bisa diangkat
        foreach (['nasi', 'telur'] as $n => $bahan) {
            $this->assertSame($bahan, $di($a, $cari($bahan))['pegang'][$a->id]['j']);
            $this->assertEmpty($di($a, $cari('kompor', 1, $n))['pegang']);
        }
        $this->assertEmpty($di($a, $cari('kompor'))['pegang']);
        $this->travel(9)->seconds();
        $this->assertSame([], $di($a, $cari('piring'))['pegang'][$a->id]['isi']);
        $di($a, $cari('kompor'));
        $k = $di($a, $cari('kompor', 1, 1));
        $this->assertSame(['nasi', 'telur'], $k['pegang'][$a->id]['isi']);
        // Jendela lawan nggak nerima; jendela sendiri nerima, skor naik
        $this->assertNotEmpty($di($a, $cari('antar', 2))['pegang']);
        $k = $di($a, $cari('antar'));
        $this->assertGreaterThanOrEqual(25, $k['t'][1]['skor']);
        $this->assertEmpty($k['pegang']);
        $this->assertSame(3, $k['t'][1]['bersih']);
        // Piringnya balik kotor lalu dicuci
        $this->travel(7)->seconds();
        $this->assertSame(1, $gerak($a)->json('k.t.1.kotor'));
        $k = $di($a, $cari('wastafel'), 'cuci');
        $this->assertSame([4, 0], [$k['t'][1]['bersih'], $k['t'][1]['kotor']]);

        // Ayam: mentah ditolak kompor, dipotong dulu; kelamaan jadi gosong lalu dibuang
        $di($b, $cari('ayam', 2));
        $this->assertNotEmpty($di($b, $cari('kompor', 2))['pegang']);
        $di($b, $cari('talenan', 2));
        $this->assertSame(1, $di($b, $cari('talenan', 2), 'potong')['isi'][$cari('talenan', 2)]['s']);
        $di($b, $cari('talenan', 2));
        $this->assertEmpty($di($b, $cari('kompor', 2))['pegang']);
        $this->travel(22)->seconds();
        $this->assertSame(3, $di($b, $cari('kompor', 2))['pegang'][$b->id]['s']);
        $this->assertEmpty($di($b, $cari('sampah', 2))['pegang']);

        // Kulit pisang: a naruh, b kepeleset & bawaannya jatuh
        $di($a, $cari('pisang', 2));
        $k = $gerak($a, ['x' => 14, 'z' => 7.2, 'a' => 0, 'aksi' => 'lempar'])->json('k');
        $this->assertCount(1, $k['kulit']);
        $di($b, $cari('mie', 2));
        $k = $gerak($b, ['aksi' => 'jatuh', 'i' => $k['kulit'][0][0]])->json('k');
        $this->assertEmpty($k['kulit']);
        $this->assertEmpty($k['pegang']);

        // Pesanan kelamaan hangus kena denda
        $this->travel(81)->seconds();
        $this->assertContains('lewat', array_column($gerak($b)->json('k.kejadian'), 'j'));

        // Waktu habis: tim skor terbanyak menang
        $this->travel(301)->seconds();
        $room->fresh()->periksa();
        $room = $room->fresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame('1', $room->isi('pemenang'));
        $this->assertEqualsCanonicalizing(array_keys($tim, 1, true), $room->isi('pemenang_ids'));
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Tim Merah menang!')->assertSee('Tukang gosong');
        $this->assertEmpty($di($a, $cari('nasi'))['pegang']);
    }

    public function test_dapur_kacau_menu_bisa_dimasak(): void
    {
        $U = \App\Support\Game\Dapur::class;
        foreach ($U::MENU as [, $isi]) {
            foreach ($isi as $j) {
                $this->assertArrayHasKey($j, $U::BAHAN);
                $this->assertTrue($U::BAHAN[$j][2] || $U::BAHAN[$j][3] > 0);
            }
        }
        // Nggak ada meja yang numpuk dan semua sudut mulai bebas
        $meja = $U::meja();
        foreach ($meja as $i => $m) {
            foreach (array_slice($meja, $i + 1) as $n) {
                $this->assertTrue(abs($m[1] - $n[1]) >= 0.99 || abs($m[2] - $n[2]) >= 0.99, "$m[0] numpuk $n[0]");
            }
        }
        $isi = collect($U::MENU)->map(fn ($m) => collect($m[1])->sort()->join(','));
        $this->assertSame($isi->count(), $isi->unique()->count());
    }

    public function test_halaman_pilihan_dikelompokkan(): void
    {
        $R = \App\Models\GameRoom::class;
        $this->assertSame([], array_diff([...$R::TIM, ...$R::BARENG, ...$R::BARU], array_keys($R::JENIS)));
        $html = $this->get('/game')->assertOk()->assertSeeInOrder(['Game baru', 'Kerja sama', 'Main tim', 'Main sendiri-sendiri'])->getContent();
        [, $bareng, $tim, $sendiri] = preg_split('/id="judul-(?:bareng|tim|sendiri)"/', $html);
        foreach ($R::JENIS as $kode => $g) {
            // Tiap game tampil tepat sekali sebagai kartu, di kelompok yang benar
            $this->assertSame(1, substr_count($html, "wire:key=\"pilih-$kode\""), $kode);
            $this->assertStringContainsString("wire:key=\"pilih-$kode\"", in_array($kode, $R::BARENG, true) ? $bareng : (in_array($kode, $R::TIM, true) ? $tim : $sendiri));
            $this->assertSame(in_array($kode, $R::BARU, true) ? 1 : 0, substr_count($html, "wire:key=\"baru-$kode\""), $kode);
        }
    }

    /** Room game arena yang udah mulai: [room, orang, kirim, taruh, jam] */
    private function arena(string $jenis, int $n): array
    {
        [$room, $o] = $this->room($jenis, $n);
        $U = \App\Models\GameRoom::JENIS[$jenis][4];
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        foreach ($o as $p) {
            $this->lihatSebagai($room, $p)->assertOk()->assertSee('Cara main ' . \App\Models\GameRoom::JENIS[$jenis][0])->assertSee('Obrolan room');
        }
        $this->postJson('/game/arena/gerak', ['t' => 'ngawur'])->assertForbidden();
        $this->postJson('/game/arena/gerak', ['t' => ['x']])->assertForbidden();
        $this->travelTo(now()->startOfSecond());
        $kirim = fn ($id, ?string $aksi = null, array $isi = []) => $this->postJson('/game/arena/gerak', ['t' => $U::token($room, $id), 'aksi' => $aksi, ...$isi])->assertOk()->json('k');
        $ubah = function (callable $f) use ($U, $room) {
            $s = $U::keadaan($room->id);
            $f($s);
            $U::simpan($room->id, $s);
        };
        $taruh = fn ($id, $x, $z, $a = 0) => $ubah(function (&$s) use ($id, $x, $z, $a) {
            $s['p'][$id] = array_merge($s['p'][$id], ['x' => $x, 'z' => $z, 'a' => $a, 'w' => now()->getPreciseTimestamp(3) / 1000, 'lihat' => now()->getPreciseTimestamp(3) / 1000]);
        });
        $kirim($o[0]->id, 'bersin');
        $this->assertFalse($kirim($o[0]->id)['mulai']);
        $room->lanjut();
        $this->assertSame('main', $room->fresh()->fase);

        return [$room->fresh(), collect($o)->pluck('id')->all(), $kirim, $taruh, $ubah, $U];
    }

    public function test_arena_halangan_dan_titik_awal_nggak_nabrak(): void
    {
        foreach (['wabah', 'galon'] as $jenis) {
            $U = \App\Models\GameRoom::JENIS[$jenis][4];
            [$room, $o] = $this->room($jenis, 8);
            $room->mulai();
            $titik = collect($U::keadaan($room->id)['p'])->map(fn ($p) => [$p['x'], $p['z']])->values()->all();
            $cari = $jenis === 'wabah' ? $U::MASKER : [$U::RAK, $U::KURUNGAN, [32 - $U::RAK[0], 9], [32 - $U::KURUNGAN[0], 3]];
            [$l, $d] = $U::UKURAN;
            $bebas = function ($x, $z) use ($U, $l, $d) {
                foreach ($U::HALANGAN as [$a, $b, $c, $e]) {
                    if ($x > $a - 0.32 && $x < $c + 0.32 && $z > $b - 0.32 && $z < $e + 0.32) {
                        return false;
                    }
                }

                return $x > 0.3 && $z > 0.3 && $x < $l - 0.3 && $z < $d - 0.3;
            };
            // Semua tempat penting harus bisa dicapai dari titik awal
            $q = [[(int) round($titik[0][0] * 4), (int) round($titik[0][1] * 4)]];
            $lihat = [implode(',', $q[0]) => true];
            while ($q) {
                [$x, $z] = array_pop($q);
                foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dz]) {
                    $k = ($x + $dx) . ',' . ($z + $dz);
                    if (! isset($lihat[$k]) && $bebas(($x + $dx) / 4, ($z + $dz) / 4)) {
                        $lihat[$k] = true;
                        $q[] = [$x + $dx, $z + $dz];
                    }
                }
            }
            foreach ([...$titik, ...$cari] as [$x, $z]) {
                $this->assertTrue($bebas($x, $z), "$jenis: $x,$z nabrak");
                $this->assertArrayHasKey(((int) round($x * 4)) . ',' . ((int) round($z * 4)), $lihat, "$jenis: $x,$z nggak bisa dicapai");
            }
        }
    }

    public function test_wabah_bersin_alur_lengkap(): void
    {
        [$room, $ids, $kirim, $taruh, $ubah, $U] = $this->arena('wabah', 4);
        $pilek = $room->isi('pilek');
        [$a, $b, $c] = array_values(array_diff($ids, [$pilek]));
        $maju = fn (int $ms) => $this->travel($ms)->milliseconds();
        foreach ([[$a, 9, 6.5], [$b, 9, 1], [$c, 2, 19]] as [$id, $x, $z]) {
            $taruh($id, $x, $z);
        }
        $taruh($pilek, 9, 5.2);
        // Yang sehat nggak bisa bersin; lompatan jauh ditolak
        $kirim($a, 'bersin');
        $this->assertSame(1, $kirim($pilek)['p'][$pilek][6][0]);
        $this->assertEquals(9, $kirim($a, null, ['x' => 27, 'z' => 19, 'a' => 0, 'g' => 1, 'tp' => 0])['p'][$a][0]);
        $k = $kirim($pilek, 'bersin');
        $this->assertSame('hah', last($k['kejadian'])['j']);
        $this->assertSame(0, $k['p'][$a][6][0]); // masih ancang-ancang
        $maju(600);
        $k = $kirim($pilek, 'bersin');
        $this->assertSame([1, 0, 0], [$k['p'][$a][6][0], $k['p'][$b][6][0], $k['p'][$c][6][0]]); // cuma yang di depannya
        $this->assertSame(2, $k['x']['sehat']);

        // Baru ketularan belum bisa bersin; masker nahan satu kali
        $kirim($a, 'bersin');
        $this->assertCount(0, $U::keadaan($room->id)['bersin']);
        $maju(3000);
        $taruh($pilek, 9, 5.2, M_PI);
        $taruh($b, 9, 3.4);
        $ubah(function (&$s) use ($b) { $s['pakai'][$b] = true; });
        $kirim($pilek, 'bersin');
        $maju(600);
        $k = $kirim($pilek);
        $this->assertSame([0, 0], [$k['p'][$b][6][0], $k['p'][$b][6][2]]);
        $this->assertSame('selamat', last($k['kejadian'])['j']);

        // Lemari ngalangin bersin
        $maju(3000);
        $taruh($pilek, 11.8, 5, M_PI / 2);
        $taruh($b, 13.6, 5);
        $kirim($pilek, 'bersin');
        $maju(600);
        $this->assertSame(0, $kirim($pilek)['p'][$b][6][0]);
        // Ambil masker
        $ubah(function (&$s) { $s['masker'] = [0]; });
        $taruh($c, 2, 2);
        $this->assertSame(1, $kirim($c)['p'][$c][6][2]);
        // Tinggal satu yang sehat: selesai
        $maju(3000);
        $taruh($pilek, 9, 5.2);
        $taruh($b, 9, 6.5);
        $kirim($pilek, 'bersin');
        $maju(600);
        $this->assertTrue($kirim($pilek)['tamat']);
        $this->travel(4)->seconds();
        $room = $room->fresh();
        $room->aturan()->periksa($room);
        $room = $room->fresh();
        $this->assertSame(['selesai', 'sehat', [$c]], [$room->status, $room->isi('pemenang'), $room->isi('pemenang_ids')]);
        $this->lihatSebagai($room, \App\Models\GamePemain::find($a))->assertOk()->assertSee('tetap sehat!')->assertSee('Paling banyak nularin');
        // Main lagi: yang pilek gantian, token lama ditolak
        $lama = $U::token($room, $a);
        $this->travel(1)->minutes();
        $room->mulai();
        $this->assertNotSame($pilek, $room->fresh()->isi('pilek'));
        $this->postJson('/game/arena/gerak', ['t' => $lama])->assertForbidden();
    }

    public function test_wabah_pilek_kabur_penyakitnya_pindah(): void
    {
        [$room, $ids, $kirim, $taruh] = $this->arena('wabah', 4);
        $pilek = $room->isi('pilek');
        [$a, $b] = array_values(array_diff($ids, [$pilek]));
        $this->travel(15)->seconds();
        $taruh($b, 2, 2);
        $kirim($a);
        $k = $kirim($a);
        $this->assertSame(2, collect($k['p'])->filter(fn ($p) => $p[6][0] === 1)->count());
    }

    public function test_rebutan_kursi_alur_lengkap(): void
    {
        [$room, $ids, $kirim, $taruh, $ubah, $U] = $this->arena('kursi', 3);
        $k = $kirim($ids[0], 'duduk');
        $this->assertSame(['putar', 1, 2, 0], [$k['x']['mode'], $k['x']['babak'], count($k['x']['kursi']), $k['x']['sampai']]); // kapan merahnya nggak bocor
        $merah = function () use ($ubah) {
            $ubah(function (&$s) { $s['sampai'] = now()->getPreciseTimestamp(3) / 1000; });
        };
        $merah();
        $k = $kirim($ids[0]);
        $this->assertSame('rebut', $k['x']['mode']);
        $this->assertSame(1, $k['p'][$ids[0]][5]); // posisinya ditentukan server
        [$x, $z] = $k['x']['kursi'][0];

        // Kejauhan nggak bisa duduk; tendang bikin kursinya meluncur
        $taruh($ids[0], $x, $z - 4);
        $this->assertSame(0, $kirim($ids[0], 'duduk')['x']['kursi'][0][5]);
        $taruh($ids[0], 9 + ($x - 9) * 0.3, 9 + ($z - 9) * 0.3);
        $k = $kirim($ids[0], 'tendang');
        $this->assertSame('tendang', last($k['kejadian'])['j']);
        $n = last($k['kejadian'])['k'];
        $this->assertGreaterThan(5, hypot($k['x']['kursi'][$n][2], $k['x']['kursi'][$n][3]));
        $this->travel(2)->seconds();
        $s = $U::keadaan($room->id);
        $p = $U::posisi($s['kursi'][$n], now()->getPreciseTimestamp(3) / 1000);
        $this->assertLessThan($U::LUAR, hypot($p['x'] - 9, $p['z'] - 9));
        $this->assertGreaterThan(2, hypot($p['x'] - $s['kursi'][$n]['x'], $p['z'] - $s['kursi'][$n]['z']));

        // Dua duduk → yang ketiga gugur
        foreach ([$ids[1], $ids[2]] as $id) {
            $s = $U::keadaan($room->id);
            $i = collect($s['kursi'])->search(fn ($q) => ! $q['duduk']);
            $p = $U::posisi($s['kursi'][$i], now()->getPreciseTimestamp(3) / 1000);
            $taruh($id, $p['x'], $p['z']);
            $k = $kirim($id, 'duduk');
        }
        $this->assertSame('jeda', $k['x']['mode']);
        $this->assertEqualsCanonicalizing([$ids[1], $ids[2]], $k['x']['hidup']);

        // Babak akhir: waktu habis tanpa ada yang duduk = diulang, lalu ada juara
        $this->travel(5)->seconds();
        $this->assertSame([2, 1], [$kirim($ids[1])['x']['babak'], count($U::keadaan($room->id)['kursi'])]);
        $merah();
        $kirim($ids[1]);
        $this->travel(16)->seconds();
        $this->assertCount(2, $kirim($ids[1])['x']['hidup']);
        $this->travel(5)->seconds();
        $kirim($ids[1]);
        $merah();
        $kirim($ids[1]);
        $taruh($ids[0], 9, 9);
        $this->assertSame(0, $kirim($ids[0], 'duduk')['x']['kursi'][0][5]); // yang gugur nggak bisa ikut
        $taruh($ids[2], 9, 9);
        $this->assertTrue($kirim($ids[2], 'duduk')['tamat']);
        $this->travel(4)->seconds();
        $room = $room->fresh();
        $room->aturan()->periksa($room);
        $room = $room->fresh();
        $this->assertSame([$ids[2]], $room->isi('pemenang_ids'));
        $this->assertSame([$ids[2], $ids[1], $ids[0]], $room->isi('hasil')['urutan']);
        $this->lihatSebagai($room, \App\Models\GamePemain::find($ids[0]))->assertOk()->assertSee('juaranya!')->assertSee('Tukang tendang kursi');
    }

    public function test_babak_gugur_alur_lengkap(): void
    {
        [$room, $ids, $kirim, $taruh, $ubah, $U] = $this->arena('gugur', 6);
        [$a, $b, $c, $d, $e, $f] = $ids;
        $jam = fn () => now()->getPreciseTimestamp(3) / 1000;
        // Semua HP tetap lapor sambil waktunya jalan
        $maju = function (float $detik) use (&$ids, $kirim) {
            for (; $detik > 0; $detik -= 5) {
                $this->travel((int) (min(5, $detik) * 1000))->milliseconds();
                foreach ($ids as $id) {
                    $k = $kirim($id);
                }
            }

            return $k;
        };

        // Babak 1: kartu aturan dulu, lalu kucingnya tidur
        $k = $kirim($a);
        $this->assertSame(['jeda', 'kucing', 1, 6], [$k['x']['mode'], $k['x']['jenis'], $k['x']['babak'], $k['x']['hidup']]);
        $k = $maju(7.1);
        $this->assertSame(['main', 'hijau', 0], [$k['x']['mode'], $k['x']['isi']['lampu'], $k['x']['isi']['t']]); // kapan nolehnya nggak bocor
        $taruh($a, 13, 20);
        $this->assertSame(1, $kirim($a)['p'][$a][6][0]);
        $ubah(function (&$s) use ($jam) { $s['isi']['t'] = $jam(); });
        $this->assertSame('noleh', $kirim($a)['x']['isi']['lampu']);
        $this->travel(950)->milliseconds();
        $this->assertSame('merah', $kirim($a)['x']['isi']['lampu']);
        $ubah(function (&$s) use ($jam) { $s['isi']['t'] = $jam() + 60; });
        $taruh($a, 13, 19); // masih ngerem: dimaafkan
        $kirim($a, null, ['x' => 13, 'z' => 19, 'w' => $jam(), 'tp' => 2]);
        $this->travel(500)->milliseconds();
        foreach ([[19, 1], [18.9, 1], [18.5, 3]] as [$z, $status]) {
            $ubah(function (&$s) use ($a, $z, $jam) { $s['p'][$a] = [...$s['p'][$a], 'z' => $z, 'w' => $jam()]; });
            $this->assertSame($status, $kirim($a)['p'][$a][6][0], "z $z");
        }
        // Yang gugur pindah ke tribun & jadi penonton: masih bisa sorak, nggak bisa main
        $this->travel(1600)->milliseconds();
        $k = $kirim($a, 'joget');
        $this->assertSame([0, 'joget'], [$k['p'][$a][6][0], last($k['kejadian'])['j']]);
        $this->assertEquals($U::tribun(0), array_slice($k['p'][$a], 0, 2));
        foreach ([$b, $c, $d, $e, $f] as $id) {
            $ubah(function (&$s) use ($id, $jam) { $s['isi'] = [...$s['isi'], 'lampu' => 'hijau', 't' => $jam() + 60]; $s['p'][$id] = [...$s['p'][$id], 'z' => 4, 'w' => $jam()]; });
            $k = $kirim($id);
        }
        $this->assertSame(['usai', 5], [$k['x']['mode'], $k['x']['hidup']]);

        // Babak 2: biskuit rapuh nggak bocor; salah injak balik ke awal, nyawa habis gugur; yang aman ditandai
        $k = $maju(4.1);
        $this->assertSame(['jeda', 'jembatan'], [$k['x']['mode'], $k['x']['jenis']]);
        $this->assertArrayNotHasKey('rapuh', $k['x']['isi']);
        $maju(7.1);
        $ubah(function (&$s) { $s['isi']['rapuh'] = array_fill(0, 7, 0); });
        $taruh($b, 14, 21);
        $k = $kirim($b);
        $this->assertSame([[1, 3], [0 => 1]], [$k['p'][$b][6], (array) $k['x']['isi']['aman']]);
        $taruh($b, 12, 18.5);
        $k = $kirim($b);
        $this->assertSame([[1, 3], [], [1], 'retak'], [$k['p'][$b][6], (array) $k['x']['isi']['pecah'], $k['x']['isi']['baris'], last($k['kejadian'])['j']]);
        $this->travel(1300)->milliseconds();
        $taruh($c, 14, 18.5); // yang sempat pindah selamat
        $this->assertSame([1, 3], $kirim($c)['p'][$c][6]);
        $taruh($b, 12, 18.5);
        $k = $kirim($b);
        $this->assertSame([[2, 2], [1 => 0]], [$k['p'][$b][6], (array) $k['x']['isi']['pecah']]);
        $this->travel(1400)->milliseconds();
        $k = $kirim($b);
        $this->assertSame([1, 26], [$k['p'][$b][6][0], (int) $k['p'][$b][1]]);
        $ubah(function (&$s) use ($b) { $s['nyawa'][$b] = 1; });
        $taruh($b, 12, 18.5);
        $k = $kirim($b);
        $this->assertSame([2, 4], [$k['p'][$b][6][0], $k['x']['hidup']]);
        $taruh($c, 14, 8.2); // sudah lewat biskuit terakhir tapi belum garis akhir
        $this->assertSame(1, $kirim($c)['p'][$c][6][0]);
        foreach ([$c, $d, $e, $f] as $id) {
            $taruh($id, 14, 5);
            $k = $kirim($id);
        }
        $this->assertSame(['usai', 4], [$k['x']['mode'], $k['x']['hidup']]);

        // Babak 3: semua jatuh barengan = diulang; satu yang salah warna = gugur, babaknya selesai
        $this->assertSame('warna', $maju(4.1)['x']['jenis']);
        $k = $maju(7.1);
        $this->assertGreaterThanOrEqual(0, $k['x']['isi']['target']);
        $this->assertStringContainsString((string) $k['x']['isi']['target'], $k['x']['isi']['pola']);
        $lantai = function (array $jatuh, array $hidup) use ($ubah, $kirim, $jam) {
            $ubah(function (&$s) use ($jam) { $s['isi'] = [...$s['isi'], 'pola' => str_repeat('0', 7) . str_repeat('1', 42), 'target' => 0, 'sub' => 'cari', 't' => $jam()]; });
            $kirim($hidup[0]);
            $this->travel(300)->milliseconds();
            foreach ($hidup as $id) {
                $ubah(function (&$s) use ($id, $jatuh, $jam) { $s['p'][$id] = [...$s['p'][$id], 'x' => 10, 'z' => in_array($id, $jatuh, true) ? 15 : 8.5, 'w' => $jam()]; });
                $kirim($id);
            }
            $this->travel(1700)->milliseconds();

            return $kirim($hidup[0]);
        };
        $k = $lantai([$c, $d, $e, $f], [$c, $d, $e, $f]);
        $this->assertSame([4, 'ulang', 'main'], [$k['x']['hidup'], last($k['kejadian'])['j'], $k['x']['mode']]);
        $this->travel(100)->milliseconds();
        $this->assertSame(1, $kirim($c)['p'][$c][6][0]);
        // Didorong lalu jatuh: yang dorong dapat catatan
        $taruh($c, 10, 15);
        $taruh($d, 11, 15);
        $k = $kirim($d, 'dorong');
        $this->assertSame(['dorong', $d, $c, -1], [last($k['kejadian'])['j'], last($k['kejadian'])['p'], last($k['kejadian'])['k'], last($k['kejadian'])['x']]);
        $k = $lantai([$c], [$c, $d, $e, $f]);
        $this->assertSame([3, 'usai'], [$k['x']['hidup'], $k['x']['mode']]);
        $this->assertSame(1, $U::keadaan($room->id)['catatan'][$d]['jatuhin']);

        // Babak 4: ubin yang diinjak ambruk; tinggal berdua = langsung final
        $this->assertSame('runtuh', $maju(4.1)['x']['jenis']);
        $maju(7.1);
        $this->travel(1100)->milliseconds();
        $taruh($e, 12, 15);
        $this->assertCount(1, $kirim($e)['x']['isi']['ubin']);
        $this->travel(500)->milliseconds();
        $ubah(function (&$s) use ($e, $jam) { $s['p'][$e]['w'] = $jam(); });
        $this->assertSame(1, $kirim($e)['p'][$e][6][0]);
        $this->travel(700)->milliseconds();
        $ubah(function (&$s) use ($e, $jam) { $s['p'][$e]['w'] = $jam(); });
        $k = $kirim($e);
        $this->assertSame([2, 'usai'], [$k['p'][$e][6][0], $k['x']['mode']]);

        // Final: keluar ring = gugur, sisa satu juara
        $this->assertSame(['ring', 5], [$maju(4.1)['x']['jenis'], $kirim($d)['x']['babak']]);
        $maju(7.1);
        $taruh($d, 13, 15);
        $this->assertFalse($kirim($d)['tamat']);
        $taruh($f, 20, 15);
        $this->assertTrue($kirim($f)['tamat']);
        $this->travel(4)->seconds();
        $room = $room->fresh();
        $room->aturan()->periksa($room);
        $room = $room->fresh();
        $this->assertSame([$d], $room->isi('pemenang_ids'));
        $this->assertSame([$d, $f, $e, $c, $b, $a], $room->isi('hasil')['urutan']);
        $this->lihatSebagai($room, \App\Models\GamePemain::find($a))->assertOk()->assertSee('juaranya!')->assertSee('gugur di Kucing Melek')->assertSee('Paling tega');
    }

    public function test_babak_gugur_waktu_habis_dan_hp_mati(): void
    {
        [$room, $ids, $kirim, $taruh, $ubah, $U] = $this->arena('gugur', 3);
        [$a, $b, $c] = $ids;
        $this->travel(7100)->milliseconds();
        foreach ($ids as $id) {
            $kirim($id);
        }
        // Belum ada yang sampai garis: waktunya ditambah, nggak ada yang menang cuma karena paling dekat
        $taruh($b, 13, 9);
        $ubah(function (&$s) { $s['sampai'] = now()->getPreciseTimestamp(3) / 1000; });
        $k = $kirim($a);
        $this->assertSame([false, 'tambah', 3], [$k['tamat'], last($k['kejadian'])['j'], $k['x']['hidup']]);
        $taruh($b, 13, 4);
        $kirim($b);
        $ubah(function (&$s) { $s['sampai'] = now()->getPreciseTimestamp(3) / 1000; });
        $this->assertTrue($kirim($a)['tamat']);
        $this->assertSame([$b], $U::keadaan($room->id)['hidup']);

        // Jembatan: tinggal sendirian belum menang, nyawanya nggak habis, dan baru juara di seberang
        [$room, $ids, $kirim, $taruh, $ubah, $U] = $this->arena('gugur', 3);
        [$a, $b, $c] = $ids;
        $kirim($a);
        $ubah(function (&$s) { $s['ke'] = 0; $s['mode'] = 'usai'; $s['sampai'] = 0; });
        $kirim($a);
        $this->travel(7100)->milliseconds();
        array_map($kirim, $ids);
        $ubah(function (&$s) { $s['isi']['rapuh'] = array_fill(0, $s['ke'] + 5, 0); $s['nyawa'] = array_map(fn () => 1, $s['nyawa']); });
        $taruh($a, 12, 21);
        $kirim($a);
        $this->travel(1300)->milliseconds();
        foreach ([$a, $b] as $id) {
            $taruh($id, 12, 21);
            $k = $kirim($id);
        }
        $this->assertSame([false, 1], [$k['tamat'], $k['x']['hidup']]);
        $taruh($c, 12, 21);
        $k = $kirim($c);
        $this->assertSame([false, 1, [2, 1]], [$k['tamat'], $k['x']['hidup'], $k['p'][$c][6]]);
        $this->travel(1400)->milliseconds();
        $kirim($c);
        $taruh($c, 14, 5);
        $k = $kirim($c);
        $this->assertSame([true, 'juara'], [$k['tamat'], last($k['kejadian'])['j']]);

        // HP yang mati dianggap gugur
        [$room, $ids, $kirim, , , $U] = $this->arena('gugur', 3);
        $this->travel(7100)->milliseconds();
        foreach ($ids as $id) {
            $kirim($id);
        }
        for ($i = 0; $i < 5; $i++) {
            $this->travel(3)->seconds();
            $kirim($ids[0]);
            $kirim($ids[1]);
        }
        $this->assertNotContains($ids[2], $U::keadaan($room->id)['hidup']);

        // Titik mulai & tribun ada di tempat yang benar, buat 2 sampai 8 orang
        foreach (range(2, 8) as $n) {
            for ($i = 0; $i < $n; $i++) {
                [$x, $z] = $U::tempat('jembatan', $i, $n);
                $this->assertTrue($x > 8.4 && $x < 17.6 && $z > 22);
                [$x] = $U::tempat('kucing', $i, $n);
                $this->assertTrue($x > 4.6 && $x < 21.4);
                foreach (['warna', 'runtuh', 'ring'] as $jenis) {
                    [$x, $z] = $U::tempat($jenis, $i, $n);
                    $this->assertLessThan($U::jari(0) - 1, hypot($x - 13, $z - 15));
                }
                [$x] = $U::tribun($i);
                $this->assertTrue($x < 4 || $x > 22);
            }
        }
    }

    public function test_rebut_galon_alur_lengkap(): void
    {
        [$room, $ids, $kirim, $taruh, $ubah, $U] = $this->arena('galon', 4);
        $tim = $room->isi('tim');
        [$a, $a2] = array_keys($tim, 1, true);
        [$b, $b2] = array_keys($tim, 2, true);
        // Curi galon lawan; cuma bisa bawa satu
        $taruh($a, 29.4, 8);
        $k = $kirim($a);
        $this->assertSame(1, $k['p'][$a][6][1]);
        $this->assertSame(1, collect($k['x']['galon'])->where(3, $a)->count());
        // Di sekitar rak nggak boleh ditangkap, di luar itu boleh
        $taruh($b, 28.6, 8);
        $this->assertSame('luput', last($kirim($b, 'tangkap')['kejadian'])['j']);
        $this->travel(2)->seconds();
        $taruh($a, 23, 9);
        $taruh($b, 23.8, 9);
        // Bawa galon: nggak ditangkap, galonnya yang direbut
        $k = $kirim($b, 'tangkap');
        $this->assertSame('rebut', last($k['kejadian'])['j']);
        $this->assertSame([0, 0, 1], [$k['p'][$a][6][0], $k['p'][$a][6][1], $k['p'][$b][6][1]]);
        $taruh($b, 27.4, 9);
        $this->assertSame('balik', last($kirim($b)['kejadian'])['j']);
        // Nggak bawa galon: ditangkap & dikurung
        $this->travel(2)->seconds();
        $taruh($a, 23, 9);
        $taruh($b, 23.8, 9);
        $k = $kirim($b, 'tangkap');
        $this->assertSame('tangkap', last($k['kejadian'])['j']);
        $this->assertGreaterThan(0, $k['p'][$a][6][0]);
        $this->assertEquals([29, 3], [$k['p'][$a][0], $k['p'][$a][1]]);
        // Dibebasin teman
        $taruh($a2, 27, 3);
        $k = $kirim($a2);
        $this->assertSame('bebas', last($k['kejadian'])['j']);
        $this->assertEquals(0, $k['p'][$a][6][0]);
        // Di wilayah sendiri nggak bisa ditangkap; bebas sendiri setelah 25 detik
        $taruh($a, 14, 9);
        $taruh($b, 14.8, 9);
        $this->travel(2)->seconds();
        $this->assertNotSame('tangkap', last($kirim($b, 'tangkap')['kejadian'])['j']);
        $k = $kirim($a, 'tangkap');
        $this->assertSame('tangkap', last($k['kejadian'])['j']);
        $this->travel(26)->seconds();
        $this->assertEquals(0, $kirim($a)['p'][$b][6][0]);
        // Lagi bawa galon, sampai di wilayah sendiri pun masih bisa direbut; sebentar kebal, lalu bisa direbut balik
        $taruh($a2, 14, 17);
        $taruh($b2, 18, 17);
        $taruh($a, 29.4, 8);
        $this->assertSame(1, $kirim($a)['p'][$a][6][1]);
        $taruh($a, 12.5, 9);
        $kirim($a);
        $taruh($b, 13.5, 9);
        $this->travel(2)->seconds();
        $k = $kirim($b, 'tangkap');
        $this->assertSame(['rebut', $b, $a], [last($k['kejadian'])['j'], last($k['kejadian'])['p'], last($k['kejadian'])['k']]);
        $this->assertSame([0, 1], [$k['p'][$a][6][1], $k['p'][$b][6][1]]);
        $this->assertSame([1 => 3, 2 => 3], $k['x']['skor']);
        $taruh($a, 17.2, 9);
        $taruh($b, 16.5, 9); // di wilayahnya sendiri: nggak bisa ditangkap, cuma direbut
        $this->assertSame('luput', last($kirim($a, 'tangkap')['kejadian'])['j']);
        $this->travel(2)->seconds();
        $this->assertSame('rebut', last($kirim($a, 'tangkap')['kejadian'])['j']);
        // Direbut lagi & dibawa pulang pemiliknya: balik ke rak, skor tetap
        $taruh($a, 13, 9);
        $taruh($b, 13.8, 9);
        $this->travel(2)->seconds();
        $this->assertSame('rebut', last($kirim($b, 'tangkap')['kejadian'])['j']);
        $taruh($b, 27.4, 9);
        $k = $kirim($b);
        $this->assertSame(['balik', 0, 3], [last($k['kejadian'])['j'], $k['p'][$b][6][1], $k['x']['skor'][2]]);
        $taruh($b, 18, 16);
        // Pembawanya ngilang: galonnya jatuh, disentuh pemiliknya balik ke rak
        $taruh($a, 29.4, 8);
        $kirim($a);
        $taruh($a, 20, 12);
        $kirim($a);
        $this->travel(11)->seconds();
        $k = $kirim($b);
        $this->assertSame([0, 1], [$k['p'][$a][6][1], collect($k['x']['galon'])->sum(4)]);
        $this->travel(2)->seconds();
        $taruh($b, 20, 12);
        $this->assertSame(0, collect($kirim($b)['x']['galon'])->sum(4));
        $taruh($b, 18, 16);
        // Yang sudah masuk rak bisa dicuri balik
        $taruh($a, 29.4, 8);
        $kirim($a);
        $taruh($a, 4.5, 9);
        $this->assertSame([1 => 4, 2 => 2], $kirim($a)['x']['skor']);
        $taruh($a, 14, 16);
        $taruh($b, 1.6, 8);
        $this->assertSame(1, $kirim($b)['p'][$b][6][1]);
        $taruh($b, 27.4, 9);
        $this->assertSame([1 => 3, 2 => 3], $kirim($b)['x']['skor']);
        $taruh($b, 18, 16);
        // Galon lawan habis = menang
        for ($i = 0; $i < 3; $i++) {
            $this->assertFalse($k['tamat']);
            $taruh($a, 29.4, 8 + $i);
            $this->assertSame(1, $kirim($a)['p'][$a][6][1]);
            $taruh($a, 4.5, 9);
            $k = $kirim($a);
            $this->assertSame([1 => 4 + $i, 2 => 2 - $i], $k['x']['skor']);
        }
        $this->assertTrue($k['tamat']);
        $this->travel(4)->seconds();
        $room = $room->fresh();
        $room->aturan()->periksa($room);
        $room = $room->fresh();
        $this->assertSame('1', $room->isi('pemenang'));
        $this->assertEqualsCanonicalizing([$a, $a2], $room->isi('pemenang_ids'));
        $this->lihatSebagai($room, \App\Models\GamePemain::find($b))->assertOk()->assertSee('Tim Merah menang!')->assertSee('Maling galon terbaik');
    }

    public function test_ketahuan_bos_alur_lengkap(): void
    {
        $U = \App\Support\Game\Bos::class;
        [$room, $o] = $this->room('bos', 4);
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('Siapa bosnya?');
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        $bos = $room->isi('bos');
        $boss = collect($o)->firstWhere('id', $bos);
        [$a, $b, $c] = collect($o)->where('id', '!=', $bos)->values()->all();
        $this->assertCount(3, $room->isi('karyawan'));
        foreach ($o as $p) {
            $this->lihatSebagai($room, $p)->assertOk()->assertSee('Cara main Jangan Ketahuan Bos')->assertSee($p->id === $bos ? 'Kamu bosnya!' : 'Kamu karyawan teladan')->assertSee('Obrolan room');
        }
        $url = '/game/bos/gerak';
        $this->postJson($url, ['t' => 'ngawur'])->assertForbidden();
        $this->postJson($url, ['t' => ['x']])->assertForbidden();
        $kirim = fn ($p, ?string $akt = null, array $isi = []) => $this->postJson($url, ['t' => $U::token($room, $p->id), 'akt' => $akt, ...$isi])->assertOk()->json('k');
        $jam = fn () => now()->getPreciseTimestamp(3) / 1000;
        $maju = fn (int $ms) => $this->travel($ms)->milliseconds();
        $this->travelTo(now()->startOfSecond());

        $this->assertSame(0, $kirim($a, 'hp')['w'][$a->id][0]); // belum mulai
        $room->fresh()->lanjut();
        $this->assertSame('kerja', $room->fresh()->fase);
        $kirim($boss);

        // Santai 2 detik lalu lepas: poinnya aman setelah balik kerja
        $kirim($a);
        $this->assertSame('hp', $kirim($a, 'hp')['w'][$a->id][0]);
        $this->assertSame(0, $kirim($a, 'ngawur')['w'][$a->id][3]);
        $maju(300);
        $kirim($a);
        $this->assertSame(0, $kirim($a)['w'][$a->id][0]);
        $kirim($a, 'hp');
        for ($i = 0; $i < 10; $i++) {
            $maju(200);
            $kirim($a, 'hp');
            $kirim($boss);
        }
        $this->assertSame(0, $kirim($a)['w'][$a->id][3]);
        $maju(200);
        $k = $kirim($a);
        $this->assertSame(4, $k['w'][$a->id][3]);
        $this->assertSame('aman', last($k['kejadian'])['j']);

        // Bos nggak bisa ngintip selama belum menoleh, cuma dengar berisiknya
        $kirim($a, 'hp');
        $kirim($b, 'tidur');
        $k = $kirim($boss);
        $this->assertSame([0, 0, 0], array_slice($k['w'][$b->id], 0, 3));
        $this->assertGreaterThan(0, $k['berisik']);
        $this->assertSame(0, $kirim($a, 'hp')['berisik']);
        $this->assertSame([], $kirim($a, 'hp', ['aksi' => 'tengok'])['tengok']); // karyawan nggak bisa jadi bos

        // Bos menoleh: A lepas di tengah putaran (selamat, laporannya telat 0,4 detik pun tetap dihitung), B masih tidur (ketahuan), C mulai pas dilihat (ketahuan)
        $kirim($boss, null, ['aksi' => 'tengok']);
        $this->assertCount(1, $kirim($boss, null, ['aksi' => 'tengok'])['tengok']); // nggak bisa dobel
        $lihat = $kirim($a, 'hp')['tengok'][0][3];
        $maju(1000);
        $kirim($b, 'tidur');
        $lepas = $jam();
        $maju(400);
        $kirim($b, 'tidur');
        $kirim($a, null, ['w' => $lepas]);
        $kirim($c, 'ngemil');
        $maju(300);
        $kirim($b, 'tidur');
        $kirim($c, 'ngemil');
        $this->assertGreaterThan($lihat, $jam());
        $k = $kirim($boss);
        $this->assertSame(2, $k['tangkap']);
        $this->assertSame([0, 1, 1], [$k['w'][$a->id][5], $k['w'][$b->id][5], $k['w'][$c->id][5]]);
        $this->assertGreaterThan(4, $k['w'][$a->id][3]);
        $this->assertSame(0, $k['w'][$b->id][3]);
        $this->assertEqualsCanonicalizing([$b->id, $c->id], array_column($k['kejadian'], 'p'));

        // Dimarahi: nggak bisa santai, dan harus lepas tombol dulu
        $this->assertSame(0, $kirim($b, 'hp')['w'][$b->id][0]);
        $maju(4500);
        $kirim($boss);
        $this->assertSame(0, $kirim($b, 'hp')['w'][$b->id][0]);
        $kirim($b);
        $this->assertSame('hp', $kirim($b, 'hp')['w'][$b->id][0]);
        $kirim($b);
        $maju(500);

        // Pura-pura: nggak ada yang ketahuan
        $kirim($c);
        $kirim($c, 'tidur');
        $kirim($boss, null, ['aksi' => 'palsu']);
        for ($i = 0; $i < 6; $i++) {
            $maju(250);
            $kirim($c, 'tidur');
        }
        $this->assertSame(2, $kirim($boss)['tangkap']);

        // Lempar kertas: C kaget, telat balik kerja, jadi ketahuan padahal lepasnya cepat
        $k = $kirim($a, null, ['aksi' => 'lempar']);
        $this->assertSame('lempar', last($k['kejadian'])['j']);
        $this->assertSame($c->id, last($k['kejadian'])['k']);
        $this->assertGreaterThan($jam() + 10, $k['siap']['lempar']);
        $maju(200);
        $kirim($boss, null, ['aksi' => 'kilat']);
        $maju(520);
        $kirim($c);
        $maju(900);
        $k = $kirim($boss);
        $this->assertSame(3, $k['tangkap']);
        $this->assertGreaterThan($jam() + 20, $k['siap']['kilat']);

        // HP karyawan putus pas santai: dianggap lepas, poinnya nggak jalan terus
        $maju(6000);
        $kirim($boss);
        $kirim($a);
        $sebelum = $kirim($a)['w'][$a->id][3];
        $kirim($a, 'tidur');
        $maju(400);
        $kirim($a, 'tidur');
        $maju(3000);
        $this->assertSame($sebelum + 2, $kirim($boss)['w'][$a->id][3]);

        // Token permainan lama ditolak & hasil akhir: karyawan terbanyak menang selama bos belum capai target
        $room->fresh()->lanjut();
        $room = $room->fresh();
        $this->assertSame(['selesai', 'karyawan', [$a->id]], [$room->status, $room->isi('pemenang'), $room->isi('pemenang_ids')]);
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee($a->nama . ' paling santai!')->assertSee('Langganan dimarahi')->assertSee('Siapa bosnya?');
        $lama = $U::token($room, $a->id);
        $this->travel(2)->seconds();
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        $this->assertNotSame($bos, $room->isi('bos')); // gantian
        $this->postJson($url, ['t' => $lama])->assertForbidden();

        // Bos capai target → bos menang
        $room->lanjut();
        $s = $U::keadaan($room->id);
        $s['tangkap'] = $U::target($s);
        $U::gudang()->put("bos:isi:{$room->id}", $s, 3600);
        $this->travel($U::WAKTU_KERJA + 1)->seconds();
        $room->fresh()->periksa();
        $room = $room->fresh();
        $this->assertSame(['bos', [$room->isi('bos')]], [$room->isi('pemenang'), $room->isi('pemenang_ids')]);
    }

    public function test_ketahuan_bos_komputer(): void
    {
        $U = \App\Support\Game\Bos::class;
        [$room, $o] = $this->room('bos', 2);
        $sebagai = function ($p) use ($room) {
            session(["game.pemain.{$room->id}" => $p->id]);

            return Livewire::test(Main::class, ['room' => $room->fresh()]);
        };
        $sebagai($o[1])->call('pilihBos', 'komputer')->assertForbidden();
        $sebagai($o[0])->call('pilihBos', 'ngawur')->call('pilihBos', 'komputer')->assertOk();
        $room->fresh()->mulai();
        $room = $room->fresh();
        $this->assertSame(0, $room->isi('bos'));
        $this->assertCount(2, $room->isi('karyawan'));
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('Komputer');
        $room->lanjut();

        // Bos komputer menoleh sendiri, selalu kasih ancang-ancang, dan yang santai terus pasti ketahuan
        $gerak = [];
        for ($i = 0; $i < 150; $i++) {
            $this->travel(200)->milliseconds();
            $k = $this->postJson('/game/bos/gerak', ['t' => $U::token($room, $o[0]->id), 'akt' => $i % 3 ? 'hp' : null])->assertOk()->json('k');
            foreach ($k['tengok'] as $t) {
                $gerak[$t[0]] = $t;
            }
        }
        $this->assertGreaterThanOrEqual(2, count($gerak));
        foreach ($gerak as [, $jenis, $s, $a]) {
            $this->assertEqualsWithDelta($U::GERAK[$jenis][2], $a - $s, 0.01);
        }
        $lalu = null;
        foreach ($gerak as $t) {
            $this->assertTrue($lalu === null || $t[2] > $lalu[5], 'gerakan bos numpuk');
            $lalu = $t;
        }

        // Nilai santai: makin lama makin besar
        $this->assertSame([6, 15, 27], [$U::nilai('hp', 3), $U::nilai('hp', 6), $U::nilai('hp', 9)]);
    }

    public function test_pindahan_semua_barang_bisa_sampai_truk(): void
    {
        $U = \App\Support\Game\Pindahan::class;
        [$S, $A] = [0.2, 16];
        [$x1, $z1, $x2, $z2] = $U::zona(1);
        foreach ($U::BARANG as $j => $q) {
            $lain = collect($U::BARANG)->except($j)->map(fn ($r) => [$r[6], $r[7], $r[2] / 2, $r[3] / 2, $r[8]])->values()->all();
            $this->assertTrue($U::muat($j, $q[6], $q[7], $q[8], 1, $lain), "$j nabrak di tempat awal");
            $this->assertTrue($U::muat($j, $U::UKURAN[0] - $q[6], $q[7], -$q[8], 2), "$j nabrak di rumah kanan");
            $antri = [[(int) round($q[6] / $S), (int) round($q[7] / $S), 0]];
            $lihat = [implode(',', $antri[0]) => true];
            $sampai = false;
            for ($i = 0; $i < count($antri) && ! $sampai; $i++) {
                [$x, $z, $a] = $antri[$i];
                $sampai = $x * $S > $x1 && $x * $S < $x2 && $z * $S > $z1 && $z * $S < $z2;
                foreach ([[1, 0, 0], [-1, 0, 0], [0, 1, 0], [0, -1, 0], [0, 0, 1], [0, 0, -1]] as [$dx, $dz, $da]) {
                    $n = [$x + $dx, $z + $dz, ($a + $da + $A) % $A];
                    if (! isset($lihat[$k = implode(',', $n)])) {
                        $lihat[$k] = true;
                        if ($U::muat($j, $n[0] * $S, $n[1] * $S, $n[2] * M_PI / $A, 1, $lain)) {
                            $antri[] = $n;
                        }
                    }
                }
            }
            $this->assertTrue($sampai, "$j nggak bisa sampai truk");
        }
    }

    public function test_kurir_denah_selalu_bisa_dimainkan(): void
    {
        $P = \App\Support\Game\KurirPeta::class;
        foreach ([1, 2, 3] as $malam) {
            foreach ([1, 3, 8] as $n) {
                for ($i = 0; $i < 12; $i++) {
                    $p = $P::buat($malam, $n);
                    $this->assertCount(count($p['sel']), $P::jarak($p['sel'], $p['pintu'], '2,0')); // semua ruangan nyambung
                    $this->assertCount($P::MALAM[$malam][5], $p['setor']);
                    $this->assertGreaterThanOrEqual(2, count(array_filter($p['perabot'], fn ($q) => in_array($q[0], $P::KOLONG, true))), 'Tempat ngumpet kurang');
                    $this->assertGreaterThan(array_sum(array_column($p['setor'], 'butuh')) * 1.5, array_sum(array_column($p['barang'], 'n0')));
                    $kena = fn ($x, $z, $r) => array_filter([...$p['tembok'], ...array_map(fn ($q) => array_slice($q, 1, 4), $p['perabot'])], fn ($k) => $x + $r > $k[0] && $x - $r < $k[2] && $z + $r > $k[1] && $z - $r < $k[3]);
                    foreach ($p['barang'] as $b) {
                        if ($b['y'] == 0) {
                            $this->assertSame([], $kena($b['x'], $b['z'], 0.38), "{$b['j']} nyangkut");
                        }
                    }
                    foreach ($p['setor'] as $z) {
                        $this->assertSame([], $kena($z['x'], $z['z'], 1.9), 'Lingkaran setor kehalang');
                        // Hantu di mana pun bisa sampai ke sini tanpa nembus tembok
                        foreach ($p['sel'] as $s) {
                            [$x, $y] = [$s['x'] * 8 + 1, $s['z'] * 8 - 1];
                            for ($l = 0; $l < 400 && hypot($z['x'] - $x, $z['z'] - $y) > 0.1; $l++) {
                                [$tx, $tz] = $P::langkah($p['sel'], $p['pintu'], $x, $y, $z['x'], $z['z']);
                                $j = max(0.001, hypot($tx - $x, $tz - $y));
                                $x += ($tx - $x) / $j * min(0.4, $j);
                                $y += ($tz - $y) / $j * min(0.4, $j);
                                if ($kena2 = array_filter($p['tembok'], fn ($k) => $x > $k[0] && $x < $k[2] && $y > $k[1] && $y < $k[3])) {
                                    $this->fail('Hantu nembus tembok ' . json_encode($kena2));
                                }
                            }
                            $this->assertLessThan(400, $l);
                        }
                    }
                }
            }
        }
        $this->assertTrue($P::tembus(['0,0x' => 1.2], 0, 0, 8, 0.5));
        $this->assertFalse($P::tembus(['0,0x' => 1.2], 0, 3, 8, 3));
        $this->assertFalse($P::tembus([], 0, 0, 8, 0));
    }

    public function test_kurir_mengecil_ngumpet_di_kolong(): void
    {
        $K = \App\Support\Game\Kurir::class;
        [$room, $o] = $this->room('kurir', 2);
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        [$a, $b] = $o;
        $kirim = fn ($p, array $isi = []) => $this->postJson('/game/kurir/gerak', ['t' => $K::token($room->fresh(), $p->id), ...$isi])->assertOk()->json('k');
        // Meja di tengah ruangan pertama (kotak 2,-1 berpusat di 16,-8), hantunya 4 m dari situ
        $siap = function (string $j, float $jarak, string $m = 'ronda', int $k = 0) use ($K, $room, $a) {
            $s = $K::keadaan($room->id);
            $s['kolong'] = [[15, -8.5, 17, -7.5]];
            $s['mulai'] = $s['t'] - 60;
            $s['suara'] = [];
            $s['o'][$a->id] = [...$s['o'][$a->id], 'hp' => 100, 'kebal' => 0, 'mati' => 0, 'u' => 0, 'x' => 16, 'z' => -8, 'g' => 0];
            $s['h'] = [['j' => $j, 'x' => 16 - $jarak, 'z' => -8, 'a' => -M_PI / 2, 'm' => $m, 'k' => $k, 'tx' => 16, 'tz' => -8, 'sampai' => $s['t'] + 6, 'jeda' => $s['t'] + 0.5, 'bawa' => -1, 'lihat' => 0]];
            $K::simpan($room->id, $s);
        };
        $lama = function (int $g, int $kali = 10) use ($kirim, $a, $b) {
            for ($i = 0; $i < $kali; $i++) {
                $k = $kirim($a, ['x' => 16, 'z' => -8, 'g' => $g]);
                $kirim($b, ['x' => 16, 'z' => 0]);
                $this->travel(300)->milliseconds();
            }

            return $k['o'][$a->id];
        };
        foreach (['lentera', 'manekin'] as $j) {
            $siap($j, 3.5);
            $this->assertLessThan(100, $lama(0)[7], "$j harusnya nyerang yang berdiri");
            $siap($j, 3.5);
            $q = $lama(3);
            $this->assertSame([100, 1], [$q[7], $q[14]], "$j harusnya nggak lihat yang di kolong");
        }
        // Dikejar tepat di belakang: hantunya lihat kita masuk, jadi percuma
        $siap('lentera', 2, 'kejar', $a->id);
        $this->assertSame(2, $kirim($a, ['x' => 16, 'z' => -8, 'g' => 3])['o'][$a->id][14]);
        $this->assertLessThan(100, $lama(3)[7]);
        // Mengecil di luar kolong, atau berdiri di dalamnya, bukan ngumpet
        $siap('kuping', 3.9); // masih di ruangan yang sama: kotak sebelahnya belum tentu ada
        $this->assertSame(0, $kirim($a, ['x' => 13, 'z' => -8, 'g' => 3])['o'][$a->id][14]);
        $this->assertSame(0, $kirim($a, ['x' => 16, 'z' => -8, 'g' => 0])['o'][$a->id][14]);
    }

    public function test_kurir_gendong_teman_mini(): void
    {
        $K = \App\Support\Game\Kurir::class;
        [$room, $o] = $this->room('kurir', 3);
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        [$a, $b, $c] = $o;
        $kirim = fn ($p, array $isi = []) => $this->postJson('/game/kurir/gerak', ['t' => $K::token($room->fresh(), $p->id), ...$isi])->assertOk()->json('k');
        $di = fn ($x, $g = 0, $isi = []) => ['x' => $x, 'z' => -8, 'g' => $g, ...$isi];
        $gendong = fn ($p, $k) => $k['o'][$p->id][16];
        $s = $K::keadaan($room->id);
        $s['h'] = [];
        $K::simpan($room->id, $s);

        // Yang masih besar nggak bisa digendong, yang mini bisa
        $kirim($b, $di(16));
        $kirim($c, $di(15));
        $this->assertSame(0, $gendong($a, $kirim($a, $di(17, 0, ['gn' => $b->id]))));
        $kirim($b, $di(16, 3));
        $k = $kirim($a, $di(17, 0, ['gn' => $b->id, 'tj' => [16, 1.2, -8]]));
        $this->assertSame($b->id, $gendong($a, $k));
        $this->assertEquals([16, 1.2, -8], $k['o'][$a->id][11]);
        // Rebutan, diri sendiri, kejauhan, orang ngawur, dan sesama mini: nggak bisa
        $this->assertSame(0, $gendong($c, $kirim($c, $di(15, 0, ['gn' => $b->id]))));
        $this->assertSame(0, $gendong($c, $kirim($c, $di(15, 3, ['gn' => $c->id]))));
        $this->assertSame(0, $gendong($c, $kirim($c, $di(15, 0, ['gn' => 999999]))));
        $this->assertSame($b->id, $gendong($a, $kirim($b, $di(16, 3, ['y' => 0.8]))));
        $this->assertEquals(0.8, $K::untukHp($K::keadaan($room->id))['o']->{$b->id}[15]);
        // Dibawa di atas meja bukan ngumpet
        $s = $K::keadaan($room->id);
        $s['kolong'] = [[15, -8.5, 17, -7.5]];
        $K::simpan($room->id, $s);
        $this->assertSame(0, $kirim($b, $di(16, 3, ['y' => 0.8]))['o'][$b->id][14]);
        // Membesar = turun
        $this->assertSame(0, $gendong($a, $kirim($b, $di(16))));
        // Lempar: semua dikabari sekali, gendongannya lepas; kecepatannya dibatasi
        $kirim($b, $di(16, 3));
        $kirim($a, $di(17, 0, ['gn' => $b->id]));
        $k = $kirim($a, $di(17, 0, ['gn' => 0, 'lt' => [$b->id, 99, 3, -2]]));
        $this->assertSame(0, $gendong($a, $k));
        $e = end($k['kejadian']);
        $this->assertEquals(['lempar', $b->id, [9, 3, -2]], [$e['j'], $e['k'], $e['v']]);
        $n = count($k['kejadian']);
        $this->assertCount($n, $kirim($a, $di(17, 0, ['lt' => [$b->id, 1, 1, 1]]))['kejadian']); // udah nggak digendong
        $this->assertSame(0, $gendong($a, $kirim($a, $di(40, 0, ['gn' => $b->id])))); // kejauhan
        // Pegang barang & gendong nggak bisa barengan
        $this->assertSame(0, $gendong($a, $kirim($a, $di(17, 0, ['gn' => $b->id, 'pg' => 0]))));
    }

    public function test_kurir_alur_lengkap(): void
    {
        $K = \App\Support\Game\Kurir::class;
        [$room, $o] = $this->room('kurir', 3);
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        [$a, $b, $c] = $o;
        $this->assertSame('malam', $room->fase);
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Cara main')->assertSee('kurirAngker(', false);
        $url = '/game/kurir/gerak';
        $this->postJson($url, ['t' => 'ngawur'])->assertForbidden();
        $kirim = fn ($p, array $isi = []) => $this->postJson($url, ['t' => $K::token($room->fresh(), $p->id), ...$isi])->assertOk()->json('k');
        $atur = function (callable $f) use ($K, $room) {
            $s = $K::keadaan($room->id);
            $f($s);
            $K::simpan($room->id, $s);
        };
        $atur(function (&$s) { // buang hantunya dulu, dan pastikan barang 0 ringan & utuh
            $s['h'] = [];
            $s['barang'][0] = [...$s['barang'][0], 'j' => 'vas', 'n' => 30, 'n0' => 30];
        });

        // Pegang: jadi pemilik, posisinya ikut laporan HP; orang lain nggak bisa mindahin
        $k = $kirim($a, ['x' => 16, 'z' => -8, 'pg' => 0, 'tj' => [16, 1, -9], 'b' => [[0, 16, 1, -9, 0, -1, false]]]);
        $this->assertSame($a->id, $k['b'][0][5]);
        $this->assertEquals([16, 1, -9], array_slice($k['b'][0], 0, 3));
        $k = $kirim($b, ['x' => 16, 'z' => -8, 'pg' => 0, 'b' => [[0, 40, 1, -9, 0, -1, false]]]);
        $this->assertEquals(16, $k['b'][0][0]);
        // Pemilik lepas, yang masih megang gantian jadi pemilik
        $kirim($a, ['x' => 16, 'z' => -8, 'pg' => -1]);
        $this->assertSame($b->id, $kirim($b, ['pg' => 0])['b'][0][5]);
        // Kebentur: nilai turun; hancur kalau tinggal sedikit
        $k = $kirim($b, ['pg' => 0, 'rusak' => [[0, 0.2, 3]]]);
        $this->assertSame(24, $k['b'][0][4]);
        $this->assertSame('retak', end($k['kejadian'])['j']);
        $this->assertSame(0, $kirim($b, ['pg' => 0, 'rusak' => [[0, 0.7, 9]]])['b'][0]);

        // Gerobak: barang di atasnya ikut jalan, dan dihitung di lingkaran setor
        $z = $K::keadaan($room->id)['setor'][0];
        $atur(function (&$s) use ($z) {
            $s['barang'][1] = [...$s['barang'][1], 'j' => 'permata', 'n' => $z['butuh'], 'n0' => $z['butuh']];
        });
        $kirim($a, ['pg' => 1]);
        $kirim($a, ['pg' => -1, 'b' => [[1, 0.2, 0.4, 0, 0, 0, true]]]);
        $k = $kirim($c, ['x' => $z['x'], 'z' => $z['z'], 'dr' => 0, 'gr' => [$z['x'], $z['z'], 1.5]]);
        $this->assertSame($c->id, $k['g'][0][3]);
        $kirim($b, ['dr' => 0, 'gr' => [0, 0, 0]]); // udah dipegang orang
        $this->travel(1)->seconds();
        $k = $kirim($c, ['dr' => 0]);
        $this->assertEquals($z['x'], $k['g'][0][0]);
        $this->assertSame($z['butuh'], $k['s'][0][0]);
        $kirim($a, ['x' => 16, 'z' => 0, 'aksi' => 'setor']); // kejauhan
        $this->assertSame(0, $K::keadaan($room->id)['uang']);
        $k = $kirim($c, ['aksi' => 'setor']);
        $this->assertSame([$z['butuh'], 1, 0], [$k['uang'], $k['pulang'], $k['b'][1]]);

        // Hantu: Si Kuping dengar lari, mukul; tumbang jadi helm, helm dibawa ke mobil = bangkit
        $hantu = fn ($j, $x, $z) => ['j' => $j, 'x' => $x, 'z' => $z, 'a' => 0, 'm' => 'ronda', 'k' => 0, 'tx' => null, 'tz' => null, 'sampai' => 0, 'jeda' => 0, 'bawa' => -1, 'lihat' => 0];
        $atur(function (&$s) use ($hantu, $c) {
            $s['mulai'] -= 60;
            $s['h'] = [$hantu('kuping', 17, -9.5)];
            $s['o'][$c->id]['hp'] = 20;
        });
        $kirim($a, ['x' => 16, 'z' => 0]);
        $kirim($b, ['x' => 13.4, 'z' => -10.8]); // satu orang masih di dalam, jadi belum pulang
        for ($i = 0; $i < 8 && ! $K::keadaan($room->id)['o'][$c->id]['mati']; $i++) {
            $kirim($c, ['x' => 16, 'z' => -8, 'g' => 2]);
            $this->travel(400)->milliseconds();
        }
        $s = $K::keadaan($room->id);
        $this->assertSame(1, $s['o'][$c->id]['mati']);
        $helm = array_key_last($s['barang']);
        $this->assertSame('helm', $s['barang'][$helm]['j']);
        $this->assertNull($s['tamat']); // yang lain masih di mobil tapi temannya belum... pulang butuh semua yang hidup
        $atur(fn (&$s) => $s['h'] = []);
        // Garam bikin hantu pingsan
        $atur(fn (&$s) => $s['h'] = [$hantu('lentera', 16, -8)]);
        $k = $kirim($a, ['x' => 16, 'z' => -7, 'aksi' => 'garam']);
        $this->assertSame('pingsan', $k['h'][0][3]);
        $this->assertSame(0, $k['o'][$a->id][13]);
        // Manekin: dilihat beku, nggak dilihat mendekat
        $atur(fn (&$s) => $s['h'] = [$hantu('manekin', 16, -10.5)]);
        foreach ([$a, $b] as $p) {
            $kirim($p, ['x' => 16, 'z' => -6, 'a' => 0, 'pg' => $p === $a ? $helm : -1]);
        }
        $this->travel(500)->milliseconds();
        $k = $kirim($a, ['x' => 16, 'z' => -6, 'a' => 0, 'pg' => $helm]);
        $this->assertEquals([16, -10.5, 'beku'], [$k['h'][0][0], $k['h'][0][1], $k['h'][0][3]]);
        foreach ([$a, $b] as $p) {
            $kirim($p, ['x' => 16, 'z' => -6, 'a' => 3.1, 'pg' => $p === $a ? $helm : -1]);
        }
        $this->travel(500)->milliseconds();
        $this->assertGreaterThan(-9.5, $kirim($a, ['x' => 16, 'z' => -6, 'a' => 3.1, 'pg' => $helm])['h'][0][1]);
        $atur(fn (&$s) => $s['h'] = []);
        // Helm dibawa ke mobil
        $kirim($a, ['x' => 16, 'z' => 0, 'pg' => $helm, 'b' => [[$helm, 16, 0.5, 0.5, 0, -1, false]]]);
        $kirim($b, ['x' => 15, 'z' => -8]);
        $this->travel(300)->milliseconds();
        $k = $kirim($a, ['x' => 16, 'z' => 0, 'pg' => $helm]);
        $this->assertSame(0, $k['o'][$c->id][9]);
        $this->assertGreaterThan(0, $k['o'][$c->id][7]);
        $this->assertNull($k['tamat']);
        // Semua di mobil → malam beres → toko
        $kirim($b, ['x' => 15, 'z' => 0]);
        $kirim($c, ['x' => 17, 'z' => 0]);
        $this->travel(300)->milliseconds();
        $this->assertSame('beres', $kirim($a, ['x' => 16, 'z' => 0])['tamat']);
        $room->fresh()->periksa();
        $this->assertSame('malam', $room->fresh()->fase); // kasih waktu lihat layar pulang dulu
        $this->travel(4)->seconds();
        $room->fresh()->periksa();
        $room = $room->fresh();
        $this->assertSame('toko', $room->fase);
        $this->assertSame($z['butuh'], $room->isi('uang'));
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Sarung Tangan Kuat');

        // Toko: duitnya barengan, harga naik, nggak bisa ngutang
        $room->forceFill(['data' => array_merge($room->data, ['uang' => 100])])->save();
        $room->aksi($a, 'beli', null, ['kunci' => 'nyawa']);
        $this->assertSame([60, 60], [$room->fresh()->isi('uang'), $K::harga($room->fresh(), $a->id, 'nyawa')]);
        $room->fresh()->aksi($a, 'beli', null, ['kunci' => 'nyawa']);
        $room->fresh()->aksi($a, 'beli', null, ['kunci' => 'garam']);
        $this->assertSame(0, $room->fresh()->isi('uang'));
        foreach ($o as $p) {
            $room->fresh()->aksi($p, 'siap');
        }
        $room = $room->fresh();
        $this->assertSame(['malam', 2], [$room->fase, $room->isi('malam')]);
        $s = $K::keadaan($room->id);
        $this->assertSame([150, 100], [$s['o'][$a->id]['maks'], $s['o'][$b->id]['maks']]);

        // Semua tumbang → kalah
        $atur(function (&$s) {
            foreach ($s['o'] as &$q) {
                $q['mati'] = 1;
            }
        });
        $this->travel(300)->milliseconds();
        $this->assertSame('tumbang', $kirim($a)['tamat']);
        $this->travel(4)->seconds();
        $room->fresh()->periksa();
        $room = $room->fresh();
        $this->assertSame(['selesai', 'kalah'], [$room->status, $room->isi('pemenang')]);
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Malam 2');

        // Malam terakhir beres = menang bareng; sendirian juga bisa main
        [$room, $o] = $this->room('kurir', 1);
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        $room->forceFill(['data' => array_merge($room->data, ['malam' => 3])])->save();
        $s = $K::keadaan($room->id);
        $K::simpan($room->id, [...$s, 'tamat' => 'beres', 'tamat_t' => 0, 'uang' => 5]);
        $room->fresh()->periksa();
        $this->assertSame(['menang', [$o[0]->id]], [$room->fresh()->isi('pemenang'), $room->fresh()->isi('pemenang_ids')]);
    }

    public function test_pindahan_alur_lengkap(): void
    {
        $U = \App\Support\Game\Pindahan::class;
        [$room, $o] = $this->room('pindahan', 4);
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        $tim = $room->isi('tim');
        foreach ($o as $p) {
            $this->lihatSebagai($room, $p)->assertOk()->assertSee('Cara main Pindahan Rumah')->assertSee('Obrolan room')->assertDontSee('Chat tim')->assertSee('Kamu Tim ' . $U::TIM[$tim[$p->id]]);
        }
        [$a, $b] = collect($o)->filter(fn ($p) => $tim[$p->id] === 1)->values()->all();
        $c = collect($o)->first(fn ($p) => $tim[$p->id] === 2);
        $url = '/game/pindahan/gerak';
        $gerak = fn ($p, array $isi = []) => $this->postJson($url, ['t' => $U::token($room, $p->id), ...$isi])->assertOk();
        $this->postJson($url, ['t' => 'ngawur'])->assertForbidden();
        $this->postJson($url, ['t' => ['x']])->assertForbidden();
        // Dua orang mendorong selama $detik
        $dorong = function (array $ua, array $ub, float $detik) use ($gerak, $a, $b) {
            for ($i = 0; $i < round($detik / 0.2); $i++) {
                $gerak($a, ['ux' => $ua[0], 'uz' => $ua[1]]);
                $gerak($b, ['ux' => $ub[0], 'uz' => $ub[1]]);
                $this->travel(200)->milliseconds();
            }

            return $gerak($a, ['ux' => 0, 'uz' => 0])->json('k.1');
        };
        $sofa = $U::BARANG['sofa'];
        $kiri = ['x' => $sofa[6] - 1.4, 'z' => $sofa[7], 'aksi' => 'pegang', 'b' => 'sofa', 'h' => 0];
        $kanan = ['x' => $sofa[6] + 1.4, 'z' => $sofa[7], 'aksi' => 'pegang', 'b' => 'sofa', 'h' => 1];
        $this->assertEmpty($gerak($a, $kiri)->json('k.1.p')); // belum mulai
        $this->travel($U::WAKTU_SIAP + 1)->seconds();
        $room->fresh()->periksa();
        $this->assertSame('angkut', $room->fresh()->fase);

        // Kejauhan & pegangan yang sudah dipakai ditolak
        $this->assertEmpty($gerak($a, [...$kiri, 'x' => 9])->json('k.1.p'));
        $gerak($a, $kiri);
        $this->assertCount(1, $gerak($b, [...$kanan, 'h' => 0, 'x' => $sofa[6]])->json('k.1.p'));
        // Sendirian nggak keangkat
        $gerak($a, ['ux' => 0, 'uz' => 1]);
        $this->travel(400)->milliseconds();
        $this->assertEqualsWithDelta($sofa[7], $gerak($a)->json('k.1.b.sofa.1'), 0.01);
        // Berdua searah: jalan
        $gerak($b, $kanan);
        $k = $dorong([0, 1], [0, 1], 1);
        $this->assertGreaterThan($sofa[7] + 1.5, $k['b']['sofa'][1]);
        $this->assertSame(100, $k['b']['sofa'][3]);
        // Beda arah di dua ujung: muter, tanpa tegang
        $k = $dorong([0, 1], [0, -1], 0.6);
        $this->assertGreaterThan(0.4, abs($k['b']['sofa'][2]));
        $this->assertEqualsWithDelta(0, $k['b']['sofa'][4], 0.01);
        // Saling tarik: tegang, jatuh, lepas, lecet
        $sudut = $k['b']['sofa'][2];
        $u = [cos($sudut), -sin($sudut)];
        $k = $dorong([-$u[0], -$u[1]], $u, 2.2);
        $this->assertSame(100 - $U::JATUH, $k['b']['sofa'][3]);
        $this->assertEmpty($k['p']);
        $this->assertSame('jatuh', last($k['kejadian'])['j']);

        // Antar sampai truk: taruh di depan zona, lalu dorong masuk
        $gudang = $U::gudang();
        $s = $U::keadaan($room->id, 1);
        $s['barang']['sofa'] = [...$s['barang']['sofa'], 'x' => 4.4, 'z' => 14.0, 'a' => 0];
        $gudang->put("pindahan:isi:{$room->id}:1", $s, 3600);
        $gerak($a, [...$kiri, 'x' => 3, 'z' => 14]);
        $gerak($b, [...$kanan, 'x' => 5.8, 'z' => 14]);
        $k = $dorong([1, 0], [1, 0], 1.4);
        $this->assertSame(1, $k['b']['sofa'][5]);
        $this->assertSame((int) round(50 * 0.85), $k['skor']);
        $this->assertEmpty($k['p']);

        // Dilepas di tangga: meluncur sampai bawah & lecet
        $s = $U::keadaan($room->id, 1);
        $s['barang']['lemari'] = [...$s['barang']['lemari'], 'x' => 9.6, 'z' => 5.8, 'a' => 0];
        $gudang->put("pindahan:isi:{$room->id}:1", $s, 3600);
        $k = $dorong([0, 0], [0, 0], 2);
        $this->assertGreaterThan(7.9, $k['b']['lemari'][1]);
        $this->assertSame('luncur', last($k['kejadian'])['j']);

        // Tim lain nggak ikut berubah; semua barang terkirim → waktu tim lain dipotong
        $this->assertSame(0, $gerak($c)->json('k.2.skor'));
        $s = $U::keadaan($room->id, 1);
        $s['tamat'] = $s['t'];
        $gudang->put("pindahan:isi:{$room->id}:1", $s, 3600);
        $room->fresh()->periksa();
        $this->assertSame('angkut', $room->fresh()->fase);
        $this->travel($U::SISA_AKHIR + 1)->seconds();
        $room->fresh()->periksa();
        $room = $room->fresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame('1', $room->isi('pemenang'));
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $room->isi('pemenang_ids'));
        $this->lihatSebagai($room, $c)->assertOk()->assertSee('Tim Merah menang!')->assertSee('Beres duluan')->assertSee('Paling jauh menggotong');

        // Main lagi: token lama nggak berlaku, posisi mulai dari halaman lagi
        $lama = $U::token($room, $a->id);
        $room->update(['status' => 'lobi']);
        $this->assertNull($room->fresh()->mulai());
        $this->postJson($url, ['t' => $lama, 'x' => 9, 'z' => 6])->assertForbidden();
        $this->assertEqualsWithDelta(14.2, $U::posisi($room->id, [$a->id])[$a->id]['z'], 0.01);
    }

    public function test_petak_umpet_host_pilih_peta(): void
    {
        [$room, $o] = $this->room('umpet', 3);
        $sebagai = function ($p) use ($room) {
            session(["game.pemain.{$room->id}" => $p->id]);

            return Livewire::test(Main::class, ['room' => $room->fresh()]);
        };
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('Pilih peta')->assertSee('Galeri Kita');
        $sebagai($o[0])->call('pilihPeta', 'ngawur')->assertOk()->call('pilihPeta', 'server')->assertOk();
        $this->assertSame('server', $room->fresh()->isi('umpet')['pilih']);
        $this->lihatSebagai($room, $o[1])->assertOk()->assertDontSee('Pilih peta')->assertSee('Ruang Server');
        $sebagai($o[1])->call('pilihPeta', 'lobi')->assertForbidden();

        // Pilihannya kebawa ke main lagi, sampai host ganti; nggak bisa diganti di tengah main
        $selesaikan = function () use ($room) {
            foreach ([1, 2, 3] as $_) {
                $room->fresh()->lanjut();
            }
            $this->assertSame('selesai', $room->fresh()->status);
        };
        foreach ([1, 2] as $_) {
            $room->fresh()->mulai();
            $this->assertSame('server', $room->fresh()->isi('peta'));
            $sebagai($o[0])->call('pilihPeta', 'lobi');
            $this->assertSame('server', $room->fresh()->isi('umpet')['pilih']);
            $selesaikan();
        }
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('Pilih peta')->assertSee('Main Lagi');
        $sebagai($o[0])->call('pilihPeta', 'lobi')->call('mulai')->call('mulai')->assertOk(); // yang kedua: nggak nunggu yang lain baca
        $this->assertSame('lobi', $room->fresh()->isi('peta'));
        $selesaikan();

        // Acak: nggak pernah peta yang sama dua kali berturut-turut
        $sebagai($o[0])->call('pilihPeta', '');
        $lalu = 'lobi';
        foreach (range(1, 12) as $_) {
            $room->fresh()->mulai();
            $this->assertNotSame($lalu, $lalu = $room->fresh()->isi('peta'));
            $selesaikan();
        }
    }

    public function test_semua_game_baca_aturan_dulu_sebelum_mulai(): void
    {
        foreach (GameRoom::JENIS as $jenis => [$nama, , $min]) {
            [$room, $o] = $this->room($jenis, max(3, $min));
            session(["game.pemain.{$room->id}" => $o[0]->id]);
            Livewire::test(Main::class, ['room' => $room])->call('mulai')->assertOk()->assertSee("Cara main $nama")->assertSee('Sudah baca, siap!')->assertSee('Mulai tanpa nunggu');
            $this->assertSame('baca', $room->fresh()->status, $jenis);
            $this->lihatSebagai($room->fresh(), $o[1])->assertOk()->assertSee("Cara main $nama")->assertDontSee('Mulai tanpa nunggu');
            // satu orang belum siap = belum jalan, selama apa pun
            foreach (array_slice($o, 0, -1) as $p) {
                $room->fresh()->siap($p);
            }
            $room->fresh()->periksa();
            $this->assertSame('baca', $room->fresh()->status, $jenis);
            $room->fresh()->siap(end($o));
            $this->assertSame('main', $room->fresh()->status, $jenis);
            $this->assertNull($room->fresh()->isi('baca_siap'), $jenis);
            $this->lihatSebagai($room->fresh(), $o[0])->assertOk()->assertDontSee('Sudah baca, siap!');
        }
    }

    public function test_layar_aturan_yang_putus_nggak_ditunggu_dan_bisa_batal(): void
    {
        [$room, $o] = $this->room('pulau', 3);
        $room->bersiap();
        $room->fresh()->siap($o[0]);
        $room->fresh()->siap($o[1]);
        $this->assertSame('baca', $room->fresh()->status);
        $o[2]->update(['terlihat_at' => now()->subHour()]);
        $room->fresh()->periksa();
        $this->assertSame('main', $room->fresh()->status);

        [$room, $o] = $this->room('stop', 2);
        $room->bersiap();
        session(["game.pemain.{$room->id}" => $o[1]->id]);
        Livewire::test(Main::class, ['room' => $room])->call('mulai')->assertForbidden();
        session(["game.pemain.{$room->id}" => $o[0]->id]);
        Livewire::test(Main::class, ['room' => $room])->call('keLobi')->assertOk();
        $this->assertSame('lobi', $room->fresh()->status);
    }

    public function test_stop_di_10_alur_lengkap(): void
    {
        $P = \App\Support\Game\Stop::class;
        $this->travelTo(now()->startOfSecond());
        [$room, $o] = $this->room('stop', 4);
        $id = array_map(fn ($p) => $p->id, $o);
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('Berapa ronde?');
        Livewire::test(Main::class, ['room' => $room])->call('pilihRonde', 5);
        $this->assertNull($room->fresh()->mulai());
        $r = $room->fresh();
        $this->assertSame([5, 10, 'polos'], [count($r->isi('soal')), $r->isi('soal')[0]['target'], $r->isi('soal')[0]['gangguan']]);
        $this->assertCount(5, array_unique(array_column($r->isi('soal'), 'gangguan')));
        $this->lihatSebagai($r, $o[0])->assertOk()->assertSee('Cara main Stop di 10')->assertSee('Obrolan room');
        // sebelum jamnya jalan nggak bisa; cuma sekali pencet; angka ngawur diganti jam server
        $r->aksi($o[0], 'stop', 10000);
        $this->assertSame([], $room->fresh()->isi('pilihan'));
        $this->travel($P::JEDA_AWAL + 10)->seconds();
        $room->fresh()->aksi($o[0], 'stop', 9960);
        $room->fresh()->aksi($o[0], 'stop', 10000);
        $room->fresh()->aksi($o[1], 'stop', 10400);
        $room->fresh()->aksi($o[2], 'stop', 15000);
        $this->assertSame([$id[0] => 9960, $id[1] => 10400, $id[2] => 10000], $room->fresh()->isi('pilihan'));
        $this->lihatSebagai($room->fresh(), $o[3])->assertOk()->assertSee('3/4 sudah pencet')->assertDontSee('9960');
        $this->travel(8)->seconds();
        $room->fresh()->periksa();
        $r = $room->fresh();
        $this->assertSame('buka', $r->fase);
        $this->assertEquals([$id[2] => 4, $id[0] => 3, $id[1] => 1], $r->isi('hasil')['dapat']);
        $this->lihatSebagai($r, $o[0])->assertOk()->assertSee('pas banget!')->assertSee('telat 0,40')->assertSee("Nggak pencet: {$o[3]->nama}");
    }

    public function test_tebak_harga_alur_lengkap(): void
    {
        $P = \App\Support\Game\Harga::class;
        $this->assertGreaterThan(100, min(array_column($P::BARANG, 2)));
        [$room, $o] = $this->room('harga', 4);
        $id = array_map(fn ($p) => $p->id, $o);
        $this->assertNotNull($P::titip($room, $o[0], 'x', 5000, '🍜'));
        $this->assertNotNull($P::titip($room, $o[0], 'Seblak Teh Neng', 50, '🍜'));
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('Titip barang sendiri');
        $this->assertTrue(Livewire::test(Main::class, ['room' => $room])->call('titipHarga', 'Seblak <i>Teh Neng</i>', 17000, 'ngawur')->effects['returns'][0]);
        $this->assertSame('🎁', $P::simpanan($room->fresh())['titipan'][0]['e']);
        $this->lihatSebagai($room, $o[1])->assertOk()->assertSee('1 barang titipan')->assertDontSee('<i>Teh Neng</i>')->assertDontSee('17.000');
        $P::pilihRonde($room, 5);
        $this->assertNull($room->fresh()->mulai());
        $r = $room->fresh();
        $soal = collect($r->isi('soal'))->sortByDesc(fn ($q) => $q['oleh'] !== null)->values();
        $this->assertSame([5, 17000, $id[0]], [$soal->count(), $soal[0]['h'], $soal[0]['oleh']]);
        $r->update(['data' => ['soal' => $soal->all()] + $r->data]);
        // harganya nggak bocor ke halaman, penjualnya nggak bisa nebak
        $this->lihatSebagai($room, $o[1])->assertOk()->assertSee('Cara main Tebak Harga')->assertSee("Titipan {$o[0]->nama}")->assertDontSee('17000')->assertDontSee('17.000');
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('Ini barang titipanmu')->assertDontSee('Berapa harganya?');
        $tebak = function (array $isi) use ($room, $o) {
            foreach ($isi as $i => $h) {
                $room->fresh()->aksi($o[$i], 'tebak', $h);
            }

            return $room->fresh();
        };
        $r = $tebak([0 => 17000, 1 => 0, 2 => 1_000_000_000]);
        $this->assertSame([], $r->isi('pilihan'));
        // semua meleset lebih dari 10%: penjual dapat +1
        $r = $tebak([1 => 5000, 2 => 25000, 3 => 40000]);
        $this->assertSame('buka', $r->fase);
        $this->assertEquals([$id[2] => 2, $id[1] => 1, $id[0] => 1], $r->isi('hasil')['dapat']);
        $this->lihatSebagai($r, $o[1])->assertOk()->assertSee('Rp17.000')->assertSee('kemurahan Rp12.000')->assertSee('Semua ketipu!');
        // barang bawaan: semua nebak, pas persis +1, yang seri sama-sama dapat
        $r->lanjut();
        $h = $soal[1]['h'];
        $r = $tebak([0 => $h, 1 => $h, 2 => $h + 1000, 3 => $h * 3]);
        $this->assertEquals([$id[0] => 3, $id[1] => 3], $r->isi('hasil')['dapat']);
        for ($i = 0; $i < 12 && $room->fresh()->status === 'main'; $i++) {
            $room->fresh()->lanjut();
        }
        $r = $room->fresh();
        $this->assertEqualsCanonicalizing([$id[0], $id[1]], $r->isi('pemenang_ids')); // 1+3 = 1+3
        $this->lihatSebagai($r, $o[0])->assertOk()->assertSee('Struk belanja hari ini')->assertSee('menang!');
    }

    public function test_siapa_paling_alur_lengkap(): void
    {
        $P = \App\Support\Game\Paling::class;
        $this->assertSame(count($P::SOAL), count(array_unique($P::SOAL)));
        [$room, $o] = $this->room('paling', 5);
        // titipan: awalan & tanda tanya dirapikan, dobel dan yang ke-6 ditolak, cuma pemiliknya yang bisa hapus
        $this->assertNull($P::titip($room, $o[1], '  Siapa yang paling   sering minjem <b>charger</b>? '));
        $this->assertNotNull($P::titip($room, $o[2], 'SERING minjem <b>charger</b>'));
        $this->assertNotNull($P::titip($room, $o[2], 'siapa yang paling ?'));
        foreach (range(1, 5) as $i) {
            $this->assertNull($P::titip($room, $o[2], "lucu nomor $i"));
        }
        $this->assertNotNull($P::titip($room, $o[2], 'lucu nomor 6'));
        $P::hapusTitipan($room, $o[1], 2);
        $this->assertCount(6, $P::simpanan($room)['titipan']);
        $P::hapusTitipan($room, $o[2], 2);
        $this->assertCount(5, $P::simpanan($room)['titipan']);
        // orang lain cuma lihat jumlahnya
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('5 pertanyaan titipan')->assertDontSee('<b>charger</b>');
        $this->lihatSebagai($room, $o[1])->assertOk()->assertSee('sering minjem <b>charger</b>');
        Livewire::test(Main::class, ['room' => $room])->call('pilihRonde', 6)->assertForbidden();
        $this->assertTrue(Livewire::test(Main::class, ['room' => $room])->call('titipPaling', 'rajin nitip')->effects['returns'][0]);
        $P::pilihRonde($room, 7);
        $this->assertSame(10, $P::simpanan($room)['ronde']);
        $P::pilihRonde($room, 6);

        $this->assertNull($room->fresh()->mulai());
        $room = $room->fresh();
        $this->assertCount(6, $room->isi('soal'));
        $this->assertCount(6, array_filter($room->isi('soal'), fn ($q) => $q['titipan']));
        $this->assertSame([], $P::simpanan($room)['titipan']);
        $this->assertNotNull($P::titip($room, $o[1], 'x') ?? 'jalan'); // lagi main: nggak kesimpan
        $this->assertSame([], $P::simpanan($room)['titipan']);
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('Cara main Siapa Paling')->assertSee($room->isi('soal')[0]['t'])->assertSee('Obrolan room');

        $id = array_map(fn ($p) => $p->id, $o);
        $pilih = function (array $ke) use ($room, $o, $id) {
            foreach ($ke as $i => $t) {
                $room->fresh()->aksi($o[$i], 'pilih', $t === null ? null : ($id[$t] ?? $t));
            }

            return $room->fresh();
        };
        // orang yang nggak ada diabaikan, ganti pilihan boleh, terbanyak +1
        $this->assertSame([], $pilih([999999])->isi('pilihan'));
        $r = $pilih([0 => 1]);
        $this->assertSame('pilih', $r->fase);
        $this->lihatSebagai($r, $o[2])->assertOk()->assertSee('1/5');
        $r = $pilih([0 => 3, 1 => 3, 2 => 3, 3 => 1, 4 => 1]);
        $this->assertSame(['buka', 'terbanyak', [$id[3]]], [$r->fase, $r->isi('hasil')['sebab'], $r->isi('hasil')['terpilih']]);
        $this->assertEquals([$id[0] => 1, $id[1] => 1, $id[2] => 1], $r->isi('hasil')['dapat']);
        $this->lihatSebagai($r, $o[0])->assertOk()->assertSee("Yang paling itu… {$o[3]->nama}!");
        // kompak +2
        $r->lanjut();
        $r = $pilih([4, 4, 4, 4, 4]);
        $this->assertSame('kompak', $r->isi('hasil')['sebab']);
        $this->assertSame(3, $r->isi('poin')[$id[0]]);
        // seri: dua-duanya kepilih
        $r->lanjut();
        $r = $pilih([0, 0, 1, 1, 2]);
        $this->assertEqualsCanonicalizing([$id[0], $id[1]], $r->isi('hasil')['terpilih']);
        $this->assertArrayNotHasKey($id[4], $r->isi('hasil')['dapat']);
        // semua beda: nggak ada yang dapat
        $r->lanjut();
        $this->assertSame('pecah', $pilih([0, 1, 2, 3, 4])->isi('hasil')['sebab']);
        // waktu habis dengan yang belum milih, dan nggak ada yang milih sama sekali
        $r->fresh()->lanjut();
        $pilih([0 => 2, 1 => 2]);
        $this->travel(26)->seconds();
        $room->fresh()->periksa();
        $r = $room->fresh();
        $this->assertSame(['terbanyak', [$id[2], $id[3], $id[4]]], [$r->isi('hasil')['sebab'], $r->isi('hasil')['diam']]);
        $this->travel(14)->seconds();
        $r->periksa();
        $this->assertSame(6, $room->fresh()->ronde);
        $room->fresh()->lanjut();
        $this->assertSame('kosong', $room->fresh()->isi('hasil')['sebab']);
        $this->lihatSebagai($room->fresh(), $o[0])->assertOk()->assertSee('Lihat gelar kalian');
        $room->fresh()->lanjut();
        $r = $room->fresh();
        $this->assertSame('selesai', $r->status);
        $this->assertEqualsCanonicalizing([$id[0], $id[1]], $r->isi('pemenang_ids'));
        $this->lihatSebagai($r, $o[0])->assertOk()->assertSee('menang!')->assertSee('Gelar kalian hari ini')->assertSee('Paling ' . $r->isi('riwayat')[1]['t']);

        // main lagi: semua dari daftar bawaan dan nggak ngulang
        $this->assertNull($r->mulai());
        $satu = array_column($room->fresh()->isi('soal'), 't');
        $room->fresh()->update(['status' => 'selesai']);
        $room->fresh()->mulai();
        $this->assertSame([], array_intersect($satu, array_column($room->fresh()->isi('soal'), 't')));
    }

    public function test_mayoritas_kalah_alur_lengkap(): void
    {
        [$room, $o] = $this->room('minoritas', 5);
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        $soal = $room->isi('soal');
        $this->assertSame('pilih', $room->fase);
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee($soal['tanya'])->assertSee($soal['a'])->assertSee('Cara main Mayoritas Kalah');

        // Pilihan nggak sah diabaikan; ganti pilihan boleh
        $room->aksi($o[0], 'pilih', 5);
        $this->assertSame([], $room->fresh()->isi('pilihan'));
        $room->fresh()->aksi($o[0], 'pilih', 1);
        $room->fresh()->aksi($o[0], 'pilih', 0);
        $this->assertSame(0, $room->fresh()->isi('pilihan')[$o[0]->id]);

        // 3 pilih A, 2 pilih B → yang pilih B (minoritas) +1
        foreach ([1 => 0, 2 => 0, 3 => 1, 4 => 1] as $i => $p) {
            $room->fresh()->aksi($o[$i], 'pilih', $p);
        }
        $room = $room->fresh();
        $this->assertSame('buka', $room->fase);
        $h = $room->isi('hasil');
        $this->assertSame(1, $h['minor']);
        $this->assertSame([$o[3]->id => 1, $o[4]->id => 1], $h['dapat']);
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('MINORITAS');

        // Ronde 2: sendirian (4 lawan 1) → +2
        $room->lanjut();
        $room = $room->fresh();
        $this->assertSame(2, $room->ronde);
        $this->assertNotSame($soal['i'], $room->isi('soal')['i']);
        foreach ([0, 0, 0, 0, 1] as $i => $p) {
            $room->fresh()->aksi($o[$i], 'pilih', $p);
        }
        $h = $room->fresh()->isi('hasil');
        $this->assertSame('sendirian', $h['sebab']);
        $this->assertSame(3, $room->fresh()->isi('poin')[$o[4]->id]);

        // Ronde 3: semua kompak → nggak ada yang dapat; ronde 4: waktu habis, yang nggak milih nggak dapat
        $room->fresh()->lanjut();
        foreach ([0, 1, 2, 3, 4] as $i) {
            $room->fresh()->aksi($o[$i], 'pilih', 1);
        }
        $this->assertSame('kompak', $room->fresh()->isi('hasil')['sebab']);

        // Sisa ronde dilewati sampai selesai
        for ($r = 0; $r < 20 && $room->fresh()->status === 'main'; $r++) {
            $room->fresh()->lanjut();
        }
        $room = $room->fresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame([$o[4]->id], $room->isi('pemenang_ids'));
        $this->assertCount(8, $room->isi('riwayat'));
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('menang!')->assertSee('RIWAYAT RONDE');

        // Main lagi: soal yang udah keluar nggak dipakai lagi
        $bekas = $room->isi('soal_dipakai');
        $this->assertCount(8, array_unique($bekas));
        $room->update(['status' => 'selesai']);
        $room->fresh()->mulai();
        $this->assertNotContains($room->fresh()->isi('soal')['i'], $bekas);
    }

    public function test_sandi_kata_alur_lengkap(): void
    {
        [$room, $o] = $this->room('sandi', 4);
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        $o = collect($o)->map->fresh();
        $kartu = $room->isi('kartu');
        $this->assertCount(25, $kartu);
        $t = $room->isi('giliran');
        $this->assertSame(9, collect($kartu)->where('warna', $t)->count());
        $this->assertSame(1, collect($kartu)->where('warna', 'bom')->count());
        $kunci = $o->first(fn ($p) => $p->tim === $t && $p->peran === 'kunci');
        $agen = $o->first(fn ($p) => $p->tim === $t && $p->peran === 'agen');
        $lawan = $o->first(fn ($p) => $p->tim !== $t && $p->peran === 'agen');

        // Juru kunci lihat warna (bom kelihatan), agen nggak
        $this->lihatSebagai($room, $kunci)->assertOk()->assertSee('Giliranmu kasih petunjuk')->assertSee('💣 ');
        $this->lihatSebagai($room, $agen)->assertOk()->assertDontSee('💣 ' . collect($kartu)->firstWhere('warna', 'bom')['kata']);

        // Petunjuk: agen nggak bisa, kata dua kata / kata di papan ditolak
        $room->aksi($agen, 'petunjuk', null, ['kata' => 'Laut', 'jumlah' => 2]);
        $room->fresh()->aksi($kunci, 'petunjuk', null, ['kata' => 'dua kata', 'jumlah' => 2]);
        $room->fresh()->aksi($kunci, 'petunjuk', null, ['kata' => $kartu[0]['kata'], 'jumlah' => 2]);
        $this->assertSame('petunjuk', $room->fresh()->fase);
        $room->fresh()->aksi($kunci, 'petunjuk', null, ['kata' => 'Zzzqx', 'jumlah' => 1]);
        $room = $room->fresh();
        $this->assertSame('tebak', $room->fase);
        $this->assertSame(2, $room->isi('sisa'));

        // Lawan nggak bisa buka; buka kartu sendiri → lanjut; kartu netral → giliran pindah
        $sendiri = collect($kartu)->filter(fn ($k) => $k['warna'] === $t)->keys()->all();
        $netral = collect($kartu)->filter(fn ($k) => $k['warna'] === 0)->keys()->first();
        $room->aksi($lawan, 'buka', $sendiri[0]);
        $this->assertFalse($room->fresh()->isi('kartu')[$sendiri[0]]['buka']);
        $room->fresh()->aksi($agen, 'buka', $sendiri[0]);
        $room = $room->fresh();
        $this->assertTrue($room->isi('kartu')[$sendiri[0]]['buka']);
        $this->assertSame('tebak', $room->fase);
        $room->aksi($agen, 'buka', $netral);
        $room = $room->fresh();
        $this->assertSame('petunjuk', $room->fase);
        $this->assertSame(3 - $t, $room->isi('giliran'));

        // Chat tim: agen bisa nulis, lawan nggak bisa baca/nulis, Juru Kunci cuma baca, chat Semua nggak kecampur
        $O = \App\Livewire\Game\Obrolan::class;
        $sebagai = function ($p, ?int $tim) use ($room, $O) {
            session(["game.pemain.{$room->id}" => $p->id]);

            return Livewire::test($O, ['roomId' => $room->id, 'panel' => true, 'tim' => $tim]);
        };
        $this->assertSame('Pantai kali?', $sebagai($agen, $t)->call('kirim', 'Pantai kali?')->effects['returns'][0]['isi']);
        $this->assertSame([], $sebagai($lawan, $t)->call('ambil', 0)->effects['returns'][0]);
        $this->assertNull($sebagai($lawan, $t)->call('kirim', 'ngintip')->effects['returns'][0]);
        $kunciChat = $sebagai($kunci, $t)->assertSee('Juru Kunci cuma boleh baca');
        $this->assertCount(1, $kunciChat->call('ambil', 0)->effects['returns'][0]);
        $this->assertNull($kunciChat->call('kirim', 'Ombak!')->effects['returns'][0]);
        $this->assertSame([], $sebagai($lawan, null)->call('ambil', 0)->effects['returns'][0]);
        $this->lihatSebagai($room->fresh(), $agen)->assertOk()->assertSee('🔒 Tim')->assertSee('💬 Semua');

        // Tim lawan nekat buka bom → tim pertama menang
        $kunciLawan = $o->first(fn ($p) => $p->tim !== $t && $p->peran === 'kunci');
        $room->aksi($kunciLawan, 'petunjuk', null, ['kata' => 'Qwrt', 'jumlah' => 0]);
        $bom = collect($kartu)->search(fn ($k) => $k['warna'] === 'bom');
        $room->fresh()->aksi($lawan, 'buka', $bom);
        $room = $room->fresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame($t, $room->isi('tim_menang'));
        $this->assertEqualsCanonicalizing($o->where('tim', $t)->pluck('id')->all(), $room->isi('pemenang_ids'));
        $this->lihatSebagai($room, $lawan)->assertOk()->assertSee('kena kartu bom');
    }

    public function test_telepon_rusak_alur_lengkap(): void
    {
        $T = \App\Support\Game\Telepon::class;
        [$room, $o] = $this->room('telepon', 3);
        $this->assertNull($room->mulai());
        $room = $room->fresh();
        $this->assertSame('isi', $room->fase);
        $png = 'data:image/png;base64,' . base64_encode("\x89PNG" . str_repeat('x', 100));

        // Langkah 0: semua nulis (teks kosong ditolak), langkah 1: gambar (bukan gambar ditolak), langkah 2: tebak
        $room->aksi($o[0], 'kirim', null, ['teks' => '   ']);
        $this->assertSame([], array_filter(array_map(fn ($b) => $b[0] ?? null, $room->fresh()->isi('buku'))));
        foreach ($o as $i => $p) {
            $this->lihatSebagai($room->fresh(), $p)->assertOk()->assertSee('Tulis kalimat ngawur');
            $room->fresh()->aksi($p, 'kirim', null, ['teks' => "kalimat $i"]);
        }
        $room = $room->fresh();
        $this->assertSame(1, $room->isi('langkah'));
        $b = $T::bukuPemain($room, $o[0]->id);
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('Gambar ini!')->assertSee($room->isi('buku')[$b][0]['isi']);
        $room->aksi($o[0], 'kirim', null, ['gambar' => 'data:image/png;base64,' . base64_encode('bukan gambar beneran sama sekali, cuma teks panjang')]);
        $this->assertArrayNotHasKey(1, $room->fresh()->isi('buku')[$b]);
        $room->aksi($o[0], 'kirim', null, ['gambar' => $png]);
        $nama = $room->fresh()->isi('buku')[$b][1]['isi'];
        $this->get(route('game.telepon.gambar', ['room' => $room->id, 'nama' => $nama]))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('game.telepon.gambar', ['room' => $room->id, 'nama' => str_repeat('a', 20)]))->assertNotFound();

        // Sisanya kelamaan → host lanjut, yang belum ngirim diisi "kosong"
        $room->fresh()->lanjut();
        $room = $room->fresh();
        $this->assertSame(2, $room->isi('langkah'));
        $kosong = collect($room->isi('buku'))->filter(fn ($bk) => $bk[1]['jenis'] === 'kosong')->count();
        $this->assertSame(2, $kosong);
        $this->lihatSebagai($room, $o[1])->assertOk()->assertSee('Ini gambar apa?');
        foreach ($o as $i => $p) {
            $room->fresh()->aksi($p, 'kirim', null, ['teks' => "tebakan $i"]);
        }
        $room = $room->fresh();
        $this->assertSame('buka', $room->fase);

        // Buka: ❤️ cuma ke entri yang udah dibuka & bukan punya sendiri
        $pembuat0 = $room->isi('buku')[0][0]['oleh'];
        $lain = collect($o)->first(fn ($p) => $p->id !== $pembuat0);
        $room->aksi($lain, 'suka', null, ['kunci' => '0-1']); // belum dibuka
        $room->fresh()->aksi($lain, 'suka', null, ['kunci' => '0-0']);
        $room->fresh()->aksi(collect($o)->firstWhere('id', $pembuat0), 'suka', null, ['kunci' => '0-0']); // punya sendiri
        $this->assertSame(['0-0' => [$lain->id]], $room->fresh()->isi('suka'));
        $this->lihatSebagai($room->fresh(), $o[0])->assertOk()->assertSee('RANTAI 1 DARI 3');

        for ($k = 0; $k < 9; $k++) {
            $room->fresh()->lanjut();
        }
        $room = $room->fresh();
        $this->assertSame('selesai', $room->status);
        $this->assertSame([$pembuat0], $room->isi('pemenang_ids'));
        $this->lihatSebagai($room, $o[2])->assertOk()->assertSee('Seniman terkocak');
    }

    public function test_kapal_hantu_pilih_pandangan(): void
    {
        $room = GameRoom::buat('kapal');
        $orang = collect(['Hanif', 'Layali', 'Dita', 'Haqin'])->map(fn ($n, $i) => GamePemain::create(['room_id' => $room->id, 'nama' => $n, 'karakter' => 'k' . $i, 'terlihat_at' => now(), 'sesi' => 's' . $i]));
        $room->update(['host_id' => $orang[0]->id]);
        $this->assertSame('mata', \App\Support\Game\Kapal::pandang($room->fresh()));

        \App\Support\Game\Kapal::pilihPandang($room, 'ngawur');
        $this->assertSame('mata', \App\Support\Game\Kapal::pandang($room->fresh()));
        \App\Support\Game\Kapal::pilihPandang($room, 'atas');
        $room->refresh()->mulai();
        $this->assertSame('main', $room->fresh()->status);
        $this->assertSame('atas', \App\Support\Game\Kapal::pandang($room->fresh())); // pilihan host nggak hilang waktu mulai

        // Arah hadap: dari server madep meja, lalu ikut kiriman HP; kiriman ngawur nggak dipakai
        $id = $orang[1]->id;
        $awal = \App\Support\Game\Kapal::posisi($room->id, [$id])[$id];
        $this->assertIsNumeric($awal['h']);
        $kirim = fn ($h) => $this->postJson(route('game.kapal.gerak'), ['t' => \App\Support\Game\Kapal::token($room, $id), 'x' => $awal['x'], 'y' => $awal['y'], 'a' => 1, 'g' => 0, 'v' => 0, 'p' => $awal['p'], 'h' => $h])->assertOk()->json("s.$id.7");
        $this->assertEquals(1.57, $kirim(1.57));
        $this->assertNull($kirim('ngawur'));
    }

    public function test_kapal_hantu_chat_cuma_pas_rapat(): void
    {
        $K = \App\Support\Game\Kapal::class;
        [$room, $orang] = $this->room('kapal', 4);
        $room->mulai();
        $room = $room->fresh();
        $a = $orang[0];
        session(["game.pemain.{$room->id}" => $a->id]);
        $chat = fn () => \Livewire\Livewire::test(\App\Livewire\Game\Obrolan::class, ['roomId' => $room->id, 'panel' => true]);
        $chat()->call('kirim', 'halo')->assertDispatched('toast', pesan: 'Chat cuma bisa pas rapat 🤫');
        $this->assertSame(0, \App\Models\GameObrolan::where('room_id', $room->id)->count());

        $K::simpanPosisi($room->id, $a->id, ['x' => $K::peta()['meja'][0], 'y' => $K::peta()['meja'][1] + 40, 'a' => 1, 'g' => 0, 'v' => 0]);
        $room->aksi($a->fresh(), 'darurat');
        $this->assertSame('rapat', $room->fresh()->fase);
        $chat()->call('kirim', 'siapa nih');
        $this->assertSame(1, \App\Models\GameObrolan::where('room_id', $room->id)->count());

        // Hantu nggak bisa ngobrol
        $a->update(['hidup' => false]);
        $chat()->call('kirim', 'aku dibunuh X')->assertDispatched('toast', pesan: 'Hantu nggak bisa ikut ngobrol 👻');
        $this->assertSame(1, \App\Models\GameObrolan::where('room_id', $room->id)->count());
    }

    private function ruangJuraganBaru(): array
    {
        [$room, $orang] = $this->room('juragan', 3);
        $ps = collect($orang);
        $room->mulai();
        $room = $this->mejaJuragan($room->fresh(), ['urutan' => $ps->pluck('id')->all(), 'giliran_at' => now()->toIso8601String(), 'seq' => 0]);

        return [$room, $ps[0], $ps[1]];
    }

    public function test_semua_game_punya_chat_semua_orang(): void
    {
        $O = \App\Livewire\Game\Obrolan::class;
        foreach (array_keys(GameRoom::JENIS) as $jenis) {
            [$room, $o] = $this->room($jenis, 5);
            $room->mulai();
            $this->lihatSebagai($room, $o[0])->assertOk()->assertSeeLivewire($O)->assertSee('Obrolan room');
            $this->assertArrayHasKey($jenis, $O::CEPAT, "$jenis belum punya tombol chat cepat");
        }

        // Tebak Gaya: yang lagi memperagakan dikunci, yang lain bebas
        [$room, $o] = $this->room('gaya', 4);
        $room->mulai();
        $this->assertNull($O::kunci($o[0]->fresh()));
        $room = $room->fresh();
        $room->fase('main');
        $peraga = \App\Support\Game\Gaya::pemeraga($room);
        foreach ($o as $p) {
            $this->assertSame($p->id === $peraga, $O::kunci($p->fresh()) !== null);
        }

        // Malam di Desa: yang gugur diam sampai gamenya selesai
        [$room, $o] = $this->room('desa', 5);
        $room->mulai();
        $this->assertNull($O::kunci($o[0]->fresh()));
        $o[0]->fresh()->update(['hidup' => false]);
        $this->assertNotNull($O::kunci($o[0]->fresh()));
        $room->fresh()->update(['status' => 'selesai']);
        $this->assertNull($O::kunci($o[0]->fresh()));
    }

    /** Semua peta Kapal Hantu: ruangan nyambung, semua titik bisa diinjak & dijangkau, dan tiap misi ada mini game-nya. */
    public function test_kapal_hantu_semua_peta_bisa_dimainkan(): void
    {
        $K = \App\Support\Game\Kapal::class;
        $js = file_get_contents(resource_path('js/components/kapal.js')) . file_get_contents(resource_path('js/components/kapal3d.js'));
        $this->assertCount(4, \App\Support\Game\KapalPeta::DAFTAR);
        foreach (\App\Support\Game\KapalPeta::DAFTAR as $kunci => $d) {
            $p = $K::peta($kunci);
            $langkah = 13;
            $sel = fn ($x, $y) => [(int) round($x / $langkah), (int) round($y / $langkah)];
            [$a, $b] = $sel($p['meja'][0], $p['meja'][1]);
            $lihat = ["$a,$b" => true];
            $antri = [[$a, $b]];
            while ($antri) {
                [$i, $j] = array_pop($antri);
                foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$m, $n]) {
                    $k = ($i + $m) . ',' . ($j + $n);
                    if (! isset($lihat[$k]) && $K::bisaDiinjak(($i + $m) * $langkah, ($j + $n) * $langkah, $kunci)) {
                        $lihat[$k] = true;
                        $antri[] = [$i + $m, $j + $n];
                    }
                }
            }
            $titik = [...array_map(fn ($t) => [$t[2], $t[3], $t[0]], array_values($p['tugas'])), ...array_map(fn ($t) => [$t[2], $t[3], $t[0]], array_values($p['perbaiki'])), ...array_map(fn ($l) => [$l[0], $l[1], 'lubang ' . $l[2]], $p['lubang'])];
            foreach ($titik as [$x, $y, $nama]) {
                $this->assertTrue($K::bisaDiinjak($x, $y, $kunci), "$kunci: $nama di dalam tembok");
                [$i, $j] = $sel($x, $y);
                $this->assertTrue(collect([[0, 0], [1, 0], [-1, 0], [0, 1], [0, -1]])->contains(fn ($g) => isset($lihat[($i + $g[0]) . ',' . ($j + $g[1])])), "$kunci: $nama nggak kejangkau");
            }
            foreach ($d['ruang'] as $r => [$nama, $x, $y, $w, $h]) {
                [$i, $j] = $sel(($x + $w / 2) * $K::SKALA, ($y + $h / 2) * $K::SKALA);
                $this->assertTrue(isset($lihat["$i,$j"]), "$kunci: ruangan $nama terputus");
                $this->assertArrayHasKey($r, $d['warna']);
            }
            foreach ([...array_map(fn ($t) => $t[1], $d['tugas']), ...array_map(fn ($t) => $t[4], $d['perbaiki']), ...array_map(fn ($l) => $l[2], $d['lubang'])] as $r) {
                $this->assertArrayHasKey($r, $d['ruang']);
            }
            foreach (array_keys($d['tugas']) as $t) {
                $this->assertStringContainsString("    $t(arena, selesai)", $js, "misi $t belum ada mini game-nya");
                $this->assertStringContainsString("    $t: (r) =>", $js, "misi $t belum ada alat 3D-nya");
            }
        }
    }

    public function test_kapal_hantu_host_pilih_peta(): void
    {
        $K = \App\Support\Game\Kapal::class;
        [$room, $o] = $this->room('kapal', 5);
        $sebagai = function ($p) use ($room) {
            session(["game.pemain.{$room->id}" => $p->id]);

            return Livewire::test(Main::class, ['room' => $room->fresh()]);
        };
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('Pilih peta')->assertSee('Benteng Karang')->assertSee('Cara main', false);
        $sebagai($o[0])->call('pilihPetaKapal', 'ngawur')->assertOk();
        $this->assertSame('pinisi', $K::pilihanPeta($room->fresh()));
        $sebagai($o[1])->call('pilihPetaKapal', 'gua')->assertForbidden();

        foreach (['benteng', 'dermaga', 'gua'] as $peta) {
            foreach (['mata', 'atas'] as $pandang) {
                $sebagai($o[0])->call('pilihPetaKapal', $peta)->call('pilihPandang', $pandang)->assertOk();
                $this->assertNull($room->fresh()->mulai());
                $main = $room->fresh();
                $this->assertSame($peta, $K::kunciPeta($main));
                $meja = $K::peta($peta)['meja'];
                foreach ($K::posisi($room->id, $main->isi('urutan')) as $pos) {
                    $this->assertEqualsWithDelta(160, hypot($pos['x'] - $meja[0], $pos['y'] - $meja[1]), 2);
                }
                $this->assertEmpty(collect($main->isi('tugas'))->flatMap(fn ($t) => array_keys($t))->diff(array_keys($K::peta($peta)['tugas'])));
                $this->lihatSebagai($main, $o[0])->assertOk()->assertSee($K::peta($peta)['ruang'][array_key_first($K::peta($peta)['ruang'])][0])->assertSee('Siap, main!');
                $sebagai($o[0])->call('pilihPetaKapal', 'pinisi'); // lagi main: nggak bisa diganti
                $this->assertSame($peta, $K::pilihanPeta($room->fresh()));
                $room->fresh()->update(['status' => 'selesai']);
            }
        }

        // Acak: nggak pernah peta yang sama dua kali berturut-turut
        $sebagai($o[0])->call('pilihPetaKapal', 'acak');
        $lalu = 'gua';
        for ($i = 0; $i < 8; $i++) {
            $this->assertNull($room->fresh()->mulai());
            $this->assertNotSame($lalu, $kini = $K::kunciPeta($room->fresh()));
            $lalu = $kini;
            $room->fresh()->update(['status' => 'selesai']);
        }
    }

    public function test_bola_balapan_dan_kejar_waktu(): void
    {
        $U = \App\Support\Game\Bola::class;
        [$room, $orang] = $this->room('bola', 3);
        [$a, $b, $c] = $orang;
        $U::pilihMode($room, 'balap');
        $U::pilihPeta($room->fresh(), 'kamar');
        $room->fresh()->mulai();
        $room->refresh();
        $this->assertSame(['main', 'balap', 'kamar'], [$room->fase, $room->isi('mode'), $room->isi('peta')]);
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Cara main Bola Gelinding');
        $lapor = fn (GamePemain $p, float $l, int $cp, array $isi = []) => $this->postJson('/game/bola/gerak', ['t' => $U::token($room, $p->id), 'x' => 0, 'y' => 0, 'z' => 0, 'l' => $l, 'c' => $cp, 'w' => microtime(true)] + $isi)->assertOk()->json();
        $mundur = fn (float $detik) => $U::gudang()->put("bola:info:{$room->id}", ['hijau' => microtime(true) - $detik] + $U::info($room->id), 999);
        $this->postJson('/game/bola/gerak', ['t' => 'ngawur'])->assertForbidden();

        $mundur(50);
        $this->assertEmpty($lapor($a, 1, 4, ['fin' => 1])['f']); // titik simpannya belum lengkap
        foreach ([2, 3, 4] as $n) {
            $lapor($a, 1, $n);
        }
        $this->assertArrayHasKey($a->id, $lapor($a, 1, 4, ['fin' => 1])['f']);
        $lapor($b, 0.3, 1);
        $lapor($c, 0.7, 1);
        $this->assertCount(1, $lapor($a, 1, 4, ['tb' => [$b->id, 5, 0, 5]])['f']);
        $this->assertCount(1, $lapor($b, 0.3, 1)['tb']);
        $room->fresh()->lanjut();
        $this->assertSame([$a->id, $c->id, $b->id], $room->refresh()->isi('hasil')['urutan']);
        $this->lihatSebagai($room, $b)->assertOk();
        $room->fresh()->lanjut();
        $this->assertSame([$a->id], $room->refresh()->isi('pemenang_ids'));
        $this->lihatSebagai($room, $b)->assertOk()->assertSee('juara');

        $U::pilihMode($room, 'waktu');
        $room->fresh()->mulai();
        $room->refresh();
        $mundur(10);
        $lapor($a, 0.1, 0);
        $room->fresh()->periksa();
        $this->assertSame('main', $room->refresh()->fase);
        $mundur(200); // jatahnya semua habis
        $lapor($b, 0.4, 1);
        $room->fresh()->periksa();
        $this->assertSame('hasil', $room->refresh()->fase);
        $this->assertSame($b->id, $room->isi('hasil')['urutan'][0]);
    }

    public function test_bola_petualangan_dan_arena(): void
    {
        $U = \App\Support\Game\Bola::class;
        [$room, $orang] = $this->room('bola', 2);
        [$a, $b] = $orang;
        // Bawaannya Petualangan dari level 1; host boleh mulai dari level lain
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Arena Seruduk')->assertSee('Mulai dari level');
        $room->fresh()->mulai();
        $this->assertSame(array_keys(\App\Support\Game\BolaPeta::PETA), $room->refresh()->isi('rute'));
        $room->update(['status' => 'lobi']);
        $U::pilihPeta($room, 'salju');
        $room->fresh()->mulai();
        $this->assertCount(4, array_unique($room->refresh()->isi('rute')));
        $this->assertSame(['salju', 'neon', 'langit', 'luar'], $room->isi('rute'));
        foreach (range(0, 3) as $n) {
            $this->assertSame([$n, $room->isi('rute')[$n]], [$room->isi('babak'), $room->isi('peta')]);
            $U::gudang()->put("bola:info:{$room->id}", ['finis' => $n ? [$b->id => 11, $a->id => 12] : [$a->id => 11]] + $U::info($room->id), 999);
            $room->fresh()->lanjut();
            $this->assertSame('hasil', $room->refresh()->fase);
            $this->assertGreaterThan(0, $room->isi('hasil')['bonus'][$a->id]); // sisa waktu dibawa ke level berikutnya
            $this->lihatSebagai($room, $a)->assertOk();
            $room->fresh()->lanjut();
            if ($n < 3) {
                $this->assertSame($room->isi('hasil')['bonus'], $U::info($room->id)['bonus']);
            }
            $room->refresh();
        }
        $this->assertSame(['selesai', [$a->id => 34, $b->id => 30]], [$room->status, collect($room->isi('poin'))->sortKeys()->all()]);
        $this->assertSame([$a->id], $room->isi('pemenang_ids'));

        $U::pilihMode($room, 'arena');
        $U::pilihPeta($room->fresh(), 'donat');
        $room->fresh()->mulai();
        $this->assertSame('donat', $room->refresh()->isi('peta'));
        $U::gudang()->put("bola:info:{$room->id}", ['hijau' => microtime(true) - 5] + $U::info($room->id), 999);
        $kirim = fn (GamePemain $p, array $isi) => $this->postJson('/game/bola/gerak', ['t' => $U::token($room, $p->id)] + $isi)->assertOk()->json();
        $kirim($b, ['tb' => [$a->id, 9, 1, 0]]);
        $r = $kirim($a, ['jatuh' => 1]);
        $this->assertSame([1, 1], [$r['sk'][$b->id], $r['jt'][$a->id]]);
        $this->lihatSebagai($room, $a)->assertOk();
        $room->fresh()->lanjut();
        $room->fresh()->lanjut();
        $this->assertSame([$b->id], $room->refresh()->isi('pemenang_ids'));
    }

    public function test_pulau_alur_lengkap(): void
    {
        $U = \App\Support\Game\Pulau::class;
        [$room, $orang] = $this->room('pulau', 3);
        $U::pilih($room, 'bot', '0');
        $U::pilih($room, 'mode', 'ngawur');
        $this->assertSame(['mode' => 'solo', 'bot' => 0], collect($U::pilihan($room->fresh()))->sortKeysDesc()->all());
        $room->fresh()->mulai();
        $room->refresh();
        [$a, $b, $c] = $orang;
        $info = fn () => $U::info($room->id);
        $this->assertCount(3, $info()['ids']);
        $this->assertCount(count($U::titik()), $info()['barang']);
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Cara main Pulau Pasang');
        $this->postJson('/game/pulau/gerak', ['t' => 'ngawur'])->assertForbidden();
        $set = fn (array $isi) => $U::gudang()->put("pulau:info:{$room->id}", $isi + ['hijau' => microtime(true) - 30, 'detak' => microtime(true) - 0.5] + $info(), 999);
        $kirim = fn (GamePemain $p, array $di, array $aksi = [], array $isi = []) => $this->postJson('/game/pulau/gerak', $isi + ['t' => $U::token($room, $p->id), 'p' => [$di[0], $di[1], $di[2], 0, 0, 0, 0, 0, 0, 0, microtime(true), []], 'aksi' => $aksi])->assertOk()->json();
        $kirim($a, [0, 5, 0]);
        $kirim($b, [10, 5, 0]);
        $kirim($c, [0, 5, 40]);

        // barang: harus dekat, dua senjata maksimal, yang ketiga menukar
        $set(['barang' => [['jagung', 1, 5, 0], ['jitu', 1, 5, 1], ['busa', 0, 5, 1], ['teh', 0, 5, 0], ['helm', 30, 5, 0]], 'bv' => 5]);
        $r = $kirim($a, [0, 5, 0], [[$a->id, 'ambil', 0, 0], [$a->id, 'ambil', 1, 0], [$a->id, 'ambil', 2, 1], [$a->id, 'ambil', 3, 0], [$a->id, 'ambil', 4, 0], [$b->id, 'ambil', 3, 0]]);
        $this->assertSame([['jagung', 'busa'], 1, 0], $r['aku']);
        $this->assertSame(['helm', 'jitu'], array_values(array_column($r['bg'], 0)));
        $this->assertNull($kirim($a, [0, 5, 0], [], ['bv' => $r['bv']])['bg']);

        // tembakan: harus punya senjatanya, jaraknya masuk akal, dan nggak lebih cepat dari jedanya
        $this->assertEquals(100, $kirim($a, [0, 5, 0], [[$a->id, 'kena', $b->id, 'semangka', 1, 0]])['h'][$b->id]);
        $this->assertEquals(92, $kirim($a, [0, 5, 0], [[$a->id, 'kena', $b->id, 'jagung', 1, 0]])['h'][$b->id]);
        $this->assertEquals(80, $kirim($a, [0, 5, 0], [[$a->id, 'kena', $b->id, 'jagung', 1, 1]])['h'][$b->id]);
        $set(['laju' => [], 'hp' => [$b->id => 1000] + $info()['hp']]);
        $kirim($a, [0, 5, 0], array_fill(0, 40, [$a->id, 'kena', $b->id, 'jagung', 1, 1]));
        $this->assertGreaterThan(780, $info()['hp'][$b->id], 'nembak secepat kilat harus ditolak');
        $kirim($c, [70, 5, 0]);
        $this->assertEquals(100, $kirim($a, [0, 5, 0], [[$a->id, 'kena', $c->id, 'busa', 1, 1]])['h'][$c->id]);
        // helm nahan sebagian, es teh nambah darah
        $set(['laju' => [], 'helm' => [$b->id => 50] + $info()['helm'], 'hp' => [$a->id => 40, $b->id => 50, $c->id => 100]]);
        $r = $kirim($a, [0, 5, 0], [[$a->id, 'kena', $b->id, 'busa', 1, 0], [$a->id, 'minum']]);
        $this->assertEquals([44, 41, 85, 0], [$r['h'][$b->id], $r['hl'][$b->id], $r['h'][$a->id], $r['aku'][1]]);

        // gugur: barangnya jatuh, yang ngalahin dicatat, lalu jadi camar yang bisa ngasih kado sekali
        $set(['laju' => [], 'helm' => array_fill_keys($info()['ids'], 0), 'hp' => [$b->id => 5] + $info()['hp'], 'senjata' => [$b->id => ['jitu', null]] + $info()['senjata'], 'barang' => []]);
        $r = $kirim($a, [0, 5, 0], [[$a->id, 'kena', $b->id, 'busa', 1, 0]]);
        $this->assertSame([[$b->id, $a->id, 'busa']], $r['mt']);
        $this->assertSame(1, $r['bn']);
        $this->assertSame(['jitu'], array_values(array_column($info()['barang'], 0)));
        $r = $kirim($b, [0, 5, 0], [[$b->id, 'suplai', $a->id], [$b->id, 'suplai', $a->id]]);
        $this->assertSame(1, $r['cm']);
        $this->assertSame(['jitu', 'suplai'], array_values(array_column($info()['barang'], 0)));

        // air pasang cuma melukai yang kerendam
        $set(['hijau' => microtime(true) - 130]);
        $kirim($c, [0, 2.0, 40]);
        $set(['hijau' => microtime(true) - 130, 'hp' => [$a->id => 85, $b->id => 0, $c->id => 100]]);
        $r = $kirim($a, [0, 5, 0]);
        $this->assertEquals(85, $r['h'][$a->id]);
        $this->assertLessThan(100, $r['h'][$c->id]);
        $set(['hijau' => microtime(true) - 130, 'hp' => [$a->id => 85, $b->id => 0, $c->id => 1]]);
        $this->assertSame($info()['tim'][$a->id], $kirim($a, [0, 5, 0])['usai']);
        $room->refresh()->periksa();
        $this->assertSame('hasil', $room->refresh()->fase);
        $this->assertSame([$a->id, $c->id, $b->id], $room->isi('hasil')['urut']);
        $this->travel(9)->seconds();
        $room->refresh()->periksa();
        $this->assertSame([$a->id], $room->refresh()->isi('pemenang_ids'));
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('menang!');
    }

    public function test_pulau_bot_dalang_dan_tim(): void
    {
        $U = \App\Support\Game\Pulau::class;
        [$room, $orang] = $this->room('pulau', 2);
        $U::pilih($room, 'mode', 'tim');
        $room->fresh()->mulai();
        $room->refresh();
        [$a, $b] = $orang;
        $info = fn () => $U::info($room->id);
        $this->assertCount(6, $info()['ids']);
        $this->assertSame([2, 2, 2], array_values(array_count_values($info()['tim'])));
        $set = fn (array $isi) => $U::gudang()->put("pulau:info:{$room->id}", $isi + ['hijau' => microtime(true) - 30, 'detak' => microtime(true) - 0.5] + $info(), 999);
        $kirim = fn (GamePemain $p, array $isi = [], array $ekor = []) => $this->postJson('/game/pulau/gerak', $isi + ['t' => $U::token($room, $p->id), 'p' => [0, 5, 0, 0, 0, 0, 0, 0, 0, 0, microtime(true), [], ...$ekor]])->assertOk()->json();
        $tim = [$a->id => 0, $b->id => 0, -1 => 1, -2 => 1, -3 => 2, -4 => 2];
        $set(['dalang' => $a->id, 'tim' => $tim, 'senjata' => [$a->id => ['jitu', null], -1 => ['jitu', null]] + $info()['senjata']]);
        $kirim($a);
        $kirim($b);
        $bot = [-1 => [3, 5, 0, 0, 0, 0, 0, 0, 0, 1, microtime(true), []]];
        $r = $kirim($a, ['b' => $bot, 'aksi' => [[-1, 'kena', $a->id, 'jitu', 1, 0], [$a->id, 'kena', $b->id, 'jitu', 1, 0]]]);
        $this->assertTrue($r['d']);
        $this->assertEquals([100 - 60 * $U::BOT_LEMBUT, 100], [$r['h'][$a->id], $r['h'][$b->id]]); // teman setim nggak bisa ditembak
        // yang bukan dalang nggak bisa nyuruh bot
        $set(['laju' => []]);
        $r = $kirim($b, ['b' => [-1 => [40, 5, 0, 0, 0, 0, 0, 0, 0, 1, microtime(true), []]], 'aksi' => [[-1, 'kena', $b->id, 'jitu', 1, 0]]]);
        $this->assertEquals([100, 3], [$r['h'][$b->id], $r['s'][-1][0]]);
        // layar dalang ditinggal → pindah ke yang lain
        $kirim($a, [], [1]);
        $set([]);
        $this->assertTrue($kirim($b)['d']);
        // dua orang asli gugur: selesai, bot yang menang nggak masuk klasemen
        $set(['hp' => [$a->id => 0, $b->id => 0] + $info()['hp'], 'mati' => [[$a->id, -1, 'jitu'], [$b->id, -1, 'jitu']]]);
        $this->assertNotNull($kirim($b)['usai']);
        $room->refresh()->periksa();
        $this->travel(9)->seconds();
        $room->refresh()->periksa();
        $this->assertSame(['selesai', []], [$room->refresh()->status, $room->isi('pemenang_ids')]);
    }

    public function test_genset_alur_lengkap(): void
    {
        $U = \App\Support\Game\Genset::class;
        $P = \App\Support\Game\GensetPeta::class;
        [$room, $orang] = $this->room('genset', 4);
        $room->mulai();
        $room->refresh();
        $h = collect($orang)->firstWhere('id', $room->isi('pemburu'));
        [$a, $b, $c] = collect($orang)->where('id', '!=', $h->id)->values()->all();
        $info = fn () => $U::info($room->id);
        $this->lihatSebagai($room, $h)->assertOk()->assertSee('Cara main Mati Lampu');
        $this->postJson('/game/genset/gerak', ['t' => 'ngawur'])->assertForbidden();
        $set = fn (array $isi) => $U::gudang()->put("genset:info:{$room->id}", $isi + ['hijau' => microtime(true) - 20, 'detak' => microtime(true) - 0.5] + $info(), 999);
        $kirim = fn (GamePemain $p, array $di, array $isi = []) => $this->postJson('/game/genset/gerak', $isi + ['t' => $U::token($room, $p->id), 'x' => $di[0], 'z' => $di[1], 'a' => 0, 'k' => 0, 's' => 0, 'w' => microtime(true)])->assertOk()->json();
        $this->assertSame(3, $info()['butuh']);
        $this->assertCount(5, $info()['gen']);

        // genset: maju cuma kalau dekat, berdua lebih cepat, salah tes = mundur & berisik
        $g = $info()['titik'][0];
        $jauh = [$g[0] > 0 ? $g[0] - 9 : $g[0] + 9, $g[1]];
        $set([]);
        $this->assertEquals(0, $kirim($a, $jauh, ['k' => 100])['g'][0]);
        $set([]);
        $satu = $kirim($a, $g, ['k' => 100])['g'][0];
        $this->assertGreaterThan(0.8, $satu);
        $kirim($b, $g, ['k' => 100]);
        $set(['gen' => [20, 0, 0, 0, 0]]);
        $dua = $kirim($a, $g, ['k' => 100]);
        $this->assertGreaterThan(21.7, $dua['g'][0]);
        $jelek = $kirim($a, $g, ['k' => 100, 'aksi' => [['cek', 0]]]);
        $this->assertLessThan(14, $jelek['g'][0]);
        $this->assertSame(0, $jelek['rb'][0]);

        // dua pukulan tumbang, ada kebal di antaranya
        $kirim($a, [0, 8]);
        $kirim($h, [1, 8], ['aksi' => [['pukul', $a->id]]]);
        $this->assertSame(1, $info()['kondisi'][$a->id]);
        $kirim($h, [1, 8], ['aksi' => [['pukul', $a->id]]]);
        $this->assertSame(1, $info()['kondisi'][$a->id]);
        $set(['kebal' => [], 'pukul' => 0]);
        $r = $kirim($h, [1, 8], ['aksi' => [['pukul', $a->id]]]);
        $this->assertSame(2, $r['k'][$a->id]);
        // digotong, dikurung, ditolong
        $this->assertSame($a->id, $kirim($h, [1, 8], ['aksi' => [['angkat', $a->id]]])['gt'][0]);
        $k = $P::KURUNGAN[0];
        $this->assertSame(3, $kirim($h, [1, 8], ['aksi' => [['kurung', 0]]])['k'][$a->id]); // kejauhan
        $r = $kirim($h, [$k[0] + 1, $k[1] + 1], ['aksi' => [['kurung', 0]]]);
        $this->assertSame([4, null], [$r['k'][$a->id], $r['gt']]);
        for ($n = 0; $n < 4; $n++) {
            $kirim($b, [$k[0] + 1, $k[1] - 1], ['k' => 300]);
            $set([]);
        }
        $this->assertSame(1, $kirim($b, [$k[0] + 1, $k[1] - 1])['k'][$a->id]);
        $this->assertSame(1, $info()['catat']['nolong'][$b->id]);
        // diobati
        $kirim($a, [0, 8]);
        $set(['obat' => [$a->id => 9.9]]);
        $this->assertSame(0, $kirim($b, [1, 8], ['k' => 200, 'o' => $a->id])['k'][$a->id]);
        // papan menggetok pemburu, lalu dihancurkan
        $pp = array_slice($P::jenis('papan')[2], 1, 2);
        $kirim($h, [$pp[0], $pp[1] + 1]);
        $r = $kirim($b, [$pp[0], $pp[1] - 1], ['aksi' => [['papan', 2]]]);
        $this->assertSame(1, $r['pp'][2]);
        $this->assertGreaterThan(microtime(true) + 2, $r['ps']);
        $set(['pusing' => 0, 'hancur' => [2, 2.1]]);
        $this->assertSame(2, $kirim($h, [$pp[0], $pp[1] + 1], ['k' => 502])['pp'][2]);
        // loker: ketahuan langsung digotong
        $l = $P::jenis('loker')[1];
        $kirim($c, [$l[1], $l[2]], ['k' => 601]);
        $this->assertSame($c->id, $kirim($h, [$l[1], $l[2] + 1], ['aksi' => [['loker', 1]]])['gt'][0]);
        $set(['gotong' => [$c->id, 14.9]]);
        $r = $kirim($h, [$l[1], $l[2] + 1]);
        $this->assertSame([1, null], [$r['k'][$c->id], $r['gt']]); // berontak sampai lepas
        // listrik nyala, gerbang, kabur
        $set(['gen' => [100, 100, 99.9, 0, 0], 'pusing' => 0]);
        $g = $info()['titik'][2];
        $r = $kirim($a, $g, ['k' => 102]);
        $this->assertGreaterThan(0, $r['l']);
        $set(['gerbang' => [99.9, 0]]);
        $this->assertEquals(100, $kirim($a, $P::SAKLAR[0], ['k' => 400])['gb'][0]);
        $set([]);
        $this->assertSame(6, $kirim($a, [-28.2, -10])['k'][$a->id]);
        $set([]);
        $this->assertSame(6, $kirim($b, [-28.2, -10])['k'][$b->id]);
        // sisa satu orang tumbang = selesai, dua dari tiga lolos
        $set(['kondisi' => [$c->id => 2] + $info()['kondisi'], 'darah' => [$c->id => 50]]);
        $this->assertSame('orang', $kirim($c, [0, 8])['usai']);
        $room->refresh()->periksa();
        $this->assertSame('hasil', $room->refresh()->fase);
        $this->lihatSebagai($room, $h)->assertOk();
        $this->travel(12)->seconds();
        $room->periksa();
        $this->assertSame('selesai', $room->refresh()->status);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $room->isi('pemenang_ids'));
        $this->lihatSebagai($room, $h)->assertOk()->assertSee('Mereka lolos dari Si Ijuk');
        // pemburu gantian
        $room->mulai();
        $this->assertNotSame($h->id, $room->refresh()->isi('pemburu'));
    }

    public function test_genset_semua_kena_dan_lubang_kabur(): void
    {
        $U = \App\Support\Game\Genset::class;
        $P = \App\Support\Game\GensetPeta::class;
        [$room, $orang] = $this->room('genset', 3);
        $room->mulai();
        $h = $room->refresh()->isi('pemburu');
        [$a, $b] = collect($orang)->where('id', '!=', $h)->pluck('id')->values()->all();
        $set = fn (array $isi) => $U::gudang()->put("genset:info:{$room->id}", $isi + ['hijau' => microtime(true) - 5, 'detak' => microtime(true) - 0.5] + $U::info($room->id), 999);
        $pos = fn ($id, $x, $z, $k = 0) => $U::simpanPosisi($room->id, $id, ['x' => $x, 'z' => $z, 'a' => 0, 'vx' => 0, 'vz' => 0, 's' => 0, 'k' => $k, 'o' => 0, 'w' => microtime(true)]);
        $set(['kondisi' => [$a => 5, $b => 1]]);
        $i = $U::lapor($room->id, 0, $U::info($room->id));
        $this->assertNotNull($i['lubang']);
        $this->assertNull($i['usai']);
        $pos($b, ...$P::LUBANG[$i['lubang']]);
        $set([]);
        $i = $U::lapor($room->id, 0, $U::info($room->id));
        $this->assertSame([6, 'orang'], [$i['kondisi'][$b], $i['usai']]);
        // dua-duanya dikurung = pemburu menang
        $set(['usai' => null, 'lubang' => null, 'kondisi' => [$a => 4, $b => 4], 'kurung' => [$a => [0, 40, 0], $b => [1, 40, 0]], 'tahap' => [$a => 1, $b => 1]]);
        $pos($b, 0, 8);
        $this->assertSame('pemburu', $U::lapor($room->id, 0, $U::info($room->id))['usai']);
        $room->refresh()->periksa();
        $this->travel(12)->seconds();
        $room->refresh()->periksa();
        $this->assertSame([$h], $room->refresh()->isi('pemenang_ids'));
    }

    public function test_genset_peta_bisa_dijelajahi(): void
    {
        $P = \App\Support\Game\GensetPeta::class;
        $padat = $P::padat($P::GENSET);
        $kena = function (float $x, float $z, float $r) use ($padat) {
            foreach ($padat as $p) {
                $d = count($p) === 3 ? hypot($x - $p[0], $z - $p[1]) - $p[2] : hypot(max(0, abs($x - $p[0]) - $p[2]), max(0, abs($z - $p[1]) - $p[3]));
                if ($d < $r) {
                    return true;
                }
            }

            return false;
        };
        // banjiri peta dari satu titik, langkah 0,4 m, badan pemburu (paling gemuk)
        $s = 0.4;
        $lihat = [];
        $antre = [[(int) round($P::ORANG[0][0] / $s), (int) round($P::ORANG[0][1] / $s)]];
        while ($antre) {
            [$i, $j] = array_pop($antre);
            if (isset($lihat["$i,$j"]) || abs($i * $s) > 25.5 || abs($j * $s) > 19.6 || $kena($i * $s, $j * $s, 0.42)) {
                continue;
            }
            $lihat["$i,$j"] = true;
            array_push($antre, [$i + 1, $j], [$i - 1, $j], [$i, $j + 1], [$i, $j - 1]);
        }
        $sampai = fn (array $p, float $jauh) => collect(array_keys($lihat))->contains(fn ($k) => ($q = explode(',', $k)) && hypot($q[0] * $s - $p[0], $q[1] * $s - $p[1]) < $jauh);
        $cek = ['orang' => [$P::ORANG, 0.4], 'pemburu' => [$P::PEMBURU, 0.4], 'lubang' => [$P::LUBANG, 0.5], 'genset' => [$P::GENSET, 1.6], 'kurungan' => [$P::KURUNGAN, 1.7], 'saklar' => [$P::SAKLAR, 1.2], 'papan' => [array_map(fn ($b) => [$b[1], $b[2]], $P::jenis('papan')), 0.7], 'loker' => [array_map(fn ($b) => [$b[1], $b[2]], $P::jenis('loker')), 1.4]];
        $gagal = [];
        foreach ($cek as $nama => [$titik, $jauh]) {
            foreach ($titik as $n => $p) {
                $sampai($p, $jauh) ?: $gagal[] = "$nama $n (" . implode(', ', array_slice($p, 0, 2)) . ')';
            }
        }
        // depan loker & dua sisi jendela harus kosong
        foreach ([...$P::jenis('loker'), ...$P::jenis('jendela')] as [$j, $x, $z, $a]) {
            foreach ($j === 'loker' ? [1] : [1, -1] as $arah) {
                $d = $j === 'loker' ? 1.0 : 0.85;
                $kena($x + sin(deg2rad($a)) * $d * $arah, $z + cos(deg2rad($a)) * $d * $arah, 0.33) && $gagal[] = "$j ketutup ($x, $z, $a) sisi $arah";
            }
        }
        $this->assertSame([], $gagal);
    }

    public function test_senter_alur_lengkap(): void
    {
        $U = \App\Support\Game\Senter::class;
        [$room, $orang] = $this->room('senter', 3);
        $U::pilihPeta($room, 'museum');
        $room->fresh()->mulai();
        $room->refresh();
        $this->assertSame(['main', 'museum'], [$room->fase, $room->isi('peta')]);
        $h = collect($orang)->firstWhere('id', $room->isi('hantu'));
        [$a, $b] = collect($orang)->reject(fn ($o) => $o->id === $h->id)->values()->all();
        $this->lihatSebagai($room, $h)->assertOk()->assertSee('Cara main Senter Terakhir');
        $lapor = fn (GamePemain $p, float $x, array $isi = []) => $this->postJson('/game/senter/gerak', ['t' => $U::token($room, $p->id), 'x' => $x, 'z' => 0, 'a' => 0, 'vx' => 0, 'vz' => 0, 's' => 0, 'w' => microtime(true)] + $isi)->assertOk()->json();
        $mundur = fn (float $detak, array $isi = []) => $U::gudang()->put("senter:info:{$room->id}", $isi + ['hijau' => microtime(true) - 5, 'detak' => microtime(true) - $detak] + $U::info($room->id), 999);
        $this->postJson('/game/senter/gerak', ['t' => 'ngawur'])->assertForbidden();
        $lapor($a, 0);
        $lapor($b, 10);
        $this->assertEmpty($lapor($h, 1, ['terkam' => $a->id])['j']); // belum mulai

        $mundur(0.1);
        $this->assertEmpty($lapor($h, 1, ['terkam' => $b->id])['j']); // kejauhan
        $this->assertEmpty($lapor($b, 10, ['terkam' => $a->id])['j']); // bukan hantu
        $this->assertArrayHasKey($a->id, $lapor($h, 1, ['terkam' => $a->id])['j']);
        for ($i = 0; $i < 7; $i++) { // ditolong 3 detik lebih
            $mundur(0.5);
            $r = $lapor($b, 1);
        }
        $this->assertEmpty($r['j']);
        $this->assertEmpty($lapor($h, 1, ['terkam' => $a->id])['j']); // masih kebal

        $mundur(0.5);
        $kena = $this->postJson('/game/senter/gerak', ['t' => $U::token($room, $b->id), 'x' => 2, 'z' => 0, 's' => 3, 'w' => microtime(true)])->json(); // disorot
        $this->assertLessThan(100, $kena['h']);
        $bat = array_key_first($U::info($room->id)['bat']);
        $mundur(0.1, ['bat' => [$bat => 1]]);
        $this->assertArrayNotHasKey($bat, $lapor($a, 0, ['bat' => $bat])['b']);

        $mundur(0.1, ['kebal' => []]);
        $lapor($h, 1, ['terkam' => $a->id]);
        $this->assertSame('hantu', $lapor($h, 1, ['terkam' => $b->id])['usai']);
        $room->fresh()->periksa();
        $this->assertSame('hasil', $room->refresh()->fase);
        $this->lihatSebagai($room, $a)->assertOk();
        $room->fresh()->lanjut();
        $this->assertSame([$h->id], $room->refresh()->isi('pemenang_ids'));
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Hantunya menang');

        $room->fresh()->mulai(); // hantunya gantian; nyawa habis = orang menang
        $this->assertNotSame($h->id, $room->refresh()->isi('hantu'));
        $mundur(0.1, ['usai' => 'orang']);
        $room->fresh()->periksa();
        $room->fresh()->lanjut();
        $this->assertCount(2, $room->refresh()->isi('pemenang_ids'));
    }

    public function test_senter_denah_nyambung_semua(): void
    {
        $P = \App\Support\Game\SenterPeta::class;
        foreach (array_keys($P::PETA) as $kunci) {
            $d = $P::denah($kunci);
            $this->assertSame([23], array_values(array_unique(array_map('strlen', $d))), $kunci);
            $this->assertGreaterThanOrEqual(7, count($P::titik($kunci, 'S')));
            $this->assertGreaterThanOrEqual(5, count($P::titik($kunci, 'b')));
            $antre = [[1, array_search(true, array_map(fn ($b) => $b[1] !== '#', $d), true)]];
            $lihat = [implode(',', $antre[0]) => 1];
            while ($antre) {
                [$x, $y] = array_pop($antre);
                foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$p, $q]) {
                    $k = ($x + $p) . ',' . ($y + $q);
                    if (! isset($lihat[$k]) && ! in_array($d[$y + $q][$x + $p], ['#', 'x'], true)) {
                        $lihat[$k] = 1;
                        $antre[] = [$x + $p, $y + $q];
                    }
                }
            }
            $this->assertCount(strlen(str_replace(['#', 'x'], '', implode('', $d))), $lihat, "$kunci: ada ruangan yang nggak bisa dimasuki");
        }
    }

    public function test_runtuh_alur_lengkap(): void
    {
        $U = \App\Support\Game\Runtuh::class;
        [$room, $orang] = $this->room('runtuh', 3);
        [$a, $b, $c] = $orang;
        $U::pilihPeta($room, 'es');
        $room->fresh()->mulai();
        $room->refresh();
        $this->assertSame(['main', 'es'], [$room->fase, $room->isi('peta')]);
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Cara main Lantai Runtuh');
        $lapor = fn (GamePemain $p, array $isi = [], float $x = 0) => $this->postJson('/game/runtuh/gerak', ['t' => $U::token($room, $p->id), 'x' => $x, 'y' => 0, 'z' => 0, 'a' => 0, 'vx' => 0, 'vy' => 0, 'vz' => 0, 's' => 0] + $isi)->assertOk()->json();
        $this->postJson('/game/runtuh/gerak', ['t' => 'ngawur'])->assertForbidden();
        $this->assertEmpty($lapor($a, ['i' => [[4, 0]]])['l']); // sebelum aba-aba, lantai belum bisa rontok

        $U::gudang()->put("runtuh:info:{$room->id}", ['hijau' => microtime(true) - 5] + $U::info($room->id), 999);
        $t = microtime(true);
        $this->assertCount(2, $lapor($a, ['i' => [[4, $t], [9, $t], [4, $t], [99999, $t], ['x', 1]]])['l']); // dobel & ngawur nggak dihitung
        $this->assertSame(9, $lapor($b, ['a_l' => 1])['l'][0][0]); // cuma dapat yang belum punya
        $lapor($c, [], 30);
        $this->assertEmpty($lapor($a, ['dorong' => [$c->id, 1, 0]])['d']); // kejauhan
        $this->assertSame([$a->id, $b->id, 1, 0], array_slice($lapor($a, ['dorong' => [$b->id, 5, 0]])['d'][0], 1, 4));
        $this->assertCount(1, $lapor($a, ['dorong' => [$b->id, 5, 0]])['d']); // masih jeda

        $lapor($c, ['mati' => true]);
        $room->fresh()->periksa();
        $this->assertSame('main', $room->refresh()->fase);
        $this->assertArrayHasKey($a->id, $lapor($a, ['mati' => true])['k']);
        $room->fresh()->periksa();
        $this->assertSame([$b->id, $a->id, $c->id], $room->refresh()->isi('hasil')['urutan']);
        $this->lihatSebagai($room, $a)->assertOk();
        $room->fresh()->lanjut();
        $this->assertSame([$b->id], $room->refresh()->isi('pemenang_ids'));
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('bertahan paling lama');
    }

    public function test_runtuh_arena_cukup_luas_dan_yang_hilang_dianggap_jatuh(): void
    {
        $P = \App\Support\Game\RuntuhPeta::class;
        foreach (array_keys($P::PETA) as $peta) {
            for ($n = 2; $n <= 8; $n++) {
                $petak = $P::petak($peta, $n);
                $this->assertGreaterThan(80 * $n, count($petak) + 60, "$peta untuk $n orang kesempitan");
                $this->assertCount($n, array_unique($P::muncul($petak, $P::jari($n), $n)));
                $this->assertLessThanOrEqual($P::jari($n), max(array_column($petak, 3)));
            }
        }
        $U = \App\Support\Game\Runtuh::class;
        [$room, $orang] = $this->room('runtuh', 2);
        $room->fresh()->mulai();
        $room->refresh();
        $U::gudang()->put("runtuh:info:{$room->id}", ['hijau' => microtime(true) - 30] + $U::info($room->id), 999);
        $this->postJson('/game/runtuh/gerak', ['t' => $U::token($room, $orang[0]->id), 'x' => 0, 'y' => 0, 'z' => 0])->assertOk();
        $room->fresh()->periksa();
        $this->assertSame([$orang[0]->id, $orang[1]->id], $room->refresh()->isi('hasil')['urutan']);
    }

    public function test_troli_alur_lengkap(): void
    {
        $U = \App\Support\Game\Troli::class;
        [$room, $orang] = $this->room('troli', 3);
        [$a, $b, $c] = $orang;
        $U::pilihPeta($room, 'pasar');
        $room->fresh()->mulai();
        $room->refresh();
        $this->assertSame(['balap', 'pasar'], [$room->fase, $room->isi('peta')]);
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Cara main Balap Troli');
        $lapor = fn (GamePemain $p, float $l, array $isi = []) => $this->postJson('/game/troli/gerak', ['t' => $U::token($room, $p->id), 'x' => 1, 'z' => 2, 'a' => 0, 'v' => 9, 'b' => 0, 'd' => 0, 'l' => $l, 's' => 0, 'i' => 0] + $isi)->assertOk()->json();
        $mundur = function (float $detik) use ($room, $U) { // majukan waktu lomba
            $U::gudang()->put("troli:info:{$room->id}", ['hijau' => microtime(true) - $detik] + $U::info($room->id), 999);
        };
        $this->postJson('/game/troli/gerak', ['t' => 'ngawur'])->assertForbidden();
        $this->assertEmpty($lapor($a, 0, ['pakai' => ['j' => 'pisang', 'x' => 1, 'z' => 1, 'a' => 0]])['b']); // belum lampu hijau

        $mundur(5);
        $r = $lapor($a, 0.2, ['pakai' => ['j' => 'pisang', 'x' => 3, 'z' => 4, 'a' => 0]]);
        $this->assertSame(['pisang', 3, 4], array_slice(current($r['b']), 0, 3));
        $this->assertCount(1, $lapor($a, 0.2, ['pakai' => ['j' => 'balon', 'x' => 1, 'z' => 1, 'ke' => $a->id]])['b']); // nggak bisa nimpuk diri sendiri
        $this->assertCount(2, $lapor($a, 0.2, ['pakai' => ['j' => 'balon', 'x' => 1, 'z' => 1, 'ke' => $b->id]])['b']);
        $this->assertCount(1, $lapor($b, 0.3, ['habis' => key($r['b'])])['b']);
        $this->assertEmpty($lapor($b, 4)['f']); // kecepetan, nggak masuk akal

        $mundur(100);
        $this->assertArrayHasKey($b->id, $lapor($b, 4)['f']);
        $lapor($c, 2.5);
        $lapor($a, 3.1);
        $room->fresh()->periksa();
        $this->assertSame('balap', $room->refresh()->fase);
        $this->travel(170)->seconds(); // lewat jatah waktu buat nyusul
        $room->fresh()->periksa();
        $this->assertSame([$b->id, $a->id, $c->id], $room->refresh()->isi('hasil')['urutan']);
        $this->lihatSebagai($room, $a)->assertOk();
        $room->fresh()->lanjut();
        $this->assertSame([$b->id], $room->refresh()->isi('pemenang_ids'));
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('juara Balap Troli');
    }

    public function test_troli_lintasan_nggak_numpuk(): void
    {
        $P = \App\Support\Game\TroliPeta::class;
        foreach ($P::PETA as $kunci => $p) {
            $g = $P::garis($kunci);
            $n = count($g);
            $this->assertGreaterThan(150, $n);
            foreach ($g as $i => [$x, $z]) {
                [$ax, $az] = $g[($i + $n - 3) % $n];
                [$bx, $bz] = $g[($i + 3) % $n];
                $belok = abs(atan2(($x - $ax) * ($bz - $z) - ($z - $az) * ($bx - $x), ($x - $ax) * ($bx - $x) + ($z - $az) * ($bz - $z)));
                $this->assertLessThan(6 / ($p['lebar'] / 2 + 1.5), $belok, "$kunci: tikungan di titik $i kesempitan");
                for ($j = $i + 20; $j < min($n, $i + $n - 20); $j++) {
                    $this->assertGreaterThan($p['lebar'] + 5, hypot($g[$j][0] - $x, $g[$j][1] - $z), "$kunci: lintasan $i & $j terlalu dekat");
                }
            }
        }
    }

    public function test_rantai_alur_lengkap(): void
    {
        $R = \App\Support\Game\Rantai::class;
        $P = \App\Support\Game\RantaiPeta::class;
        [$room, $orang] = $this->room('rantai', 3);
        $R::pilihPeta($room, 'dapur');
        $room->fresh()->mulai();
        $room->refresh();
        $this->assertSame(['manjat', 'dapur'], [$room->fase, $room->isi('peta')]);
        $this->lihatSebagai($room, $orang[0])->assertOk()->assertSee('Cara main Rantai Kaki');
        $lapor = function (GamePemain $p, int $pojok, float $turun = 0, int $u = 0, int $n = 1) use ($room, $R, $P) {
            [$x, $y, $z] = $P::pojok($pojok);

            return $this->postJson('/game/rantai/gerak', ['t' => $R::token($room, $p->id), 'x' => $x, 'y' => $y - $turun, 'z' => $z, 'a' => 0, 'n' => $n, 's' => 0, 'e' => 1, 'u' => $u])->assertOk()->json();
        };
        $this->postJson('/game/rantai/gerak', ['t' => 'ngawur'])->assertForbidden();
        $this->assertSame(1, $lapor($orang[0], 1)['cp']); // titik simpan nyala begitu ada yang nginjak
        $lapor($orang[0], 1, 9, 0, 0);
        $this->assertSame(0, $lapor($orang[1], 1)['u']); // masih ada yang di atas: belum balik
        $lapor($orang[2], 1, 12, 0, 0);
        $r = $lapor($orang[1], 1, 7, 0, 0);
        $this->assertSame([1, 1, $orang[2]->id], [$r['u'], $r['cp'], $r['b']]);
        $this->assertSame(1, $lapor($orang[0], 1, 20, 0, 0)['u']); // laporan basi nggak bikin balik dua kali

        $puncak = $P::puncak('dapur');
        $lapor($orang[0], $puncak, 0, 1);
        $this->assertSame(0, $lapor($orang[1], $puncak, 0, 1)['f']); // harus semua sampai
        $this->assertSame(1, $lapor($orang[2], $puncak, 0, 1)['f']);
        $room->fresh()->periksa();
        $this->assertTrue($room->refresh()->isi('hasil')['sampai']);
        $this->lihatSebagai($room, $orang[0])->assertOk();
        $room->fresh()->lanjut();
        $this->assertSame('selesai', $room->refresh()->status);
        $this->assertEqualsCanonicalizing(collect($orang)->pluck('id')->all(), $room->isi('pemenang_ids'));
        $this->lihatSebagai($room, $orang[0])->assertOk()->assertSee('Sampai puncak');
    }

    public function test_rantai_semua_menara_bisa_dipanjat(): void
    {
        $P = \App\Support\Game\RantaiPeta::class;
        foreach (array_keys($P::PETA) as $peta) {
            $lantai = $P::untukHp($peta)['lantai'];
            $this->assertGreaterThan(30, count($lantai));
            foreach (array_slice($lantai, 1) as $i => $b) {
                $a = $lantai[$i];
                $terbaik = INF;
                for ($t = 0; $t < 60; $t += 0.25) { // cari saat paling enak buat lompat
                    $di = function ($p) use ($t) {
                        $g = $p[7] ?? [];
                        $o = isset($g['s']) ? $g['a'] * sin(2 * M_PI * $t / $g['t'] + $g['f']) : 0;

                        return [$p[1] + (($g['s'] ?? '') === 'x' ? $o : 0), $p[2] + (($g['s'] ?? '') === 'y' ? $o : 0), $p[3] + (($g['s'] ?? '') === 'z' ? $o : 0)];
                    };
                    [$x1, $y1, $z1] = $di($a);
                    [$x2, $y2, $z2] = $di($b);
                    $celah = hypot(max(0, abs($x1 - $x2) - ($a[4] + $b[4]) / 2), max(0, abs($z1 - $z2) - ($a[6] + $b[6]) / 2));
                    if ($y2 - $y1 <= (isset($a[7]['p']) ? 2.4 : 1.05)) {
                        $terbaik = min($terbaik, $celah);
                    }
                }
                $this->assertLessThanOrEqual(2.2, $terbaik, "$peta: lantai ke-$i ({$a[0]} ke {$b[0]}) kejauhan");
            }
        }
    }

    public function test_nyaru_semua_peta_layak_main(): void
    {
        $P = \App\Support\Game\NyaruPeta::class;
        $js = file_get_contents(resource_path('js/components/nyaru-motif.js'));
        $aset = file_get_contents(resource_path('js/components/nyaru-aset.js'));
        [$l, $d] = $P::ukuran();
        foreach ($P::PETA as $kunci => $info) {
            $this->assertCount(6, $info['zona']);
            foreach ($info['zona'] as $z) {
                foreach (array_filter(array_slice($z, 0, 3)) as $m) {
                    $this->assertMatchesRegularExpression("/^    {$m[0]}: \(g, N/m", $js, "motif {$m[0]} belum digambar");
                }
            }
            $benda = $P::benda($kunci);
            foreach ($benda as $i => [$j, , , , $a, $b, $c, $e]) {
                $this->assertStringContainsString("    $j: (r) =>", $aset, "benda $j belum dibuat");
                foreach ($P::tembok() as [$a2, $b2, $c2, $e2]) {
                    $this->assertFalse($a < $c2 - 0.001 && $c > $a2 + 0.001 && $b < $e2 - 0.001 && $e > $b2 + 0.001, "$kunci: $j nembus dinding");
                }
                foreach (array_slice($benda, $i + 1) as [$j2, , , , $a2, $b2, $c2, $e2]) {
                    $this->assertFalse($a < $c2 && $c > $a2 && $b < $e2 && $e > $b2, "$kunci: $j numpuk sama $j2");
                }
            }
            // Semua lantai kosong bisa didatangi dari tempat mulai
            $s = 0.25;
            [$x, $z] = $P::mulai(0);
            $antri = [[(int) round($x / $s), (int) round($z / $s)]];
            $bisa = [];
            while ($antri) {
                [$i, $j] = array_pop($antri);
                if (isset($bisa["$i,$j"]) || ! $P::kosong($kunci, $i * $s, $j * $s)) {
                    continue;
                }
                $bisa["$i,$j"] = 1;
                array_push($antri, [$i + 1, $j], [$i - 1, $j], [$i, $j + 1], [$i, $j - 1]);
            }
            foreach (range(0, 7) as $n) {
                $this->assertTrue($P::kosong($kunci, ...$P::mulai($n)), "$kunci: tempat mulai $n ketutup");
            }
            for ($i = 1; $i < $l / $s; $i++) {
                for ($j = 1; $j < $d / $s; $j++) {
                    $this->assertTrue(isset($bisa["$i,$j"]) || ! $P::kosong($kunci, $i * $s, $j * $s), "$kunci: lantai " . $i * $s . ',' . $j * $s . ' terkurung');
                }
            }
        }
    }

    public function test_nyaru_alur_lengkap(): void
    {
        $U = \App\Support\Game\Nyaru::class;
        [$room, $o] = $this->room('nyaru', 3);
        $this->lihatSebagai($room, $o[0])->assertOk()->assertSee('Pilih peta')->assertSee('Rumah Batik');
        $U::pilihPeta($room, 'batik');
        $this->assertNull($room->fresh()->mulai());
        $room = $room->fresh();
        $this->assertSame(['batik', 'cat'], [$room->isi('peta'), $room->fase]);
        $o = collect($o)->keyBy('id');
        $pencari = $o[$room->isi('pencari')[0]];
        [$a, $b] = $o->except($pencari->id)->values()->all();
        $this->lihatSebagai($room, $pencari)->assertOk()->assertSee('Hafalin ruangannya')->assertDontSee('Cat badan');
        $this->lihatSebagai($room, $a)->assertOk()->assertSee('Cat badan')->assertSee('Cara main Nyaru');

        $gerak = fn ($p, array $isi = []) => $this->postJson('/game/nyaru/gerak', ['t' => $U::token($room, $p->id), ...$isi]);
        $this->postJson('/game/nyaru/gerak', ['t' => ['x']])->assertForbidden();
        $this->postJson('/game/nyaru/kulit', ['t' => 'ngawur'])->assertForbidden();
        $this->assertSame([$pencari->id], array_keys($gerak($pencari)->assertOk()->json('s')));
        $s = $gerak($a, ['x' => 5, 'y' => 99, 'z' => 5, 'a' => 1, 's' => 77, 'n' => 1, 'tb' => ['x']])->assertOk()->json('s');
        $this->assertEqualsCanonicalizing([$a->id, $b->id], array_keys($s));
        $this->assertEquals([5, 3.2, 5, 1, 0, 7, 1], array_slice($s[$a->id], 0, 7));

        // Lukisan badan: cuma gambar 512 × 512, dan pencari belum boleh ngintip
        $png = function (int $n): string {
            $baris = str_repeat("\0" . str_repeat("\xFF\x00\x88", $n), $n);
            $potong = fn ($j, $isi) => pack('N', strlen($isi)) . $j . $isi . pack('N', crc32($j . $isi));

            return 'data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1A\n" . $potong('IHDR', pack('NNCCCCC', $n, $n, 8, 2, 0, 0, 0)) . $potong('IDAT', gzcompress($baris)) . $potong('IEND', ''));
        };
        $lukis = fn ($p, $g) => $this->postJson('/game/nyaru/kulit', ['t' => $U::token($room, $p->id), 'g' => $g]);
        $lihat = fn ($p, $siapa) => $this->get("/game/nyaru/kulit/{$siapa->id}?t=" . $U::token($room, $p->id));
        foreach (['halo', 'data:image/png;base64,aGFsbw==', $png(64), 'data:text/html;base64,PGI+', null] as $jelek) {
            $lukis($a, $jelek)->assertStatus(422);
        }
        $lukis($pencari, $png(512))->assertStatus(409);
        $lihat($b, $a)->assertNotFound();
        $lukis($a, $png(512))->assertOk()->assertJson(['v' => 1]);
        $lukis($a, $png(512))->assertOk()->assertJson(['v' => 2]);
        $this->assertSame(2, $gerak($b)->json('s')[$a->id][9]);
        $lihat($b, $a)->assertOk()->assertHeader('Content-Type', 'image/png');
        $lihat($pencari, $a)->assertForbidden();

        // Belum fase cari: nggak bisa nangkep. Semua bunglon siap → langsung mulai
        $room->fresh()->aksi($pencari, 'kena', $a->id);
        $this->assertSame([], $room->fresh()->isi('ketemu'));
        $room->fresh()->aksi($a, 'siap', null);
        $room->fresh()->aksi($pencari, 'siap', null);
        $this->assertSame('cat', $room->fresh()->fase);
        $room->fresh()->aksi($b, 'siap', null);
        $this->assertSame('cari', $room->fresh()->fase);
        $this->assertCount(3, $gerak($pencari)->json('s'));
        $lihat($pencari, $a)->assertOk();

        // Kejauhan nggak kena; bunglon nggak bisa nyemprot; dekat baru kena
        $gerak($pencari, ['x' => 20, 'z' => 13]);
        $room->fresh()->aksi($pencari, 'kena', $a->id);
        $room->fresh()->aksi($b, 'kena', $a->id);
        $this->assertSame([], $room->fresh()->isi('ketemu'));
        $gerak($pencari, ['x' => 6, 'z' => 6]);
        $room->fresh()->aksi($pencari, 'kena', $a->id);
        $this->assertSame([$a->id], $gerak($b)->json('k'));
        $lukis($a, $png(512))->assertStatus(409);
        $this->travel($U::WAKTU_CARI + 1)->seconds();
        $room->fresh()->periksa();
        $this->assertSame(['hasil', [$b->id]], [$room->fresh()->fase, $room->fresh()->isi('hasil')['selamat']]);
        $this->travel($U::WAKTU_HASIL + 1)->seconds();
        $room->fresh()->periksa();
        $this->assertSame(['selesai', [$b->id]], [$room->fresh()->status, array_values($room->fresh()->isi('pemenang_ids'))]);
        $this->lihatSebagai($room->fresh(), $a)->assertOk()->assertSee('disemprot');

        // Main lagi: pencarinya gantian, lukisan & token lama hangus; semua ketemu → pencari menang
        $lama = $U::token($room, $a->id);
        $room->fresh()->mulai();
        $room = $room->fresh();
        $baru = $o[$room->isi('pencari')[0]];
        $this->postJson('/game/nyaru/gerak', ['t' => $lama, 'x' => 9, 'z' => 9])->assertForbidden();
        $this->assertNotSame($pencari->id, $baru->id);
        $this->assertSame(0, $U::versi($room->id, $a->id));
        $room->lanjut();
        foreach ($o->except($baru->id) as $p) {
            $U::simpanPosisi($room->id, $p->id, $U::posisi($room->id, [$baru->id])[$baru->id]);
            $room->fresh()->aksi($baru, 'kena', $p->id);
        }
        $this->assertSame('habis', $room->fresh()->isi('hasil')['sebab']);
        $room->fresh()->lanjut();
        $this->assertSame('pencari', $room->fresh()->isi('pemenang'));
    }

    /** Jalur ringan di public/index.php: hasilnya harus sama dengan rute biasa, tanpa menyalakan Laravel penuh */
    public function test_jalur_ringan_gerak(): void
    {
        foreach (['pulau' => 403, 'genset' => 403, 'umpet' => 403, 'arena' => 403, 'ngawur' => 404] as $game => $kode) {
            $kode === 404 ?: $this->assertFileExists(app_path('Http/Controllers/' . ucfirst($game) . 'GerakController.php'));
            $skrip = '$_SERVER["REQUEST_METHOD"]="POST";$_SERVER["REQUEST_URI"]="/game/' . $game . '/gerak";$_SERVER["HTTP_ACCEPT"]="application/json";$_POST=["t"=>"x"];require "public/index.php";echo "|",http_response_code(),"|",class_exists("Livewire\\\\Livewire",false)?"penuh":"ringan";';
            $keluar = \Illuminate\Support\Facades\Process::path(base_path())->run([PHP_BINARY, '-r', $skrip])->output();
            $this->assertStringContainsString("|$kode|" . ($kode === 403 ? 'ringan' : ''), $keluar);
        }
    }

    public function test_malam_tahun_baru_tengah_malam_wita_dan_boleh_masuk_belakangan(): void
    {
        $P = \App\Support\Game\Pesta::class;
        $this->assertSame([1798732800.0, 2027], $P::puncak(\Illuminate\Support\Carbon::parse('2026-12-31 12:00', 'Asia/Jakarta')));
        $this->assertSame([1798732800.0, 2027], $P::puncak(\Illuminate\Support\Carbon::parse('2027-01-01 01:00', 'Asia/Makassar'))); // sesudah lewat tetap acara tadi malam
        $this->assertSame(2028, $P::puncak(\Illuminate\Support\Carbon::parse('2027-01-02 01:00', 'Asia/Makassar'))[1]);

        [$room] = $this->room('pesta', 3);
        $this->assertNull($room->mulai());
        [$a, $b, $c] = $room->pemain()->orderBy('id')->get()->all();
        $tok = $P::token($room, $a, 'hiu');
        $P::token($room, $b, 'naga');
        $P::token($room, $b, 'naga');
        $info = $P::info($room->id);
        $this->assertCount(2, $info['orang']);
        $this->assertSame('naga', $info['orang'][$b->id][1]);
        $this->assertSame('hiu', $info['orang'][$a->id][1]);

        $kirim = fn (array $e, int $n = 0) => $this->postJson('/game/pesta/gerak', ['t' => $tok, 'x' => 1, 'y' => 0, 'z' => 999, 'a' => 0, 'vx' => 0, 'vz' => 0, 's' => 1, 'k' => 0, 'w' => microtime(true), 'n' => $n, 'e' => $e])->assertOk()->json();
        $r = $kirim([['kembang', [9, 2, 5, -500]], ['lilin', [3]], ['lampion', ['  Semoga   sehat ', 0, 0]], ['nada', [[0, 0], [99, 120]]], ['ngawur', [1]], ['nada', 'x']]);
        $this->assertSame(['kembang', 'lilin', 'lampion', 'nada'], array_column($r['e'], 2));
        $this->assertEquals([5, 2, 5, -90], $r['e'][0][3]);
        $this->assertSame('Semoga sehat', $r['e'][2][3][0]);
        $this->assertSame([[0, 0], [60, 120]], $r['e'][3][3]);
        $this->assertSame([3], $r['lilin']);
        $this->assertEquals(120, $r['s'][$a->id][2]);
        $this->assertSame([], $kirim([['kembang', [0, 0, 0, 0]]], $r['e'][3][0])['e']); // terlalu cepat menembak lagi
        $this->postJson('/game/pesta/gerak', ['t' => 'palsu'])->assertForbidden();

        $P::token($room, $c); // datang belakangan
        $this->assertCount(3, $kirim([])['o']);
        $hewan = array_column($P::info($room->id)['orang'], 1);
        $this->assertCount(3, array_unique($hewan));
        $this->assertNotContains($hewan[2], ['naga', 'hiu']);
    }

    public function test_malam_tahun_baru_papan_harapan_tersimpan_dan_host_bisa_putar_ulang(): void
    {
        $P = \App\Support\Game\Pesta::class;
        [$room] = $this->room('pesta', 2);
        $room->mulai();
        [$a, $b] = $room->pemain()->orderBy('id')->get()->all();
        $P::token($room, $a, 'hiu');
        $this->assertNotNull($P::tulisHarapan($room, $a, ' '));
        for ($i = 0; $i < 6; $i++) {
            $this->assertNull($P::tulisHarapan($room, $a, "Harapan $i <b>" . str_repeat('x', 200)));
        }
        $this->assertNotNull($P::tulisHarapan($room, $a, 'Kelebihan'));
        $semua = $P::daftarHarapan($b);
        $this->assertCount(6, $semua);
        $this->assertSame(120, mb_strlen($semua[0][2]));
        $this->assertFalse($semua[0][4]);
        $P::hapusHarapan($room, $b, $semua[0][0]); // punya orang lain
        $this->assertCount(6, $P::daftarHarapan($a));
        $P::hapusHarapan($room, $a, $semua[0][0]);
        $this->assertCount(5, $P::daftarHarapan($a));
        $this->assertNotEmpty($room->fresh()->isi('papan'));

        $bukanHost = $room->host_id === $a->id ? $b : $a;
        $room->fresh()->aksi($bukanHost, 'putar', null);
        $this->assertSame(0, $P::info($room->id)['putar']);
        $room->fresh()->aksi($room->pemain()->find($room->host_id), 'putar', null);
        $this->assertGreaterThan(microtime(true), $P::info($room->id)['putar']);

        $this->lihatSebagai($room->fresh(), $a)->assertSee('Papan Harapan')->assertSee('Harapan 1');
        $room->fresh()->lanjut();
        $this->assertSame('selesai', $room->fresh()->status);
        $this->lihatSebagai($room->fresh(), $a)->assertSee('Harapan 1');
        $room->pemain()->delete();
        $room->fresh()->delete();
        $this->assertSame(5, \App\Models\Harapan::count());
    }

    public function test_malam_tahun_baru_host_bisa_atur_jam_kembang_api(): void
    {
        $P = \App\Support\Game\Pesta::class;
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-31 13:00', 'Asia/Makassar'));
        [$room] = $this->room('pesta', 2);
        $room->mulai();
        [$a, $b] = $room->pemain()->orderBy('id')->get()->all();
        $tok = $P::token($room, $a, 'hiu');
        $jam = fn () => $this->postJson('/game/pesta/gerak', ['t' => $tok])->assertOk()->json('puncak');
        $wita = fn (string $t) => \Illuminate\Support\Carbon::parse($t, 'Asia/Makassar')->getTimestamp();
        $this->assertEquals($wita('2027-01-01 00:00'), $jam());

        $this->assertNotNull($P::aturJam($room->fresh(), $b, 1320)); // bukan host
        $this->assertNotNull($P::aturJam($room->fresh(), $a, 1440));
        $this->assertNotNull($P::aturJam($room->fresh(), $a, 720)); // jam 12 siang sudah lewat
        $this->assertEquals($wita('2027-01-01 00:00'), $jam());
        $this->assertNull($P::aturJam($room->fresh(), $a, 1350));
        $this->assertEquals($wita('2026-12-31 22:30'), $jam());
        $this->lihatSebagai($room->fresh(), $a)->assertSee('Atur jam kembang api')->assertSee((string) $wita('2026-12-31 22:30'));
        $this->lihatSebagai($room->fresh(), $b)->assertDontSee('Atur jam kembang api');
        $this->assertNull($P::aturJam($room->fresh(), $a, 0));
        $this->assertEquals($wita('2027-01-01 00:00'), $jam());

        // Dibuka jam 1 siang: tetap buka sampai 3 jam setelah kembang api
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-01 02:55', 'Asia/Makassar'));
        $room->fresh()->periksa();
        $this->assertSame('main', $room->fresh()->status);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-01 03:01', 'Asia/Makassar'));
        $room->fresh()->periksa();
        $this->assertSame('selesai', $room->fresh()->status);
    }

    public function test_malam_tahun_baru_hanif_selalu_hiu_layali_selalu_naga(): void
    {
        [$room] = $this->room('pesta', 8);
        $room->mulai();
        foreach ($room->pemain()->orderByDesc('id')->get() as $p) {
            $this->lihatSebagai($room->fresh(), $p)->assertOk();
        }
        $hewan = collect(\App\Support\Game\Pesta::info($room->id)['orang'])->mapWithKeys(fn ($o) => [$o[0] => $o[1]]);
        $this->assertSame('hiu', $hewan['Hanif']);
        $this->assertSame('naga', $hewan['Layali']);
        $this->assertCount(8, $hewan->unique());
    }

    public function test_malam_tahun_baru_yang_telat_langsung_ikut(): void
    {
        [$room] = $this->room('pesta', 2);
        $room->mulai();
        $telat = Member::query()->orderBy('urutan')->get()[4];
        Livewire::test(\App\Livewire\Game\Main::class, ['room' => $room->fresh()])->set('karakter', Karakter::kunci($telat))->call('masuk')->assertHasNoErrors();
        $p = $room->pemain()->where('nama', $telat->name)->first();
        $this->assertTrue((bool) $p->hidup);
        $p->update(['hidup' => false]); // yang sudah telanjur masuk sebelum diperbaiki
        $this->lihatSebagai($room->fresh(), $p)->assertOk()->assertSee('Papan Harapan')->assertDontSee('nonton dulu');
    }
}
