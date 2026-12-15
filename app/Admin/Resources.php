<?php

namespace App\Admin;

use App\Models\Award;
use App\Models\ChecklistItem;
use App\Models\GuestbookNote;
use App\Models\ItineraryItem;
use App\Models\Member;
use App\Models\Photo;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\QuizScore;
use App\Models\Receipt;
use App\Models\Setoran;
use App\Models\Setting;
use App\Models\GameKata;
use App\Models\SkdSoal;
use App\Models\Stop;
use App\Models\TimelineEntry;
use App\Models\Trip;
use Illuminate\Validation\Rule;

/**
 * Daftar data yang bisa diedit di halaman admin.
 *
 * Tiap resource: label, ikon, grup, query (closure), baru (atribut tetap saat membuat),
 * kolom (yang tampil di tabel), field (form), plus opsi bisa_tambah / bisa_ubah / bisa_hapus.
 * Resource dengan 'komponen' memakai editor khusus (struk) alih-alih tabel umum.
 * Tipe field: text, textarea, number, rupiah, date, datetime, select, checkbox, gambar.
 * Field gambar bisa diisi URL/path atau upload file; opsi 'folder' & 'awalan' mengatur lokasi simpannya.
 */
class Resources
{
    public static function all(): array
    {
        return self::nextTrip() + self::scrapbook() + self::latihanSkd() + self::gameKumpul();
    }

    public static function find(string $key): ?array
    {
        $r = self::all()[$key] ?? null;

        return $r ? $r + [
            'key' => $key, 'bisa_tambah' => true, 'bisa_ubah' => true, 'bisa_hapus' => true,
            'butuh_trip' => false, 'komponen' => null, 'cari' => null, 'catatan' => null, 'label_kolom' => [], 'baru' => null, 'setelah_simpan' => null,
            'grup_baris' => null, 'format' => [], 'per_halaman' => 50,
            'urut_pratinjau' => ['urutan'], 'pratinjau_extra' => null, 'pratinjau_konteks' => null,
        ] : null;
    }

    /** Dipakai di banyak tempat dalam satu halaman admin; cukup ditanya ke database sekali per request. */
    public static function tripId(): ?int
    {
        return once(fn () => Trip::next()?->id);
    }

    /** Struk estimasi milik trip aktif (dibuat otomatis kalau belum ada). */
    public static function receiptId(): ?int
    {
        $trip = Trip::next();
        if (! $trip) {
            return null;
        }

        return ($trip->receipt ?? $trip->receipt()->create([
            'judul' => $trip->judul, 'toko' => '8 KEPALA, 1 ARAH', 'alamat' => 'Jl. Wacana No. 8, Grup WA',
            'nomor' => 'EST-' . str_pad((string) $trip->id, 3, '0', STR_PAD_LEFT), 'periode' => 'Rencana',
            'kasir' => 'Bendahara', 'jumlah_orang' => Member::query()->count() ?: 8,
        ]))->id;
    }

    private static function f(string $label, string $tipe = 'text', array $aturan = ['nullable'], array $lain = []): array
    {
        return ['label' => $label, 'tipe' => $tipe, 'aturan' => $aturan] + $lain;
    }

    private static function anggotaOpsi(): \Closure
    {
        return fn () => Member::query()->orderBy('urutan')->pluck('name', 'id')->all();
    }

    /** Field untuk titik di peta (jejak & rencana). */
    private static function fieldTitik(): array
    {
        return [
            'urutan' => self::f('Urutan', 'number', ['required', 'integer', 'min:0']),
            'nama' => self::f('Nama tempat', 'text', ['required', 'string', 'max:120']),
            'daerah' => self::f('Daerah', 'text', ['required', 'string', 'max:120']),
            'lat' => self::f('Latitude', 'number', ['required', 'numeric', 'between:-90,90'], ['step' => 'any', 'bantuan' => 'Terisi otomatis dari link Maps / peta di atas']),
            'lng' => self::f('Longitude', 'number', ['required', 'numeric', 'between:-180,180'], ['step' => 'any', 'bantuan' => 'Terisi otomatis juga']),
            'tanggal_label' => self::f('Label waktu', 'text', ['required', 'string', 'max:60'], ['bantuan' => 'mis. Hari 2 • Siang']),
            'catatan' => self::f('Catatan', 'textarea', ['required', 'string', 'max:500']),
            'foto' => self::f('Foto', 'gambar', ['nullable', 'string', 'max:500'], ['folder' => 'peta']),
            'titik_awal' => self::f('Titik kumpul (pin ★)', 'checkbox', ['boolean']),
        ];
    }

