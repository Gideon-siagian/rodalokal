# Rodalokal tahap 2C: klaim kerusakan & potongan deposit

Tanggal: 2026-11-30
Status: disetujui pengguna, bagian per bagian.

## Tujuan

Saat ini deposit hanya angka di pesanan. Setelah pengembalian dikonfirmasi, deposit dianggap kembali penuh, dan mitra tidak punya cara resmi untuk menagih kerusakan.

Tahap ini menambah **klaim kerusakan**:
- mitra mengajukan potongan deposit dengan bukti foto;
- pelanggan menerima atau membantah;
- admin memutuskan sengketa.

**Bukan cakupan:**
- klaim melebihi deposit;
- penagihan tambahan;
- pembayaran sungguhan;
- notifikasi;
- klaim untuk kendaraan tanpa deposit.

## Keputusan pengguna

1. Nilai klaim maksimal sebesar deposit pesanan. Kendaraan tanpa deposit tidak bisa diklaim lewat aplikasi.
2. Pelanggan punya waktu 48 jam untuk menanggapi. Bila diam, klaim dianggap diterima. Batas ini bisa diatur lewat `RODALOKAL_CLAIM_RESPONSE_HOURS`.
3. Klaim yang dibantah diputuskan admin: setujui penuh, setujui sebagian (nominal), atau tolak. Catatan admin wajib.

## Data

### Tabel `damage_claims`

| Kolom | Keterangan |
|---|---|
| `id` | |
| `booking_id` | FK, unik (satu klaim per pesanan) |
| `amount` | unsigned int, nilai yang diajukan |
| `approved_amount` | unsigned int, nullable; potongan akhir |
| `description` | string 500 |
| `photos` | json, daftar path di disk `local` |
| `status` | string, enum `App\Enums\DamageClaimStatus` |
| `customer_note` | string 500, nullable |
| `admin_note` | string 500, nullable |
| `responded_at` | timestamp, nullable; waktu pelanggan menanggapi atau diterima otomatis |
| `decided_at` | timestamp, nullable; waktu admin memutuskan |
| timestamps | |

### Kolom baru di `bookings`

- `deposit_deduction`: unsigned int, default 0.
- `deposit_settled_at`: timestamp, nullable.

### Enum `DamageClaimStatus`

| Kasus | Nilai | Label | Kelas chip |
|---|---|---|---|
| `Diajukan` | `diajukan` | Menunggu tanggapan pelanggan | `chip-warn` |
| `DiterimaPelanggan` | `diterima_pelanggan` | Diterima pelanggan | `chip-ok` |
| `DiterimaOtomatis` | `diterima_otomatis` | Diterima otomatis | `chip-ok` |
| `Dibantah` | `dibantah` | Dibantah, menunggu admin | `chip-bad` |
| `Diputuskan` | `diputuskan` | Diputuskan admin | `chip-brand` |

Helper `isOpen()` bernilai benar untuk `Diajukan` dan `Dibantah`.

### Model

- `Booking::claim()` adalah relasi `hasOne`.
- `Booking::depositRefund()` mengembalikan `deposit - deposit_deduction`.
- `Booking::depositHeld()` bernilai benar bila pesanan punya klaim yang masih terbuka (`Diajukan`/`Dibantah`).
  - Patokannya klaim, bukan `deposit_settled_at`. Pesanan selesai yang dibuat sebelum kolom itu ada tidak boleh salah tampil "ditahan".
- `DamageClaim::responseDeadline()` mengembalikan `created_at + claim_response_hours`.

## Aturan

Semua aturan ada di `App\Services\DamageClaimService`. Transisi tidak sah melempar `App\Exceptions\InvalidClaimAction`.

1. **Pengembalian tanpa klaim.** `BookingService::confirmReturn` (oleh mitra atau otomatis) kini juga mengisi `deposit_settled_at = now` dan `deposit_deduction = 0`.
2. **Ajukan klaim:** `fileClaim(Booking $booking, int $amount, string $description, array $photos)`.
   - Syarat:
     - pesanan berstatus `inRental()`;
     - `deposit > 0`;
     - `1000 ≤ amount ≤ deposit`;
     - belum ada klaim.
   - Dalam satu transaksi:
     - `confirmReturn($booking, 'mitra')` dijalankan, sehingga status `Selesai` dan dana sewa cair;
     - `deposit_settled_at` dikembalikan ke null (deposit tetap ditahan);
     - klaim berstatus `Diajukan` dibuat.
   - Foto disimpan oleh controller ke `claims/{booking_id}/` di disk `local` sebelum service dipanggil.
