# Rodalokal tahap 2D: notifikasi email & lonceng

Tanggal: 2026-12-01
Status: disetujui pengguna.

## Tujuan

Pelanggan, mitra, dan admin diberi tahu saat terjadi kejadian penting. Notifikasi dikirim lewat **email** dan juga muncul di **lonceng dalam aplikasi**. Di komputer lokal, email bisa dilihat di **kotak surat demo**.

**Bukan cakupan:**

- WhatsApp/SMS;
- pengaturan preferensi notifikasi per pengguna;
- ringkasan harian;
- push notification.

## Keputusan pengguna

1. Saluran: email + lonceng di aplikasi.
2. Uji lokal: halaman kotak surat demo `/dev/surat`, yang hanya aktif di lingkungan lokal.

## Arsitektur

- **Notification Laravel.** Setiap kejadian punya satu kelas di `App\Notifications\`. Semua kelas turunan dari `RodalokalNotification` (abstrak) dan memakai saluran `['mail', 'database']`.
- **Antrean.** Kelas notifikasi mengimplementasikan `ShouldQueue`. Antrean `database` diset `after_commit => true`, jadi notifikasi baru diproses setelah transaksi data berhasil. Email yang gagal tidak membatalkan transaksi apa pun.
  - Untuk percobaan lokal, proses `php artisan queue:work` dijalankan. Sebetulnya `composer dev` sudah menjalankan `queue:listen`.
  - Tes memakai antrean `sync` (phpunit.xml).
- **Isi.** Setiap kelas hanya mendefinisikan `subject()`, `body()`, `url()`, dan `actionText()`. Kelas dasar membangun:
  - `toMail`: sapaan "Halo, {nama}", satu paragraf, satu tombol, penutup "Salam, tim Rodalokal";
  - `toArray`: `['title', 'body', 'url']`, untuk lonceng.
- **Admin penerima.** `App\Services\AdminNotifier::send(Notification)` mengirim ke semua `User` dengan `is_admin = true`.
- **Tampilan email bermerek.** Template email Laravel dipublikasikan (`vendor:publish --tag=laravel-mail`), lalu header diubah menjadi "rodalokal" berwarna hijau dan tombol utama memakai `#0B7A5C`.

## Kejadian dan penerima

| Kejadian | Pemicu (lokasi kode) | Penerima | Kelas |
|---|---|---|---|
| Pesanan baru, KTP penyewa terverifikasi | `BookingService::create` | mitra | `PesananBaru` |
| Pesanan tertahan KTP menjadi siap dijawab | `KycReview::approve` (setiap pesanan yang tadinya tertahan) | mitra | `PesananBaru` |
| Pesanan diterima | `BookingService::accept` | pelanggan | `PesananDiterima` |
| Pesanan ditolak | `BookingService::reject` | pelanggan | `PesananDitutup` |
| Pesanan kedaluwarsa (60 menit) | `BookingService::expireOverdue` | pelanggan | `PesananDitutup` |
| Pesanan tertahan KTP batal otomatis | `BookingService::expireStaleKycHolds` | pelanggan | `PesananDitutup` |
| Pelanggan membatalkan | `BookingService::cancelByCustomer` | mitra | `PesananDibatalkanPelanggan` |
| Pelanggan menandai sudah dikembalikan | `BookingService::requestReturn` | mitra | `KendaraanDikembalikan` |
| Pengembalian dikonfirmasi tanpa klaim | `BookingService::confirmReturn` (bukan dari `fileClaim`) | pelanggan | `SewaSelesai` |
| KTP disetujui | `KycReview::approve` | pelanggan | `KtpDisetujui` |
| KTP ditolak | `KycReview::reject` | pelanggan | `KtpDitolak` (menyebut jumlah pesanan yang dibatalkan) |
| KTP baru diunggah | `CheckoutController::store` (status berubah menjadi pending) | admin | `KtpMenunggu` |
| Mitra baru mendaftar | `Mitra\AuthController::register` | admin | `MitraBaru` |
| Status mitra berubah | `PartnerReview` (keempat transisi) | mitra | `StatusMitraBerubah` |
| Peringatan pelacakan dibuat | `TrackingService` (keluar zona, sinyal hilang) | mitra | `PeringatanLacak` |
| Klaim diajukan | `DamageClaimService::fileClaim` | pelanggan | `KlaimDiajukan` |
| Klaim diterima pelanggan | `DamageClaimService::accept` | mitra | `KlaimDitanggapi` |
| Klaim dibantah | `DamageClaimService::dispute` | mitra, admin | `KlaimDitanggapi`, `KlaimDibantah` |
| Klaim diputuskan atau diterima otomatis | `DamageClaimService::decide`, `autoAcceptExpired` | pelanggan, mitra | `KlaimSelesaiPelanggan`, `KlaimSelesaiMitra` |

