<?php

namespace App\Livewire;

use App\Models\ChecklistItem;
use App\Models\Trip;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Checklist persiapan trip yang tersimpan di database,
 * jadi semua anggota melihat centang yang sama.
 */
class ChecklistPersiapan extends Component
{
    #[Locked]
    public int $tripId;

    public function mount(Trip $trip): void
    {
        $this->tripId = $trip->id;
    }

    public function toggle(int $itemId): void
    {
        $item = ChecklistItem::query()->where('trip_id', $this->tripId)->findOrFail($itemId);
        $item->update(['done' => ! $item->done]);

        if ($item->done) {
            $this->dispatch('toast', pesan: '✅ ' . $item->label);
        }
    }

    public function render()
    {
        $items = ChecklistItem::query()->where('trip_id', $this->tripId)->orderBy('urutan')->get();

        return view('livewire.checklist-persiapan', [
            'items' => $items,
            'selesai' => $items->where('done', true)->count(),
        ]);
    }
}