3. **Pelanggan menerima:** `accept(DamageClaim)`. Hanya dari status `Diajukan`.
   - `approved_amount = amount`, `responded_at = now`, status `DiterimaPelanggan`.
   - Deposit diselesaikan (lihat butir 7).
4. **Pelanggan membantah:** `dispute(DamageClaim, string $note)`. Hanya dari status `Diajukan`.
   - `customer_note = note` (10–500 karakter), `responded_at = now`, status `Dibantah`.
5. **Diterima otomatis:** `autoAcceptExpired(): int`.
   - Berlaku untuk klaim `Diajukan` dengan `created_at ≤ now − claim_response_hours`.
   - Hasilnya status `DiterimaOtomatis` dan `approved_amount = amount`, lalu deposit diselesaikan.
   - Dijalankan oleh perintah terjadwal baru `claims:auto-accept` setiap menit.
6. **Admin memutuskan:** `decide(DamageClaim, int $approvedAmount, string $note)`. Hanya dari status `Dibantah`.
   - Syarat `0 ≤ approvedAmount ≤ amount`; catatan 10–500 karakter.
   - Hasilnya status `Diputuskan`, `approved_amount`, `admin_note`, `decided_at = now`.
   - Deposit diselesaikan.
7. **Penyelesaian deposit:** `booking.deposit_deduction = approved_amount`, `booking.deposit_settled_at = now`.
   - Pendapatan mitra = `partner_payout + deposit_deduction`. Potongan deposit tidak dikenai komisi.
   - Sisa `deposit − deduction` dicatat sebagai dikembalikan ke pelanggan.

## Akses foto

Rute `GET /klaim/{claim}/foto/{index}` berada di luar grup auth tunggal dan dicek manual. Akses diberikan kepada:
- pengguna `web` yang memiliki pesanan, atau admin;
- mitra `partner` pemilik pesanan.

Selain itu 403. Respons memakai header `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`. Index di luar jangkauan menghasilkan 404.

## Halaman

### Mitra

- **Kartu pesanan.** Untuk pesanan `inRental()`, tombol "Konfirmasi kendaraan kembali" tetap ada. Bila `deposit > 0`, ada tambahan tombol garis "Ada kerusakan" menuju `mitra.claims.create`.
- **Form klaim `/mitra/pesanan/{booking}/klaim`.**
  - GET menampilkan ringkasan pesanan dan form: nilai (number, maksimal deposit), deskripsi (textarea), dan foto (`input file multiple`, 1–4 gambar jpg/png/webp, maksimal 4 MB per foto).
  - POST ke `mitra.claims.store`.
  - Validasi lewat FormRequest dengan pesan berbahasa Indonesia.
  - Kepemilikan dicek dengan `ensureOwns`.
- **Dashboard.**
  - Bagian baru "Klaim kerusakan" tampil bila ada klaim. Isinya daftar klaim mitra yang masih terbuka (`Diajukan`/`Dibantah`), masing-masing dengan status dan nilai.
  - Tabel riwayat menampilkan potongan deposit yang diterima, misalnya "+Rp150.000 potongan deposit", pada baris pesanan bersangkutan.

### Pelanggan (detail pesanan, status `Selesai`)

- **Bila ada klaim:** panel "Klaim kerusakan dari {rental}" berisi:
  - nilai dan deskripsi;
  - galeri foto (tautan ke foto penuh);
  - status (chip);
  - batas tanggapan bila status `Diajukan`.
- **Tombol pada status `Diajukan`:**
  - "Terima potongan" dengan `confirm()`;
  - "Bantah" dengan textarea catatan wajib.
