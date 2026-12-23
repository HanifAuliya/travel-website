// Kabar di room SKD: "X keluar", "X masuk", "X putus / nyambung lagi" (dikirim server lewat event kabar-skd),
// plus status koneksi HP sendiri — kalau request Livewire gagal / HP offline, muncul pita "koneksi putus",
// dan begitu nyambung lagi ada kabar "udah nyambung lagi".
import { Livewire } from '../../../vendor/livewire/livewire/dist/livewire.esm';
import { tanya } from './konfirmasi';

let gagalBeruntun = 0;
let kedaluwarsa = false;

export function setupKoneksi() {
    const kabari = (ok) => window.dispatchEvent(new CustomEvent('skd-koneksi', { detail: { ok } }));
    Livewire.hook('request', ({ fail, succeed }) => {
        succeed(() => { if (gagalBeruntun) kabari(true); gagalBeruntun = 0; });
        fail(({ status, preventDefault }) => {
            if (status === 419) { // sesi habis: tanya pakai jendela kita, bukan alert browser
                preventDefault();
                if (kedaluwarsa) return;
                kedaluwarsa = true;
                tanya('Halamannya kelamaan dibuka. Muat ulang dulu, kamu tetap di room yang sama.', { judul: 'Muat ulang yuk', ikon: '🔄', oke: 'Muat ulang' }).then((ok) => { kedaluwarsa = false; if (ok) location.reload(); });
                return;
            }
            if (status === 503 || status === 0) { gagalBeruntun++; kabari(false); }
        });
    });
    window.addEventListener('offline', () => { gagalBeruntun++; kabari(false); });
}

export default () => ({
    daftar: [],
    putus: false,
    seq: 0,

    tambah(daftar = []) {
        daftar.forEach((k) => {
            const id = ++this.seq;
            this.daftar.push({ id, ...k });
            setTimeout(() => this.buang(id), 4500);
        });
        if (daftar.length) window.suara?.(daftar.some((k) => k.jenis === 'datang') ? 'masuk' : 'pop');
        this.daftar = this.daftar.slice(-4);
    },

    buang(id) {
        this.daftar = this.daftar.filter((k) => k.id !== id);
    },

    koneksi(ok) {
        if (! ok) { this.putus = true; return; }
        if (this.putus) {
            this.putus = false;
            this.tambah([{ teks: '✅ Koneksimu udah nyambung lagi, kamu masih di room!', jenis: 'datang' }]);
        }
    },
});