    private static function nextTrip(): array
    {
        return [
            'trip' => [
                'label' => 'Trip', 'ikon' => '✈️', 'grup' => 'Next Trip',
                'catatan' => 'Trip yang dicentang "Trip berikutnya" tampil di halaman /next-trip (hanya boleh satu).',
                'query' => fn () => Trip::query()->orderByDesc('berangkat_at'),
                'urut_pratinjau' => ['-berangkat_at'],
                'pratinjau_konteks' => fn () => ['penumpang' => Member::query()->count()],
                'kolom' => ['judul', 'tujuan', 'berangkat_at', 'is_next'],
                'field' => [
                    'judul' => self::f('Judul', 'text', ['required', 'string', 'max:80']),
                    'kendaraan' => self::f('Kendaraan', 'select', ['required', Rule::in(array_keys(Trip::KENDARAAN))], [
                        'opsi' => fn () => array_map(fn ($k) => $k[1] . ' ' . $k[2], Trip::KENDARAAN), 'default' => 'pesawat',
                        'bantuan' => 'Ikon di boarding pass',
                    ]),
                    'maskapai' => self::f('Nama "maskapai"', 'text', ['required', 'string', 'max:60'], ['default' => '8 KEPALA AIR']),
                    'asal' => self::f('Kota asal', 'text', ['required', 'string', 'max:60']),
                    'kode_asal' => self::f('Kode asal', 'text', ['required', 'string', 'max:4'], ['bantuan' => 'mis. JKT']),
                    'tujuan' => self::f('Tujuan', 'text', ['required', 'string', 'max:60']),
                    'kode_tujuan' => self::f('Kode tujuan', 'text', ['required', 'string', 'max:4']),
                    'berangkat_at' => self::f('Berangkat', 'datetime', ['required', 'date']),
                    'pulang_at' => self::f('Pulang', 'datetime', ['nullable', 'date', 'after:data.berangkat_at']),
                    'hitung_dari' => self::f('Mulai hitung mundur', 'datetime', ['required', 'date', 'before:data.berangkat_at'], ['bantuan' => 'Titik 0% di progress bar']),
                    'zona_waktu' => self::f('Zona waktu tujuan', 'select', ['required', Rule::in(['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'])], [
                        'opsi' => fn () => ['Asia/Jakarta' => 'WIB', 'Asia/Makassar' => 'WITA', 'Asia/Jayapura' => 'WIT'],
                        'default' => 'Asia/Jakarta', 'bantuan' => 'Dipakai untuk jam di itinerary',
                    ]),
                    'gate' => self::f('Gate', 'text', ['nullable', 'string', 'max:60']),
                    'catatan' => self::f('Catatan', 'textarea', ['nullable', 'string', 'max:500']),
                    'is_next' => self::f('Trip berikutnya', 'checkbox', ['boolean'], ['default' => true]),
                ],
                'setelah_simpan' => function (Trip $trip) {
                    if ($trip->is_next) {
                        Trip::query()->whereKeyNot($trip->id)->update(['is_next' => false]);
                    }
                },
            ],
            'itinerary' => [
                'label' => 'Itinerary', 'ikon' => '🗓️', 'grup' => 'Next Trip', 'butuh_trip' => true,
                'catatan' => 'Jam ditulis dalam zona waktu tujuan trip (lihat menu Trip).',
                'query' => fn () => ItineraryItem::query()->with('trip')->where('trip_id', self::tripId())->orderBy('mulai_at'),
                'urut_pratinjau' => ['mulai_at'],
                'pratinjau_konteks' => fn () => ['berangkat' => Trip::query()->find(self::tripId())?->berangkat_at?->toDateString()],
                'baru' => fn () => ['trip_id' => self::tripId()],
                'kolom' => ['mulai_at', 'ikon', 'judul', 'lokasi'],
                'label_kolom' => ['mulai_at' => 'Jam'],
                // Daftar dikelompokkan per hari (Hari 1, Hari 2, …) dihitung dari tanggal berangkat trip.
                'grup_baris' => function (ItineraryItem $a): string {
                    $tgl = $a->mulaiLokal();
                    $hari = (int) \Carbon\CarbonImmutable::parse($a->trip->berangkat_at->toDateString())->diffInDays(\Carbon\CarbonImmutable::parse($tgl->toDateString()), false) + 1;

                    return ($hari >= 1 ? "Hari {$hari} • " : '') . $tgl->locale('id')->translatedFormat('l, j F Y');
                },
                'format' => ['mulai_at' => fn (ItineraryItem $a) => $a->mulaiLokal()->format('H.i') . ($a->selesai_at ? '–' . $a->selesaiLokal()->format('H.i') : '')],
                'per_halaman' => 200,
                'field' => [
                    'mulai_at' => self::f('Mulai', 'datetime', ['required', 'date']),
                    'selesai_at' => self::f('Selesai', 'datetime', ['nullable', 'date', 'after:data.mulai_at']),
                    'ikon' => self::f('Ikon (emoji)', 'text', ['required', 'string', 'max:16'], ['default' => '📍']),
                    'judul' => self::f('Acara', 'text', ['required', 'string', 'max:120']),
                    'lokasi' => self::f('Lokasi', 'text', ['nullable', 'string', 'max:120']),
                    'catatan' => self::f('Catatan', 'text', ['nullable', 'string', 'max:255']),
                ],
            ],
            'rencana' => [
                'label' => 'Rencana Tujuan', 'ikon' => '📍', 'grup' => 'Next Trip', 'butuh_trip' => true,
                'query' => fn () => Stop::query()->where('trip_id', self::tripId())->orderBy('urutan'),
                'baru' => fn () => ['trip_id' => self::tripId()],
                'kolom' => ['urutan', 'nama', 'daerah', 'tanggal_label'],
                'field' => self::fieldTitik(),
            ],
            'checklist' => [
                'label' => 'Checklist', 'ikon' => '✅', 'grup' => 'Next Trip', 'butuh_trip' => true,
                'query' => fn () => ChecklistItem::query()->where('trip_id', self::tripId())->orderBy('urutan'),
                'baru' => fn () => ['trip_id' => self::tripId()],
                'kolom' => ['urutan', 'label', 'done'],
                'field' => [
                    'urutan' => self::f('Urutan', 'number', ['required', 'integer', 'min:0']),
                    'label' => self::f('Tugas', 'text', ['required', 'string', 'max:120']),
                    'done' => self::f('Sudah beres', 'checkbox', ['boolean']),
                ],
            ],
            'voting' => [
                'label' => 'Voting', 'ikon' => '🗳️', 'grup' => 'Next Trip',
                'catatan' => 'Pilihan jawaban diatur di menu "Pilihan Voting". Voting tanpa trip tampil sebagai voting umum.',
                'query' => fn () => Poll::query()->withCount('votes')->orderByRaw('trip_id is null')->orderBy('urutan'),
                'pratinjau_konteks' => fn () => ['opsi' => PollOption::query()->withCount('votes')->orderBy('urutan')->get()
                    ->groupBy('poll_id')->map(fn ($g) => $g->map(fn ($o) => ['label' => $o->label, 'suara' => $o->votes_count])->values())],
                'kolom' => ['pertanyaan', 'trip_id', 'votes_count', 'ditutup'],
                'label_kolom' => ['votes_count' => 'Suara'],
                'field' => [
                    'pertanyaan' => self::f('Pertanyaan', 'text', ['required', 'string', 'max:160']),
                    'deskripsi' => self::f('Keterangan', 'text', ['nullable', 'string', 'max:255']),
                    'trip_id' => self::f('Untuk trip', 'select', ['nullable', Rule::exists('trips', 'id')], [
                        'opsi' => fn () => ['' => '— Umum —'] + Trip::query()->orderByDesc('berangkat_at')->pluck('judul', 'id')->all(),
                        'default' => fn () => self::tripId(),
                    ]),
                    'urutan' => self::f('Urutan', 'number', ['required', 'integer', 'min:0'], ['default' => 1]),
                    'ditutup' => self::f('Ditutup (tidak bisa vote lagi)', 'checkbox', ['boolean']),
                ],
            ],
            'opsi-voting' => [
                'label' => 'Pilihan Voting', 'ikon' => '☑️', 'grup' => 'Next Trip',
                'query' => fn () => PollOption::query()->withCount('votes')->orderBy('poll_id')->orderBy('urutan'),
                'urut_pratinjau' => ['poll_id', 'urutan'],
                'pratinjau_extra' => fn (PollOption $o) => ['_suara' => $o->votes_count],
                'kolom' => ['poll_id', 'label', 'votes_count'],
                'label_kolom' => ['votes_count' => 'Suara'],
                'field' => [
                    'poll_id' => self::f('Voting', 'select', ['required', Rule::exists('polls', 'id')], [
                        'opsi' => fn () => Poll::query()->orderBy('urutan')->pluck('pertanyaan', 'id')->all(),
                    ]),
                    'label' => self::f('Pilihan', 'text', ['required', 'string', 'max:120']),
                    'keterangan' => self::f('Keterangan', 'text', ['nullable', 'string', 'max:160']),
                    'urutan' => self::f('Urutan', 'number', ['required', 'integer', 'min:0'], ['default' => 1]),
                ],
            ],
            'struk-estimasi' => [
                'label' => 'Struk Estimasi', 'ikon' => '🧾', 'grup' => 'Next Trip', 'komponen' => 'estimasi',
            ],
            'setoran' => [
                'label' => 'Setoran Kas', 'ikon' => '💸', 'grup' => 'Next Trip', 'butuh_trip' => true,
                'catatan' => 'Kosongkan anggota untuk saldo awal (mis. sisa kas trip sebelumnya).',
                'query' => fn () => Setoran::query()->where('trip_id', self::tripId())->latest('disetor_at')->latest('id'),
                'urut_pratinjau' => ['-disetor_at'],
                'baru' => fn () => ['trip_id' => self::tripId()],
                'kolom' => ['disetor_at', 'member_id', 'jumlah', 'catatan'],
                'field' => [
                    'member_id' => self::f('Anggota', 'select', ['nullable', Rule::exists('members', 'id')], [
                        'opsi' => fn () => ['' => '— Saldo awal —'] + Member::query()->orderBy('urutan')->pluck('name', 'id')->all(),
                    ]),
                    'jumlah' => self::f('Jumlah (Rp)', 'rupiah', ['required', 'integer', 'min:1', 'max:1000000000']),
                    'disetor_at' => self::f('Tanggal setor', 'date', ['required', 'date'], ['default' => fn () => today()->toDateString()]),
                    'catatan' => self::f('Catatan', 'text', ['nullable', 'string', 'max:120']),
                ],
            ],
        ];
    }

