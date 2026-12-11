<?php

namespace App\Models;

use App\Support\Skd\Matematika;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Room latihan SKD. Alur tiap soal:
 *   soal (semua jawab / waktu habis / host tutup) → bahas (kunci + pembahasan + trik)
 *   → tiap N soal: klasemen (live score) → soal berikutnya … → selesai.
 * Host yang menekan "lanjut" dari bahas & klasemen, jadi semua bisa baca pembahasan dulu.
 */
class SkdRoom extends Model
{
    protected $table = 'skd_room';

    protected $guarded = [];

    protected $casts = [
        'pengaturan' => 'array',
        'soal_ids' => 'array',
        'fase_at' => 'datetime',
    ];

    public const PENGATURAN_BAWAAN = [
        'subtes' => ['TIU'],
        'kategori' => null,
        'jumlah' => 10,
        'waktu' => 0,          // detik per soal, 0 = tanpa batas waktu
        'klasemen_tiap' => 5,  // tampilkan live score tiap N soal, 0 = hanya di akhir
        'pembahasan' => true,
        'simulasi' => false,   // simulasi CAT CPNS: 110 soal, 100 menit total, aturan tetap
    ];

    public const MAKS_PEMAIN = 8; // satu karakter per orang, kita berdelapan

    /**
     * Try out TOEFL ITP, susunan tes resmi: Section 1 Listening 50 (Part A 30 percakapan pendek,
     * Part B/C 20 dari percakapan & talk panjang), Section 2 Structure 15 + Written Expression 25,
     * Section 3 Reading 50.
     */
    public const TRYOUT_TOEFL = ['Listening' => 50, 'Structure' => 15, 'Written Expression' => 25, 'Reading' => 50];

    public const JUMLAH_TRYOUT = 140;

    /** Simulasi CAT CPNS: susunan & waktu SKD asli (TWK 30 · TIU 35 · TKP 45 dalam 100 menit). */
    public const JUMLAH_SIMULASI = 110;

    public const WAKTU_SIMULASI = 100 * 60;

    /** Jatah Listening Part B + C (percakapan/talk panjang yang dipakai beberapa pertanyaan). */
    private const LISTENING_PANJANG = 20;

    /** Room ini simulasi CAT CPNS (aturan tetap, waktu total, tanpa jeda antarsoal)? */
    public function simulasi(): bool
    {
        return (bool) $this->atur('simulasi');
    }

    /** Room ini try out TOEFL lengkap (bukan latihan acak)? */
    public function tryout(): bool
    {
        return (array) $this->atur('subtes') === ['TOEFL'] && (int) $this->atur('jumlah') === self::JUMLAH_TRYOUT;
    }

    public function pemain(): HasMany
    {
        return $this->hasMany(SkdPemain::class, 'room_id');
    }

    /** Pemain yang masih di room (belum pencet "Keluar"). */
    public function aktif(): HasMany
    {
        return $this->pemain()->where('keluar', false);
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(SkdJawaban::class, 'room_id');
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(SkdPemain::class, 'host_id');
    }

    public function atur(string $kunci): mixed
    {
        return ($this->pengaturan ?? [])[$kunci] ?? self::PENGATURAN_BAWAAN[$kunci];
    }

    // ---------------------------------------------------------------- membuat room

    public static function buat(array $pengaturan): self
    {
        return self::create([
            'kode' => self::kodeBaru(),
            'pengaturan' => array_merge(self::PENGATURAN_BAWAAN, array_intersect_key($pengaturan, self::PENGATURAN_BAWAAN)),
        ]);
    }

    private static function kodeBaru(): string
    {
        $huruf = 'ABCDEFGHJKLMNPRSTUVWXYZ'; // tanpa I, O, Q biar nggak ketuker angka
        do {
            $kode = '';
            for ($i = 0; $i < 4; $i++) {
                $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
            }
        } while (self::query()->where('kode', $kode)->exists());

        return $kode;
    }

