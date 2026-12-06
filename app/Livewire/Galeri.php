<?php

namespace App\Livewire;

use App\Models\Photo;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Galeri polaroid dengan filter kategori.
 * Filter tersimpan di URL (?tab=...), jadi link-nya bisa dibagikan.
 */
class Galeri extends Component
{
    #[Url(as: 'tab', except: 'all')]
    public string $tab = 'all';

    public function pilihTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, Photo::TABS) ? $tab : 'all';
    }

    #[Computed]
    public function photos(): Collection
    {
        return Photo::query()
            ->when($this->tab !== 'all', fn ($q) => $q->where('tab', $this->tab))
            ->orderBy('urutan')
            ->get();
    }

    public function render()
    {
        return view('livewire.galeri', ['tabs' => Photo::TABS]);
    }
}
