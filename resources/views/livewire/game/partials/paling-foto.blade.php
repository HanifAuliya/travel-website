{{-- Isi polaroid Siapa Paling. $o = pemain --}}
@php $k = $tokoh($o); @endphp
<span class="foto-paling">@if ($k['foto'])<img src="{{ $k['foto'] }}" alt="" class="w-full h-full object-cover" draggable="false">@else<span class="text-4xl sm:text-6xl">{{ $k['emoji'] }}</span>@endif</span>
<span class="block mt-1 sm:mt-2 font-hand font-bold text-lg sm:text-2xl leading-none truncate">{{ $o->nama }}</span>
