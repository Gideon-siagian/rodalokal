# Rodalokal tahap 2B: panel admin (verifikasi KTP & mitra)

Tanggal: 2026-11-30
Status: disetujui pengguna, bagian per bagian.

## Tujuan

Saat ini verifikasi KTP pelanggan dan pendaftaran mitra masih simulasi:

- KTP yang diunggah saat checkout langsung dianggap terverifikasi.
- Mitra baru langsung `active` dan tampil di pencarian.

Tahap ini menambah **panel admin**. Lewat panel ini manusia memeriksa foto KTP + selfie, serta menyetujui, menolak, atau menangguhkan mitra. Hasilnya adalah fondasi kepercayaan platform.

**Bukan cakupan:**

- pembayaran Midtrans;
- notifikasi email/WhatsApp;
- klaim kerusakan;
- statistik bisnis;
- manajemen pesanan oleh admin;
- pembuatan akun admin lewat web.

## Keputusan pengguna

1. **Alur KTP: tetap bisa pesan.** Pelanggan yang KTP-nya masih diperiksa tetap bisa checkout. Mitra baru bisa menerima pesanan setelah admin menyetujui KTP.
2. **Mitra baru: bisa masuk, belum tampil.** Mitra pending bisa masuk dan menyiapkan profil/armada, tetapi kendaraannya belum muncul di pencarian.
3. **Akun admin: tanda `is_admin` di tabel `users`.** Admin masuk lewat login pelanggan yang sama. Tidak ada guard atau tabel terpisah, dan tidak memakai paket admin.

## Data

### Migrasi baru

| Tabel | Kolom | Keterangan |
|---|---|---|
| `users` | `is_admin` boolean, default false | Tidak ada di `$fillable`; diisi lewat `forceFill`. |
| `users` | `kyc_rejection_reason` string(300), nullable | |
| `users` | `kyc_reviewed_at` timestamp, nullable | |
| `partners` | `status_reason` string(300), nullable | |
| `partners` | `reviewed_at` timestamp, nullable | |
| `bookings` | `cancel_reason` string(300), nullable | |

Default kolom `partners.status` tetap `active`, supaya data lama dan factory tidak berubah. Pendaftaran mitra baru mengisi `pending` secara eksplisit.

### Nilai status

- **`users.kyc_status`:** `none` | `pending` | `verified` | `rejected`.
  - `User::isKycVerified()` tetap: `=== 'verified'`.
  - Tambah `isKycPending()`, `isKycRejected()`, dan `needsKycUpload()` (`none` atau `rejected`).
- **`partners.status`:** `pending` | `active` | `rejected` | `suspended`.
  - Tambah enum PHP `App\Enums\PartnerStatus` dengan `label()`. Kolom di-cast ke enum.
  - Pencarian tetap memfilter `active`.

## Alur KTP

1. **Checkout.**
   - Pelanggan dengan `needsKycUpload()` wajib mengunggah KTP + selfie. Setelah unggah, KTP disimpan di disk `local` (privat, seperti sekarang), lalu:
     - `kyc_status = pending`;
     - `kyc_rejection_reason = null`;
     - `kyc_reviewed_at = null`.
   - Pelanggan dengan status `pending` tidak perlu mengunggah lagi. Form checkout menampilkan "KTP sedang diperiksa admin".
2. **`BookingService::create`.**
   - Menolak bila `kyc_status` adalah `none` atau `rejected`, dengan pesan unggah KTP.
   - Menerima `pending` dan `verified`.
3. **`BookingService::accept`.** Bila KTP penyewa belum `verified`, lempar `InvalidBookingTransition` dengan pesan "KTP penyewa masih diperiksa admin. Pesanan bisa diterima setelah KTP disetujui."
4. **Kartu pesanan mitra.**
   - KTP `verified`: tampil "KTP terverifikasi".
   - KTP `pending`: tampil "KTP sedang diperiksa", dan tombol **Terima pesanan** dinonaktifkan (`disabled`) dengan keterangan.
   - Tombol **Tolak** tetap bisa dipakai.
5. **Batas jawab 60 menit tetap berlaku.** Bila lewat, pesanan kedaluwarsa dengan pengembalian dana 100% (perilaku `expireOverdue` yang sudah ada).
6. **Admin menyetujui KTP:**
   - `kyc_status = verified`;
   - `kyc_verified_at = now`;
   - `kyc_reviewed_at = now`.
