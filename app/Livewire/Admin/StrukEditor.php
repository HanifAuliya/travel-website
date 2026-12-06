<?php

namespace App\Livewire\Admin;

use App\Admin\Resources;
use App\Models\Member;
use App\Models\Receipt;
use App\Models\ReceiptLine;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Editor struk khusus (Struk Trip di landing & Struk Estimasi di next trip).
 * Kiri: form kepala, baris pengeluaran/statistik, coretan. Kanan: pratinjau struk langsung.
 * Semua perubahan tersimpan otomatis.
 */
class StrukEditor extends Component
{
    /** 'trip' = struk trip yang sudah lewat, 'estimasi' = struk trip berikutnya. */
    #[Locked]
    public string $mode = 'trip';

    #[Locked]
    public ?int $receiptId = null;

    public array $kepala = [];

    /** Baris yang sudah ada, per id: [item, qty, satuan, harga]. */
    public array $baris = [];

    /** Isian baris baru per jenis. */
    public array $baru = [
        'pengeluaran' => ['item' => '', 'harga' => ''],
        'statistik' => ['item' => '', 'qty' => '', 'satuan' => ''],
    ];

    /** Coretan tangan: daftar [sisi, baris, teks]. */
    public array $coretan = [];

    /** Baris yang baru ditambah (berkedip di pratinjau). */
    public ?string $sorot = null;

    public function boot(): void
    {
        abort_unless(auth()->check(), 403);
    }

    public function mount(string $mode = 'trip'): void
    {
        abort_unless(in_array($mode, ['trip', 'estimasi'], true), 404);
        $this->mode = $mode;

        $id = $mode === 'estimasi'
            ? Resources::receiptId()
            : Receipt::query()->selesai()->latest('id')->value('id');

        if ($id) {
            $this->muat($id);
        }
    }

    private function struk(): Receipt
    {
        $q = Receipt::query()->whereKey($this->receiptId);
        $this->mode === 'estimasi' ? $q->where('trip_id', Resources::tripId()) : $q->selesai();

        return $q->firstOrFail();
    }

    private function muat(int $id): void
    {
        $this->receiptId = $id;
        $struk = $this->struk()->load('lines');

        $this->kepala = collect($this->fieldKepala())->mapWithKeys(fn ($_, $k) => [$k => (string) ($struk->$k ?? '')])->all();
        $this->baris = $struk->lines->mapWithKeys(fn ($l) => [$l->id => [
            'item' => $l->item, 'qty' => (string) $l->qty, 'satuan' => (string) $l->satuan, 'harga' => (string) $l->harga,
        ]])->all();
        $this->coretan = collect($struk->anotasi ?? [])->map(fn ($a) => [
            'sisi' => $a['sisi'] ?? 'kiri', 'baris' => $a['baris'] ?? 'total', 'teks' => $a['teks'] ?? '',
        ])->all();
        $this->sorot = null;
        $this->resetValidation();
    }

    /** Label & aturan isian kepala struk. */
    private function fieldKepala(): array
    {
        $f = [
            'judul' => ['Judul', ['required', 'string', 'max:60']],
            'toko' => ['Nama "toko" (paling atas)', ['required', 'string', 'max:60']],
            'alamat' => ['Alamat', ['required', 'string', 'max:120']],
            'nomor' => ['No. struk', ['required', 'string', 'max:30']],
            'periode' => ['Periode', ['required', 'string', 'max:60']],
            'kasir' => ['Kasir', ['required', 'string', 'max:60']],
            'jumlah_orang' => ['Jumlah orang (pembagi patungan)', ['required', 'integer', 'min:1', 'max:50']],
            'kas_terkumpul' => ['Kas terkumpul (Rp)', ['required', 'integer', 'min:0', 'max:1000000000']],
            'pesan' => ['Pesan penutup', ['nullable', 'string', 'max:300']],
        ];
        if ($this->mode === 'estimasi') {
            unset($f['kas_terkumpul']); // dihitung otomatis dari Setoran Kas
        }

        return $f;
    }

