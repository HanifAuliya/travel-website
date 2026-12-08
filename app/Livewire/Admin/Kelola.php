<?php

namespace App\Livewire\Admin;

use App\Admin\Resources;
use App\Models\Member;
use App\Models\Photo;
use App\Support\Gambar;
use App\Support\LinkMaps;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Satu komponen untuk mengelola (lihat, tambah, ubah, hapus) semua jenis data admin.
 * Definisi tiap jenis data ada di App\Admin\Resources.
 */
class Kelola extends Component
{
    use WithFileUploads, WithPagination;

    #[Locked]
    public string $resource;

    /** null = tidak sedang mengisi form; 'baru' = menambah; selain itu = id yang diubah. */
    #[Locked]
    public string|int|null $editId = null;

    public array $data = [];

    /** Nilai sebelum diubah (bentuk form), buat pratinjau "struk perubahan". Kosong = data baru. */
    #[Locked]
    public array $asli = [];

    /** Kata kunci pencarian (untuk resource yang punya daftar kolom 'cari'). */
    public string $cari = '';

    public function updatedCari(): void
    {
        $this->resetPage();
    }

    /** File yang dipilih untuk field bertipe gambar, per nama field. */
    public array $unggah = [];

    /** Semua item di halaman ini dalam bentuk isian form, untuk pratinjau "tampilan di situs". */
    #[Locked]
    public array $daftarPratinjau = [];

    /** URL foto item yang sedang diubah/ditambah (termasuk file yang baru diunggah) untuk pratinjau. */
    #[Locked]
    public array $gambarPratinjau = [];

    public function boot(): void
    {
        abort_unless(auth()->check(), 403);
    }

    public function mount(string $resource): void
    {
        abort_unless(Resources::find($resource) && ! Resources::find($resource)['komponen'], 404);
        $this->resource = $resource;
    }

    /** @var array{string, array}|null */
    private ?array $defIni = null;

    private function def(): array
    {
        if (($this->defIni[0] ?? null) !== $this->resource) {
            $this->defIni = [$this->resource, self::ingatOpsi(Resources::find($this->resource))];
        }

        return $this->defIni[1];
    }

    /**
     * Pilihan dropdown (daftar anggota, trip, dll.) cukup diambil sekali per request,
     * bukan sekali per baris tabel / per field.
     */
    private static function ingatOpsi(array $def): array
    {
        foreach ($def['field'] as $k => $f) {
            if (($f['opsi'] ?? null) instanceof \Closure) {
                $def['field'][$k]['opsi'] = self::sekali($f['opsi']);
            }
        }

        return $def;
    }

    private static function sekali(\Closure $ambil): \Closure
    {
        $hasil = null;

        return function () use ($ambil, &$hasil) {
            return $hasil ??= $ambil();
        };
    }

    private function query(): Builder
    {
        return ($this->def()['query'])();
    }

    private function adaTrip(): bool
    {
        return ! $this->def()['butuh_trip'] || Resources::tripId() !== null;
    }

    public function tambah(): void
    {
        abort_unless($this->def()['bisa_tambah'] && $this->adaTrip(), 403);

        $this->resetValidation();
        $this->unggah = [];
        $this->editId = 'baru';
        $this->data = collect($this->def()['field'])->map(function ($f) {
            $bawaan = $f['default'] ?? null;
            $bawaan = $bawaan instanceof \Closure ? $bawaan() : $bawaan;

            return $f['tipe'] === 'checkbox' ? (bool) $bawaan : (string) ($bawaan ?? '');
        })->all();
        $this->asli = [];
    }

    public function ubah(string|int $id): void
    {
        abort_unless($this->def()['bisa_ubah'], 403);

        $model = $this->query()->whereKey($id)->firstOrFail();
        $this->resetValidation();
        $this->unggah = [];
        $this->editId = $model->getKey();
        $this->data = collect($this->def()['field'])->map(fn ($f, $k) => $this->keForm($model, $k, $f['tipe']))->all();
        $this->asli = $this->data;
    }

    public function batal(): void
    {
        $this->editId = null;
        $this->data = [];
        $this->asli = [];
        $this->unggah = [];
        $this->resetValidation();
    }

