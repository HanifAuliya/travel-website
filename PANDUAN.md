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
npm run build
```

3. Buka `http://kita-kita.test` (atau `php artisan serve` lalu `http://localhost:8000`).

Saat mengubah tampilan/CSS/JS, jalankan `npm run dev` biar otomatis ter-update.

## Di mana mengubah isi?

Semua data ada di database, isinya diisi dari **`database/seeders/KitaKitaSeeder.php`**:

| Bagian | Bagian di seeder |
|---|---|
| Nama geng, deskripsi hero, quote, video landing | `settings` |
| 8 anggota squad | `members` |
| Galeri polaroid (tab: Puncak, Pantai, Jajan, Candid) | `photos` |
| Timeline & momen receh | `timeline_entries` |
| Peta jejak / tempat yang sudah dikunjungi (lat/lng) | `stops()` |
| Malam penghargaan | `awards` |
| Trip berikutnya + checklist + **rencana tujuan** (peta di `/next-trip`) | `trip()` |
| Struk trip yang sudah lewat (landing page) | `receipt()` |
| Struk estimasi biaya trip berikutnya (`/next-trip`) | `EstimasiTripSeeder.php` — bisa dijalankan sendiri: `php artisan db:seed --class=EstimasiTripSeeder` |

Setelah mengubah seeder: `php artisan migrate:fresh --seed`
⚠️ Perintah ini **menghapus** pesan buku tamu & status checklist yang sudah ada.

## Dua halaman

- **`/`** — landing page tentang geng kita: squad, award, peta jejak (tempat yang **sudah** dikunjungi), galeri, momen, struk, buku tamu, plus kartu teaser trip berikutnya.
- **`/next-trip`** — boarding pass + hitung mundur, checklist persiapan, peta rencana (tempat yang **akan** dikunjungi), dan struk estimasi biaya + target nabung per bulan.

Di tabel `stops`: `trip_id` kosong = sudah dikunjungi, `trip_id` terisi = rencana trip itu.

## Foto & video

- Foto anggota: `public/images/anggota/anggota1.jpg` … `anggota8.jpg` (kalau belum ada, otomatis pakai foto cadangan).
- Video landing: `public/video/landing.mp4` (kalau belum ada, tampil foto saja).

## Fitur bersama (Livewire)

- **Buku tamu**: pesan tersimpan di database dan dilihat semua orang (maks. 3 pesan/menit per pengunjung). Menghapus pesan lewat database (mis. HeidiSQL di Laragon, tabel `guestbook_notes`).
- **Checklist persiapan**: dicentang bersama, ikut ter-update otomatis tiap 30 detik.
- **Tracker kas** (`/next-trip#kas`): progres setoran tiap anggota terhadap target patungan dari struk estimasi. Kas terkumpul di struk estimasi = jumlah semua setoran.
  - Semua orang bisa lihat; **mencatat & menghapus setoran hanya bisa dengan PIN bendahara**.
  - PIN diatur di `.env`: `BENDAHARA_PIN=...` (kosongkan untuk mematikan pencatatan dari website). Setelah mengubah `.env`, jalankan `php artisan config:clear`.
  - Contoh setoran ada di `database/seeders/SetoranSeeder.php`. ⚠️ Menjalankan seeder itu menghapus semua setoran trip tersebut.
- **Galeri**: tab tersimpan di URL (`?tab=...`) jadi bisa dibagikan.

## Struktur singkat

- `resources/views/home.blade.php` + `resources/views/sections/*` — tampilan tiap bagian
- `app/Livewire/*` + `resources/views/livewire/*` — galeri, buku tamu, checklist
- `resources/js/components/*` — interaksi Alpine (peta, amplop, struk, hitung mundur, dll.)
- `resources/css/app.css` — warna tema & gaya scrapbook
