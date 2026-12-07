{{-- Pratinjau teks situs: isi baru ditempel sebagai potongan kertas, dengan keterangan bagiannya --}}
@php $info = $editId && $editId !== 'baru' ? \App\Models\Setting::query()->find($editId) : null; @endphp
<div class="bg-white rounded-2xl sticker-box p-5 -rotate-[0.5deg] relative">
    <div class="washi-tape"></div>
    <div class="text-[10px] font-extrabold tracking-widest text-stone-500 mb-2">
        {{ strtoupper($info?->nama ?? $info?->key ?? 'TEKS SITUS') }}
    </div>
    <p class="font-display text-lg font-extrabold text-charcoal-900 leading-snug whitespace-pre-line break-words" x-text="v('value', '(kosong, situs memakai teks bawaan)')"></p>
</div>
<p class="text-[11px] text-stone-500 mt-3">Teks ini tampil apa adanya di bagian situs yang tertulis di atas. Kalau berupa path foto/video, file-nya harus ada di folder <code>public/</code>.</p>