    // ---------- Pilih / buat struk (khusus struk trip) ----------

    public function pilih(int $id): void
    {
        abort_unless($this->mode === 'trip', 403);
        $this->muat(Receipt::query()->selesai()->findOrFail($id)->id);
    }

    public function buatBaru(): void
    {
        abort_unless($this->mode === 'trip', 403);
        $jumlah = Receipt::query()->selesai()->count() + 1;
        $struk = Receipt::query()->create([
            'judul' => "Jilid $jumlah", 'toko' => '8 KEPALA, 1 ARAH', 'alamat' => 'Jl. Kenangan No. 8',
            'nomor' => 'TRIP-' . str_pad((string) $jumlah, 3, '0', STR_PAD_LEFT), 'periode' => now()->locale('id')->translatedFormat('M Y'),
            'kasir' => 'Bendahara', 'jumlah_orang' => Member::query()->count() ?: 8, 'kas_terkumpul' => 0,
            'pesan' => 'Terima kasih sudah jalan bareng!',
        ]);
        $this->muat($struk->id);
        $this->dispatch('toast', pesan: 'Struk baru dibuat 🧾 Struk paling baru yang tampil di landing page.');
    }

    public function hapusStruk(): void
    {
        abort_unless($this->mode === 'trip', 403);
        $this->struk()->delete();
        $this->receiptId = null;
        $this->kepala = $this->baris = $this->coretan = [];
        if ($id = Receipt::query()->selesai()->latest('id')->value('id')) {
            $this->muat($id);
        }
        $this->dispatch('toast', pesan: 'Struk dihapus 🗑️');
    }

    // ---------- Simpan otomatis ----------

    public function updatedKepala($nilai, string $k): void
    {
        $def = $this->fieldKepala()[$k] ?? null;
        abort_unless($def, 403);
        $this->validateOnly("kepala.$k", ["kepala.$k" => $def[1]], [], ["kepala.$k" => strtolower($def[0])]);

        $nilai = trim((string) $nilai);
        $this->struk()->update([$k => $nilai === '' ? null : $nilai]);
    }

    public function updatedBaris($nilai, string $path): void
    {
        [$id, $kolom] = explode('.', $path, 2) + [null, null];
        abort_unless(in_array($kolom, ['item', 'qty', 'satuan', 'harga'], true), 403);
        $line = $this->struk()->lines()->whereKey($id)->firstOrFail();

        $aturan = [
            'item' => ['required', 'string', 'max:60'],
            'qty' => [$line->jenis === 'statistik' ? 'required' : 'nullable', 'string', 'max:20'],
            'satuan' => ['nullable', 'string', 'max:20'],
            'harga' => [$line->jenis === 'pengeluaran' ? 'required' : 'nullable', 'integer', 'min:0', 'max:1000000000'],
        ][$kolom];
        $this->validateOnly("baris.$id.$kolom", ["baris.$id.$kolom" => $aturan], [], ["baris.$id.$kolom" => $kolom === 'item' ? 'nama baris' : $kolom]);

        $nilai = trim((string) $nilai);
        $line->update([$kolom => $nilai === '' ? null : $nilai]);
        $this->sorot = null;
    }

    public function updatedCoretan(): void
    {
        $this->simpanCoretan();
    }

    private function simpanCoretan(): void
    {
        $this->struk()->update(['anotasi' => collect($this->coretan)
            ->filter(fn ($c) => trim($c['teks'] ?? '') !== '')
            ->map(fn ($c) => [
                'sisi' => ($c['sisi'] ?? '') === 'kanan' ? 'kanan' : 'kiri',
                'baris' => (string) ($c['baris'] ?? 'total'),
                'teks' => trim($c['teks']),
            ])->values()->all()]);
    }

    // ---------- Baris ----------

