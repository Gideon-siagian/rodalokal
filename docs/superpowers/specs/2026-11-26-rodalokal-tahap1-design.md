# Rodalokal Tahap 1: Desain

Tanggal: 26 November 2026
Status: disetujui per bagian dalam diskusi, menunggu tinjauan dokumen

## 1. Tujuan

Membangun Rodalokal, marketplace sewa motor dan mobil dari rental lokal di Indonesia, sebagai aplikasi Laravel yang bisa dijalankan. Acuan tampilan dan alur adalah prototipe artifact "Rodalokal" versi 2. Acuan pola kode adalah proyek asetkita (`D:\asetkita-gideon`).

Tahap 1 mencakup: katalog + peta, bandingkan, detail + chat bersensor, checkout + KYC, pembayaran simulasi, status pesanan, dashboard mitra, dan pelacakan GPS dengan API penerima + simulator.

Di luar tahap 1:
- panel admin (verifikasi KYC dan mitra masih otomatis)
- Midtrans asli (tahap 2)
- notifikasi email/WhatsApp
- perintah kunci mesin ke alat GPS sungguhan

## 2. Keputusan teknis

| Hal | Keputusan |
|---|---|
| Lokasi | Proyek baru di `D:\rodalokal`. asetkita tidak diubah. |
| Framework | Laravel 12, PHP 8.2 (XAMPP) |
| Frontend | Breeze (Blade + Alpine.js + Tailwind CSS), font Inter dengan cadangan Arial |
| Peta | Leaflet + tile OpenStreetMap, koordinat lat/lng asli. Produksi sebaiknya memakai penyedia tile berbayar/berkuota (misalnya MapTiler) karena kebijakan pemakaian OSM. |
| Database | SQLite untuk pengembangan. Migrasi ditulis agar juga jalan di MySQL. |
| Bahasa UI | Bahasa Indonesia. Pesan validasi Bahasa Indonesia. |
| Uang | Disimpan sebagai integer rupiah. |
| Zona waktu | `Asia/Jakarta` |

## 3. Akun dan hak akses

- **Pelanggan:** guard `web` (Breeze). Tamu boleh melihat katalog, detail, peta, dan perbandingan. Chat, checkout, dan halaman pesanan butuh login.
- **Mitra:** guard `partner`, provider `partners`, seperti di asetkita. Login dan daftar di `/mitra/login` dan `/mitra/register`. Middleware `auth:partner` untuk semua route `/mitra/*`.
- Policy: mitra hanya mengakses kendaraan, pesanan, chat, posisi, dan peringatan miliknya. Pelanggan hanya mengakses pesanan dan foto KYC miliknya.

## 4. Data

### cities
`id, name, slug (unik), center_lat, center_lng, center_label, zone_min_lat, zone_max_lat, zone_min_lng, zone_max_lng, timestamps`

Kota awal: yogyakarta, lombok, malang (Malang–Batu), bali, labuan-bajo.

### users (tambahan dari Breeze)
`phone (nullable), kyc_status enum(none, verified) default none, ktp_path (nullable), selfie_path (nullable), kyc_verified_at (nullable)`

Tahap 1: KYC langsung `verified` setelah kedua foto terunggah (simulasi).

### partners
`id, name, email (unik), password, phone, address, area, city_id, lat, lng, since_year, response_label (contoh "± 8 menit"), status enum(active, suspended) default active, remember_token, timestamps`

Rating dan jumlah sewa dihitung dari `bookings` yang selesai. Seeder boleh mengisi rating awal lewat pesanan contoh.

### vehicles
`id, partner_id, city_id, type enum(motor, mobil), model, year, transmission enum(Matic, Manual), capacity_label, price_per_day, deposit default 0, delivery_fee (nullable: null = tidak bisa antar, 0 = gratis), with_driver bool default false, plate, features json, is_available bool default true, gps_device_id (nullable, unik), gps_device_token (nullable, hash), timestamps`

Plat ditampilkan tersamar: dua digit tengah terakhir diganti `••` (contoh `AB 48•• KJ`).

### bookings
`id, code (unik, contoh RL-4137), user_id, vehicle_id, partner_id, start_date, end_date, days, deliver bool, delivery_address (nullable), note (nullable), price_per_day, subtotal, delivery_fee, service_fee, total, deposit, commission_rate (desimal, 0.12), commission_amount, partner_payout, status, payment_method enum(qris, va, ewallet), paid_at, confirm_deadline, confirmed_at, handed_over_at, returned_at, cancelled_at, refund_percent (nullable), refund_amount (nullable), payout_status enum(held, released) default held, gps_consent_at, rating (nullable 1–5), review (nullable), timestamps`

