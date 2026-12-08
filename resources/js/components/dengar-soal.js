// TOEFL Listening: naskah percakapan dibacakan suara browser (bahasa Inggris), pria & wanita
// dengan suara berbeda. Tiap soal cuma bisa diputar MAKS kali; hitungannya disimpan di
// localStorage supaya refresh halaman tidak mengembalikan jatah.
const MAKS = 3;

const PRIA = /david|guy|mark|james|george|ryan|eric|christopher|roger|steffan|andrew|brian|male/i;
const WANITA = /zira|aria|jenny|samantha|susan|hazel|libby|sonia|emma|michelle|ava|female|google us english/i;

function pilihSuara() {
    const en = (window.speechSynthesis?.getVoices() ?? []).filter((v) => v.lang?.toLowerCase().startsWith('en'));
    const us = en.filter((v) => /en[-_]us/i.test(v.lang));
    const cari = (re) => us.find((v) => re.test(v.name)) ?? en.find((v) => re.test(v.name)) ?? null;
    const umum = us[0] ?? en[0] ?? null;
    const pria = cari(PRIA);
    const wanita = cari(WANITA);

    return {
        // Kalau suara pria/wanita tidak tersedia, pakai suara yang ada dengan nada berbeda
        M: { voice: pria ?? umum, pitch: pria ? 1 : 0.7 },
        W: { voice: wanita ?? umum, pitch: wanita ? 1 : 1.25 },
        N: { voice: (pria && wanita ? (us.find((v) => v !== pria && v !== wanita) ?? pria) : umum), pitch: 1 },
    };
}

export default function dengarSoal({ kunci, baris }) {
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
            if (! this.didukung || this.bicara || this.sisa <= 0 || ! baris.length) return;
            const synth = window.speechSynthesis;
            synth.cancel();

            const suara = pilihSuara();
            baris.forEach(([siapa, teks], i) => {
                const u = new SpeechSynthesisUtterance(teks);
                const s = suara[siapa] ?? suara.N;
                u.lang = 'en-US';
                u.rate = 0.95;
                u.pitch = s.pitch;
                if (s.voice) u.voice = s.voice;
                if (i === baris.length - 1) u.onend = u.onerror = () => { this.bicara = false; };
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