7. **Admin menolak KTP (alasan wajib):**
   - `kyc_status = rejected`;
   - `kyc_rejection_reason = alasan`;
   - `kyc_reviewed_at = now`.
   - Semua pesanan pelanggan itu yang berstatus `MenungguKonfirmasi` ditutup lewat `BookingService::cancelForRejectedKyc(Booking, string $reason)`. Hasilnya:
     - status `Dibatalkan`;
     - pengembalian dana 100%;
     - `cancel_reason = 'Verifikasi KTP ditolak: '.$reason`.
   - Pesanan dengan status lain tidak disentuh. Pesanan seperti itu tidak mungkin ada, karena mitra tidak bisa menerima pesanan dari KTP yang belum disetujui.
8. **Tampilan pelanggan.**
   - Halaman detail pesanan yang dibatalkan menampilkan `cancel_reason` bila ada.
   - Halaman profil dan checkout menampilkan status KTP. Bila ditolak, alasannya ikut tampil, bersama ajakan unggah ulang saat checkout.

## Alur mitra

1. **Pendaftaran** (`Mitra\AuthController::register`) membuat mitra dengan `status = pending`.
   - Pesan sambutan: "Pendaftaran diterima. Lengkapi profil dan armada; rentalmu tampil di pencarian setelah diverifikasi admin."
2. **Login mitra** diizinkan untuk status `pending`, `active`, dan `rejected`.
   - Untuk `suspended`, login gagal dengan pesan "Akun rental ditangguhkan: {alasan}".
   - Batas lima percobaan gagal yang sudah ada tetap berlaku.
3. **Middleware baru `partner.not-suspended`** dipasang pada grup rute mitra yang sudah login. Bila mitra yang sedang login berstatus `suspended`, middleware ini:
   - mengeluarkannya dari guard `partner`;
   - membatalkan sesi;
   - mengarahkan ke `mitra.login` dengan pesan berisi alasannya.
4. **Banner di dashboard mitra:**
   - `pending`: "Rentalmu sedang diverifikasi admin. Kendaraan belum tampil di pencarian."
   - `rejected`: "Pendaftaran rental ditolak: {alasan}. Hubungi admin untuk informasi lebih lanjut."
5. **Transisi status oleh admin.** Dilakukan lewat `App\Services\PartnerReview`. Transisi yang tidak sah melempar exception, dan admin melihat pesan galat.

   | Aksi | Dari status | Ke status | Alasan |
   |---|---|---|---|
   | Setujui | `pending`, `rejected` | `active` | dihapus |
   | Tolak | `pending` | `rejected` | wajib |
   | Tangguhkan | `active` | `suspended` | wajib |
   | Aktifkan lagi | `suspended` | `active` | dihapus |

   Setiap aksi mengisi `reviewed_at = now`. Penangguhan tidak mengubah pesanan yang sudah ada.

## Panel admin

### Akses

- **Middleware `admin`** (`EnsureUserIsAdmin`): pengguna guard `web` yang login dan `is_admin = true`. Selain itu 403. Untuk tamu, `auth` lebih dulu mengarahkan ke `/login`.
- **Rute:** prefiks `/admin`, nama `admin.*`, dengan middleware `auth` + `admin`.
- **Login.** Setelah login, `AuthenticatedSessionController` mengarahkan admin ke `admin.dashboard`. Pelanggan biasa tetap ke `intended(dashboard)`.
- **Navbar situs:** tautan "Admin" tampil bila `auth()->user()?->is_admin`.
- **Perintah artisan** `rodalokal:jadikan-admin {email}` mengisi `is_admin = true`. Bila email tidak ditemukan, perintah gagal dengan kode bukan nol.
- **File KTP.** `KycFileController` mengizinkan pemilik **atau admin**. Header `no-store` tetap.

### Layout `x-admin-layout`

- Sidebar kiri seperti `x-mitra-layout`, tetapi berlatar `brand-deep` dengan teks terang dan logo `light`.
- Menu:
  - Ringkasan;
  - Verifikasi KTP, dengan penghitung jumlah `pending`;
  - Mitra, dengan penghitung jumlah `pending`;
  - Ke situs;
  - Keluar.
- Penghitung diisi lewat view composer.
- Di layar sempit, sidebar menjadi bar atas (pola yang sama dengan `x-mitra-layout`).

### Halaman

1. **Ringkasan `/admin`.**
   - Empat kotak angka: KTP menunggu, mitra menunggu, mitra ditangguhkan, pesanan tertahan KTP.
   - Pesanan tertahan KTP = pesanan `MenungguKonfirmasi` yang KTP penyewanya `pending`.
   - Dua daftar pendek, masing-masing lima antrean terlama: KTP menunggu dan mitra menunggu.
