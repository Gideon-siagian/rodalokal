# Rodalokal: perapian tampilan hijau ala asetkita

Tanggal: 2026-11-30
Status: disetujui pengguna. Contoh tampilan sudah dilihat di browser (`mockup/v2.html`).

> **Riwayat:** arah sebelumnya, "Lokal & tegas" (hitam-kuning), dibatalkan. Pengguna memilih tetap memakai desain hijau yang sudah ada, dirapikan supaya lebih proper, dengan tata letak meniru proyek asetkita (`D:\asetkita-gideon`).

## Tujuan

Tetap memakai warna hijau Rodalokal, tetapi tampilannya dibuat lebih rapi dan lebih "jadi" dengan pola tata letak asetkita.

**Hal yang dibereskan:**
- login/daftar masih Breeze bawaan (logo Laravel, teks Inggris);
- beranda belum punya banner;
- kartu kendaraan berupa tumpukan pill;
- header mitra hanya deretan pill.

**Cakupan:** semua halaman pelanggan, semua halaman akun (pelanggan & mitra), dan seluruh panel mitra.

**Bukan cakupan:** logika, data, rute, controller, dan fitur baru.

## Pola asetkita yang diambil

| asetkita | Rodalokal |
|---|---|
| Navbar biru muda `#CBDCEB`, logo kiri, tautan + tombol garis membulat "List your property" | Navbar hijau muda `brand-tint`, logo kiri, tautan + tombol garis membulat "Daftarkan rental" |
| Banner foto lebar dengan sudut bawah membulat, kotak cari biru tua di atas banner | Banner foto kendaraan, sudut bawah membulat 28px, kotak cari hijau tua (`brand-deep`) yang menumpang di tepi bawah banner |
| Kartu properti: foto membulat, harga besar di atas, nama tebal, lokasi kecil, garis, baris ikon spesifikasi | Kartu kendaraan dengan susunan yang sama |
| Judul bagian kiri + tombol garis "Lihat Selengkapnya" kanan, bagian berlatar warna muda selang-seling | Sama, latar selang-seling `mint` |
| Footer berwarna penuh | Footer `brand-deep`, tiga kolom |
| Login: panel warna di kiri dengan judul putih besar + gambar, kanan foto latar dengan kartu putih transparan di tengah | Sama. Panel kiri hijau, gambar berupa foto kendaraan berbingkai |
| Panel partner: sidebar kiri berwarna muda, menu dengan latar putih saat aktif | Sama, sidebar `brand-tint` |
| Font Poppins | Poppins, self-host |

## Bahasa visual

### Token (Tailwind)

| Token | Nilai | Catatan |
|---|---|---|
| `brand` | `#0B7A5C` | tetap |
| `brand-dark` | `#075A44` | hover tombol |
| `brand-deep` | `#08402F` | baru: kotak cari, footer, judul gelap |
| `brand-soft` | `#E2F3ED` | tetap |
| `brand-tint` | `#D3EBE1` | baru: navbar, sidebar mitra |
| `mint` | `#F1F8F5` | baru: latar bagian selang-seling, kotak statistik |
| `ink` | `#0F2A22` | teks utama (hijau sangat gelap) |
| `muted` | `#64748B` | |
| `line` | `#E2E8F0` | |
| `accent` | `#F2A516` | tetap: bintang, timer, tepi pesanan baru |

### Tipografi

- Font **Poppins** (400/500/600/700/800), dipasang self-host dari paket npm `@fontsource/poppins` dan diimpor di `resources/js/app.js`.
- Tautan Google Fonts dihapus dari semua layout.

### Bentuk

| Elemen | Ukuran |
|---|---|
| Tombol | radius 10px |
| Kartu, panel, foto | radius 14–16px |
| Kartu login | radius 22px |
| Pill filter | radius penuh |
| Bayangan | tipis (`shadow-soft` tetap) |

## Komponen

- **`x-logo`:** kotak hijau `brand` 34px (radius 10px) berisi ikon roda putih yang sudah ada, diikuti kata "rodalokal" (huruf kecil, tebal, `brand-deep`). Varian `light` dipakai di atas latar gelap (footer, panel login), dengan teks putih.
- **Kelas `app.css`:**
  - `.btn`: radius 10px, `font-semibold`.
  - `.btn-out` (baru): garis `brand` 1,5px, teks `brand`, hover terisi.
  - `.btn-ghost`: garis abu.
  - `.tog`: pill radius penuh; `.tog-on` berlatar `brand`, teks putih.
  - `.panel`: radius 16px, border, `shadow-soft`.
  - `.section-head` (baru): baris judul + subjudul kiri, aksi kanan.
  - `.band` (baru): latar `mint`.
