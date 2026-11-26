# Rodalokal Tahap 2A: Desain

Tanggal: 26 November 2026
Status: disetujui per bagian dalam diskusi, menunggu tinjauan dokumen
Dasar: tahap 1 (`2026-11-26-rodalokal-tahap1-design.md`), sudah di `master`

## 1. Tujuan

Menutup tiga celah prioritas yang ditemukan saat tahap 1:

1. **Pengembalian kendaraan.** Saat ini pelanggan sendiri menandai "sudah dikembalikan" dan dana langsung cair ke mitra. Pengembalian harus dikonfirmasi mitra, dengan konfirmasi otomatis 24 jam supaya deposit pelanggan tidak tertahan.
2. **Pesanan ganda.** Dua checkout bersamaan untuk kendaraan dan tanggal yang sama bisa lolos cek bentrok.
3. **Lokasi mitra.** Mitra baru mendapat koordinat pusat kota dan tidak bisa mengubahnya, jadi petunjuk arah untuk pelanggan salah.

Di luar cakupan: klaim kerusakan dan potongan deposit, Midtrans, panel admin, notifikasi.

## 2. Pengembalian dikonfirmasi mitra

### Status dan data

- `BookingStatus` mendapat case baru `MenungguKonfirmasiKembali = 'menunggu_konfirmasi_kembali'`:
  - label "Menunggu konfirmasi pengembalian", chip `chip-warn`;
  - termasuk dalam `blocking()` dan `contactUnlocked()`.
- Migrasi baru `2026_11_27_000001_add_return_columns_to_bookings_table` menambah kolom di `bookings`:
  - `return_requested_at` timestamp nullable;
  - `return_confirmed_by` string nullable, berisi `mitra` atau `otomatis`.
- Kedua kolom masuk `$fillable` Booking, dengan cast `return_requested_at` → datetime.
- `config/rodalokal.php` mendapat `return_auto_confirm_hours`, nilai `(int) env('RODALOKAL_RETURN_AUTO_CONFIRM_HOURS', 24)`.

### Alur

```
berjalan ─(pelanggan: requestReturn)→ menunggu_konfirmasi_kembali ─(mitra: confirmReturn 'mitra')→ selesai
   │                                              └─(24 jam: autoConfirmReturns → confirmReturn 'otomatis')→ selesai
   └─(mitra: confirmReturn 'mitra', bila pelanggan lupa menekan)→ selesai
```

### BookingService

- **`requestReturn(Booking)`**
  - Guard: status `berjalan`.
  - Ubah status ke `menunggu_konfirmasi_kembali` dan isi `return_requested_at = now()`.
  - Dana tetap `held`.
- **`confirmReturn(Booking, string $by)`**
  - Guard: status `berjalan` atau `menunggu_konfirmasi_kembali`.
  - Ubah status ke `selesai` dan isi `returned_at = now()`, `payout_status = released`, `return_confirmed_by = $by`.
  - Tutup semua `tracking_alerts` milik booking itu yang masih `open`: `status = resolved`, `resolved_at = now()`.
  - Ini memindahkan perilaku `complete()` yang sekarang.
- **`complete()`** dihapus. Semua pemanggilnya, beserta test-nya, beralih ke `requestReturn` atau `confirmReturn`.
- **`autoConfirmReturns(): int`**
  - Mengambil booking `menunggu_konfirmasi_kembali` dengan `return_requested_at` lebih lama dari `return_auto_confirm_hours`.
  - Tiap booking di-`refresh()`, dilewati bila statusnya sudah berubah, lalu `confirmReturn($b, 'otomatis')`.
  - `InvalidBookingTransition` ditangkap lalu dilewati.
  - Mengembalikan jumlah booking yang dikonfirmasi.
  - Pola ini sama dengan `expireOverdue`.

### Pelacakan GPS

- `TrackingService::activeBooking()` dan `detectSignalLoss()` memperlakukan `berjalan` dan `menunggu_konfirmasi_kembali` sebagai masa sewa aktif.
- Posisi tetap diterima dan peringatan tetap dibuat sampai mitra mengonfirmasi.
- `TrackingBoard` juga menganggap kedua status itu "aktif":
  - kendaraan tetap tampil bergerak dengan jejaknya;
  - nama penyewa tetap tampil.

### Perintah terjadwal

- `routes/console.php` mendapat closure command `bookings:auto-confirm-returns`.
- Keluarannya: "{n} pengembalian dikonfirmasi otomatis."
- Dijadwalkan `everyMinute()->withoutOverlapping()`.

