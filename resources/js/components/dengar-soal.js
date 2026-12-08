// Soal TOEFL dibacakan suara browser (bahasa Inggris). Tiap soal cuma bisa diputar MAKS kali,
// hitungannya disimpan di localStorage supaya refresh halaman tidak mengembalikan jatah.
const MAKS = 3;

const bersihkan = (t) => (t || '')
    .replace(/__([^_]+)__/g, '$1')      // tanda garis bawah
    .replace(/_{2,}/g, ' ... blank ... ') // tempat isian
    .replace(/\s+/g, ' ')
    .trim();

function suaraInggris() {
    const semua = window.speechSynthesis?.getVoices() ?? [];
    return semua.find((v) => v.lang === 'en-US' && /natural|online|google/i.test(v.name))
        ?? semua.find((v) => v.lang === 'en-US')
        ?? semua.find((v) => v.lang?.startsWith('en'))
        ?? null;
}

export default function dengarSoal({ kunci, bacaan, pertanyaan }) {
    return {
        maks: MAKS,
        dipakai: 0,
        bicara: false,
        didukung: 'speechSynthesis' in window,

        init() {
            this.dipakai = Math.min(MAKS, parseInt(localStorage.getItem(kunci) || '0', 10) || 0);
            window.speechSynthesis?.getVoices(); // memancing Chrome memuat daftar suara lebih awal
        },

        destroy() {
            if (this.bicara) window.speechSynthesis.cancel();
        },

        get sisa() {
            return MAKS - this.dipakai;
        },

        putar() {
            if (! this.didukung || this.bicara || this.sisa <= 0) return;
            const synth = window.speechSynthesis;
            synth.cancel();

            const bagian = [bersihkan(bacaan), bersihkan(pertanyaan)].filter(Boolean);
            const suara = suaraInggris();
            bagian.forEach((teks, i) => {
                const u = new SpeechSynthesisUtterance(teks);
                u.lang = 'en-US';
                u.rate = 0.92;
                if (suara) u.voice = suara;
                if (i === 0) u.onstart = () => { this.bicara = true; };
                if (i === bagian.length - 1) u.onend = u.onerror = () => { this.bicara = false; };
                synth.speak(u);
            });

            this.dipakai++;
            this.bicara = true;
            localStorage.setItem(kunci, String(this.dipakai));
        },

        berhenti() {
            window.speechSynthesis.cancel();
            this.bicara = false;
        },
    };
}