- **`x-icon`:** tambah ikon `gear` (transmisi), `users` (kapasitas), `truck` (antar), `wallet` (deposit), dan `star`.
- **`x-site-layout`:**
  - **Navbar** (`brand-tint`, tinggi 72px):
    - kiri: logo;
    - tautan: Cari kendaraan, Bandingkan (dengan penghitung), Pesanan saya (bila masuk);
    - pill garis "Daftarkan rental" → `mitra.register`;
    - kanan: tombol "Masuk" (tamu), atau nama + "Keluar" (pelanggan).
  - **Footer** `brand-deep` tiga kolom:
    - Rodalokal + kalimat kota layanan;
    - Tentang + tautan Kredit foto;
    - Untuk rental (Daftar mitra, Masuk panel mitra).
  - Teks "Mitra rental" di navbar diganti "Daftarkan rental".
- **`x-vehicle-card`:**
  - foto 16:11 radius 14px dengan zoom halus saat hover;
  - lencana putih membulat di kiri atas (`rentLabel()`) dan plat di kiri bawah;
  - lencana merah "Penuh" bila tidak bisa dipesan;
  - harga 20px tebal + "/hari";
  - nama · tahun, lalu baris rental · area · jarak;
  - garis, lalu ikon spesifikasi: transmisi, kapasitas, dan satu fitur (antar / tanpa deposit / BBM termasuk);
  - baris bawah: "Bandingkan" (kotak centang) di kiri, ★ rating di kanan.
- **`x-status-chip`, `x-flash`:** tetap, hanya mengikuti token baru.

## Halaman

### Beranda/pencarian

1. **Banner:**
   - foto kendaraan pertama yang punya foto di hasil kota itu (`object-cover`); tanpa foto, latar `brand-deep`;
   - gradasi hijau gelap dari kiri;
   - judul putih "Sewa motor & mobil dari rental lokal, dalam sekejap.";
   - sudut bawah 28px, menjorok dari tepi layar (`mx-4 lg:mx-14`).
2. **Kotak cari `brand-deep`:**
   - menumpang di tepi bawah banner;
   - judul kecil "Bandingkan harga rental di sekitarmu, bayar aman lewat Rodalokal";
   - baris putih berisi kolom Kota | Tanggal ambil | Tanggal kembali + tombol "Cari kendaraan";
   - di ponsel, kolom-kolom bertumpuk.
3. **Baris jaminan:** tiga butir bercentang (Rental dicek legalitasnya, Uang ditahan sampai sewa selesai, 100% kembali jika rental batal).
4. **Bagian "Rekomendasi di {kota}":**
   - subjudul jumlah + tanggal;
   - pill filter (Semua/Motor/Mobil, Bisa diantar, Tanpa deposit, Lepas kunci, Dengan sopir) + urutan;
   - di bawahnya kisi kartu 3 kolom dengan peta lengket di kanan.
   - **Penyimpangan dari contoh, disengaja:** peta tetap di samping daftar, karena klik label harga di peta menyorot kartu rental itu, dan fitur ini sudah ada.
   - Di ponsel, tombol Daftar/Peta tetap ada.
5. **Bagian `band` "Rental di {kota}":**
   - daftar rental dari hasil pencarian (nama, area, waktu balas, rating), diambil dari `$vehicles` tanpa query baru;
   - kartu ajakan "Punya rental motor/mobil? Daftar" → `mitra.register`.
6. **Bagian "Cara sewa di Rodalokal":** tiga kartu abu muda bernomor dalam kotak hijau. Isinya teks "Cara kerja" yang sudah ada.

### Detail kendaraan, bandingkan, checkout, pesanan, profil, kredit foto

Struktur tetap. Penyesuaian:
- judul memakai Poppins tebal `ink`;
- kotak spesifikasi detail memakai ikon baru;
- tombol mengikuti `.btn`/`.btn-out`;
- bagian berlatar `mint` bila ada kelompok informasi;
- teks Breeze di profil diterjemahkan ke bahasa Indonesia.

### Akun (pelanggan & mitra): `x-auth-layout`

