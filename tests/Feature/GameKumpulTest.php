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

    public function test_hanya_host_yang_bisa_mulai_dan_lanjut(): void
    {
        [$room, [$hanif, $layali]] = $this->room('penyusup', 3);
        session(['skd.token' => 'hp-layali', "game.pemain.{$room->id}" => $layali->id]);
        $layali->update(['sesi' => 'hp-layali']);
        Livewire::test(Main::class, ['room' => $room])->call('mulai')->assertForbidden();
        Livewire::test(Main::class, ['room' => $room])->call('lanjut')->assertForbidden();
        $this->assertSame('lobi', $room->fresh()->status);
    }
}
