// Versi JS dari App\Support\Skd\Matematika::rapi (untuk pratinjau soal di admin, langsung saat mengetik).
// Jaga supaya aturannya tetap sama dengan versi PHP.
import gantiGambar from './gambar-soal';
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
const pecahan = (atas, bawah) => `<span class="pecahan"><span>${atas.trim()}</span><span>${bawah.trim()}</span></span>`;

export default function rapiMatematika(teks, perLangkah = false) {
    let t = esc(String(teks ?? ''));
    if (perLangkah) t = t.replace(/\.\s+(?=[A-Z])/g, '.\n');

    t = t.replace(/\b(\d+) jam 0 menit\b/g, '$1 jam');
    t = t.split('+/-').join('±');

    t = t.replace(/([0-9a-zA-Z)])\^(\d+)/g, '$1<sup>$2</sup>');

    t = t.replace(/(?<=[0-9)])\s*x\s*(?=[0-9(])/g, ' × ');
    t = t.replace(/(?<=[A-Za-z]) x (?=[A-Za-z0-9(])/g, ' × ');

    t = t.replace(/(?<=[0-9a-z])\+(?=[0-9a-z(])/g, ' + ');

    t = t.replace(/(?<=\d|\)|<\/sup>|\b[a-z])\s?-\s?(?=\d|\(|[a-z]\b)/g, ' − ');

    const operand = '(\\d+|[A-Z][a-z]+(?: [A-Za-z][a-z]+){0,2})';
    t = t.replace(/\((\d+)\/(\d+)\)/g, (_, a, b) => pecahan(a, b));
    t = t.replace(new RegExp('\\(([^()]+)\\)\\s*\\/\\s*' + operand, 'g'), (_, a, b) => pecahan(a, b));
    t = t.replace(/(?<![\w<])(\d+(?:,\d+)?)\s*\/\s*(\d+)(?![\w])/g, (_, a, b) => pecahan(a, b));
    t = t.replace(new RegExp('(?<![\\w<])' + operand + ' \\/ ' + operand, 'g'), (_, a, b) => pecahan(a, b));

    t = t.replace(/ ([=×−+±]) /gu, ' $1&nbsp;');

    // __kata__ → kata bergaris bawah (soal TOEFL Written Expression)
    t = t.replace(/__([^_\s](?:[^_]*[^_\s])?)__/g, '<u>$1</u>');

    // Kode gambar soal figural ([[matriks:...]] dst.) jadi SVG
    return gantiGambar(t);
}