    /** Ambil soal acak (tanpa soal kembar); kalau lebih dari satu subtes, dibagi rata & diurutkan TWK → TIU → TKP seperti SKD. */
    public function pilihSoal(): array
    {
        if ($this->tryout()) {
            return $this->pilihSoalTryout();
        }

        $subtes = array_values(array_intersect(array_keys(SkdSoal::SUBTES), (array) $this->atur('subtes')));
        $jumlah = max(1, (int) $this->atur('jumlah'));
        $kategori = $this->atur('kategori');
        $ids = [];
        if ($this->simulasi()) {
            [$subtes, $kategori] = [array_keys(SkdSoal::SOAL_SKD), null];
        }

        foreach ($subtes as $i => $s) {
            $jatah = $this->simulasi()
                ? SkdSoal::SOAL_SKD[$s]
                : intdiv($jumlah, count($subtes)) + ($i < $jumlah % count($subtes) ? 1 : 0);
            // Satu wakil per isi soal (sidik) atau per kasus (kelompok), jadi soal kembar
            // maupun varian dari kasus yang sama nggak keluar dua kali dalam satu room
            $ids = array_merge($ids, SkdSoal::query()
                ->where('aktif', true)->where('subtes', $s)
                ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
                ->selectRaw('min(id) as id')->groupByRaw('coalesce(kelompok, sidik)')
                ->inRandomOrder()->limit($jatah)->pluck('id')->map(fn ($id) => (int) $id)->all());
        }

        return $ids;
    }

    /**
     * Soal try out TOEFL urut per bagian. Bacaan Reading dan percakapan panjang Listening diambil utuh
     * (semua pertanyaannya, berurutan) seperti tes aslinya; kelompoknya diacak sampai jatah terpenuhi.
     */
    private function pilihSoalTryout(): array
    {
        $ids = [];
        foreach (self::TRYOUT_TOEFL as $kategori => $jatah) {
            $soal = SkdSoal::query()->where('aktif', true)->where('subtes', 'TOEFL')->where('kategori', $kategori)
                ->orderBy('id')->get(['id', 'sidik', 'pertanyaan', 'naskah'])
                ->unique('sidik');

            if ($kategori === 'Reading') {
                $ids = array_merge($ids, self::isiPerKelompok(
                    $soal->groupBy(fn (SkdSoal $s) => md5((string) Matematika::pisahBacaan($s->pertanyaan)[0])), $jatah));
            } elseif ($kategori === 'Listening') {
                // Part A (percakapan pendek, satu soal) dulu, lalu Part B/C (satu percakapan/talk, beberapa soal)
                $kelompok = $soal->groupBy(fn (SkdSoal $s) => $s->kunciPercakapan());
                $panjang = self::isiPerKelompok($kelompok->filter(fn ($g) => $g->count() > 1), min(self::LISTENING_PANJANG, $jatah));
                $pendek = $kelompok->filter(fn ($g) => $g->count() === 1)->flatten(1)
                    ->shuffle()->take($jatah - count($panjang))->pluck('id')->all();
                $ids = array_merge($ids, $pendek, $panjang);
            } else {
                $ids = array_merge($ids, $soal->shuffle()->take($jatah)->sortBy('id')->pluck('id')->all());
            }
        }

        return array_map('intval', $ids);
    }

    /** Ambil kelompok soal utuh secara acak sampai jumlahnya sepas mungkin dengan jatah. */
    private static function isiPerKelompok(Collection $kelompok, int $jatah): array
    {
        $terbaik = [];
        for ($coba = 0; $coba < 30 && count($terbaik) < $jatah; $coba++) {
            $pilih = [];
            foreach ($kelompok->shuffle() as $g) {
                if (count($pilih) + $g->count() <= $jatah) {
                    $pilih = array_merge($pilih, $g->pluck('id')->all());
                }
            }
            if (count($pilih) > count($terbaik)) {
                $terbaik = $pilih;
            }
        }

        return $terbaik;
    }