    public function simpan(): void
    {
        $def = $this->def();
        abort_if($this->editId === null, 403);
        abort_unless($this->editId === 'baru' ? $def['bisa_tambah'] : $def['bisa_ubah'], 403);

        $this->simpanUnggahan($def['field']);

        $aturan = collect($def['field'])->mapWithKeys(fn ($f, $k) => ["data.$k" => $f['aturan']])->all();
        $nama = collect($def['field'])->mapWithKeys(fn ($f, $k) => ["data.$k" => Str::lower($f['label'])])->all();
        $this->validate($aturan, [], $nama);

        $nilai = collect($def['field'])->map(fn ($f, $k) => $this->keDatabase($this->data[$k] ?? null, $f['tipe']))->all();

        if ($this->editId === 'baru') {
            $model = $this->query()->getModel()->newInstance();
            $model->fill(($def['baru'] ? ($def['baru'])() : []) + $nilai)->save();
            $pesan = 'Data baru tersimpan ✨';
        } else {
            $model = $this->query()->whereKey($this->editId)->firstOrFail();
            $model->fill($nilai)->save();
            $pesan = 'Perubahan tersimpan ✅';
        }

        if ($def['setelah_simpan']) {
            ($def['setelah_simpan'])($model);
        }

        $this->batal();
        $this->dispatch('toast', pesan: $pesan);
    }

    /** Isi Latitude/Longitude dari link Google Maps (boleh link "Bagikan") atau teks koordinat. */
    public function bacaLokasi(string $teks): void
    {
        abort_if($this->editId === null, 403);
        abort_unless(isset($this->def()['field']['lat'], $this->def()['field']['lng']), 403);

        $hasil = LinkMaps::baca(Str::limit($teks, 2000, ''));
        if (! $hasil) {
            $this->dispatch('toast', pesan: 'Koordinatnya nggak ketemu 😕 Coba link dari tombol "Bagikan" di Google Maps, atau klik titiknya di peta.');

            return;
        }

        $this->data['lat'] = $hasil['lat'];
        $this->data['lng'] = $hasil['lng'];
        if ($hasil['nama'] && blank($this->data['nama'] ?? null) && isset($this->def()['field']['nama'])) {
            $this->data['nama'] = Str::limit($hasil['nama'], 120, '');
        }
        $this->dispatch('lokasi-terbaca', lat: $hasil['lat'], lng: $hasil['lng']);
        $this->dispatch('toast', pesan: 'Lokasi terisi 📍');
    }

    public function hapus(string|int $id): void
    {
        abort_unless($this->def()['bisa_hapus'], 403);

        $this->query()->whereKey($id)->firstOrFail()->delete();
        if ($this->editId == $id) {
            $this->batal();
        }
        $this->dispatch('toast', pesan: 'Data dihapus 🗑️');
    }

    /** Simpan file gambar yang di-upload, lalu isi field-nya dengan path file tersebut. */
    private function simpanUnggahan(array $field): void
    {
        $gambar = collect($field)->filter(fn ($f) => $f['tipe'] === 'gambar');
        $file = $gambar->keys()->filter(fn ($k) => filled($this->unggah[$k] ?? null));
        if ($file->isEmpty()) {
            return;
        }

        $this->validate(
            $file->mapWithKeys(fn ($k) => ["unggah.$k" => ['image', 'max:8192']])->all(),
            [],
            $file->mapWithKeys(fn ($k) => ["unggah.$k" => Str::lower($field[$k]['label'])])->all(),
        );

        foreach ($file as $k) {
            $f = $field[$k];
            $path = $this->unggah[$k]->store($f['folder'] ?? 'admin', 'public');
            // Foto dari HP diubah ke WebP maks. 1600px; file aslinya dibuang.
            if (Gambar::keWebp(Storage::disk('public')->path($path), hapusAsli: true)) {
                $path = preg_replace('/\.[a-z0-9]+$/i', '.webp', $path);
            }
            // Bawaan disimpan sebagai "storage/..." (path di public/); Photo menyimpan path relatif disk.
            $this->data[$k] = ($f['awalan'] ?? 'storage/') . $path;
        }
        $this->unggah = [];
    }

    private function keForm(Model $model, string $k, string $tipe): string|bool
    {
        $v = $model->getAttribute($k);

        return match ($tipe) {
            'checkbox' => (bool) $v,
            'datetime' => $v ? Carbon::parse($v)->format('Y-m-d\TH:i') : '',
            'date' => $v ? Carbon::parse($v)->format('Y-m-d') : '',
            default => (string) ($v ?? ''),
        };
    }

    private function keDatabase(mixed $v, string $tipe): mixed
    {
        if ($tipe === 'checkbox') {
            return (bool) $v;
        }
        $v = is_string($v) ? trim($v) : $v;
        if ($v === '' || $v === null) {
            return null;
        }

        return match ($tipe) {
            'rupiah' => (int) $v,
            'datetime' => Carbon::parse($v)->format('Y-m-d H:i:s'),
            'date' => Carbon::parse($v)->format('Y-m-d'),
            default => $v,
        };
    }