    public function tambah(string $jenis): void
    {
        abort_unless(in_array($jenis, ['pengeluaran', 'statistik'], true), 403);
        $aturan = $jenis === 'pengeluaran'
            ? ["baru.$jenis.item" => ['required', 'string', 'max:60'], "baru.$jenis.harga" => ['required', 'integer', 'min:0', 'max:1000000000']]
            : ["baru.$jenis.item" => ['required', 'string', 'max:60'], "baru.$jenis.qty" => ['required', 'string', 'max:20'], "baru.$jenis.satuan" => ['nullable', 'string', 'max:20']];
        $this->validate($aturan, [], [
            "baru.$jenis.item" => 'nama baris', "baru.$jenis.harga" => 'harga', "baru.$jenis.qty" => 'angka',
        ]);

        $struk = $this->struk();
        $isi = $this->baru[$jenis];
        $line = $struk->lines()->create([
            'jenis' => $jenis,
            'urutan' => (int) $struk->lines()->where('jenis', $jenis)->max('urutan') + 1,
            'item' => trim($isi['item']),
            'qty' => $jenis === 'statistik' ? trim($isi['qty']) : null,
            'satuan' => $jenis === 'statistik' ? (trim($isi['satuan']) ?: null) : null,
            'harga' => $jenis === 'pengeluaran' ? (int) $isi['harga'] : null,
        ]);

        $this->baris[$line->id] = ['item' => $line->item, 'qty' => (string) $line->qty, 'satuan' => (string) $line->satuan, 'harga' => (string) $line->harga];
        $this->baru[$jenis] = array_map(fn () => '', $this->baru[$jenis]);
        $this->sorot = (string) $line->id;
    }

    public function hapus(int $id): void
    {
        $this->struk()->lines()->whereKey($id)->firstOrFail()->delete();
        unset($this->baris[$id]);
        $this->sorot = null;
    }

    public function geser(int $id, int $arah): void
    {
        $line = $this->struk()->lines()->whereKey($id)->firstOrFail();
        $urut = $this->struk()->lines()->where('jenis', $line->jenis)->get()->values();
        $i = $urut->search(fn ($l) => $l->id === $line->id);
        $j = $i + ($arah < 0 ? -1 : 1);
        if ($j < 0 || $j >= $urut->count()) {
            return;
        }
        $urut->splice($j, 0, $urut->splice($i, 1)->all());
        $urut->each(fn ($l, $n) => $l->update(['urutan' => $n + 1]));
        $this->sorot = (string) $line->id;
    }

    // ---------- Coretan ----------

    public function tambahCoretan(): void
    {
        $this->coretan[] = ['sisi' => count($this->coretan) % 2 ? 'kanan' : 'kiri', 'baris' => 'total', 'teks' => ''];
    }

    public function hapusCoretan(int $i): void
    {
        unset($this->coretan[$i]);
        $this->coretan = array_values($this->coretan);
        $this->simpanCoretan();
    }

    public function render()
    {
        $struk = $this->receiptId ? $this->struk()->load('lines', 'trip') : null;

        // Pilihan "nempel di baris" untuk coretan, sesuai data-baris di struk
        $tujuan = ['total' => 'TOTAL', 'sisa' => 'SISA KAS'];
        if ($struk) {
            foreach (['statistik', 'pengeluaran'] as $jenis) {
                $struk->lines->where('jenis', $jenis)->values()->each(function ($l, $i) use (&$tujuan, $jenis) {
                    $tujuan["$jenis-" . ($i + 1)] = ucfirst($jenis) . ': ' . $l->item;
                });
            }
        }

        return view('livewire.admin.struk-editor', [
            'struk' => $struk,
            'field' => $this->fieldKepala(),
            'tujuan' => $tujuan,
            'daftarStruk' => $this->mode === 'trip' ? Receipt::query()->selesai()->latest('id')->get(['id', 'judul']) : collect(),
            'adaTrip' => $this->mode === 'trip' || Resources::tripId() !== null,
        ]);
    }
}
