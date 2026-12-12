# PesanYuk: Platform Food Ordering Multi-Restoran

Final Project mata kuliah Web Framework (tema FOODORDER). Pembeli memesan menu dari beberapa
restoran dalam satu checkout (dine-in atau takeaway), membayar sekali lewat **Midtrans Snap Sandbox**,
lalu menerima pop-up setiap kali status pesanan berubah.

**Stack:** Laravel 13 · PHP 8.3+ · SQLite (development) / MySQL (demo & pengumpulan) · Blade · Bootstrap 5 · JavaScript · Chart.js · Midtrans Snap

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed      # membuat 10 tabel + data demo (20 restoran, 300 menu)
php artisan storage:link        # agar logo & foto menu yang diunggah bisa tampil
php artisan serve               # buka http://localhost:8000
```

Bootstrap, Bootstrap Icons, dan Chart.js dimuat dari CDN, jadi **tidak perlu `npm`**. Komputer cukup terhubung ke internet
(Midtrans juga membutuhkan internet).

Agar transaksi yang tidak dibayar otomatis dibatalkan setelah 15 menit (FR-16), jalankan di terminal kedua:

```bash
php artisan schedule:work
```

Tanpa scheduler pun, pembatalan tetap terjadi karena endpoint polling notifikasi ikut memeriksa transaksi kedaluwarsa.

## Menjalankan dengan Docker

Butuh Docker Desktop. Container: `app` (PHP 8.4 + Apache), `db` (MySQL 8.4), `scheduler` (`schedule:work`), `phpmyadmin`.

```bash
cp .env.example .env            # lalu isi APP_KEY (php artisan key:generate) dan MIDTRANS_*
docker compose up -d --build
```

| Layanan | Alamat |
|---|---|
| Aplikasi | <http://localhost:8000> |
| phpMyAdmin | <http://localhost:8080> |
| MySQL dari host | `127.0.0.1:3307`, user `pesanyuk` / `secret` |

- Saat pertama jalan, container otomatis menjalankan `migrate` dan seeder (jika tabel `users` masih kosong).
  Matikan dengan `AUTO_SEED=false` di `.env`.
- Nilai `DB_*` di `.env` diabaikan; compose memaksa koneksi ke MySQL container. Port & kredensial bisa diubah lewat
  `APP_PORT`, `PMA_PORT`, `DOCKER_DB_PORT`, `DOCKER_DB_DATABASE`, `DOCKER_DB_USERNAME`, `DOCKER_DB_PASSWORD`.
- Kode di-*copy* ke image, jadi setelah mengubah kode jalankan lagi `docker compose up -d --build`.
- Perintah artisan: `docker compose exec --user www-data app php artisan <perintah>`
  (contoh: `migrate:fresh --seed`).
- Ekspor database: `docker compose exec -T db mysqldump -u root -proot pesanyuk > database.sql`
  (jalankan di Git Bash/CMD; di PowerShell 5 hasil `>` jadi UTF-16).
- Hapus semua data (DB + upload): `docker compose down -v`.

## Deploy ke Cloudflare (Cloudflare Tunnel)

Cloudflare tidak menjalankan PHP + MySQL secara langsung. Aplikasi tetap berjalan di mesin sendiri
(VPS, server kampus, atau laptop yang menyala), lalu **Cloudflare Tunnel** menghubungkannya ke domain kamu
dengan HTTPS. Tidak perlu IP publik atau membuka port; webhook Midtrans juga jadi bisa diterima.

**Syarat:** akun Cloudflare dan domain yang DNS-nya sudah dikelola Cloudflare.

1. **Buat tunnel.** Cloudflare Dashboard → *Zero Trust* → *Networks* → *Tunnels* → *Create a tunnel* →
   pilih **Cloudflared**, beri nama (mis. `pesanyuk`). Salin **token** dari perintah instalasi yang ditampilkan
   (string panjang setelah `--token`). Lewati langkah instalasi; cloudflared sudah ada di compose.
2. **Atur public hostname** di tunnel tersebut:
   *Subdomain* `pesanyuk`, *Domain* `domainmu.com`, *Service* **HTTP** dengan URL **`app:80`**.
3. **Siapkan server:** pasang Docker, clone repo ini, lalu buat `.env` dari `.env.example` dan isi:
   ```env
   APP_KEY=base64:...                     # php artisan key:generate --show
   APP_URL=https://pesanyuk.domainmu.com
   CLOUDFLARE_TUNNEL_TOKEN=eyJ...
   DOCKER_DB_PASSWORD=<password-kuat>
   DOCKER_DB_ROOT_PASSWORD=<password-kuat-lain>
   MIDTRANS_SERVER_KEY=...
   MIDTRANS_CLIENT_KEY=...
   AUTO_SEED=true                         # opsional: isi data demo saat pertama jalan
   ```
   `APP_ENV=production`, `APP_DEBUG=false`, dan cookie HTTPS-only dipaksa oleh `docker-compose.prod.yml`.
4. **Jalankan:**
   ```bash
   docker compose -f docker-compose.prod.yml up -d --build
   docker compose -f docker-compose.prod.yml ps        # semua harus "running"/"healthy"
   ```
5. **Midtrans:** isi *Payment Notification URL* dengan `https://pesanyuk.domainmu.com/midtrans/notification`.
   Kalau webhook tidak masuk, cek *Security → Events* di Cloudflare; matikan *Bot Fight Mode*
   atau buat aturan *skip* untuk path `/midtrans/notification`.