    private static function latihanSkd(): array
    {
        $teks = fn (string $label, bool $wajib = true) => self::f($label, 'textarea', [$wajib ? 'required' : 'nullable', 'string', 'max:2000']);

        return [
            'skd-soal' => [
                'label' => 'Bank Soal SKD', 'ikon' => '📚', 'grup' => 'Latihan SKD',
                'catatan' => 'Soal untuk halaman Latihan SKD. TWK/TIU/TOEFL pakai kunci jawaban (benar = 5). TKP pakai skor tiap opsi, format "A:3, B:1, C:5, D:4, E:2". Soal TOEFL boleh 3–4 opsi (D/E dikosongkan); bacaan ditulis di atas pertanyaan, dipisah baris "---". Garis bawah: __kata__. Impor massal dari Excel: php artisan skd:impor file.xlsx',
                'query' => fn () => SkdSoal::query()->orderBy('subtes')->orderBy('id'),
                'per_halaman' => 15,
                'urut_pratinjau' => ['subtes'],
                'cari' => ['pertanyaan', 'kategori', 'kode'],
                'kolom' => ['kode', 'subtes', 'kategori', 'pertanyaan', 'aktif'],
                'field' => [
                    'subtes' => self::f('Subtes', 'select', ['required', Rule::in(array_keys(SkdSoal::SUBTES))], [
                        'opsi' => fn () => array_combine(array_keys(SkdSoal::SUBTES), array_keys(SkdSoal::SUBTES)), 'default' => 'TIU',
                    ]),
                    'kategori' => self::f('Kategori', 'text', ['required', 'string', 'max:80'], ['bantuan' => 'mis. Numerik - Deret Angka']),
                    'pertanyaan' => self::f('Pertanyaan', 'textarea', ['required', 'string', 'max:8000']),
                    'naskah' => self::f('Naskah audio (TOEFL Listening)', 'textarea', ['nullable', 'string', 'max:6000'], [
                        'bantuan' => 'Dibacakan suara, tidak terlihat sebelum menjawab. Satu baris per pembicara: "M: …" pria, "W: …" wanita, "N: …" narator (mis. pertanyaannya). Kosongkan untuk soal biasa.',
                    ]),
                    'opsi_a' => $teks('Opsi A'),
                    'opsi_b' => $teks('Opsi B'),
                    'opsi_c' => $teks('Opsi C'),
                    'opsi_d' => self::f('Opsi D', 'textarea', ['nullable', 'required_unless:data.subtes,TOEFL', 'string', 'max:2000']),
                    'opsi_e' => self::f('Opsi E', 'textarea', ['nullable', 'required_unless:data.subtes,TOEFL', 'string', 'max:2000']),
                    'kunci' => self::f('Kunci (TWK/TIU/TOEFL)', 'select', ['nullable', 'required_unless:data.subtes,TKP', Rule::in(SkdSoal::HURUF)], [
                        'opsi' => fn () => ['' => '— (TKP)'] + array_combine(SkdSoal::HURUF, SkdSoal::HURUF),
                    ]),
                    'skor_tkp' => self::f('Skor tiap opsi (TKP)', 'text', ['nullable', 'required_if:data.subtes,TKP', 'regex:/^\s*([A-E]\s*:\s*[1-5]\s*,?\s*){5}$/i'], ['bantuan' => 'A:3, B:1, C:5, D:4, E:2']),
                    'pembahasan' => $teks('Pembahasan / cara mengerjakan', false),
                    'trik' => $teks('Tips & trik cepat', false),
                    'kode' => self::f('Kode soal', 'text', ['nullable', 'string', 'max:20']),
                    'aktif' => self::f('Aktif (ikut keluar di latihan)', 'checkbox', ['boolean'], ['default' => true]),
                ],
            ],
        ];
    }