### Tampilan

**Pelanggan (`bookings/show`):**
- Status `berjalan`: tombol "Kendaraan sudah saya kembalikan" memanggil aksi `kembali`, yang kini menjalankan `requestReturn`. Pesan flash: "Pengembalian dicatat. Menunggu rental mengonfirmasi."
- Status `menunggu_konfirmasi_kembali`:
  - kotak info "Menunggu rental mengonfirmasi pengembalian. Dikonfirmasi otomatis paling lambat {waktu} bila rental tidak merespons.", dengan waktu = `return_requested_at` + 24 jam, format `j M H.i`;
  - kontak rental tetap tampil.
- Timeline langkah ke-4 "Selesai": status baru ini dihitung sebagai langkah 3 yang sudah selesai, dan langkah 4 berstatus "now".

**Mitra (`dashboard` + `order-card`):**
- Bagian baru "Menunggu konfirmasi pengembalian" di atas "Sedang berjalan".
- Tombol **Konfirmasi kendaraan kembali** tampil di kartu berstatus `berjalan` dan `menunggu_konfirmasi_kembali`.
  - Rute: `POST /mitra/pesanan/{booking}/kembali`, yaitu nilai `aksi` baru `kembali` di route `mitra.bookings.update` yang sudah ada.
  - Tombol memakai `confirm()` dengan teks "Konfirmasi kendaraan sudah kembali dalam kondisi baik? Dana sewa akan dicairkan dan deposit dikembalikan."
- Pesan flash: "Pengembalian dikonfirmasi. Dana dicairkan 1×24 jam."

### Kompatibilitas

- Aksi pelanggan `kembali` tetap bernama sama, tapi perilakunya berubah dari "selesai" menjadi "minta konfirmasi".
- Test tahap 1 yang mengharapkan `selesai` setelah aksi pelanggan `kembali` diperbarui: tambahkan langkah konfirmasi mitra.

## 3. Mencegah pesanan ganda

- Di dalam `BookingService::create`, bagian cek bentrok dan simpan dibungkus `Cache::lock("pesan-kendaraan:{$vehicle->id}", 10)->block(5, fn () => DB::transaction(...))`.
- Di dalam transaksi:
  - `Vehicle::whereKey($vehicle->id)->lockForUpdate()->first()`, efektif di MySQL dan diabaikan di SQLite;
  - lalu `isBookedBetween`;
  - lalu simpan.
- Bila kunci tidak didapat dalam 5 detik (`LockTimeoutException`): lempar `BookingNotAllowed('Kendaraan ini sedang dipesan orang lain. Coba lagi sebentar.')`.
- Cache store `database` sudah dipakai di `.env` dan mendukung atomic lock. Test memakai store `array`, yang juga mendukungnya.
- Test: pegang kunci dengan `Cache::lock(...)->get()` dan owner lain. Pastikan `create` melempar pesan "coba lagi" dan tidak ada booking tersimpan. Pakai `block(0)` lewat config `rodalokal.booking_lock_wait_seconds` (default 5), supaya test tidak menunggu 5 detik.

## 4. Pemilih lokasi mitra

### Komponen `locationPicker` (resources/js/maps.js)

- Config: `{ lat, lng, zoom }`.
- Peta Leaflet dengan satu marker `draggable: true`.
  - Klik peta memindahkan marker.
  - Setiap perubahan mengisi `this.lat`/`this.lng` (reaktif, angka 6 desimal) untuk input tersembunyi `x-model`.
- `useMyLocation()` memanggil `navigator.geolocation.getCurrentPosition`.
  - Bila berhasil: marker dipindah dan peta di-zoom ke 16.
  - Bila gagal atau tidak tersedia: `this.error = 'Lokasi tidak bisa dibaca. Geser pin secara manual.'`
- `recenter(lat, lng)` untuk pergantian kota di form daftar.
- Objek Leaflet disimpan di variabel closure, bukan di state Alpine, mengikuti pola komponen peta lain.

### Validasi

- Form request mendapat `lat` (required, numeric, between:-90,90) dan `lng` (required, numeric, between:-180,180).
- Setelah validasi dasar (`withValidator` / `after`), titik harus berada di zona kota:
  - kota yang dipilih saat daftar;
  - kota mitra saat ubah profil.
- Pesan error di field `lat`: "Titik lokasi harus di dalam wilayah {nama kota}."

### Daftar mitra