    // ---------------------------------------------------------------- jalannya permainan

    public function jumlahSoal(): int
    {
        return count($this->soal_ids ?? []);
    }

    public function soalSekarang(): ?SkdSoal
    {
        $id = ($this->soal_ids ?? [])[$this->nomor] ?? null;

        return $id ? SkdSoal::query()->find($id) : null;
    }

    public function batasWaktu(): ?Carbon
    {
        if ($this->simulasi()) {
            $mulai = ($this->pengaturan ?? [])['mulai_at'] ?? null;

            return $this->status === 'main' && $this->fase === 'soal' && $mulai
                ? Carbon::parse($mulai)->addSeconds(self::WAKTU_SIMULASI)
                : null;
        }
        $detik = (int) $this->atur('waktu');

        return $this->status === 'main' && $this->fase === 'soal' && $detik > 0 && $this->fase_at
            ? $this->fase_at->copy()->addSeconds($detik)
            : null;
    }

    public function mulai(): bool
    {
        return $this->kunci(function (self $room) {
            if ($room->status !== 'lobi') {
                return false;
            }
            $ids = $room->pilihSoal();
            if (! $ids) {
                return false;
            }
            $room->update([
                'soal_ids' => $ids, 'status' => 'main', 'nomor' => 0, 'fase' => 'soal', 'fase_at' => now(),
                // Waktu simulasi dihitung total sejak tes dimulai
                'pengaturan' => [...($room->pengaturan ?? []), 'mulai_at' => now()->toIso8601String()],
            ]);

            return true;
        });
    }

    public function jawab(SkdPemain $pemain, string $huruf): ?SkdJawaban
    {
        $huruf = strtoupper($huruf);
        if (! in_array($huruf, SkdSoal::HURUF, true) || $pemain->room_id !== $this->id) {
            return null;
        }

        $jawaban = $this->kunci(function (self $room) use ($pemain, $huruf) {
            if ($room->status !== 'main' || $room->fase !== 'soal') {
                return null;
            }
            if (($batas = $room->batasWaktu()) && now()->greaterThan($batas)) {
                return null;
            }
            if (SkdJawaban::query()->where('pemain_id', $pemain->id)->where('nomor', $room->nomor)->exists()) {
                return null;
            }
            $soal = $room->soalSekarang();
            $skor = $soal->skorUntuk($huruf);
            $ms = (int) min(4_000_000_000, max(0, $room->fase_at->diffInMilliseconds(now())));

            $jawaban = SkdJawaban::create([
                'room_id' => $room->id, 'pemain_id' => $pemain->id, 'soal_id' => $soal->id,
                'nomor' => $room->nomor, 'pilihan' => $huruf, 'skor' => $skor, 'waktu_ms' => $ms,
            ]);
            $pemain->update([
                'skor' => $pemain->skor + $skor,
                'waktu_ms' => $pemain->waktu_ms + $ms,
                'beruntun' => $skor >= 5 ? $pemain->beruntun + 1 : 0,
            ]);

            return $jawaban;
        });

        if ($jawaban) {
            $this->refresh()->periksa();
        }

        return $jawaban;
    }

    /**
     * Dipanggil tiap polling.
     *  - Fase soal: tutup kalau waktu habis atau semua yang masih di room sudah jawab.
     *  - Jeda (pembahasan / live score): lanjut sendiri kalau semua yang masih di room sudah pencet "Siap".
     */
    public function periksa(): void
    {
        if ($this->status !== 'main') {
            return;
        }
        $aktif = $this->aktif()->pluck('id');

        if ($this->fase === 'soal') {
            $sudah = $this->jawaban()->where('nomor', $this->nomor)->whereIn('pemain_id', $aktif)->count();
            $habis = ($batas = $this->batasWaktu()) && now()->greaterThanOrEqualTo($batas);
            if ($habis || ($aktif->isNotEmpty() && $sudah >= $aktif->count())) {
                $this->tutupSoal();
            }

            return;
        }

        $siap = $this->aktif()->where('siap_di', $this->tandaJeda())->count();
        if ($aktif->isNotEmpty() && $siap >= $aktif->count()) {
            $this->lanjut($this->tandaJeda());
        }
    }