    private static function gameKumpul(): array
    {
        return [
            'game-kata' => [
                'label' => 'Bank Kata Game', 'ikon' => '🎮', 'grup' => 'Game Kumpul',
                'catatan' => 'Penyusup: isi Kata dan Kata pasangan yang mirip tapi beda (mis. Bakso / Mie Ayam); mana yang jadi kata warga diacak tiap main. Tebak Gaya: cukup isi Kata (kegiatan, pekerjaan, hewan, benda yang gampang diperagakan). Truth or Dare: tulis pertanyaan (Truth) atau tantangan (Dare) di kolom Kata.',
                'query' => fn () => GameKata::query()->orderBy('jenis')->orderBy('kategori')->orderBy('kata'),
                'per_halaman' => 30,
                'urut_pratinjau' => ['jenis'],
                'cari' => ['kata', 'kata_lain', 'kategori'],
                'kolom' => ['jenis', 'kategori', 'kata', 'kata_lain', 'aktif'],
                'field' => [
                    'jenis' => self::f('Game', 'select', ['required', Rule::in(array_keys(GameKata::JENIS))], [
                        'opsi' => fn () => GameKata::JENIS, 'default' => 'penyusup',
                    ]),
                    'kategori' => self::f('Kategori', 'text', ['nullable', 'string', 'max:40'], ['bantuan' => 'mis. Makanan, Tempat, Kegiatan']),
                    'kata' => self::f('Kata / pertanyaan / tantangan', 'text', ['required', 'string', 'max:255']),
                    'kata_lain' => self::f('Kata pasangan (Penyusup)', 'text', ['nullable', 'required_if:data.jenis,penyusup', 'string', 'max:80'], ['bantuan' => 'Wajib untuk Penyusup, kosongkan untuk Tebak Gaya']),
                    'aktif' => self::f('Aktif (ikut keluar di game)', 'checkbox', ['boolean'], ['default' => true]),
                ],
            ],
        ];
    }

