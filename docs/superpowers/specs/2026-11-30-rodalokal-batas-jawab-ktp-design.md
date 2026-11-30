# Rodalokal: batas jawab mitra ditunda selama KTP diperiksa

Tanggal: 2026-11-30
Status: disetujui pengguna.

## Masalah

Batas jawab mitra 60 menit (`bookings.confirm_deadline`) dihitung sejak pesanan dibuat. Pelanggan yang KTP-nya masih diperiksa admin tetap bisa memesan, tetapi mitra baru bisa menerima pesanan setelah KTP disetujui. Akibatnya, bila admin tidak memeriksa dalam 60 menit, pesanan pertama pelanggan baru kedaluwarsa (uang kembali 100%), padahal tidak ada pihak yang salah.

## Keputusan

Hitung mundur ditunda sampai KTP disetujui. Ada pengaman supaya pesanan tidak menggantung.

## Aturan

1. **Pembuatan pesanan** (`BookingService::create`):
   - KTP pelanggan `verified`: `confirm_deadline = now + confirm_minutes` (60), seperti sekarang.
   - KTP pelanggan `pending`: `confirm_deadline = null`. Pesanan ini disebut **tertahan KTP**.
2. **Admin menyetujui KTP** (`KycReview::approve`): semua pesanan pelanggan itu yang berstatus `MenungguKonfirmasi` dengan `confirm_deadline` null mendapat `confirm_deadline = now + confirm_minutes`. Pembaruan ini berjalan dalam satu transaksi dengan perubahan status KTP.
3. **Admin menolak KTP:** tidak berubah. Pesanan menunggu dibatalkan dengan pengembalian dana 100% dan alasan penolakan.
4. **Pengaman.** Metode baru `BookingService::expireStaleKycHolds(): int` menutup pesanan tertahan KTP (status `MenungguKonfirmasi`, `confirm_deadline` null, KTP pelanggan masih `pending`) bila salah satu syarat ini terpenuhi:
   - `created_at` ≤ now − `kyc_hold_hours`. Nilai bawaan 24, diatur lewat config `rodalokal.kyc_hold_hours` / env `RODALOKAL_KYC_HOLD_HOURS`;
   - `start_date` ≤ hari ini.

   Penutupan memakai status `Kedaluwarsa`, pengembalian dana 100%, dan `cancel_reason = 'Verifikasi KTP belum selesai sebelum batas waktu'`. Perintah terjadwal `bookings:expire` memanggil `expireOverdue()` dan `expireStaleKycHolds()`, lalu menampilkan jumlah keduanya. `expireOverdue()` sudah mengabaikan `confirm_deadline` null, karena perbandingan `< now` dengan NULL bernilai salah.
5. **Model** (`Booking`):
   - `isAwaitingKyc(): bool` bernilai benar bila status `MenungguKonfirmasi` dan `confirm_deadline` null.
   - `minutesLeftToConfirm(): ?int` mengembalikan null bila tidak ada batas.
   - `kycHoldExpiresAt(): ?Carbon` mengembalikan yang lebih awal di antara `created_at + kyc_hold_hours` dan `start_date` pukul 00.00. Bila bukan pesanan tertahan, nilainya null.
6. **`BookingService::accept`:** pemeriksaan batas waktu memakai `?->isPast()`. Pemeriksaan KTP yang sudah ada tetap dijalankan lebih dulu.

## Tampilan

- **Kartu pesanan mitra:** pesanan tertahan menampilkan label "Menunggu verifikasi KTP penyewa" di tempat label "Jawab dalam N menit".
- **Detail pesanan pelanggan:** langkah "Dikonfirmasi rental" pada pesanan tertahan berbunyi "Menunggu verifikasi KTP oleh admin. Batas jawab rental mulai setelah KTP disetujui."
- **Halaman admin periksa KTP:** setiap pesanan tertahan menampilkan "batal otomatis {tanggal jam}" dari `kycHoldExpiresAt()`.
- **Dashboard mitra:** pesanan diurutkan menurut `confirm_deadline`. Nilai null tidak menimbulkan galat.

## Data demo

Pesanan Sari dibuat dengan `confirm_deadline = null`.

## Pengujian

- Pesanan dari pelanggan dengan KTP pending tidak punya batas jawab. Pesanan dari pelanggan dengan KTP verified punya batas 60 menit.
- Setelah KTP disetujui, pesanan tertahan mendapat batas sekitar 60 menit dari saat disetujui, lalu mitra bisa menerimanya.
- `expireOverdue` tidak menyentuh pesanan tertahan.
- `expireStaleKycHolds` menutup pesanan yang sudah lebih dari 24 jam atau yang tanggal ambilnya hari ini, dengan pengembalian dana 100% dan alasan tercatat. Pesanan tertahan yang masih baru dibiarkan.
- Perintah `bookings:expire` menjalankan keduanya.
- Kartu mitra, detail pesanan, dan halaman admin menampilkan teks baru.
