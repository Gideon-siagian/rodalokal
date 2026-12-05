# Rodalokal: redesain panel mitra

Tanggal: 2026-12-04
Status: arah desain disetujui pengguna. Mockup (arah A) ada di `scratchpad/mitra-mock/navigasi.html` dan `layar-lain.html`.

## Tujuan

Panel mitra memakai bahasa visual yang sama dengan alur pelanggan yang baru: navy, jingga, latar Warm White, kartu radius 16, dan Poppins 600. Di ponsel, panel terasa seperti aplikasi:
- pesanan baru selalu di atas dengan hitung mundur dan tombol besar;
- menu utama ada di tab bawah.

**Bukan cakupan:**
- aturan bisnis baru (terima/tolak, konfirmasi kembali, klaim, pelacakan, dan GPS tetap sama);
- notifikasi push;
- PWA;
- redesain panel admin.

## Keputusan pengguna

1. **Arah A:** fokus pesanan + tab bawah di ponsel, sidebar di desktop.
2. Mockup Armada, Lacak armada, Lainnya, Pendapatan, dan desktop disetujui tanpa perubahan.

## Navigasi

- **Ponsel (< lg).** Bar atas putih setinggi 60 px berisi judul halaman, subjudul, dan lonceng dengan angka belum dibaca. Halaman turunan (form kendaraan, klaim, pendapatan, profil, notifikasi) menampilkan tombol kembali.
  - Tab bawah tetap setinggi 72 px, dengan lima tab:
    - Pesanan (badge jingga = jumlah pesanan `MenungguKonfirmasi`)
    - Armada
    - Lacak (titik merah bila ada peringatan pelacakan yang belum ditangani)
    - Chat
    - Lainnya
  - Konten diberi ruang bawah agar tidak tertutup tab bar.
- **Desktop (≥ lg).** Sidebar putih selebar 248 px berisi logo + "Panel mitra" dan menu:
  - Pesanan (badge)
  - Armada
  - Lacak armada (titik merah)
  - Chat
  - Pendapatan
  - Klaim kerusakan
  - Profil rental
  - Keluar

  Di bawah menu ada kartu nama rental. Tidak ada tab bawah.
- **Komponen.** `x-mitra-layout` menerima prop `title`, `subtitle`, dan `back` (URL). Badge dan titik merah dihitung di view composer `components.mitra-layout` yang sudah ada, bersama `unreadCount`.

## Halaman

| Halaman | Rute | Isi |
|---|---|---|
| **Pesanan** | `mitra.dashboard` `/mitra` | **Atas:** banner status akun bila perlu (menunggu verifikasi, ditolak, lokasi belum diatur), lalu kartu **pesanan baru** untuk setiap pesanan `MenungguKonfirmasi`. Kartu bergaris jingga 2 px dan berisi: chip hitung mundur ("42 menit lagi"; tertahan KTP → "Menunggu verifikasi KTP penyewa", tombol Terima nonaktif), foto, kendaraan + plat, penyewa + status KTP, jadwal, cara ambil, "Kamu terima" (setelah komisi), Tolak / **Terima pesanan**.<br>**Bawah:** kontrol tersegmen Berjalan · n (Dikonfirmasi + Berjalan) / Kembali · n (MenungguKonfirmasiKembali) / Klaim · n (klaim terbuka). Kartu kembali memuat Ada kerusakan / Konfirmasi kembali dan catatan konfirmasi otomatis.<br>**Desktop:** daftar Berjalan sebagai tabel, plus kolom kanan berisi kartu pendapatan bersih bulan ini dan kartu "Perlu perhatian" (peringatan lacak, klaim terbuka). |
| **Armada** | `mitra.vehicles.index` | Kartu kendaraan berisi foto (atau placeholder), nama, transmisi/tahun, plat, harga/hari + deposit, chip status (GPS aktif / Disewa s.d. tanggal / Belum ada GPS), dan sakelar "Tampil" (form `vehicles.toggle` yang ada), plus tautan Ubah dan buat token GPS. Tombol "+ Tambah" ada di bar atas. |
| **Form kendaraan** | `vehicles.create/edit` | Kartu bergaya baru: isian `.input`, pilihan tombol `.pill`, unggah foto dengan pratinjau. Semua field tetap. |
| **Lacak armada** | `mitra.tracking.index` | Kartu peringatan (merah) di atas peta dengan aksi Hubungi / Kunci mesin / Aman (rute `alerts.update`), peta Leaflet bergaya baru, legenda, lalu daftar kendaraan. Desktop memakai peta besar di kiri dan daftar + peringatan di kanan. |
| **Chat** | `mitra.chat.index` | Daftar percakapan sebagai kartu, gelembung pesan, dan isian kirim. Catatan sensor tetap ada. |
| **Lainnya** | **baru** `mitra.more` `/mitra/lainnya` | Kartu profil rental (inisial, nama, area, chip status), menu Pendapatan (nilai bulan ini), Klaim kerusakan (jumlah terbuka), Notifikasi (belum dibaca), Profil & lokasi rental, Cara kerja & aturan, Keluar (POST). Tetap bisa dibuka di desktop. |
| **Pendapatan** | **baru** `mitra.earnings` `/mitra/pendapatan` | Kartu navy berisi pendapatan bersih bulan ini, jumlah pesanan, nilai sewa, rating · tingkat terima, catatan pencairan & komisi, lalu riwayat per pesanan: kendaraan · kode, tanggal, komisi, diterima, chip Ditahan/Dicairkan, potongan deposit klaim. Isinya pindahan dari tabel "Riwayat & pencairan" di dashboard lama. |
| **Klaim kerusakan** | **baru** `mitra.claims.index` `/mitra/klaim` | Daftar klaim (terbuka dulu, lalu yang selesai dalam 30 hari terakhir, sama dengan logika dashboard lama). Setiap baris berisi kendaraan, penyewa, nilai, chip status, dan batas tanggapan. |
| **Ajukan klaim** | `mitra.claims.create` | Gaya kartu baru; field dan validasi tetap. |
| **Profil rental** | `mitra.profile.edit` | Gaya kartu baru; pemilih lokasi tetap. |
| **Notifikasi** | `mitra.notifications.index` | Memakai layout baru dengan tombol kembali. |

