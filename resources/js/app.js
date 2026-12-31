import './bootstrap';
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import {
    createIcons, Camera, ChevronLeft, ChevronRight, MailOpen, Maximize, Menu,
    Plane, Play, Printer, Sparkles, Users, Volume2, VolumeX, X, Car, Ship, TrainFront, Bus,
} from 'lucide';
import L from 'leaflet';

import heroVideo from './components/hero-video';
import awards, { tembakKonfeti } from './components/awards';
import petaJejak from './components/peta-jejak';
import lightbox from './components/lightbox';
import struk from './components/struk';
import hitungMundur from './components/hitung-mundur';
import memberModal from './components/member-modal';
import itinerary from './components/itinerary';
import pratinjauAdmin from './components/pratinjau-admin';
import kabarSkd, { setupKoneksi } from './components/kabar-skd';
import obrolanSkd from './components/obrolan-skd';
import obrolanPanel from './components/obrolan-panel';
import pilihLokasi from './components/pilih-lokasi';
import dengarSoal from './components/dengar-soal';
import ularTangga, { daduUT } from './components/ular-tangga';
import juragan, { kartuJr } from './components/juragan';
import { kapalHantu } from './components/kapal';
import { teleponIsi } from './components/telepon';
import { angkaPilih, angkaBuka } from './components/angka';
import { minorPilih, minorBuka } from './components/minoritas';
import { palingPilih, palingBuka } from './components/paling';
import { stopMain, hargaTebak, bukaUrut } from './components/ringan';
import petakUmpet from './components/umpet';
import layarHp from './components/layar-hp';
import nyaru from './components/nyaru';
import rantai from './components/rantai';
import troli from './components/troli';
import runtuh from './components/runtuh';
import pesta from './components/pesta';
import genset from './components/genset';
import pulau from './components/pulau';
import senter from './components/senter';
import bola from './components/bola';
import dapurKacau from './components/dapur';
import pindahanRumah from './components/pindahan';
import kurirAngker from './components/kurir';
import ketahuanBos from './components/bos';
import arenaLari from './components/arena';
import { setupReveal } from './components/reveal';
import { setupCountdownChip } from './components/countdown-chip';
import { setupKonfirmasi } from './components/konfirmasi';
import { setupLoadingPindah } from './components/loading-pindah';
import { setupSuaraSkd } from './components/suara-skd';
import 'sweetalert2/dist/sweetalert2.min.css';

window.L = L;
window.tembakKonfeti = tembakKonfeti;
setupKonfirmasi();
document.addEventListener('DOMContentLoaded', setupLoadingPindah);
setupSuaraSkd();

Alpine.data('heroVideo', heroVideo);
Alpine.data('kapalHantu', kapalHantu);
Alpine.data('teleponIsi', teleponIsi);
Alpine.data('angkaPilih', angkaPilih);
Alpine.data('angkaBuka', angkaBuka);
Alpine.data('petakUmpet', petakUmpet);
Alpine.data('nyaru', nyaru);
Alpine.data('rantai', rantai);
Alpine.data('troli', troli);
Alpine.data('runtuh', runtuh);
Alpine.data('pesta', pesta);
Alpine.data('genset', genset);
Alpine.data('pulau', pulau);
Alpine.data('senter', senter);
Alpine.data('bola', bola);
Alpine.data('dapurKacau', dapurKacau);
Alpine.data('pindahanRumah', pindahanRumah);
Alpine.data('kurirAngker', kurirAngker);
Alpine.data('ketahuanBos', ketahuanBos);
Alpine.data('arenaLari', arenaLari);
Alpine.data('minorPilih', minorPilih);
Alpine.data('minorBuka', minorBuka);
Alpine.data('palingPilih', palingPilih);
Alpine.data('palingBuka', palingBuka);
Alpine.data('stopMain', stopMain);
Alpine.data('hargaTebak', hargaTebak);
Alpine.data('bukaUrut', bukaUrut);
Alpine.data('awards', awards);
Alpine.data('petaJejak', petaJejak);
Alpine.data('lightbox', lightbox);
Alpine.data('struk', struk);
Alpine.data('hitungMundur', hitungMundur);
Alpine.data('memberModal', memberModal);
Alpine.data('itinerary', itinerary);
Alpine.data('pratinjauAdmin', pratinjauAdmin);
Alpine.data('kabarSkd', kabarSkd);
Alpine.data('obrolanSkd', obrolanSkd);
Alpine.data('obrolanPanel', obrolanPanel);
Alpine.data('pilihLokasi', pilihLokasi);
Alpine.data('dengarSoal', dengarSoal);
Alpine.data('ularTangga', ularTangga);
Alpine.data('daduUT', daduUT);
Alpine.data('juragan', juragan);
Alpine.data('kartuJr', kartuJr);
setupKoneksi();

// Ikon Lucide: render ulang setiap kali Livewire memperbarui halaman
const icons = { Camera, ChevronLeft, ChevronRight, MailOpen, Maximize, Menu, Plane, Play, Printer, Sparkles, Users, Volume2, VolumeX, X, Car, Ship, TrainFront, Bus };
const renderIcons = () => createIcons({ icons, attrs: { 'stroke-width': 2 } });
document.addEventListener('DOMContentLoaded', renderIcons);
Livewire.hook('commit', ({ succeed }) => succeed(() => queueMicrotask(() => {
    renderIcons();
    setupReveal();
})));

document.addEventListener('DOMContentLoaded', () => {
    setupReveal();
    setupCountdownChip();
    layarHp();
});

Livewire.start();