    /** Penanda jeda yang sedang berlangsung, mis. "3-bahas". Ganti soal/fase = penanda baru, jadi "siap" otomatis ter-reset. */
    public function tandaJeda(): string
    {
        return $this->nomor . '-' . $this->fase;
    }

    /** Pemain pencet "Siap lanjut" di pembahasan / live score. */
    public function siap(SkdPemain $pemain): void
    {
        if ($pemain->room_id !== $this->id || $this->status !== 'main' || $this->fase === 'soal') {
            return;
        }
        $pemain->update(['siap_di' => $this->tandaJeda(), 'keluar' => false]);
        $this->periksa();
    }

    /**
     * Pemain pencet "Keluar". Di lobi datanya dihapus (karakternya bebas lagi);
     * kalau sudah main, ditandai keluar saja supaya skornya tetap & bisa masuk lagi pakai karakter yang sama.
     * Kalau host yang keluar, mahkotanya pindah ke pemain lain yang masih di room.
     */
    public function keluar(SkdPemain $pemain): void
    {
        if ($pemain->room_id !== $this->id) {
            return;
        }
        $this->kunci(function (self $room) use ($pemain) {
            if ($room->status === 'lobi') {
                $pemain->delete();
            } else {
                $pemain->update(['keluar' => true, 'siap_di' => null]);
            }
            if ($room->host_id === $pemain->id) {
                $penerus = $room->aktif()->where('id', '!=', $pemain->id)->orderBy('id')->value('id');
                $room->update(['host_id' => $penerus ?? ($room->status === 'lobi' ? null : $pemain->id)]);
            }
        });
        $this->periksa();
    }

    /** Masuk lagi (mis. habis putus jaringan / ganti HP) pakai karakter yang sama. */
    public function masukLagi(SkdPemain $pemain): void
    {
        $this->kunci(function (self $room) use ($pemain) {
            $pemain->update(['keluar' => false]);
            if (! $room->host_id || ! $room->aktif()->whereKey($room->host_id)->exists()) {
                $room->update(['host_id' => $pemain->id]);
            }
        });
    }

    /** Pindah ke pembahasan. Yang belum jawab dapat 0 (dicatat kosong). */
    public function tutupSoal(): void
    {
        $this->kunci(function (self $room) {
            if ($room->status !== 'main' || $room->fase !== 'soal') {
                return;
            }
            $soal = $room->soalSekarang();
            $sudah = $room->jawaban()->where('nomor', $room->nomor)->pluck('pemain_id')->all();
            $penuh = (int) $room->atur('waktu') * 1000 ?: (int) $room->fase_at->diffInMilliseconds(now());
            foreach ($room->pemain()->whereNotIn('id', $sudah)->get() as $p) {
                SkdJawaban::create([
                    'room_id' => $room->id, 'pemain_id' => $p->id, 'soal_id' => $soal->id,
                    'nomor' => $room->nomor, 'pilihan' => null, 'skor' => 0, 'waktu_ms' => $penuh,
                ]);
                $p->update(['waktu_ms' => $p->waktu_ms + $penuh, 'beruntun' => 0]);
            }
            if (! $room->simulasi()) {
                $room->update(['fase' => 'bahas', 'fase_at' => now()]);

                return;
            }
            // Simulasi CAT: tanpa pembahasan di tengah, langsung soal berikutnya; waktu habis = tes selesai
            $habis = ($batas = $room->batasWaktu()) && now()->greaterThanOrEqualTo($batas);
            if ($habis || $room->nomor >= $room->jumlahSoal() - 1) {
                $room->update(['status' => 'selesai', 'fase' => 'klasemen', 'fase_at' => now()]);
            } else {
                $room->update(['nomor' => $room->nomor + 1, 'fase' => 'soal', 'fase_at' => now()]);
            }
        });
    }