- Navbar ringkas di atas: logo + "Cari kendaraan" + pill "Daftarkan rental".
- **Layar ≥ lg:** dua kolom 3:9.
  - **Kiri:** panel `brand`. Isinya judul putih besar, kalimat pendek, dan foto kendaraan berbingkai putih transparan di bagian bawah.
  - **Kanan:** foto kendaraan sebagai latar dengan lapisan putih 72%. Di tengahnya kartu putih 82% (blur, radius 22px) berisi:
    - tautan pindah halaman di pojok kanan atas (mis. "Belum punya akun? Daftar sekarang");
    - pilihan peran "Pelanggan | Mitra rental" (tautan ke halaman masuk masing-masing);
    - judul "Masuk sebagai pelanggan ke **rodalokal**";
    - formulir dan tombol hijau selebar formulir;
    - kotak akun demo (hanya `app()->isLocal()`).
- **Layar sempit:** panel kiri disembunyikan, kartu memenuhi lebar.
- **Halaman dan fotonya:**

  | Halaman | Foto kiri | Foto latar |
  |---|---|---|
  | `auth/login` | Honda Scoopy | Toyota Rush |
  | `auth/register` | Yamaha Fazzio | Toyota Avanza |
  | `auth/forgot-password`, `reset-password`, `confirm-password`, `verify-email` | Honda Vario 125 | Mitsubishi Xpander |
  | `mitra/auth/login` | Toyota Innova | Honda ADV 160 |
  | `mitra/auth/register` | Toyota Hiace | Honda PCX 160 |

  Halaman daftar mitra memakai kartu yang lebih lebar dan bisa digulir, karena formulirnya panjang dan memuat peta.
- Semua teks Breeze diterjemahkan ke bahasa Indonesia.
- Logo Laravel dan layout Breeze yang tak terpakai dihapus.

### Panel mitra: `x-mitra-layout`

- **Layar ≥ lg:** sidebar tetap di kiri, lebar 256px, `brand-tint`.
  - Isi dari atas: logo, lalu menu Pesanan, Armada, Chat, Lacak armada (penghitung merah peringatan), Profil rental, dan Keluar.
  - Menu aktif berlatar putih dengan bayangan tipis.
  - Di bawah menu ada kotak putih berisi nama rental, area, mitra sejak, dan komisi.
- **Layar sempit:** sidebar jadi bar atas `brand-tint` dengan logo dan menu yang bisa digulir mendatar.
- **Konten:** latar putih, judul halaman hijau `brand` 26px, aksi utama di kanan judul.
- **Dashboard:**
  - empat statistik yang ada jadi kotak `mint`;
  - "Pesanan masuk", "Menunggu konfirmasi pengembalian", "Sedang berjalan" memakai kartu pesanan baru: foto 96×72 di kiri, rincian di tengah, tombol di kanan;
  - pesanan baru diberi tepi kiri `accent` dan timer pill amber;
  - "Riwayat & pencairan" tetap tabel dengan gaya baru.
- **Armada:** kisi kartu kendaraan ala kartu partner asetkita:
  - foto dengan tombol "Ubah" di kiri atas foto;
  - nama · tahun, plat, harga/hari, antar;
  - status ketersediaan (tombol ubah);
  - formulir GPS.
- **Lacak, Chat, Profil:** struktur tetap, mengikuti token dan judul baru.

## Aksesibilitas dan responsif

- Kontras teks putih di atas foto dijaga dengan gradasi gelap.
- Teks di atas `brand-tint`/`mint` memakai `ink`/`brand-deep`.
- Fokus terlihat (cincin `brand`).
- Diperiksa pada lebar 375px, 768px, dan 1280px.

## Pengujian

- Semua tes yang ada (199) tetap lulus. Teks yang diuji dipertahankan atau tesnya disesuaikan bila memang diganti di spec ini.
- **Tes baru (`tests/Feature/TampilanTest.php`):**
  - navbar memuat "Daftarkan rental" dan tidak memuat `fonts.googleapis.com`;
  - halaman akun pelanggan & mitra memakai `x-auth-layout`, berbahasa Indonesia, tanpa logo Laravel;
  - akun demo hanya tampil di lingkungan lokal;
  - panel mitra memuat sidebar dengan nama rental;
  - banner beranda memuat foto kendaraan kota itu;
  - kartu kendaraan menampilkan harga, ikon spesifikasi, dan lencana jenis sewa.
- Pemeriksaan visual di browser untuk semua halaman utama pada 1280px dan 375px.

## Branch

Tetap di `desain-ulang`. Commit foto kendaraan sudah ada di sana. Spec ini menggantikan isi spec "Lokal & tegas" pada path yang sama.
