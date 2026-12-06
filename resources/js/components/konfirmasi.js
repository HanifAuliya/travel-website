// Konfirmasi gaya kolase (SweetAlert2) menggantikan confirm() bawaan browser.
// Semua tombol ber-atribut wire:confirm otomatis memakai dialog ini.
import Swal from 'sweetalert2';

const KELAS = {
    popup: 'swal-kolase',
    title: 'swal-kolase-judul',
    htmlContainer: 'swal-kolase-teks',
    icon: 'swal-kolase-ikon',
    actions: 'swal-kolase-aksi',
    confirmButton: 'swal-kolase-oke',
    cancelButton: 'swal-kolase-batal',
};

const kolase = Swal.mixin({
    buttonsStyling: false,
    reverseButtons: true,
    focusCancel: true,
    showCancelButton: true,
    customClass: KELAS,
    showClass: { popup: 'swal-kolase-masuk', backdrop: 'swal2-backdrop-show' },
    hideClass: { popup: 'swal-kolase-keluar', backdrop: 'swal2-backdrop-hide' },
});

/** @returns {Promise<boolean>} */
export const tanya = (pesan, opsi = {}) => {
    const hapus = /hapus/i.test(pesan);
    return kolase.fire({
        icon: 'question',
        iconHtml: opsi.ikon ?? (hapus ? '🗑️' : '🤔'),
        title: opsi.judul ?? (hapus ? 'Yakin mau dihapus?' : 'Bentar dulu…'),
        text: pesan,
        confirmButtonText: opsi.oke ?? (hapus ? 'Iya, hapus' : 'Gas, lanjut!'),
        cancelButtonText: opsi.batal ?? 'Nggak jadi',
        customClass: { ...KELAS, popup: `swal-kolase ${hapus ? 'swal-kolase-bahaya' : ''}` },
    }).then((r) => r.isConfirmed);
};

export function setupKonfirmasi() {
    // wire:confirm di Livewire memasang fungsi el.__livewire_confirm(aksi, batal) yang memanggil
    // confirm() bawaan — dan memasangnya ulang tiap komponen di-render (mis. tiap polling).
    // Jadi properti itu kita kunci di prototype: pemasangan dari Livewire diabaikan, dan yang
    // terbaca selalu versi kita (dialog kolase dulu, aksi jalan kalau user setuju).
    Object.defineProperty(HTMLElement.prototype, '__livewire_confirm', {
        configurable: true,
        get() {
            if (! this.hasAttribute('wire:confirm')) return undefined;
            return (aksi) => {
                const pesan = this.getAttribute('wire:confirm') || 'Yakin?';
                tanya(pesan).then((ok) => ok && aksi());
            };
        },
        set() {},
    });

    window.tanya = tanya;
}

/**
 * Salin teks ke clipboard. navigator.clipboard cuma ada di HTTPS/localhost, jadi kalau situs
 * dibuka lewat http biasa / alamat IP, pakai cara lama (textarea + execCommand).
 * @returns {Promise<boolean>} berhasil atau tidak
 */
export async function salinTeks(teks) {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(teks);
            return true;
        }
    } catch (e) { /* lanjut ke cara lama */ }

    const ta = document.createElement('textarea');
    ta.value = teks;
    ta.setAttribute('readonly', '');
    ta.style.cssText = 'position:fixed;top:0;left:0;opacity:0;pointer-events:none';
    document.body.appendChild(ta);
    ta.focus();
    ta.select();
    ta.setSelectionRange(0, teks.length); // iOS
    let ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    ta.remove();
    return ok;
}

window.salinTeks = salinTeks;
