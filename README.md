# INVENTRA — Manajemen Barang & Stok Mega Buwana

> Aplikasi web (pemilik) + REST API + aplikasi mobile Flutter untuk mencatat stok gudang, barang masuk dari distributor, perjalanan pengiriman ke toko langganan per rute, penjualan cash/tempo, dan laporan. Mitra: **Mega Buwana**, Lampung.

## 🌐 Demo Live

- Website: **https://inventra-backend-production-c464a53e.up.railway.app**
- REST API: `https://inventra-backend-production-c464a53e.up.railway.app/api/v1`
- Aplikasi mobile (Flutter): https://github.com/Faisal-Hanief/inventra-mobile
- Website profil Mega Buwana (publik): **https://inventra-backend-production-c464a53e.up.railway.app/mega-buwana**

## 🔑 Akun Demo Pengujian

| No  | Role / Hak Akses    | Username  | Password      | Keterangan Akses                                                                        |
| :-: | :------------------ | :-------- | :------------ | :-------------------------------------------------------------------------------------- |
|  1  | **Pemilik** (admin) | `pemilik` | `password123` | Web + mobile: dashboard, data barang, penjualan, penyesuaian stok, laporan, master data |
|  2  | **Petugas gudang**  | `gudang`  | `password123` | **Hanya aplikasi mobile**: barang masuk, muatan, catat sisa (ditolak di web)            |

> Akun dibuat otomatis oleh `php artisan db:seed` (`database/seeders/UserSeeder.php`).

## 👥 Tim Pengembang — Kelompok 04 "Raja Jawa" (IF24Cx)

| Nama                    | NPM      | Peran Utama             | Akun GitHub             |
| ----------------------- | -------- | ----------------------- | ----------------------- |
| Muhammad Faisal Hanief  | 24312201 | PM / Tech Lead          | @Faisal-Hanief          |
| Muhammad Arkaan Andrean | 24312242 | Frontend Developer      | @muhammadarkaanandrean  |
| Muhammad Tarikat        | 24312205 | UI/UX Designer          | @muhammadtarikat-crypto |
| Revaliano Daffa Irawan  | 23312131 | API & Security Engineer | @Daffairawan            |

## 🛠️ Tech Stack

- **Frontend web:** Laravel Blade + **Tailwind CSS 4** (Vite), Vanilla JavaScript **Fetch API** (pencarian barang debounce 400 ms + AbortController), Leaflet.js
- **Backend:** **Laravel 13** (PHP 8.4), REST API `/api/v1`, autentikasi **Laravel Sanctum** (Bearer Token), validasi server (HTTP 422), rate limiting
- **Hosting:** Railway (PHP 8.4, Railpack, HTTPS)
- **Database:** MySQL (lokal: Laragon; produksi: **Railway MySQL**)
- **Mobile:** Flutter 3 (go_router, dio, provider, flutter_map, mobile_scanner)
- **API eksternal:**
    1. **Google Gemini API** — Scan AI surat jalan & nota (isian form terisi otomatis, diperiksa pengguna)
    2. **OpenStreetMap + Leaflet** — peta rute dan penandaan lokasi toko
    3. **Nominatim (OSM)** — pencarian nama daerah di peta
- **Lainnya:** dompdf (laporan & nota PDF), PhpSpreadsheet (laporan Excel), qrcode (label QR barang)

## ✨ Fitur Utama

1. Login pemilik (web) & token Sanctum (mobile), hak akses per peran
2. Dashboard: omzet bulanan/tahunan, cash vs tempo, grafik, barang terlaris, stok perlu perhatian
3. Data barang (CRUD + nonaktif), **pencarian langsung (Fetch API)**, label QR, barang per bal harga per kg
4. Barang masuk dari distributor (selisih surat jalan vs diterima, foto dokumen)
5. Perjalanan per rute: muatan → berangkat → nota per toko → sisa kembali (selisih wajib diberi keterangan)
6. Riwayat mutasi stok & penyesuaian stok (stok opname) — semua lewat `StokService` dalam `DB::transaction` + `lockForUpdate`
7. Laporan stok, penjualan, barang masuk, pergerakan stok → **PDF & Excel**; nota penjualan PDF
8. Master data: distributor, rute & toko (urutan kunjungan + peta), jenis & satuan, pengguna
9. Lonceng notifikasi (web & mobile): stok menipis/habis, barang masuk selisih, perjalanan berjalan
10. **Website profil Mega Buwana** (`/mega-buwana`, tanpa login): beranda, produk (jenis & ukuran diambil langsung dari data barang aktif, tanpa harga dan stok), tentang, galeri, kontak (WhatsApp & Google Maps). Isi toko diatur di `config/profil.php`; foto asli cukup disimpan di `public/images/mega-buwana/` dan otomatis menggantikan ilustrasi