Pesanan yang dibatalkan karena KTP ditolak (`cancelForRejectedKyc`) tidak mendapat notifikasi terpisah, karena `KtpDitolak` sudah menyebutnya.

`confirmReturn` mendapat parameter `bool $notify = true`. `fileClaim` memanggilnya dengan `false`, karena pelanggan menerima `KlaimDiajukan`.

## Lonceng

- Komponen `x-notification-bell` menampilkan ikon lonceng dengan bulatan jumlah belum dibaca. Lokasinya:
  - navbar situs, untuk pelanggan dan admin yang login;
  - sidebar mitra;
  - sidebar admin.
- **Halaman `/notifikasi`** (pelanggan dan admin, guard `web`) dan **`/mitra/notifikasi`** (guard `partner`):
  - menampilkan 30 notifikasi terbaru: judul, isi, dan waktu relatif; notifikasi yang belum dibaca ditebalkan dengan penanda hijau;
  - tombol "Tandai semua dibaca" (POST);
  - setiap notifikasi adalah tautan `GET …/notifikasi/{id}` yang menandai notifikasi itu dibaca lalu mengalihkan ke `url` miliknya;
  - id notifikasi milik orang lain menghasilkan 404.
- Jumlah belum dibaca dikirim lewat view composer milik layout masing-masing.

## Kotak surat demo

- Config `rodalokal.mail_preview`, dari env `RODALOKAL_MAIL_PREVIEW`. Nilai bawaannya benar bila `APP_ENV=local`.
- Tabel `demo_mails` berisi `id`, `to`, `subject`, `html`, dan timestamps.
- Listener `Illuminate\Mail\Events\MessageSent` di `AppServiceProvider` menyimpan setiap email terkirim ke tabel itu bila `mail_preview` aktif.
- Halaman yang tersedia:
  - `GET /dev/surat`: daftar email terbaru dengan penerima, subjek, dan waktu, paginasi 30;
  - `GET /dev/surat/{demoMail}`: isi email di `<iframe sandbox srcdoc="…">` tanpa izin skrip;
  - `POST /dev/surat/kosongkan`: menghapus semua email demo.
- Bila `mail_preview` tidak aktif, semua rute di atas menghasilkan 404. Halaman tidak memerlukan login, karena hanya hidup di lokal.
- Tautan "Kotak surat demo" ditampilkan di footer situs hanya bila `mail_preview` aktif.

## Pengujian

- Setiap pemicu mengirim notifikasi yang benar ke penerima yang benar. Diuji dengan `Notification::fake()`, `assertSentTo` dan `assertNotSentTo`. `confirmReturn` dari `fileClaim` tidak mengirim `SewaSelesai`.
- Isi notifikasi: `toArray` berisi judul dan url yang benar, dan `toMail` merender subjek berbahasa Indonesia.
- **Lonceng:**
  - jumlah belum dibaca tampil;
  - halaman daftar berfungsi;
  - membuka notifikasi menandainya dibaca dan mengalihkan;
  - "tandai semua dibaca" berfungsi;
  - notifikasi milik orang lain menghasilkan 404;
  - mitra memakai halaman mitra.
- **Kotak surat:**
  - email yang dikirim tersimpan dan tampil;
  - halaman menghasilkan 404 bila tidak aktif;
  - tombol kosongkan berfungsi.

## Branch

`tahap-2d-notifikasi`, dibuat dari `master` (835cb0e).