- **Status lain:** catatan pelanggan, keputusan admin (nominal + catatan), dan hasil akhir.
- **Teks deposit:**
  - masih ditahan: "Deposit Rp{deposit} ditahan sampai klaim selesai.";
  - sudah diurus dengan potongan: "Deposit Rp{refund} dikembalikan (dipotong Rp{deduction}).";
  - tanpa potongan: "Deposit Rp{deposit} dikembalikan."

### Admin

- **Menu "Sengketa klaim"** dengan penghitung jumlah klaim `Dibantah`.
- **Ringkasan:** kotak kelima "Sengketa klaim". Kisi kotak tetap rapi, misalnya `lg:grid-cols-5` atau `xl:grid-cols-5`.
- **`/admin/klaim`.**
  - Tab Menunggu (`Dibantah`, terlama di atas) dan Riwayat (`Diputuskan`, terbaru, paginasi 20).
  - Setiap baris memuat kode pesanan, kendaraan, rental, pelanggan, nilai klaim, dan waktu dibantah.
- **`/admin/klaim/{claim}`.**
  - Ringkasan pesanan dan deposit.
  - Deskripsi mitra dan galeri foto.
  - Catatan bantahan pelanggan.
  - Form keputusan (hanya bila `Dibantah`): nominal potongan (0..amount; bawaan amount) dan catatan wajib. Dua tombol:
    - "Putuskan", dengan nominal sesuai isian;
    - "Tolak klaim (Rp0)", yang mengisi nominal 0.

## Data demo

Semua foto bukti adalah gambar contoh polos buatan GD bertuliskan "CONTOH FOTO KERUSAKAN - DATA DEMO", disimpan di disk `local`.

- **Budi** (`pelanggan@rodalokal.test`): pesanan `Selesai` Yamaha NMAX 155 (AB 2260 HN, Prawirotaman Rent, deposit Rp300.000), dikembalikan 3 jam lalu.
  - Klaim `Diajukan` Rp150.000, deskripsi "Lecet di bodi samping kiri dan spion kanan retak.", 2 foto contoh.
- **Pelanggan Contoh 2:** pesanan `Selesai` Toyota Avanza (AB 1749 UD, Prawirotaman Rent, deposit Rp500.000).
  - Klaim `Dibantah` Rp400.000, deskripsi "Bemper depan penyok.", 1 foto.
  - Catatan pelanggan: "Penyok itu sudah ada saat serah terima, ada di foto kondisi awal."
- Pesanan selesai lain di seeder tetap tanpa klaim, dengan `deposit_settled_at` terisi.

README diperbarui dengan bagian "Klaim kerusakan" dan cara mencobanya. Baris klaim dihapus dari catatan tahap 2.

## Keamanan

- Semua POST memakai CSRF.
- Mitra hanya bisa mengajukan klaim untuk pesanannya sendiri. Pelanggan hanya bisa menanggapi klaim pesanannya sendiri; akses lain menghasilkan 403.
- Admin lewat middleware `admin`.
- Foto bukti disimpan di disk privat dan hanya bisa diakses pihak yang berhak.
- Nilai klaim dibatasi deposit, dan nominal keputusan dibatasi nilai klaim.

## Pengujian

- Mengajukan klaim: pesanan `Selesai`, dana sewa cair, deposit ditahan, foto tersimpan.
- Validasi: nilai lebih dari deposit, deposit 0, klaim ganda, foto bukan gambar.
- Terima: potongan tercatat dan deposit diselesaikan.
- Bantah: tampil di antrean admin.
- Admin: memutuskan sebagian, menolak (Rp0), dan aksi tidak sah.
- Diterima otomatis setelah 48 jam lewat perintah `claims:auto-accept`. Klaim yang masih baru tidak tersentuh.
- Akses foto: pelanggan, mitra pemilik, dan admin mendapat 200; pelanggan dan mitra lain mendapat 403.
- Pengembalian tanpa klaim mengisi `deposit_settled_at`.
- Teks deposit di halaman pelanggan untuk ketiga kondisi.
- `DemoSeederTest` diperbarui.

## Branch

`tahap-2c-klaim`, dibuat dari `tahap-2b-batas-jawab` (commit b400034, belum digabung ke `master`).
