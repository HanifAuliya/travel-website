# Panduan Website "8 Kepala, 1 Arah" (Laravel + Livewire)

Website scrapbook trip geng kita, sekarang pakai **Laravel 13 + Livewire 4 + Tailwind v4**, jalan di **Laragon** (MySQL).

## Menjalankan pertama kali

1. Nyalakan Laragon (Apache/Nginx + MySQL), lalu klik **Reload** supaya `http://kita-kita.test` aktif.
2. Di folder `D:\laragon\www\kita-kita`:

```powershell
composer install
npm install
copy .env.example .env   # kalau belum ada .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
npm run build
```

3. Buka `http://kita-kita.test` (atau `php artisan serve` lalu `http://localhost:8000`).

Saat mengubah tampilan/CSS/JS, jalankan `npm run dev` biar otomatis ter-update.

## Halaman admin (`/admin`)

Semua isi website diedit lewat **`/admin`** (ada link "🛠️ Admin" di footer), tanpa perlu ubah seeder atau reset database:

- **Next Trip**: trip, itinerary, rencana tujuan, checklist, voting + pilihan voting, **struk estimasi** (editor khusus), **setoran kas**.
- **Scrapbook**: anggota, award, peta jejak, foto galeri, momen receh, **struk trip** (editor khusus), buku tamu, skor kuis, teks situs (nama geng, hero + statistiknya, kata pengantar struk, footer).
- **Editor struk**: kepala struk, baris pengeluaran & statistik, dan coretan tangan diisi di satu halaman, dengan pratinjau struk di sebelah kanan yang ikut berubah. Semua tersimpan otomatis.
- Field foto (anggota, foto galeri, peta) bisa **upload langsung** dari admin, atau tempel URL/path.
- Tiap **Ubah / Tambah** data muncul **🧾 struk perubahan** di samping form: nilai lama dicoret → nilai baru disorot, ikut berubah selagi mengetik, plus jumlah perubahannya. Cek dulu di struk itu sebelum pencet Simpan.

Akun admin:
- Login pakai **email atau username** (cukup ketik `admin`). Bikin ulang akun: `php artisan db:seed --class=AdminSeeder` → username `admin`, password `password` (akun admin lama dihapus). ⚠️ Gampang ditebak: ganti setelah deploy dengan `php artisan kita:admin`.
- Ganti password / buat akun baru kapan saja: `php artisan kita:admin`
- Login salah 5× dalam semenit → harus menunggu dulu.

## Data awal (seeder)

Isi contoh awal ada di `database/seeders/` (`KitaKitaSeeder`, `EstimasiTripSeeder`, `SetoranSeeder`, `FiturGengSeeder`).
`php artisan migrate:fresh --seed` mengembalikan semua ke contoh awal.
⚠️ Perintah ini **menghapus semua data** (buku tamu, foto upload, setoran, voting, skor kuis). Setelah website dipakai, edit lewat `/admin` saja.

## Halaman

- **`/`** — landing page kenangan: squad, peta jejak (tempat yang **sudah** didatangi), galeri (**bisa upload dari HP**), struk trip, momen receh, award, papan catatan, **kuis kenal squad + papan skor**, plus kartu teaser trip berikutnya.
- **`/next-trip`** — boarding pass + hitung mundur, checklist, peta rencana (tempat yang **akan** dikunjungi), **itinerary jam per jam**, **prakiraan cuaca**, **voting**, struk estimasi biaya + target nabung, dan tracker kas.

- **`/skd`** — **Latihan SKD CPNS** (link "📚 Latihan SKD" di header). Lihat bagian di bawah.

Di tabel `stops`: `trip_id` kosong = sudah dikunjungi, `trip_id` terisi = rencana trip itu.

## Latihan SKD CPNS (`/skd`)