Catatan:
- `AUTO_SEED=true` membuat akun demo berpassword `password`, termasuk super admin. Ganti passwordnya
  atau jangan aktifkan seed jika situs dibuka untuk umum.
- Versi produksi tidak membuka port MySQL dan tidak memakai phpMyAdmin. Akses database lewat
  `docker compose -f docker-compose.prod.yml exec db mysql -u root -p`.
- Update kode: `git pull` lalu `docker compose -f docker-compose.prod.yml up -d --build`.
- Backup: `docker compose -f docker-compose.prod.yml exec -T db sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" pesanyuk' > backup.sql`.

## Akun demo

Semua akun dibuat oleh `DatabaseSeeder` dengan password **`password`**.

| Peran | Email | Catatan |
|---|---|---|
| Super admin | `admin@pesanyuk.test` | Hanya bisa dibuat lewat seeder (FR-03) |
| Pembeli | `pembeli@pesanyuk.test` | Persona "Rina" |
| Penjual | `penjual@pesanyuk.test` | Warung Bu Sri (disetujui, buka) |
| Penjual | `penjual2@…` sampai `penjual20@pesanyuk.test` | `penjual19` = menunggu approval, `penjual20` = ditolak, `penjual18` = toko tutup |

## Konfigurasi Midtrans Sandbox

1. Buat akun di <https://dashboard.sandbox.midtrans.com>.
2. Buka **Settings → Access Keys**, lalu salin *Server Key* dan *Client Key* ke `.env`:
   ```env
   MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxxxx
   MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxxxx
   MIDTRANS_IS_PRODUCTION=false
   ```
3. Jalankan `php artisan config:clear`.
4. Bayar dengan simulator Sandbox, misalnya QRIS: salin URL QR ke <https://simulator.sandbox.midtrans.com>.

**Webhook (FR-15).** Midtrans tidak bisa mengirim notifikasi ke `localhost`. Ada dua pilihan:

- **Tanpa tunnel (cukup untuk demo lokal):** setelah pop-up Snap selesai, halaman otomatis menekan
  **"Cek status pembayaran"** yang menarik status dari API Midtrans (FR-17).
- **Dengan tunnel:** jalankan `ngrok http 8000`, lalu isi *Payment Notification URL* di
  **Settings → Payment → Notification URL** dengan `https://<subdomain>.ngrok-free.app/midtrans/notification`.

Server key hanya dipakai di backend (NFR-02). Webhook diverifikasi dengan `signature_key` SHA-512 (NFR-03),
dan pemrosesannya idempoten (NFR-05).

## Pindah ke MySQL

Migration Laravel tidak bergantung pada jenis database, jadi skema yang sama bisa langsung dipakai di MySQL.

1. Pasang MySQL (misalnya lewat XAMPP), lalu buat database `pesanyuk`.
2. Aktifkan driver PHP: di `php.ini`, hapus titik koma di baris `;extension=pdo_mysql`.
3. Ubah `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pesanyuk
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. Jalankan `php artisan migrate:fresh --seed`.
5. Ekspor untuk pengumpulan: `mysqldump -u root pesanyuk > ../../02_DATABASE/database.sql`.

## Menjalankan tes

```bash
php artisan test
```

Tes otomatis memakai SQLite in-memory dan memetakan skenario TC-01 sampai TC-15 di PRD.
TC-16 (tampilan 360 px) diuji manual lewat DevTools.

## Struktur kode

| Bagian | Lokasi |
|---|---|
| Model & relasi (10 tabel) | `app/Models`, `database/migrations` |
| Enum status (pesanan, pembayaran, restoran, peran) | `app/Enums` |
| Logika bisnis | `app/Services`: `CheckoutService`, `PaymentService`, `MidtransService`, `OrderService`, `ReportService` |
| Middleware peran & akun aktif | `app/Http/Middleware` |
| Validasi (Form Request) | `app/Http/Requests`, `lang/id/validation.php` |
| Hak akses (Policy) | `app/Policies` |
| Notifikasi (database) | `app/Notifications`, `public/js/app.js` (polling 5 detik) |
| Tampilan | `resources/views`, `public/css/app.css` |

## Tampilan & foto demo

- Tampilan responsif dari HP (360 px) sampai desktop. Di layar < 992 px muncul navigasi bawah sesuai peran,
  tabel admin/penjual berubah menjadi kartu bertumpuk, dan kategori bisa digeser horizontal.
- Foto makanan data demo (23 foto, lisensi Unsplash) ada di `database/seeders/images/` beserta `CREDITS.md`.
  Seeder menyalinnya ke `storage/app/public/demo/`, jadi jalankan `php artisan storage:link` agar foto tampil.

## Catatan cakupan

- Semua requirement **Must** sudah dikerjakan.
- **Should** yang dikerjakan: pencarian & filter kategori (FR-07), cek status pembayaran (FR-17), grafik dashboard (FR-34).
- **FR-24 (notifikasi browser)** memakai Notification API: notifikasi muncul di layar walau tab tidak aktif,
  selama tab aplikasi masih terbuka. Web Push penuh dengan service worker dan VAPID belum dikerjakan.
- **Could** (lupa password, bayar di kasir, balas ulasan, export CSV/PDF) belum dikerjakan.