    private static function scrapbook(): array
    {
        return [
            'anggota' => [
                'label' => 'Anggota', 'ikon' => '👋', 'grup' => 'Scrapbook', 'bisa_hapus' => false,
                'query' => fn () => Member::query()->orderBy('urutan'),
                'kolom' => ['urutan', 'avatar', 'name', 'nickname'],
                'field' => [
                    'urutan' => self::f('Urutan', 'number', ['required', 'integer', 'min:0']),
                    'name' => self::f('Nama', 'text', ['required', 'string', 'max:40']),
                    'nickname' => self::f('Julukan', 'text', ['required', 'string', 'max:80']),
                    'habit' => self::f('Kebiasaan', 'text', ['required', 'string', 'max:160']),
                    'bio' => self::f('Bio', 'textarea', ['required', 'string', 'max:600']),
                    'quote' => self::f('Quote', 'text', ['required', 'string', 'max:160']),
                    'fun_fact' => self::f('Fun fact', 'text', ['required', 'string', 'max:200']),
                    'avatar' => self::f('Foto', 'gambar', ['required', 'string', 'max:500'], ['folder' => 'anggota', 'bantuan' => 'Upload foto, atau isi path di public/ (mis. images/anggota/anggota1.jpg) / URL']),
                    'avatar_fallback' => self::f('Foto cadangan (URL)', 'text', ['nullable', 'string', 'max:500']),
                ],
            ],
            'award' => [
                'label' => 'Award', 'ikon' => '🏆', 'grup' => 'Scrapbook',
                'query' => fn () => Award::query()->orderBy('urutan'),
                'pratinjau_konteks' => fn () => ['avatar' => Member::query()->get()->mapWithKeys(fn ($m) => [$m->id => $m->avatarUrl()])],
                'kolom' => ['urutan', 'ikon', 'kategori', 'member_id'],
                'field' => [
                    'urutan' => self::f('Urutan', 'number', ['required', 'integer', 'min:0']),
                    'ikon' => self::f('Ikon (emoji)', 'text', ['required', 'string', 'max:16']),
                    'kategori' => self::f('Kategori', 'text', ['required', 'string', 'max:80']),
                    'member_id' => self::f('Pemenang', 'select', ['required', Rule::exists('members', 'id')], ['opsi' => self::anggotaOpsi()]),
                    'alasan' => self::f('Alasan', 'textarea', ['required', 'string', 'max:300']),
                ],
            ],
            'jejak' => [
                'label' => 'Peta Jejak', 'ikon' => '🗺️', 'grup' => 'Scrapbook',
                'catatan' => 'Tempat yang sudah dikunjungi (peta di landing page).',
                'query' => fn () => Stop::query()->dikunjungi()->orderBy('urutan'),
                'kolom' => ['urutan', 'nama', 'daerah', 'tanggal_label'],
                'field' => self::fieldTitik(),
            ],
            'foto' => [
                'label' => 'Foto Galeri', 'ikon' => '📸', 'grup' => 'Scrapbook',
                'catatan' => 'Foto juga bisa ditambah lewat tombol "Tambah Foto dari HP" di galeri. Menghapus foto upload juga menghapus file-nya.',
                'query' => fn () => Photo::query()->orderBy('urutan')->orderByDesc('id'),
                'kolom' => ['image', 'title', 'tab', 'tempat', 'credit'],
                'field' => [
                    'image' => self::f('Foto', 'gambar', ['required', 'string', 'max:500'], ['folder' => Photo::FOLDER, 'awalan' => '']),
                    'title' => self::f('Judul', 'text', ['required', 'string', 'max:60']),
                    'tab' => self::f('Kategori', 'select', ['required', Rule::in(array_keys(Photo::TABS))], [
                        'opsi' => fn () => array_combine(array_keys(Photo::TABS), array_keys(Photo::TABS)),
                    ]),
                    'tempat' => self::f('Tempat', 'text', ['nullable', 'string', 'max:80'], ['bantuan' => 'Jadi filter tempat di galeri. Tulis persis sama untuk foto di tempat yang sama, mis. Garassi Kopi']),
                    'handnote' => self::f('Catatan tangan', 'text', ['required', 'string', 'max:80']),
                    'credit' => self::f('Difoto oleh', 'text', ['required', 'string', 'max:40']),
                    'date_label' => self::f('Label tanggal', 'text', ['required', 'string', 'max:40'], ['default' => fn () => now()->locale('id')->translatedFormat('j M Y')]),
                    'story' => self::f('Cerita', 'textarea', ['nullable', 'string', 'max:600']),
                    'urutan' => self::f('Urutan (kecil = di depan)', 'number', ['required', 'integer', 'min:0'], ['default' => 0]),
                ],
            ],
            'momen' => [
                'label' => 'Momen Receh', 'ikon' => '🤣', 'grup' => 'Scrapbook',
                'catatan' => 'Kejadian konyol selama trip. Kosongkan tersangka kalau belum ada yang ngaku.',
                'query' => fn () => TimelineEntry::query()->orderBy('urutan'),
                'pratinjau_konteks' => fn () => ['avatar' => Member::query()->get()->mapWithKeys(fn ($m) => [$m->id => $m->avatarUrl()])],
                'kolom' => ['urutan', 'ikon', 'title', 'member_id'],
                'field' => [
                    'urutan' => self::f('Urutan', 'number', ['required', 'integer', 'min:0']),
                    'ikon' => self::f('Ikon (emoji)', 'text', ['required', 'string', 'max:16'], ['default' => '🤣']),
                    'day_label' => self::f('Label waktu', 'text', ['required', 'string', 'max:40'], ['bantuan' => 'mis. HARI 2 • SIANG BOLONG']),
                    'title' => self::f('Judul momen', 'text', ['required', 'string', 'max:120']),
                    'description' => self::f('Ceritanya', 'textarea', ['required', 'string', 'max:600']),
                    'member_id' => self::f('Tersangka', 'select', ['nullable', Rule::exists('members', 'id')], [
                        'opsi' => fn () => ['' => '— Belum ada yang ngaku —'] + Member::query()->orderBy('urutan')->pluck('name', 'id')->all(),
                    ]),
                ],
            ],
            'struk-trip' => [
                'label' => 'Struk Trip', 'ikon' => '🧾', 'grup' => 'Scrapbook', 'komponen' => 'trip',
            ],
            'buku-tamu' => [
                'label' => 'Buku Tamu', 'ikon' => '✍️', 'grup' => 'Scrapbook', 'bisa_tambah' => false,
                'query' => fn () => GuestbookNote::query()->latest(),
                'urut_pratinjau' => [],
                'pratinjau_extra' => fn (GuestbookNote $n) => ['_warna' => $n->color, '_waktu' => $n->created_at?->diffForHumans()],
                'kolom' => ['created_at', 'author', 'title', 'message'],
                'field' => [
                    'author' => self::f('Penulis', 'text', ['required', 'string', 'max:60']),
                    'title' => self::f('Judul', 'text', ['required', 'string', 'max:80']),
                    'message' => self::f('Pesan', 'textarea', ['required', 'string', 'max:500']),
                ],
            ],
            'skor-kuis' => [
                'label' => 'Skor Kuis', 'ikon' => '🧠', 'grup' => 'Scrapbook', 'bisa_tambah' => false, 'bisa_ubah' => false,
                'catatan' => 'Hapus nama yang aneh-aneh dari papan skor.',
                'query' => fn () => QuizScore::query()->peringkat(),
                'kolom' => ['nama', 'skor', 'durasi_detik', 'created_at'],
                'label_kolom' => ['durasi_detik' => 'Detik'],
                'field' => [],
            ],
            'pengaturan' => [
                'label' => 'Teks Situs', 'ikon' => '⚙️', 'grup' => 'Scrapbook', 'bisa_tambah' => false, 'bisa_hapus' => false,
                'catatan' => 'Teks-teks yang tampil di situs (judul geng, hero, struk, footer).',
                'query' => fn () => Setting::query()->orderBy('key'),
                'urut_pratinjau' => [],
                'pratinjau_extra' => fn (Setting $x) => ['_nama' => $x->nama],
                'kolom' => ['nama', 'value'],
                'label_kolom' => ['nama' => 'Bagian', 'value' => 'Isi'],
                'field' => [
                    'value' => self::f('Isi', 'textarea', ['nullable', 'string', 'max:1000']),
                ],
            ],
        ];
    }
}