Status: `menunggu_konfirmasi, dikonfirmasi, berjalan, selesai, ditolak, kedaluwarsa, dibatalkan`

### messages
`id, vehicle_id, user_id, sender enum(user, partner), body (sudah disensor), was_masked bool, timestamps`

Satu percakapan = pasangan (vehicle_id, user_id).

### gps_positions
`id, vehicle_id, booking_id, lat, lng, speed_kmh, recorded_at, timestamps`. Indeks: (vehicle_id, recorded_at).

### tracking_alerts
`id, vehicle_id, booking_id, type enum(keluar_zona, sinyal_hilang), status enum(open, resolved) default open, lat, lng, speed_kmh, immobilize_status enum(none, pending, locked) default none, contact_revealed_at (nullable), resolved_at (nullable), timestamps`

## 5. Aturan bisnis (service)

### PricingService
- `days = max(1, selisih hari start_date..end_date)`
- `subtotal = price_per_day × days`
- `delivery_fee = deliver && vehicle.delivery_fee !== null ? vehicle.delivery_fee : 0`
- `service_fee`: motor Rp5.000, mobil Rp15.000 per pesanan
- `total = subtotal + delivery_fee + service_fee`
- `commission_amount = round((subtotal + delivery_fee) × 0.12)`
- `partner_payout = subtotal + delivery_fee − commission_amount`
- Deposit ditampilkan terpisah, tidak masuk total.

### ContactMasker
Mengganti dengan `••••`:
- nomor telepon Indonesia (awalan `0`, `62`, atau `+62` diikuti minimal 8 digit, boleh dipisah spasi/titik/strip)
- kata `wa, whatsapp, w.a, telp, telepon, ig, instagram, dm, transfer langsung, tf langsung, alamat lengkap` (tanpa membedakan huruf besar/kecil, utuh per kata)

Mengembalikan teks tersensor dan penanda `was_masked`. Berlaku untuk pesan dari pelanggan maupun mitra, selama belum ada pesanan dikonfirmasi antara keduanya untuk kendaraan itu.

### BookingService
- **create:**
  - cek kendaraan tersedia (`is_available`)
  - cek tidak ada pesanan lain berstatus `menunggu_konfirmasi | dikonfirmasi | berjalan` yang tanggalnya bertumpuk (rentang [start, end) saling memotong)
  - cek pelanggan KYC `verified` dan menyetujui GPS
  - simpan status `menunggu_konfirmasi`, `paid_at = now`, `confirm_deadline = now + 60 menit`
- **Transisi yang sah:**
  - `menunggu_konfirmasi → dikonfirmasi` (mitra terima), `→ ditolak` (mitra tolak, refund 100%), `→ kedaluwarsa` (lewat batas, refund 100%), `→ dibatalkan` (pelanggan, refund 100%)
  - `dikonfirmasi → berjalan` (serah terima), `→ dibatalkan` (pelanggan, refund menurut aturan waktu)
  - `berjalan → selesai` (kembali; `payout_status = released`)
- **Aturan refund setelah dikonfirmasi:** jam tersisa sampai `start_date 09:00` > 48 → 100%; > 24 → 50%; lainnya 0%. `refund_amount = round(total × persen)`.
- Transisi lain melempar `InvalidBookingTransition` dan ditampilkan sebagai pesan error.
- Rating hanya bisa diberikan sekali, saat status `selesai`.

### TrackingService
- **ingest(device_token, lat, lng, speed, recorded_at):**
  - cari kendaraan dari token (perbandingan hash)
  - tolak (422) bila tidak ada booking `berjalan` untuk kendaraan itu: posisi tidak disimpan
  - simpan posisi
  - bila di luar kotak zona kota dan tidak ada peringatan `keluar_zona` yang `open` untuk booking itu → buat peringatan
  - bila ada peringatan dengan `immobilize_status = pending` dan `speed = 0` → ubah ke `locked`