- **Buat room**: pilih karakter (salah satu dari kita berdelapan — nama ikut otomatis, maks. 8 orang per room), pilih subtes (TWK/TIU/TKP, boleh campur) & kategori, jumlah soal, waktu per soal (atau santai), live score tiap 5/10 soal, dan pembahasan nyala/mati. **Latihan Sendiri** = room satu orang yang langsung mulai.
- **Gabung**: masukkan kode 4 huruf atau buka link `/skd/KODE`. Pemain baru boleh nyusul saat soal sudah jalan.
- **Keluar & masuk lagi**: tombol **🚪 Keluar** ada di atas room. Yang keluar nggak ditunggu jawab/siap, skornya tetap; kalau host yang keluar, mahkota pindah ke pemain lain. Putus jaringan / ganti HP / habis keluar → buka link room, pilih karakter yang sama (tanda 🔁 lanjut) dan lanjut dengan skor yang sama.
- **Satu karakter satu orang**: karakter yang masih dipegang pemain di room (belum pencet Keluar) dikunci 🔒 — walau HP-nya lagi putus, orang lain nggak bisa nyerobot. HP/browser yang sama tetap bisa masuk lagi. Kalau orangnya ganti HP/browser, **host** pencet **🔓 Lepas** di kotak "📵 Lagi putus koneksi", lalu dia bisa pilih karakternya lagi (skor tetap). Database juga menolak karakter kembar dalam satu room.
- **Kabar room**: pojok kanan atas muncul kabar kalau ada yang masuk, keluar, putus koneksi, atau nyambung lagi. Kalau koneksi HP sendiri putus muncul pita merah, dan begitu nyambung lagi ada kabar "✅ udah nyambung lagi".
- **Telat masuk**: room yang sudah jalan tetap bisa dimasuki lewat link/kode. Yang telat nyusul mulai soal yang sedang berjalan (soal sebelumnya nggak dihitung), di klasemen ada tanda "⏱️ nyusul dari soal N".
- **Alur**: soal → (semua jawab / waktu habis / host tutup) → kunci + **cara ngerjain** + **trik cepat** → tiap anggota pencet **✋ Siap lanjut** (semua siap = otomatis lanjut; host punya **⏩ Lanjut duluan** kalau ada yang kendala) → tiap N soal **live score** (naik/turun posisi) → hasil akhir: podium, nilai per subtes + perkiraan nilai SKD vs passing grade, kategori terlemah, dan daftar soal yang belum tepat beserta pembahasannya.
- **Suara**: efek suara disintesis di browser (`resources/js/components/suara-skd.js`, tanpa file audio): soal baru, jawab, benar/salah, detak 5 detik terakhir, siap, live score, hasil akhir. Tombol **🔊 Suara** di atas room untuk mematikan (tersimpan di browser).
- **Nilai**: TWK & TIU benar 5, salah 0; TKP sesuai bobot tiap opsi (1–5). Urutan opsi diacak per room supaya kunci nggak selalu di huruf yang sama.
- **Bank soal**: `/admin/skd-soal` (bisa dicari, tambah, ubah, nonaktifkan). Impor massal dari Excel (sheet TWK, TIU, TKP):
  ```
  php artisan skd:impor "path/ke/Bank_Soal.xlsx"
  ```
  Semua baris disimpan (dikenali lewat kode soal, mis. `TIU-0001`), jadi aman diimpor ulang — kode yang sama diperbarui. Soal yang isinya kembar tetap disimpan, tapi satu room tidak akan pernah dapat dua soal yang isinya sama. File Excel & isi bank soal **tidak** ikut ke Git — impor di tiap server.
- Semua konfirmasi (`wire:confirm`) di situs memakai dialog SweetAlert gaya kolase (`resources/js/components/konfirmasi.js`).
- Room memakai polling Livewire (±1,5 detik), tidak perlu server websocket.

## Foto & video

- Foto anggota: `public/images/anggota/anggota1.jpg` … `anggota8.jpg` (kalau belum ada, otomatis pakai foto cadangan).
- Video landing: `public/video/landing.mp4` (kalau belum ada, tampil foto saja).

## Fitur bersama (Livewire)