2. **Verifikasi KTP `/admin/kyc`.**
   - Tab **Menunggu** berisi pengguna `pending`, diurutkan dari `updated_at` terlama. Setiap baris memuat nama, email, waktu unggah, dan jumlah pesanan tertahan.
   - Tab **Riwayat** berisi `verified` + `rejected`, terbaru di atas, dengan paginasi 20.
   - **Detail `/admin/kyc/{user}`:**
     - foto KTP dan selfie berdampingan, keduanya tautan untuk membuka ukuran penuh di tab baru;
     - nama, email, telepon, tanggal daftar;
     - daftar pesanan tertahan;
     - status saat ini dan alasan bila ditolak.
   - **Aksi:**
     - POST `/admin/kyc/{user}/setujui`;
     - POST `/admin/kyc/{user}/tolak` dengan `reason` wajib, 5–300 karakter.
     - Aksi hanya sah untuk pengguna `pending`. Status lain menghasilkan pesan galat.
3. **Mitra `/admin/mitra`.**
   - Tab per status lewat query `?status=pending|active|rejected|suspended`, default `pending`.
   - Setiap baris memuat nama, kota, area, tanggal daftar, jumlah kendaraan, dan status.
   - **Detail `/admin/mitra/{partner}`:**
     - profil: nama, email, telepon, alamat, area, kota;
     - peta Leaflet titik persis (komponen `areaMap` dengan `exact: true`);
     - daftar armada dengan foto, model, plat, dan harga;
     - status, alasan, dan `reviewed_at`.
   - **Aksi**, berupa POST ke `/admin/mitra/{partner}/{aksi}`:
     - aksi: `setujui`, `tolak`, `tangguhkan`, `aktifkan`;
     - `reason` wajib untuk `tolak` dan `tangguhkan`;
     - tombol yang tampil hanya aksi yang sah untuk status saat ini.

### Gaya

Memakai token dan kelas yang sudah ada: `.btn`, `.btn-out`, `.btn-danger`, `.panel`, `.badge`, `.chip-*`, `bg-mint`, `section-head`, dan Poppins. Tidak ada token baru.

## Data demo (`DemoSeeder`)

- Admin: `admin@rodalokal.test` / `password`, `is_admin = true`, KTP `verified`.
- **Pelanggan pending:**
  - "Sari Pelanggan Baru" (`sari@rodalokal.test` / `password`) dengan `kyc_status = pending`;
  - foto KTP/selfie contoh dibuat dengan GD: gambar polos bertuliskan "CONTOH KTP" / "CONTOH SELFIE", disimpan di disk `local`;
  - satu pesanan `MenungguKonfirmasi` ke Kaliurang Motor.
- **Mitra pending:** "Gili Scooter" (Lombok, `gili@rodalokal.test` / `password`, status `pending`) dengan dua motor berfoto.
- Mitra dan pelanggan demo lain tetap `active` / `verified`.
- README diperbarui: akun admin, cara mencoba panel admin, dan perintah `rodalokal:jadikan-admin`. Baris "Panel admin" dihapus dari catatan tahap 2.

## Galat dan keamanan

- **Akses:**
  - semua aksi admin memakai POST + CSRF;
  - akses non-admin ke `/admin/*` menghasilkan 403;
  - tamu diarahkan ke login.
- **Validasi aksi:**
  - alasan dibatasi 5–300 karakter;
  - transisi tidak sah ditolak di service dan tampil sebagai flash galat;
  - aksi pada KTP yang tidak `pending` ditolak.
- **File KTP:** hanya pemilik dan admin; pengguna lain mendapat 403.
- **Atribut sensitif:** `is_admin` tidak *mass-assignable*, jadi form profil atau pendaftaran tidak bisa mengubahnya.

## Pengujian

Tes fitur baru:

- akses admin: tamu diarahkan, non-admin 403, admin 200;
- login admin diarahkan ke `/admin`;
- perintah artisan `jadikan-admin`;
- checkout dengan unggah KTP menghasilkan `pending`, dan pesanan tetap dibuat;
- `accept` ditolak saat KTP `pending`, dan kartu mitra menampilkan tombol nonaktif;
- admin menyetujui KTP, lalu mitra bisa menerima pesanan;
- admin menolak KTP: pesanan menunggu dibatalkan dengan pengembalian 100% dan `cancel_reason`, lalu pelanggan wajib mengunggah ulang;
- KTP bisa dibuka admin, sedangkan pengguna lain mendapat 403;
- pendaftaran mitra menghasilkan `pending`, mitra bisa masuk, tidak tampil di pencarian, dan banner tampil;
- setiap transisi status mitra yang sah, dan transisi tidak sah ditolak;
- mitra `suspended` tidak bisa login, dan sesi yang aktif dikeluarkan oleh middleware;
- ringkasan menampilkan angka yang benar;
- `DemoSeederTest` diperbarui.

Tes lama yang mengandalkan verifikasi otomatis saat checkout disesuaikan.

## Branch

Branch `tahap-2b` dibuat dari `master` (commit 27d41c4).