    /**
     * Pindah dari jeda ke langkah berikutnya: tombol "Lanjut duluan" milik host, atau otomatis saat semua siap.
     * $dariJeda: kalau diisi, hanya lanjut bila room masih di jeda itu (biar dua polling barengan nggak loncat dua kali).
     */
    public function lanjut(?string $dariJeda = null): void
    {
        $this->kunci(function (self $room) use ($dariJeda) {
            if ($room->status !== 'main' || $room->fase === 'soal' || ($dariJeda && $room->tandaJeda() !== $dariJeda)) {
                return;
            }
            $terakhir = $room->nomor >= $room->jumlahSoal() - 1;
            $tiap = (int) $room->atur('klasemen_tiap');

            if ($room->fase === 'bahas' && $terakhir) {
                $room->update(['status' => 'selesai', 'fase' => 'klasemen', 'fase_at' => now()]);
            } elseif ($room->fase === 'bahas' && $tiap > 0 && ($room->nomor + 1) % $tiap === 0) {
                $room->update(['fase' => 'klasemen', 'fase_at' => now()]);
            } else {
                $room->update(['nomor' => $room->nomor + 1, 'fase' => 'soal', 'fase_at' => now()]);
            }
        });
    }

    // ---------------------------------------------------------------- klasemen

    /**
     * Klasemen sampai soal ke-$sampai (inklusif, 0-based). null = semua yang sudah dijawab.
     *
     * @return Collection<int, array{pemain: SkdPemain, skor: int, benar: int, waktu: int, posisi: int}>
     */
    public function klasemen(?int $sampai = null): Collection
    {
        $rekap = $this->jawaban()
            ->when($sampai !== null, fn ($q) => $q->where('nomor', '<=', $sampai))
            ->selectRaw('pemain_id, sum(skor) as skor, sum(case when skor >= 5 then 1 else 0 end) as benar, sum(waktu_ms) as waktu')
            ->groupBy('pemain_id')->get()->keyBy('pemain_id');

        return $this->pemain()->get()
            ->map(fn (SkdPemain $p) => [
                'pemain' => $p,
                'skor' => (int) ($rekap[$p->id]->skor ?? 0),
                'benar' => (int) ($rekap[$p->id]->benar ?? 0),
                'waktu' => (int) ($rekap[$p->id]->waktu ?? 0),
            ])
            ->sort(fn ($a, $b) => [$b['skor'], $a['waktu'], $a['pemain']->id] <=> [$a['skor'], $b['waktu'], $b['pemain']->id])
            ->values()
            ->map(fn ($baris, $i) => $baris + ['posisi' => $i + 1]);
    }

    /** Perubahan posisi dibanding klasemen sebelumnya (positif = naik). */
    public function perubahanPosisi(): array
    {
        $tiap = max(1, (int) $this->atur('klasemen_tiap') ?: $this->jumlahSoal());
        $sebelum = $this->nomor - $tiap;
        if ($sebelum < 0) {
            return [];
        }
        $lama = $this->klasemen($sebelum)->mapWithKeys(fn ($b) => [$b['pemain']->id => $b['posisi']]);

        return $this->klasemen($this->nomor)
            ->mapWithKeys(fn ($b) => [$b['pemain']->id => ($lama[$b['pemain']->id] ?? $b['posisi']) - $b['posisi']])
            ->all();
    }

    // ---------------------------------------------------------------- util

    /** Jalankan perubahan dengan baris room terkunci, supaya dua pemain nggak memajukan fase bersamaan. */
    private function kunci(callable $aksi): mixed
    {
        $hasil = DB::transaction(function () use ($aksi) {
            $room = self::query()->lockForUpdate()->findOrFail($this->id);

            return $aksi($room);
        });
        $this->refresh();

        return $hasil;
    }
}
