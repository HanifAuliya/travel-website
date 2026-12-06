# Panduan Website "8 Kepala, 1 Arah"

Websitenya ada di `index.html` (desain scrapbook). Versi desain sebelumnya disimpan di folder `versi-lama/`.

## 1. Video di landing page
Taruh video kalian di **`assets/video/landing.mp4`**.
- Muncul di kolase paling atas halaman (polaroid lebar), main otomatis tanpa suara dan berulang.
- Ada tombol 🔈 untuk menyalakan suara dan tombol layar penuh.
- Format **MP4 (H.264)**, mendatar (16:9), sebaiknya 20–60 detik dan di bawah 25 MB supaya cepat dimuat.
- Selama file belum ada, yang tampil foto pemandangan biasa.

## 2. Foto anggota
Taruh foto di `assets/anggota/` dengan nama `anggota1.jpg` … `anggota8.jpg`
(1 Hanif, 2 Raka, 3 Nadia, 4 Dimas, 5 Salsa, 6 Fajar, 7 Tari, 8 Bima).
Ukuran persegi sekitar 800×800 px. Selama belum ada, yang tampil foto contoh.

## 3. Ganti nama, julukan, cerita
Buka `index.html` di editor (VS Code / Notepad++), cari bagian `const initialScrapbookData`.
Di situ ada `gangName`, `heroDesc`, data 8 anggota (`name`, `nickname`, `habit`, `bio`, `quote`, `funFact`,
`avatar`), daftar foto galeri (`photos`), dan `timeline`.

Tombol **"Edit & Tambah Foto"** di website juga bisa dipakai, tapi perubahannya **hanya tersimpan di browser
yang dipakai saat itu** (localStorage), tidak ikut ke file. Untuk perubahan permanen, edit langsung `index.html`.
Kalau sudah edit file tapi tampilannya tidak berubah, klik "Edit & Tambah Foto" lalu "Reset Default".

## 4. Peta Jejak Perjalanan
Di `index.html`, cari `const JEJAK`. Tiap tempat punya:
`nama`, `daerah`, `lat`, `lng`, `tanggal`, `catatan`, `foto`, dan `titikAwal: true` untuk titik kumpul (pin hijau ★).

- **Urutan di daftar = urutan rute** garis putus-putus di peta.
- Cara dapat `lat`/`lng`: buka Google Maps, klik kanan lokasinya, klik angka koordinat yang muncul (otomatis tersalin).
  Angka pertama = `lat`, angka kedua = `lng`.
- Total jarak dan jumlah tempat dihitung otomatis. Jaraknya perkiraan, yaitu garis lurus × 1,3.
- Tombol **"Putar Rute"** menjalankan peta dari titik ke titik seperti tur.
- Data contoh (Jakarta → Mangunan → Bromo → Balekambang) masih karangan, ganti dengan rute asli kalian.

## 5. Hitung mundur trip berikutnya
Di `index.html`, cari `const NEXT_TRIP`, lalu isi:
- `judul`, `asal`/`kodeAsal`, `tujuan`/`kodeTujuan` (kode 3 huruf ala bandara, bebas), `gate`, `catatan`.
- `tanggal`: waktu kumpul/berangkat, contoh `"2027-03-20T05:00:00+07:00"` (+07:00 = WIB, +08:00 = WITA, +09:00 = WIT).
- `hitungDari`: patokan awal progress bar, misalnya tanggal pulang dari trip terakhir.
- `checklist`: daftar persiapan. Centangnya tersimpan di browser masing-masing, tidak sinkron antar teman.

Hitung mundurnya juga muncul sebagai stiker hijau "✈️ … hari lagi" di navbar.
Kalau tanggalnya lewat, tiket otomatis berubah jadi "Hari ini berangkat!", lalu "sudah terlaksana".

## 6. Malam Penghargaan Geng
Di `index.html`, cari `const AWARDS`. Tiap penghargaan punya:
- `ikon`: emoji.
- `kategori`: nama penghargaan.
- `pemenang`: nomor personel 1–8, sesuai urutan di Squad. Foto dan namanya diambil otomatis.
- `alasan`: kalimat lucu alasan menang.

Jumlah kategori bebas, dan satu orang boleh menang lebih dari sekali.
Amplop dibuka dengan klik (ada konfeti), atau pakai tombol "Buka Semua" / "Tutup Lagi".

## 7. Struk Trip (statistik & patungan)
Di `index.html`, cari `const STRUK`.
- `statistik`: daftar angka lucu, misalnya `{ item: "Mie rebus telur", qty: "16", satuan: "porsi" }`.
- `pengeluaran`: biaya dalam rupiah, ditulis angka saja tanpa titik, misalnya `harga: 2400000`.
- `kasTerkumpul`: total uang patungan yang masuk.
- **Total, patungan per orang (÷8), dan sisa kas dihitung otomatis.**
- `anotasi`: 4 coretan tulisan tangan di kiri/kanan struk (hanya tampil di layar lebar).

Struknya "tercetak" dari printer saat pertama kali di-scroll. Tombol "Cetak Ulang" mengulang animasinya.

## 8. Membuka & meng-online-kan
- Lokal: klik dua kali `index.html`. Kalau video tidak mau main, jalankan `python -m http.server 5520`
  di folder ini lalu buka http://localhost:5520.
- Online gratis: drag & drop folder ini ke Netlify Drop, atau pakai Vercel / GitHub Pages.
- Website ini butuh internet untuk font, ikon, dan Tailwind (diambil dari CDN).