## Arsitektur

- **Query bersama.** Statistik dan riwayat dipindah dari `Mitra\DashboardController` ke kelas baru `App\Services\PartnerEarnings`:
  - `stats(Partner): array` — count, gmv, net, rating, acceptance; logika sama persis dengan yang sekarang;
  - `history(Partner): Collection`.

  Dashboard memakai `stats()` untuk kartu kanan di desktop. `Mitra\EarningsController` memakai keduanya.
- **Query klaim.** Dipindah ke `App\Services\PartnerClaims::forPartner(Partner): Collection` (logika sama). Dipakai dashboard (tab Klaim, yang terbuka saja) dan `Mitra\ClaimController@index`.
- **Kontroler baru.**
  - `Mitra\EarningsController@index`
  - `Mitra\MoreController@index`
  - `Mitra\ClaimController@index`

  Ketiganya berada di grup `auth:partner` + `partner.not-suspended` yang sudah ada.
- **Hitungan navigasi.** View composer mitra menambah:
  - `incomingCount` — pesanan `MenungguKonfirmasi` milik mitra;
  - `openAlertCount` — `TrackingAlert` berstatus `open` untuk kendaraan milik mitra.
- **Kelas tampilan.** Memakai kelas yang sudah ada dari redesain pelanggan (`.btn*`, `.card`, `.input`, `.seg`, `.pill`, `.chip-*`) serta token Tailwind. Kelas `.tog` lama boleh dihapus bila tidak ada lagi yang memakainya.

## Penanganan keadaan

- **Status mitra:**
  - akun menunggu verifikasi → banner kuning di halaman Pesanan;
  - ditolak → banner merah dengan alasan;
  - lokasi belum diatur → banner dengan tautan Atur lokasi.

  Ketiganya sudah ada dan tetap tampil.
- **Daftar kosong:** setiap daftar (pesanan baru, tab, armada, chat, klaim, riwayat) punya keadaan kosong bertulisan jelas.
- **Peta tanpa data GPS:** menampilkan keadaan kosong beserta petunjuk simulator yang sudah ada.

## Pengujian

- Tes mitra yang ada tetap lulus. Teks yang berubah diperbarui tanpa mengurangi cakupan.
- **Tes baru:**
  - `/mitra/pendapatan`, `/mitra/lainnya`, dan `/mitra/klaim` → 200 untuk mitra, alih ke login untuk tamu, dan memakai aturan penangguhan yang sama;
  - pendapatan menampilkan angka yang sama dengan dashboard lama (net, komisi, status Ditahan/Dicairkan);
  - klaim hanya menampilkan klaim milik mitra itu;
  - badge Pesanan menunjukkan jumlah pesanan menunggu;
  - titik Lacak muncul bila ada peringatan terbuka.
- **Unit test:** `PartnerEarnings::stats` sama dengan hasil dashboard sebelumnya untuk data yang sama.
- **Pemeriksaan visual:** semua halaman di 375 px dan 1280 px.

## Branch

`redesain-mitra`, dibuat dari `master` (4616e5c).
