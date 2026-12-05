# Rodalokal

Marketplace sewa motor & mobil dari rental lokal di Indonesia (tahap 1). Pelanggan mencari kendaraan di peta, membandingkan rental, dan membayar lewat platform. Mitra rental menerima pesanan, mengelola armada, dan melacak kendaraan dengan GPS selama masa sewa.

Pembayaran, verifikasi KTP, dan perintah kunci mesin di tahap ini masih **simulasi**.

## Menjalankan di komputer

Butuh PHP 8.2+, Composer, dan Node.js.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
npm run build
```

Font Poppins di-host sendiri lewat `@fontsource/poppins`, jadi jalankan `npm install` lalu `npm run build` (atau `npm run dev`) setiap selesai menarik perubahan.

Di Windows, jalankan perintah di atas lewat Git Bash. Di PowerShell/cmd, pakai `copy .env.example .env` dan lewati `touch` (`php artisan migrate` akan menawarkan membuat file SQLite).

`.env.example` sudah mengatur `SESSION_ENCRYPT=true` dan `APP_LOCALE=id`.

Lalu jalankan di empat terminal terpisah:

```bash
php artisan serve              # http://127.0.0.1:8000
php artisan queue:work         # kirim notifikasi email & lonceng (composer dev sudah menjalankan queue:listen)
php artisan schedule:work      # pesanan kedaluwarsa, deteksi sinyal hilang, konfirmasi pengembalian otomatis — tiap menit
php artisan gps:simulate       # posisi GPS palsu untuk sewa berjalan (opsional)
```

## Akun demo

| Peran | Email | Kata sandi |
|---|---|---|
| Pelanggan | pelanggan@rodalokal.test | password |
| Mitra (Kaliurang Motor, Yogyakarta) | mitra@rodalokal.test | password |
| Admin | admin@rodalokal.test | password |

Login mitra ada di `/mitra/login`. Semua nama rental, orang, dan nomor telepon di data contoh adalah fiktif.

Di ponsel, menu mitra ada di tab bawah: Pesanan, Armada, Lacak, Chat, Lainnya. Pendapatan (`/mitra/pendapatan`), Klaim kerusakan (`/mitra/klaim`), Notifikasi, dan Profil ada di **Lainnya**. Di desktop, semua menu ada di sidebar kiri.

## Mencoba pelacakan

- Kaliurang Motor punya 2 sewa berjalan (Agus Wibowo, Dewi Rahma). Buka `/mitra/lacak`.
- `php artisan gps:simulate` menggerakkan kendaraan di peta (diperbarui tiap 5 detik).
- `php artisan gps:simulate --keluar-zona=KODE` membuat satu kendaraan keluar zona. Kode pesanan terlihat di kartu pesanan mitra. Hentikan dulu simulator biasa (Ctrl+C), karena simulator yang berjalan bersamaan terus mengembalikan kendaraan ke dalam zona.
- `php artisan gps:simulate --putus=KODE` menghentikan sinyal satu pesanan. Peringatan "sinyal hilang" muncul setelah 10 menit (ubah lewat `RODALOKAL_SIGNAL_LOSS_MINUTES` di `.env`).
- Tanpa simulator, kedua sewa berjalan akan memicu peringatan "sinyal hilang" 10 menit setelah seeding. Itu perilaku yang benar.
- Pesanan "menunggu konfirmasi" dari seeder kedaluwarsa ±46 menit setelah seeding bila `schedule:work` berjalan. Jalankan `php artisan migrate:fresh --seed` untuk mengulang data demo.

### Mengirim posisi dari alat GPS / Traccar

```bash
curl -X POST http://127.0.0.1:8000/api/gps/posisi \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -H "X-Device-Token: demo-token-vario" \
  -d '{"lat": -7.75, "lng": 110.40, "speed": 30}'
