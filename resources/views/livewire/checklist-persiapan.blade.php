<div class="mt-6" wire:poll.30s.visible>
    <div class="flex items-center justify-between mb-2">
        <h3 class="font-display font-extrabold text-lg">Checklist Persiapan</h3>
        <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-sage-600 text-white border-2 border-charcoal-900">{{ $selesai }}/{{ $items->count() }}</span>
    </div>
    <ul class="space-y-1.5">
        @foreach ($items as $item)
            <li wire:key="cek-{{ $item->id }}">
                <label class="cek-item flex items-center gap-2.5 px-3 py-2 rounded-xl bg-white border-2 border-charcoal-900/15 hover:border-charcoal-900 cursor-pointer text-sm font-semibold">
                    <input type="checkbox" @checked($item->done) wire:click="toggle({{ $item->id }})" wire:loading.attr="disabled">
                    <span>{{ $item->label }}</span>
                </label>
            </li>
        @endforeach
    </ul>
    <p class="text-[10px] text-stone-500 mt-2">Centang tersimpan bersama untuk semua anggota geng.</p>
</div>
