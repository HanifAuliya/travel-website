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
use App\Models\ReceiptLine;
use App\Models\Setoran;
use App\Models\Setting;
use App\Models\Stop;
use App\Models\TimelineEntry;
use App\Models\Trip;
use Illuminate\Validation\Rule;

/**
 * Daftar data yang bisa diedit di halaman admin.
 *
 * Tiap resource: label, ikon, grup, query (closure), baru (atribut tetap saat membuat),
 * kolom (yang tampil di tabel), field (form), plus opsi bisa_tambah / bisa_ubah / bisa_hapus.
 * Tipe field: text, textarea, number, rupiah, date, datetime, select, checkbox, gambar.
 * Field gambar bisa diisi URL/path atau upload file; opsi 'folder' & 'awalan' mengatur lokasi simpannya.
 */
class Resources
{
    public static function all(): array
    {
        return self::nextTrip() + self::scrapbook();
    }

    public static function find(string $key): ?array
    {
        $r = self::all()[$key] ?? null;

        return $r ? $r + [
            'key' => $key, 'bisa_tambah' => true, 'bisa_ubah' => true, 'bisa_hapus' => true,
            'butuh_trip' => false, 'catatan' => null, 'label_kolom' => [], 'baru' => null, 'setelah_simpan' => null,
        ] : null;
    }