- **detectSignalLoss():** tiap menit, untuk setiap booking `berjalan` yang posisi terakhirnya lebih dari 10 menit lalu (atau belum pernah ada posisi lebih dari 10 menit setelah `handed_over_at`) dan tidak ada peringatan `sinyal_hilang` yang `open` → buat peringatan.
- **Aksi mitra pada peringatan:**
  - `hubungi`: menampilkan no. HP penyewa dan mencatat `contact_revealed_at`
  - `kunci`: `immobilize_status = pending`, hanya untuk `keluar_zona` yang `none`
  - `aman`: `status = resolved`, `resolved_at = now`

## 6. Halaman

### Pelanggan
| Route | Nama | Isi |
|---|---|---|
| `GET /` | home | Redirect ke `/sewa/yogyakarta` |
| `GET /sewa/{city:slug}` | search | Form kota + tanggal, filter (jenis, bisa diantar, tanpa deposit, lepas kunci/sopir), urutan (rekomendasi, termurah, terdekat, rating). Kartu kendaraan + peta Leaflet dengan penanda harga per rental (klik menyorot kartu). Tombol Daftar/Peta di HP. Bagian "Cara kerja". Filter lewat query string agar bisa dibagikan. |
| `GET /kendaraan/{vehicle}` | vehicle.show | Detail, peta lingkaran perkiraan area (radius 600 m, alamat persis disembunyikan), link Google Maps ke area, ketentuan, chat, ringkasan harga, tombol pesan, tombol perbandingan |
| `POST /kendaraan/{vehicle}/chat` | chat.store | Login. Kirim pesan tersensor. Balasan otomatis tidak ada; mitra membalas dari dashboard. |
| `POST /bandingkan/{vehicle}` / `DELETE /bandingkan/{vehicle}` | compare.add / remove | Session `compare` maks 3 id, kota sama (beda kota → daftar diulang + pesan) |
| `GET /bandingkan` | compare.index | Ringkasan (termurah, rating tertinggi, terdekat), peta pin A/B/C, tabel dengan sorotan terbaik |
| `GET /pesan/{vehicle}` / `POST /pesan/{vehicle}` | checkout.create / store | Login. Langkah: data (nama, HP, catatan, antar), KYC (lewati bila sudah verified), metode bayar + persetujuan GPS. "Bayar (simulasi)". |
| `GET /pesanan` | bookings.index | Daftar pesanan pelanggan |
| `GET /pesanan/{booking:code}` | bookings.show | Timeline. Kontak, alamat, dan peta lokasi persis terbuka mulai `dikonfirmasi`. Tombol batal, serah terima, kembali, dan rating sesuai status. |
| `POST /pesanan/{booking:code}/{aksi}` | bookings.action | aksi: batal, serah-terima, kembali, nilai |
| `GET /kyc/{user}/{jenis}` | kyc.file | Foto KYC dari disk privat. Hanya pemilik (atau mitra dengan booking aktif dari user itu; tahap 1: pemilik saja). |

Bilah perbandingan tampil di bawah semua halaman pelanggan bila session `compare` berisi data.

### Mitra
| Route | Isi |
|---|---|
| `GET /mitra` | Statistik bulan ini (jumlah, GMV, pendapatan bersih, rating), pesanan masuk dengan hitung mundur + Terima/Tolak, sewa berjalan, riwayat & pencairan |
| `POST /mitra/pesanan/{booking}/{terima, tolak}` | Aksi pesanan |
| `GET/POST/PUT /mitra/armada` | Daftar, tambah, ubah kendaraan. Saklar tersedia. Isi ID perangkat GPS → token dibuat dan ditampilkan sekali. |
| `GET /mitra/chat` dan `POST /mitra/chat/{vehicle}/{user}` | Daftar percakapan dan balas |
| `GET /mitra/lacak` | Peta Leaflet armada, kotak zona kota (garis putus-putus), jejak 20 posisi terakhir, daftar kendaraan dan peringatan |
| `GET /mitra/lacak/data` | JSON posisi + peringatan untuk polling tiap 5 detik |
| `POST /mitra/peringatan/{alert}/{hubungi, kunci, aman}` | Aksi peringatan |

### API
| Route | Isi |
|---|---|
| `POST /api/gps/posisi` | Header `X-Device-Token`. Body `lat, lng, speed, recorded_at`. 201 saat tersimpan, 401 token salah, 422 tidak ada sewa berjalan / data tidak valid. Rate limit 120/menit per token. |

## 7. Tugas terjadwal dan perintah