## ⚙️ Cara Install & Menjalankan di Komputer Lokal

```bash
git clone https://github.com/Faisal-Hanief/inventra-backend.git
cd inventra-backend
cp .env.example .env            # lalu isi DB_* dan (opsional) GEMINI_API_KEY
composer install
npm install
php artisan key:generate
php artisan migrate --seed      # akun demo, barang, toko per rute
php artisan db:seed --class=SimulasiSeeder   # (opsional) data transaksi simulasi 3 bulan
php artisan storage:link
php artisan serve               # terminal 1
npm run dev                     # terminal 2
```

Pengujian otomatis: `php artisan test`

### Keamanan Aplikasi

Aplikasi menerapkan beberapa mekanisme keamanan untuk melindungi komunikasi dan akses API:

1. **Security Headers**
    - `X-Content-Type-Options: nosniff` — mencegah browser menebak tipe konten.
    - `X-Frame-Options: SAMEORIGIN` — membatasi halaman agar hanya dapat ditampilkan dalam frame dari origin yang sama.
    - `Referrer-Policy: strict-origin-when-cross-origin` — mengatur informasi referrer yang dikirim saat berpindah halaman.

2. **Rate Limiting Login**
    - Endpoint `POST /api/v1/login` dibatasi maksimal 10 percobaan dalam satu menit.
    - Jika batas terlampaui, API mengembalikan HTTP `429 Too Many Requests`.

3. **Pengujian Keamanan**
    - Pengujian security headers.
    - Pengujian pembatasan percobaan login.
    - Jalankan seluruh pengujian menggunakan `php artisan test`.

## 📮 Postman

Koleksi lengkap: [`postman_collection.json`](postman_collection.json). Import ke Postman, jalankan **Login pemilik** (token tersimpan otomatis ke variabel `{{token}}`), ubah `{{base_url}}` ke URL live bila perlu.

Format respons API:

```json
{ "status": "success", "success": true, "message": "Berhasil", "data": { } }
{ "status": "error", "success": false, "message": "Data yang dikirim belum benar.", "errors": { } }
```

## 📸 Tangkapan Layar

**1. Beranda publik**

![Beranda publik](docs/screenshots/01_beranda_desktop.png)

**2. Tampilan mobile 375px (menu terbuka)**

![Tampilan mobile 375px (menu terbuka)](docs/screenshots/02_tampilan_mobile.png)

**3. Login + validasi (akun gudang ditolak di web)**

![Login + validasi (akun gudang ditolak di web)](docs/screenshots/03_login_validasi.png)

**4. Dashboard pemilik**

![Dashboard pemilik](docs/screenshots/04_dashboard_admin.png)

**5. Form tambah barang**

![Form tambah barang](docs/screenshots/05_form_crud.png)

**6. Perjalanan & nota penjualan (PDF)**

![Perjalanan & nota penjualan (PDF)](docs/screenshots/06_fitur_utama.png)

**7. Postman REST API (server live)**

![Postman REST API (server live)](docs/screenshots/07_rest_api_postman.png)

**8. API eksternal: peta Leaflet/OSM + Nominatim**

![API eksternal: peta Leaflet/OSM + Nominatim](docs/screenshots/08_api_eksternal.png)

## 📝 Catatan Data

- Daftar barang dan toko per rute berasal dari Mega Buwana.
- Transaksi dari `SimulasiSeeder` adalah **data simulasi** (no. dokumen `SIM-…`, catatan `[SIMULASI]`), bukan transaksi asli mitra.