```

- `201`: posisi tersimpan
- `401`: token salah
- `422`: kendaraan tidak sedang disewa (posisi tidak disimpan) atau data tidak valid

Token untuk kendaraan lain dibuat mitra di menu Armada → Pasang GPS.

## Mencoba alur pengembalian

- Pelanggan menekan **Kendaraan sudah saya kembalikan**. Status menjadi "Menunggu konfirmasi pengembalian", dan dana serta deposit belum dicairkan.
- Mitra mengonfirmasi lewat tombol **Konfirmasi kendaraan kembali** di dashboard. Tombol yang sama juga tersedia untuk sewa yang masih berjalan bila pelanggan lupa menekan tombolnya.
- Bila mitra tidak merespons dalam 24 jam, `schedule:work` mengonfirmasi otomatis. Batas jam bisa diubah lewat `RODALOKAL_RETURN_AUTO_CONFIRM_HOURS` di `.env`.
- Data demo sudah berisi satu pesanan Kaliurang Motor (Yamaha Fazzio) yang menunggu konfirmasi pengembalian.
- GPS tetap melacak sampai pengembalian dikonfirmasi. Simulator memarkir kendaraan itu di garasi.

## Profil rental

Mitra mengatur nama, kontak, waktu balas, dan **titik lokasi** (geser pin atau "Pakai lokasi saya") di menu **Profil** (`/mitra/profil`). Titik wajib berada di dalam wilayah kota rental. Form daftar mitra juga memakai pemilih lokasi yang sama.

## Panel admin

Masuk sebagai `admin@rodalokal.test` / `password` lewat halaman **Masuk** biasa; admin langsung diarahkan ke `/admin`.

- **Verifikasi KTP**: periksa foto KTP + selfie pelanggan. Pelanggan yang KTP-nya masih diperiksa tetap bisa memesan, tetapi rental baru bisa menerima pesanan setelah KTP disetujui. Bila ditolak (wajib dengan alasan), pesanan yang masih menunggu dibatalkan dengan uang kembali 100%. Data demo: "Sari Pelanggan Baru" (`sari@rodalokal.test`), dengan foto contoh, bukan KTP sungguhan.
- **Mitra**: rental yang baru mendaftar berstatus *menunggu verifikasi*. Mereka bisa masuk dan menyiapkan armada, tetapi belum tampil di pencarian. Admin bisa menyetujui, menolak, menangguhkan (mitra langsung dikeluarkan dari panel), dan mengaktifkan lagi. Data demo: "Gili Scooter" (`gili@rodalokal.test`).
- Akun admin tidak bisa dibuat dari web. Jadikan akun pelanggan sebagai admin dengan:

```bash
php artisan rodalokal:jadikan-admin email@contoh.com
```

## Klaim kerusakan & deposit

Saat mengonfirmasi pengembalian, mitra bisa memilih **Ada kerusakan** (hanya untuk pesanan dengan deposit): isi potongan (maksimal sebesar deposit), deskripsi, dan 1–4 foto bukti. Dana sewa tetap dicairkan; deposit ditahan.

- Pelanggan menerima atau membantah di halaman pesanannya dalam 48 jam (`RODALOKAL_CLAIM_RESPONSE_HOURS`). Bila diam, klaim diterima otomatis lewat `schedule:work`.
- Klaim yang dibantah masuk menu admin **Sengketa klaim**; admin menyetujui penuh, sebagian, atau menolak (Rp0) dengan catatan.
- Potongan masuk ke pendapatan mitra; sisa deposit kembali ke pelanggan.
- Foto bukti disimpan privat dan hanya bisa dibuka pelanggan pesanan itu, mitra pemiliknya, dan admin.
- Data demo: akun `pelanggan@rodalokal.test` punya klaim Yamaha NMAX (Rp150.000) yang menunggu tanggapan; ada juga klaim Toyota Avanza yang sudah dibantah untuk dicoba admin. Foto buktinya gambar contoh polos.
- Mengunggah 4 foto @ 4 MB membutuhkan PHP `upload_max_filesize` ≥ 4M dan `post_max_size` ≥ 20M.

## Notifikasi

Kejadian penting dikirim lewat **email** dan muncul di **lonceng** (navbar pelanggan/admin, bar atas panel mitra): pesanan baru/diterima/ditolak/kedaluwarsa/dibatalkan, pengembalian, KTP disetujui/ditolak, status mitra, peringatan pelacakan, dan klaim kerusakan. Admin menerima kabar KTP baru, mitra baru, dan klaim yang dibantah.

- Notifikasi dikirim lewat antrean setelah data tersimpan — jalankan `php artisan queue:work`.
- **Kotak surat demo**: di lingkungan lokal, semua email yang "terkirim" bisa dibaca di `/dev/surat` (tautan di footer). Halaman ini mati di produksi; atur lewat `RODALOKAL_MAIL_PREVIEW`.
- Untuk mengirim email sungguhan, isi `MAIL_MAILER`, `MAIL_HOST`, dll. di `.env` (mis. SMTP penyedia email).

## Keamanan & privasi (sudah diterapkan)

- Peta publik hanya menampilkan lokasi perkiraan (±400 m). Alamat, telepon, dan titik persis rental baru terbuka setelah pesanan dikonfirmasi.
- Chat sebelum pesanan menyensor nomor HP & ajakan transaksi di luar platform (jam seperti 08.00–17.00 tidak ikut tersensor).
- Foto KTP disimpan di disk privat dan hanya bisa dibuka pemiliknya.
- Posisi GPS hanya disimpan selama sewa berjalan; timestamp dari alat yang di masa depan dipotong ke waktu server.
- Login mitra dibatasi 5 percobaan gagal; chat dibatasi 20 pesan/menit.
- Mitra hanya bisa membalas percakapan yang dimulai pelanggan.
- Checkout mengunci kendaraan selama pesanan dibuat, jadi dua orang tidak bisa memesan tanggal yang sama di detik yang sama.

## Pengujian

```bash
php artisan test
```

## Catatan produksi

- Tile OpenStreetMap hanya untuk pengembangan. Untuk produksi, pakai penyedia tile seperti MapTiler, atau Google Maps.
- Ganti SQLite ke MySQL lewat `DB_CONNECTION` di `.env`.

## Catatan untuk tahap 2

- Midtrans Sandbox untuk pembayaran sungguhan.
- Perintah kunci mesin ke alat GPS sungguhan lewat Traccar.
- Notifikasi WhatsApp (email & lonceng sudah ada).