    /** Satu item untuk pratinjau: nilai field (format sama dengan isian form) + URL foto + data tambahan. */
    private function itemPratinjau(Model $model): array
    {
        $def = $this->def();
        $item = ['id' => $model->getKey()];
        $gbr = [];
        foreach ($def['field'] as $k => $f) {
            $item[$k] = $this->keForm($model, $k, $f['tipe']);
            if ($f['tipe'] === 'gambar') {
                $gbr[$k] = $this->urlGambar($model->getAttribute($k), $k, $model);
            }
        }

        return $item + ['_gbr' => $gbr] + ($def['pratinjau_extra'] ? ($def['pratinjau_extra'])($model) : []);
    }

    private function urlGambar(?string $nilai, string $k, ?Model $model = null): ?string
    {
        if (blank($nilai)) {
            return null;
        }
        if ($model && $k === 'image' && method_exists($model, 'url')) {
            return $model->url();
        }

        return Member::resolveImage($nilai, null, '?');
    }

    /** URL foto untuk item yang sedang diisi: file yang baru diunggah, atau path/URL yang terisi. */
    private function gambarSedangDiisi(): array
    {
        if ($this->editId === null) {
            return [];
        }

        return collect($this->def()['field'])->filter(fn ($f) => $f['tipe'] === 'gambar')->map(function ($f, $k) {
            $baru = $this->unggah[$k] ?? null;
            if ($baru && method_exists($baru, 'temporaryUrl') && $baru->isPreviewable()) {
                return $baru->temporaryUrl();
            }
            $nilai = $this->data[$k] ?? null;

            return $k === 'image' && filled($nilai) ? (new Photo(['image' => $nilai]))->url() : $this->urlGambar($nilai, $k);
        })->all();
    }

    /** Tampilan satu sel tabel. Mengembalikan [jenis, isi]: jenis 'teks' atau 'gambar'. */
    private function sel(Model $model, string $kolom): array
    {
        $def = $this->def();
        if (isset($def['format'][$kolom])) {
            return ['teks', ($def['format'][$kolom])($model)];
        }
        $field = $def['field'][$kolom] ?? null;
        $v = $model->getAttribute($kolom);

        if ($kolom === 'image' && method_exists($model, 'url')) {
            return ['gambar', $model->url()];
        }
        if ($kolom === 'avatar' && method_exists($model, 'avatarUrl')) {
            return ['gambar', $model->avatarUrl()];
        }

        $teks = match (true) {
            $field && $field['tipe'] === 'select' => (($field['opsi'])()[$v ?? ''] ?? ($v === null ? '—' : $v)),
            $field && $field['tipe'] === 'checkbox', is_bool($v) => $v ? '✓' : '–',
            $field && $field['tipe'] === 'rupiah' => 'Rp' . number_format((int) $v, 0, ',', '.'),
            $v instanceof \DateTimeInterface => Carbon::instance($v)->locale('id')->translatedFormat(
                $field && $field['tipe'] === 'date' ? 'j M Y' : 'j M Y H.i'
            ),
            default => Str::limit((string) ($v ?? '—'), 60),
        };

        return ['teks', $teks];
    }

    public function render()
    {
        $def = $this->def();
        $baris = $this->adaTrip()
            ? $this->query()
                ->when($def['cari'] && trim($this->cari) !== '', function (Builder $q) use ($def) {
                    $kata = '%' . trim($this->cari) . '%';
                    $q->where(fn (Builder $w) => collect($def['cari'])->each(fn ($k) => $w->orWhere($k, 'like', $kata)));
                })
                ->paginate($def['per_halaman'])
            : null;

        $this->daftarPratinjau = $baris ? collect($baris->items())->map(fn (Model $m) => $this->itemPratinjau($m))->all() : [];
        $this->gambarPratinjau = $this->gambarSedangDiisi();

        return view('livewire.admin.kelola', [
            'def' => $def,
            'adaTrip' => $this->adaTrip(),
            'sel' => fn (Model $model, string $kolom) => $this->sel($model, $kolom),
            'baris' => $baris,
            'judulKolom' => collect($def['kolom'])->mapWithKeys(fn ($k) => [
                $k => $def['label_kolom'][$k] ?? $def['field'][$k]['label'] ?? Str::headline($k),
            ]),
        ]);
    }
}