- `RegisterPartnerRequest` mendapat aturan lat/lng dan cek zona.
- `AuthController::register` memakai lat/lng dari request, bukan pusat kota.
- `mitra/auth/register.blade.php`:
  - peta dan tombol "Pakai lokasi saya" di bawah pilihan kota;
  - nilai awal = pusat kota pertama, atau `old()`;
  - saat kota diganti, peta dipusatkan ke kota itu (data pusat kota dikirim via `@js`).

### Profil rental

- Route di grup `auth:partner`:
  - `GET /mitra/profil` (`mitra.profile.edit`);
  - `PUT /mitra/profil` (`mitra.profile.update`).
- `Mitra\ProfileController` selalu memakai `$this->partner()`, jadi tidak ada parameter id.
- `Mitra\ProfileRequest` mengatur field berikut:

  | Field | Aturan |
  |---|---|
  | `name` | required, string, max 100 |
  | `phone` | required, string, max 20 |
  | `address` | required, string, max 255 |
  | `area` | required, string, max 100 |
  | `response_label` | salah satu dari `± 5 menit`, `± 10 menit`, `± 15 menit`, `± 30 menit`, `± 60 menit` |
  | `lat`, `lng` | seperti di atas, dengan cek zona kota mitra |

- Kota ditampilkan, tetapi tidak bisa diubah.
- `mitra/profile/edit.blade.php` memakai layout mitra, dan menu "Profil" ditambahkan di header mitra.
- Pesan flash: "Profil rental disimpan."

### Banner pengingat

- Bila `! $partner->hasPreciseLocation()`, dashboard mitra menampilkan banner kuning: "Lokasi rentalmu belum diatur. Pelanggan belum bisa melihat petunjuk arah ke tempatmu."
- Banner berisi tombol **Atur lokasi** ke `mitra.profile.edit`.

## 5. Pengujian

### BookingServiceTest

- `requestReturn` dari `berjalan`.
- `requestReturn` ditolak dari status lain.
- `confirmReturn` dari kedua status:
  - payout released;
  - `return_confirmed_by` terisi;
  - peringatan terbuka ditutup.
- `autoConfirmReturns`:
  - hanya booking yang lewat 24 jam;
  - tidak menyentuh booking lain;
  - mengembalikan hitungan yang benar.
- Kunci checkout yang sedang dipegang proses lain menghasilkan pesan "coba lagi" dan tidak ada booking tersimpan.

### CustomerBookingTest

- Aksi `kembali` menghasilkan status `menunggu_konfirmasi_kembali` dan menampilkan teks "Menunggu rental mengonfirmasi pengembalian".
- Rating hanya bisa diberikan setelah `selesai`.

### MitraDashboardTest

- Bagian "Menunggu konfirmasi pengembalian" tampil.
- POST `kembali` mengubah status menjadi `selesai`.
- Mitra lain mendapat 403.
- Banner lokasi muncul untuk mitra di pusat kota dan hilang untuk mitra dengan lokasi presisi.

### TrackingServiceTest

- Posisi diterima saat status `menunggu_konfirmasi_kembali`.
- Posisi ditolak setelah `selesai`.

### ScheduledCommandsTest

- `bookings:auto-confirm-returns` mencetak hitungan dan mengubah status.

### MitraAuthTest

- Daftar mitra dengan titik di dalam zona berhasil dan tersimpan apa adanya.
- Titik di luar zona ditolak dengan pesan zona.

### MitraProfileTest (baru)

- Halaman profil tampil.
- Update tersimpan.
- Titik di luar zona ditolak.
- Kota tidak berubah walau dikirim dalam request.
- Tamu dialihkan ke halaman login mitra.

### DemoSeederTest

- Tetap hijau.

## 6. Data contoh

- Seeder tidak perlu diubah: partner contoh sudah punya lokasi presisi.
- Tambahkan satu pesanan Kaliurang Motor berstatus `menunggu_konfirmasi_kembali` supaya alur baru bisa langsung dicoba:
  - kendaraan: Yamaha Fazzio `AB 2934 TY`;
  - pelanggan: "Pelanggan Contoh 1";
  - tanggal: 3 hari lalu sampai hari ini;
  - `return_requested_at`: 2 jam lalu;
  - satu posisi GPS di dekat garasi.
- `DemoSeederTest` memeriksa jumlah booking per status. Ekspektasinya diperbarui: 1 booking `menunggu_konfirmasi_kembali`.
- README diperbarui:
  - akun dan alur pengembalian baru;
  - perintah jadwal baru;
  - halaman Profil rental;
  - hapus dua butir yang sudah selesai dari "Catatan untuk tahap 2".