- `bookings:expire` (tiap menit): `menunggu_konfirmasi` yang lewat `confirm_deadline` → `kedaluwarsa`, refund 100%.
- `tracking:detect-signal-loss` (tiap menit).
- `gps:simulate {--sekali} {--keluar-zona=} {--putus=}`: untuk setiap booking `berjalan`, kirim posisi lewat `TrackingService` (logika yang sama dengan endpoint API, tanpa token, jadi tidak perlu server berjalan) mengikuti titik rute contoh di sekitar pusat kota (bergerak bolak-balik). Endpoint API sendiri diuji lewat feature test dan contoh `curl` di README. `--keluar-zona=KODE` menggerakkan kendaraan pesanan itu keluar kotak zona. `--putus=KODE` berhenti mengirim untuk pesanan itu. Tanpa `--sekali`, berulang tiap 3 detik.

Menjalankan lokal: `php artisan serve`, `npm run dev`, `php artisan schedule:work`, dan (opsional) `php artisan gps:simulate`.

## 8. Tampilan

Mengikuti prototipe versi 2:
- latar terang dengan aksen hijau `#0B7A5C`
- kartu dengan bayangan lembut, chip status (ok/warn/bad)
- plat nomor bergaya pelat hitam
- ikon kendaraan SVG, karena belum ada foto: tahap 1 tidak memakai upload foto kendaraan

Mode gelap tidak termasuk tahap 1. Responsif sampai lebar 360 px.

## 9. Penanganan error

- Form Request untuk semua input, dengan pesan Bahasa Indonesia.
- Upload KYC: `image`, maks 4 MB, disimpan di disk `local` (privat) pada `kyc/{user_id}/`.
- Bentrok tanggal, kendaraan tidak tersedia, KYC belum lengkap, dan persetujuan GPS kosong ditampilkan sebagai error di form checkout.
- Transisi status tidak sah → flash error, tidak ada perubahan data.
- Akses ke data milik orang lain → 403.

## 10. Pengujian (PHPUnit, SQLite in-memory)

**Unit**
- PricingService: hari minimum 1, biaya antar null/0/angka, biaya layanan per jenis, komisi dan payout
- ContactMasker: nomor `08…`, `+62…`, `62…` dengan pemisah; kata kunci; teks bersih tidak berubah
- Refund: batas 48 jam dan 24 jam
- Cek zona: di dalam dan di luar kotak

**Feature**
- checkout sukses membuat pesanan `menunggu_konfirmasi` dengan rincian benar
- checkout ditolak bila tanggal bertumpuk, kendaraan tidak tersedia, KYC belum lengkap, atau tanpa persetujuan GPS
- alur lengkap terima → serah terima → kembali → nilai
- tolak dan batal menghitung refund
- `bookings:expire` mengubah pesanan yang lewat batas
- perbandingan: maks 3, beda kota mengulang daftar
- chat menyensor nomor
- mitra A mendapat 403 untuk pesanan, kendaraan, dan peringatan mitra B
- pelanggan tidak bisa membuka pesanan atau foto KYC orang lain
- API GPS: token salah 401, tanpa sewa berjalan 422 tanpa menyimpan, keluar zona membuat tepat satu peringatan, kecepatan 0 mengunci peringatan `pending`
- deteksi sinyal hilang membuat peringatan setelah 10 menit

## 11. Data contoh (seeder)

- **5 kota** dengan pusat dan kotak zona. Pusat: Malioboro, Mataram, Alun-alun Malang, Kuta Bali, Pelabuhan Labuan Bajo.
- **7 rental contoh**, sama dengan prototipe: Kaliurang Motor, Prawirotaman Rent, Senggigi Ride, Kuta Mandalika Trans, Batu Trans Wisata, Sanur Scoot, Bajo Wheels. Koordinatnya perkiraan di area masing-masing.
- **Sekitar 18 kendaraan**, sama dengan prototipe.
- **Akun demo:** pelanggan `pelanggan@rodalokal.test` dan mitra `mitra@rodalokal.test` (Kaliurang Motor), kata sandi `password`. Dicatat juga di README.
- **Pesanan contoh** untuk Kaliurang Motor: 1 menunggu konfirmasi, 2 berjalan (dengan token GPS untuk simulator), 3 selesai.
- Semua nama dan nomor adalah data contoh. Nomor telepon memakai pola `0812 3000 41xx` dan `0813 5555 0xxx`.