    public static function tripId(): ?int
    {
        return Trip::next()?->id;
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
            'lat' => self::f('Latitude', 'number', ['required', 'numeric', 'between:-90,90'], ['step' => 'any', 'bantuan' => 'Klik kanan di Google Maps → angka pertama']),
            'lng' => self::f('Longitude', 'number', ['required', 'numeric', 'between:-180,180'], ['step' => 'any', 'bantuan' => 'Angka kedua']),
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
                'kolom' => ['judul', 'tujuan', 'berangkat_at', 'is_next'],
                'field' => [
                    'judul' => self::f('Judul', 'text', ['required', 'string', 'max:80']),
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
                'query' => fn () => ItineraryItem::query()->where('trip_id', self::tripId())->orderBy('mulai_at'),
                'baru' => fn () => ['trip_id' => self::tripId()],
                'kolom' => ['mulai_at', 'ikon', 'judul', 'lokasi'],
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
                'label' => 'Struk Estimasi', 'ikon' => '🧾', 'grup' => 'Next Trip', 'butuh_trip' => true,
                'bisa_tambah' => false, 'bisa_hapus' => false,
                'catatan' => 'Kepala & penutup struk. Rincian biaya diatur di menu "Biaya Estimasi".',
                'query' => fn () => Receipt::query()->whereKey(self::receiptId()),
                'kolom' => ['nomor', 'periode', 'kasir', 'jumlah_orang'],
                'field' => [
                    'judul' => self::f('Judul', 'text', ['required', 'string', 'max:60']),
                    'toko' => self::f('Nama "toko"', 'text', ['required', 'string', 'max:60']),
                    'alamat' => self::f('Alamat', 'text', ['required', 'string', 'max:120']),
                    'nomor' => self::f('No. struk', 'text', ['required', 'string', 'max:30']),
                    'periode' => self::f('Periode', 'text', ['required', 'string', 'max:60']),
                    'kasir' => self::f('Kasir', 'text', ['required', 'string', 'max:60']),
                    'jumlah_orang' => self::f('Jumlah orang (pembagi patungan)', 'number', ['required', 'integer', 'min:1', 'max:50']),
                    'pesan' => self::f('Pesan penutup', 'textarea', ['nullable', 'string', 'max:300']),
                ],
            ],
            'biaya' => [
                'label' => 'Biaya Estimasi', 'ikon' => '💰', 'grup' => 'Next Trip', 'butuh_trip' => true,
                'query' => fn () => ReceiptLine::query()->where('receipt_id', self::receiptId())->where('jenis', 'pengeluaran')->orderBy('urutan'),
                'baru' => fn () => ['receipt_id' => self::receiptId(), 'jenis' => 'pengeluaran'],
                'kolom' => ['urutan', 'item', 'harga'],
                'field' => [
                    'urutan' => self::f('Urutan', 'number', ['required', 'integer', 'min:0']),
                    'item' => self::f('Pos biaya', 'text', ['required', 'string', 'max:60']),
                    'harga' => self::f('Perkiraan (Rp)', 'rupiah', ['required', 'integer', 'min:0', 'max:1000000000']),
                ],
            ],
            'statistik-estimasi' => [
                'label' => 'Baris Rencana (Struk)', 'ikon' => '📊', 'grup' => 'Next Trip', 'butuh_trip' => true,
                'query' => fn () => ReceiptLine::query()->where('receipt_id', self::receiptId())->where('jenis', 'statistik')->orderBy('urutan'),
                'baru' => fn () => ['receipt_id' => self::receiptId(), 'jenis' => 'statistik'],
                'kolom' => ['urutan', 'item', 'qty', 'satuan'],
                'field' => [
                    'urutan' => self::f('Urutan', 'number', ['required', 'integer', 'min:0']),
                    'item' => self::f('Baris', 'text', ['required', 'string', 'max:60']),
                    'qty' => self::f('Angka', 'text', ['required', 'string', 'max:20']),
                    'satuan' => self::f('Satuan', 'text', ['nullable', 'string', 'max:20']),
                ],
            ],
            'setoran' => [
                'label' => 'Setoran Kas', 'ikon' => '💸', 'grup' => 'Next Trip', 'butuh_trip' => true,
                'catatan' => 'Kosongkan anggota untuk saldo awal (mis. sisa kas trip sebelumnya).',
                'query' => fn () => Setoran::query()->where('trip_id', self::tripId())->latest('disetor_at')->latest('id'),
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
                'kolom' => ['image', 'title', 'tab', 'credit'],
                'field' => [
                    'image' => self::f('Foto', 'gambar', ['required', 'string', 'max:500'], ['folder' => Photo::FOLDER, 'awalan' => '']),
                    'title' => self::f('Judul', 'text', ['required', 'string', 'max:60']),
                    'tab' => self::f('Kategori', 'select', ['required', Rule::in(array_keys(Photo::TABS))], [
                        'opsi' => fn () => array_combine(array_keys(Photo::TABS), array_keys(Photo::TABS)),
                    ]),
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
                'label' => 'Struk Trip', 'ikon' => '🧾', 'grup' => 'Scrapbook',
                'catatan' => 'Struk trip yang sudah lewat. Landing page menampilkan struk paling baru. Rincian diatur di menu "Rincian Struk Trip".',
                'query' => fn () => Receipt::query()->selesai()->latest('id'),
                'kolom' => ['judul', 'nomor', 'periode', 'kas_terkumpul'],
                'field' => [
                    'judul' => self::f('Judul', 'text', ['required', 'string', 'max:60'], ['bantuan' => 'mis. Jilid 1']),
                    'toko' => self::f('Nama "toko"', 'text', ['required', 'string', 'max:60'], ['default' => '8 KEPALA, 1 ARAH']),
                    'alamat' => self::f('Alamat', 'text', ['required', 'string', 'max:120']),
                    'nomor' => self::f('No. struk', 'text', ['required', 'string', 'max:30']),
                    'periode' => self::f('Periode', 'text', ['required', 'string', 'max:60'], ['bantuan' => 'mis. 12–15 Agu 2026']),
                    'kasir' => self::f('Kasir', 'text', ['required', 'string', 'max:60'], ['default' => 'Bendahara']),
                    'jumlah_orang' => self::f('Jumlah orang (pembagi patungan)', 'number', ['required', 'integer', 'min:1', 'max:50'], ['default' => fn () => Member::query()->count() ?: 8]),
                    'kas_terkumpul' => self::f('Kas terkumpul (Rp)', 'rupiah', ['required', 'integer', 'min:0', 'max:1000000000'], ['default' => 0]),
                    'pesan' => self::f('Pesan penutup', 'textarea', ['nullable', 'string', 'max:300']),
                    'anotasi_teks' => self::f('Coretan tangan di samping struk', 'textarea', ['nullable', 'string', 'max:2000'], [
                        'bantuan' => 'Satu coretan per baris: sisi | baris | teks. Sisi = kiri/kanan. Baris = statistik-1, pengeluaran-3, total, atau sisa. Contoh: kanan | pengeluaran-2 | mahal banget',
                    ]),
                ],
            ],
            'rincian-struk' => [
                'label' => 'Rincian Struk Trip', 'ikon' => '📊', 'grup' => 'Scrapbook',
                'catatan' => 'Statistik = baris angka seru (qty + satuan). Pengeluaran = biaya (dijumlah jadi total & patungan).',
                'query' => fn () => ReceiptLine::query()->whereHas('receipt', fn ($q) => $q->selesai())
                    ->orderByDesc('receipt_id')->orderBy('jenis')->orderBy('urutan'),
                'kolom' => ['receipt_id', 'jenis', 'urutan', 'item', 'qty', 'harga'],
                'field' => [
                    'receipt_id' => self::f('Struk', 'select', ['required', Rule::exists('receipts', 'id')->whereNull('trip_id')], [
                        'opsi' => fn () => Receipt::query()->selesai()->latest('id')->pluck('judul', 'id')->all(),
                        'default' => fn () => Receipt::query()->selesai()->latest('id')->value('id'),
                    ]),
                    'jenis' => self::f('Jenis', 'select', ['required', Rule::in(['statistik', 'pengeluaran'])], [
                        'opsi' => fn () => ['pengeluaran' => 'Pengeluaran (Rp)', 'statistik' => 'Statistik (angka seru)'],
                        'default' => 'pengeluaran',
                    ]),
                    'urutan' => self::f('Urutan', 'number', ['required', 'integer', 'min:0'], ['default' => 1]),
                    'item' => self::f('Baris', 'text', ['required', 'string', 'max:60']),
                    'qty' => self::f('Angka (statistik)', 'text', ['nullable', 'required_if:data.jenis,statistik', 'string', 'max:20']),
                    'satuan' => self::f('Satuan (statistik)', 'text', ['nullable', 'string', 'max:20']),
                    'harga' => self::f('Harga (Rp, pengeluaran)', 'rupiah', ['nullable', 'required_if:data.jenis,pengeluaran', 'integer', 'min:0', 'max:1000000000']),
                ],
            ],
            'buku-tamu' => [
                'label' => 'Buku Tamu', 'ikon' => '✍️', 'grup' => 'Scrapbook', 'bisa_tambah' => false,
                'query' => fn () => GuestbookNote::query()->latest(),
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
                'kolom' => ['nama', 'value'],
                'label_kolom' => ['nama' => 'Bagian', 'value' => 'Isi'],
                'field' => [
                    'value' => self::f('Isi', 'textarea', ['nullable', 'string', 'max:1000']),
                ],
            ],
        ];
    }
}
