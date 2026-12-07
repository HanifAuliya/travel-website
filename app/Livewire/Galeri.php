<?php

namespace App\Livewire;

use App\Models\Member;
use App\Models\Photo;
use App\Support\Gambar;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Galeri polaroid dengan filter kategori + upload foto langsung dari HP.
 * Filter tersimpan di URL (?tab=...), jadi link-nya bisa dibagikan.
 */
class Galeri extends Component
{
    use WithFileUploads;

    #[Url(as: 'tab', except: 'all')]
    public string $tab = 'all';

    #[Url(as: 'tempat', except: '')]
    public string $tempat = '';

    // Form upload
    public $foto;

    public string $pengirim = '';

    public string $judul = '';

    public string $kategori = '';

    public string $catatan = '';

    public string $tempatFoto = '';

    public function mount(): void
    {
        $this->kategori = array_key_first(Photo::TABS);
    }

    public function pilihTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, Photo::TABS) ? $tab : 'all';
    }

    public function pilihTempat(string $tempat): void
    {
        $this->tempat = array_key_exists($tempat, $this->daftarTempat) ? $tempat : '';
    }

    #[Computed]
    public function daftarTempat(): array
    {
        return Photo::daftarTempat();
    }

    #[Computed]
    public function photos(): Collection
    {
        return Photo::query()
            ->when($this->tab !== 'all', fn ($q) => $q->where('tab', $this->tab))
            ->when($this->tempat !== '', fn ($q) => $q->where('tempat', $this->tempat))
            ->orderBy('urutan')->orderByDesc('id')
            ->get();
    }

    #[Computed]
    public function anggota(): array
    {
        return Member::query()->orderBy('urutan')->pluck('name')->all();
    }

    public function updatedFoto(): void
    {
        $this->validateOnly('foto', $this->aturan());
    }

    private function aturan(): array
    {
        return [
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'pengirim' => ['required', Rule::in($this->anggota)],
            'judul' => ['required', 'string', 'min:3', 'max:60'],
            'kategori' => ['required', Rule::in(array_keys(Photo::TABS))],
            'catatan' => ['nullable', 'string', 'max:80'],
            'tempatFoto' => ['nullable', 'string', 'max:80'],
        ];
    }

    /** Foto dari HP diubah ke WebP maks. 1600px; file aslinya dibuang. */
    private function simpanSebagaiWebp(string $path): string
    {
        return Gambar::keWebp(Storage::disk('public')->path($path), hapusAsli: true)
            ? preg_replace('/\.[a-z0-9]+$/i', '.webp', $path)
            : $path;
    }

    public function upload(): void
    {
        $data = $this->validate($this->aturan(), [], [
            'foto' => 'foto', 'pengirim' => 'nama pengirim', 'judul' => 'judul', 'kategori' => 'kategori', 'catatan' => 'catatan tangan', 'tempatFoto' => 'tempat',
        ]);

        $kunci = 'upload-foto:' . request()->ip();
        if (RateLimiter::tooManyAttempts($kunci, 15)) {
            $this->addError('foto', 'Udah banyak banget fotonya, istirahat dulu sejam ya 😄');
            return;
        }
        RateLimiter::hit($kunci, 3600);

        $path = $this->simpanSebagaiWebp($this->foto->store(Photo::FOLDER, 'public'));

        Photo::create([
            'urutan' => 0, // foto baru tampil paling depan
            'title' => trim($data['judul']),
            'tab' => $data['kategori'],
            'tempat' => filled($data['tempatFoto']) ? trim($data['tempatFoto']) : null,
            'image' => $path,
            'handnote' => filled($data['catatan']) ? trim($data['catatan']) : 'Kiriman ' . $data['pengirim'] . '!',
            'credit' => $data['pengirim'],
            'date_label' => now()->locale('id')->translatedFormat('j M Y'),
            'story' => '',
        ]);

        $this->reset('foto', 'judul', 'catatan', 'tempatFoto');
        $this->tab = 'all';
        $this->tempat = '';
        unset($this->photos, $this->daftarTempat);
        $this->dispatch('foto-terupload');
        $this->dispatch('toast', pesan: '📸 Foto berhasil ditempel ke galeri!');
    }

    public function render()
    {
        return view('livewire.galeri', ['tabs' => Photo::TABS]);
    }
}