- **Buku tamu**: pesan tersimpan di database dan dilihat semua orang (maks. 3 pesan/menit per pengunjung). Hapus pesan lewat `/admin/buku-tamu`.
- **Checklist persiapan**: dicentang bersama, ikut ter-update otomatis tiap 30 detik.
- **Upload foto**: tombol "📤 Tambah Foto dari HP" di galeri. JPG/PNG/WEBP maks. 10 MB, tersimpan di `storage/app/public/galeri` (butuh `php artisan storage:link`). Maks. 15 foto/jam per pengunjung. Hapus/ubah lewat `/admin/foto`.
- **Kuis**: 8 soal acak dari data anggota & award. Kunci jawaban & skor dihitung di server, jadi tidak bisa dicurangi lewat browser.
- **Voting**: pilih nama dulu, lalu klik pilihan. Satu anggota satu suara per voting (bisa diganti selama belum ditutup). Voting tanpa trip = voting umum.
- **Itinerary**: jam ditulis dalam zona waktu tujuan (atur di menu Trip). Saat trip berjalan muncul tanda "📍 SEKARANG DI SINI".
- **Cuaca**: dari Open-Meteo (gratis, tanpa API key), otomatis muncul ± 15 hari sebelum berangkat, disimpan sementara 3 jam.
- **Tracker kas** (`/next-trip#kas`): progres setoran tiap anggota terhadap target patungan dari struk estimasi. Setoran dicatat lewat `/admin/setoran`.
- **Galeri**: filter kategori (`?tab=...`) dan filter tempat (`?tempat=...`) tersimpan di URL jadi bisa dibagikan. Chip tempat muncul otomatis dari kolom "Tempat" tiap foto (isi di `/admin/foto` atau saat upload).
- **Peta jejak**: awalnya fokus ke kumpulan tempat yang paling banyak & berdekatan (±15 km); tombol "🗺️ Semua" menampilkan semua titik.

## Struktur singkat

- `resources/views/home.blade.php` + `resources/views/sections/*` — tampilan tiap bagian
- `app/Livewire/*` + `resources/views/livewire/*` — galeri, buku tamu, checklist, kuis, voting, cuaca, tracker kas
- `app/Admin/Resources.php` — daftar data yang bisa diedit di admin (tambah jenis data baru di sini)
- `app/Livewire/Admin/Kelola.php` — satu komponen untuk semua halaman admin
- `resources/js/components/*` — interaksi Alpine (peta, amplop, struk, hitung mundur, dll.)
- `resources/css/app.css` — warna tema & gaya scrapbook

## Deploy ke Hostinger (tanpa SSH)

Situs: **https://kitakita.haniefforlan.site** (subdomain; document root diarahkan ke `public_html/kitakita/public`).

```
public_html/
└── kitakita/          ← seluruh aplikasi + .env
    ├── .htaccess      ← menolak akses ke semua file di luar public/
    └── public/        ← document root subdomain
```

**Otomatis:** setiap push ke `main` menjalankan workflow **Test & Deploy** (`.github/workflows/deploy.yml`): tes → build di GitHub → kirim zip berisi file yang berubah ke `POST /_deploy/package` → `POST /_deploy/finish` (migrasi, `storage:link`, cache ulang). Hook hanya menerima header `X-Deploy-Token` yang cocok dengan `DEPLOY_TOKEN` di `.env` server, dan tidak pernah menimpa `.env`, `storage/`, atau `public/storage`.

Pengaturan GitHub (Settings → Secrets and variables → Actions):

| Jenis | Nama | Isi |
|---|---|---|
| Secret | `DEPLOY_TOKEN` | sama persis dengan `DEPLOY_TOKEN` di `.env` server |
| Secret | `FTP_SERVER` | IP server dari hPanel (deploy dikirim langsung ke server, melewati CDN) |
| Variable | `APP_URL` | `https://kitakita.haniefforlan.site` |
| Variable (opsional) | `PHP_VERSION` | versi PHP di hPanel (bawaan `8.4`) |

**Manual (pertama kali / darurat):** upload zip aplikasi lengkap (dengan `vendor` produksi & `public/build`) ke `public_html` lewat File Manager, ekstrak, isi `.env`, lalu panggil:

```powershell
curl.exe -X POST -H "X-Deploy-Token: <TOKEN>" -H "Accept: application/json" https://kitakita.haniefforlan.site/_deploy/finish
```

Yang **tidak** ikut git dan harus di-upload manual kalau berubah: `public/images/anggota`, `public/images/kenangan`, `public/video`. Foto yang di-upload lewat admin (`storage/app/public`) aman dari deploy.
Tanpa SSH, `php artisan kita:admin` tidak bisa dijalankan di server: ganti password admin di lokal lalu export/import database, atau minta dibuatkan hook khusus.

