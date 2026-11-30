# Rodalokal: desain ulang tampilan "Lokal & tegas"

Tanggal: 2026-11-30
Status: disetujui pengguna (arah visual dan contoh tampilan dilihat di browser)

## Tujuan

Tampilan Rodalokal sekarang terasa seperti template:
- login/daftar memakai Breeze bawaan dengan logo Laravel;
- beranda memakai hero hijau mint dengan deretan lencana berikon;
- kartu membulat besar dengan bayangan lembut dan tumpukan "pill" spesifikasi.

Desain ulang ini memberi identitas sendiri yang diambil dari plat nomor dan rambu jalan Indonesia. Hasilnya harus terasa dibuat untuk produk ini, bukan hasil generator.

**Cakupan:** semua halaman pelanggan, semua halaman login/daftar/lupa sandi, dan seluruh panel mitra.

**Bukan cakupan:**
- logika, data, rute, dan controller tidak berubah;
- statistik dashboard mitra tetap memakai data yang sudah ada;
- tidak ada fitur baru.

## Bahasa visual

### Warna (token Tailwind, menggantikan token lama)

| Token | Nilai | Pakai untuk |
|---|---|---|
| `paper` | `#F6F4EF` | latar halaman (putih-kertas hangat) |
| `surface` | `#FFFFFF` | kartu, tabel, input |
| `ink` | `#121417` | teks utama, tombol utama, header mitra |
| `ink-2` | `#2A2E33` | teks sekunder kuat |
| `muted` | `#5D636B` | keterangan |
| `line` | `#E3DFD6` | garis pemisah, border kartu |
| `line-2` | `#CFC9BD` | border input |
| `plate` | `#FFC400` | aksen kuning plat: sorotan judul, menu aktif mitra, label "+ SOPIR", timer, cincin fokus |
| `plate-ink` | `#1A1400` | teks di atas kuning |
| `ok` / `warn` / `bad` | `#0F7A4F` / `#B45309` / `#B42318` | status saja, tidak dipakai sebagai warna merek |

Hijau `brand` lama dihapus sebagai warna merek. Semua `bg-brand`, `text-brand`, `brand-soft`, dan `accent` diganti ke token baru, dengan ketentuan berikut:
- tombol utama memakai `ink`;
- penanda aktif dan sorotan memakai `plate`;
- status sukses memakai `ok`.

Penanda peta di `resources/css/app.css` (`.map-pill.is-active`, `.map-letter`, `.map-veh`) ikut berubah:
- warna utama jadi `ink`;
- kendaraan "siap" jadi `plate`;
- merah peringatan tetap.

### Tipografi

- Font: **Plus Jakarta Sans** (400–800), dipasang self-host lewat paket npm `@fontsource-variable/plus-jakarta-sans`, diimpor di `resources/js/app.js`. Tautan Google Fonts (Inter) dihapus dari semua layout.
- Judul: tebal 800, `tracking` rapat (−0,02 sampai −0,035em), `text-balance`.
- Label bagian ala rambu: 11–13px, huruf kapital, `letter-spacing` 0,08–0,14em, warna `muted`.
- Angka harga dan statistik memakai `tabular-nums`.

### Bentuk

- Radius standar 6px (`rounded-md`); badge/plat 3–4px. Tidak ada lagi `rounded-2xl`/`rounded-xl` untuk kartu dan panel.
- Kartu: border 1px `line`, tanpa bayangan lembut. Saat hover, border berubah ke `ink`.
- Tombol utama: latar `ink`, teks putih, tinggi 44px (kecil 34px). Tombol garis: border 1,5px `ink`, latar transparan.
- Input: tinggi 46px, border 1,5px `line-2`. Saat fokus, border `ink` + cincin kuning `plate` 3px.
- Ikon hanya dipakai bila menambah arti (peta, GPS, peringatan). Lencana kepercayaan berikon diganti teks bernomor 01/02/03.

### Logo

Komponen `x-logo` baru: plat hitam kecil berisi titik kuning dan tulisan "RODA" (huruf kapital, renggang), diikuti kata "lokal" tebal. Varian `inverse` (plat putih) dipakai di atas latar gelap: header mitra dan foto login. `application-logo` (logo Laravel) dihapus dan semua pemakaiannya diganti.

## Komponen bersama

- **`resources/css/app.css`:** kelas `.btn`, `.btn-ghost` (jadi tombol garis), `.btn-danger`, `.btn-sm`, `.link`, `.panel`, `.chip*`, `.plate`, `.field-label`, `.input`, `.tog`/`.tog-on`, dan `.count` ditulis ulang dengan token baru. Nama kelas tetap supaya view lain ikut berubah otomatis.
- **Kelas baru:**
  - `.kicker`: label kapital kecil;
  - `.sec`: judul bagian dengan kotak kuning kecil;
  - `.tag-plate`: label kuning seperti "+ SOPIR";
  - `.table-plain`: tabel garis tipis dengan kepala kapital kecil.
- **`x-site-layout`:**
  - header setinggi 64px berlatar `paper`;
  - menu teks dengan garis bawah `ink` untuk halaman aktif (bukan pill hijau);
  - tombol "Masuk" bergaya tombol garis;
  - "Mitra rental" diganti jadi "Untuk rental".
  - Di layar sempit menu tetap bisa digulir mendatar, seperti sekarang.
- **`x-mitra-layout`:**
  - header hitam (`ink`) dengan logo inverse dan kata "mitra";
  - menu aktif berlatar kuning `plate`;
  - di kanan: nama rental + "Keluar";
  - penghitung peringatan tetap merah.
- **`x-nav-pill`:** dua gaya, `site` (garis bawah) dan `mitra` (blok kuning saat aktif).
- **`x-vehicle-card`:**
  - foto 4:3 dengan plat di kiri bawah;
  - label kuning "+ SOPIR" bila kendaraan dengan sopir;
  - label hitam "PENUH" bila tidak bisa dipesan;
  - baris judul berisi model dan tahun;
  - satu paragraf meta: nama rental tebal, rating, jarak, dan spesifikasi dipisah "·" (bukan pill);
  - baris harga dengan garis atas;
  - kotak centang "Bandingkan".
  - "/hari" tidak boleh turun baris.
- **`x-status-chip`:** titik warna + teks status (bukan pill berlatar).
- **`x-flash`:** strip dengan garis kiri tebal sesuai jenis (ok/warn/bad), latar putih.
- **Footer situs:** tetap satu baris teks + tautan "Kredit foto", dengan gaya baru.

## Halaman

### Pelanggan

- **Beranda/pencarian (`search/index`):**
  - **Hero dua kolom:**
    - kiri: label kota (kota aktif tebal), judul besar "Sewa motor & mobil langsung dari rental lokal." dengan sorotan kuning pada "rental lokal.", dan paragraf penjelas;
    - kanan: foto kendaraan pertama yang punya foto di kota itu, dengan keterangan model · rental · harga.
  - **Kotak cari:** satu bilah mendatar bergaris `ink` berisi kolom Kota | Ambil | Kembali dan tombol hitam "Cari kendaraan". Di layar sempit, kolom-kolom bertumpuk.
  - **Pengganti lencana:** tiga poin bernomor (01 Rental terverifikasi, 02 Bayar ditahan dulu, 03 Batal, uang kembali).
  - **Baris alat:** judul jumlah kendaraan + tanggal, filter jadi kotak centang teks, jenis jadi segmen hitam (Semua/Motor/Mobil), urutan tetap dropdown.
  - **Kisi kartu + peta lengket di kanan:** seperti sekarang, dengan gaya baru.
  - Semua perilaku Alpine/Leaflet yang ada tetap berjalan.
- **Detail kendaraan (`vehicles/show`):**
  - foto besar 21:9 dengan radius 6px;
  - judul 800;
  - blok spesifikasi jadi kisi bergaris (`border` + pemisah), bukan kotak-kotak berlatar;
  - panel pesan di kanan memakai gaya panel baru;
  - peta dan chat tetap.
- **Bandingkan (`compare/index`):** tabel perbandingan dengan gaya `.table-plain`; sorotan "terbaik" memakai latar kuning muda, bukan hijau.
- **Checkout, Pesanan saya, Detail pesanan:**
  - garis waktu: langkah selesai jadi lingkaran `ink` bercentang, langkah aktif kuning;
  - kotak info memakai strip bergaris kiri;
  - ringkasan harga memakai `tabular-nums`.
- **Profil pelanggan (Breeze `profile/*`):** ikut gaya panel/input/tombol baru lewat komponen Breeze yang ditata ulang (`primary-button`, `secondary-button`, `danger-button`, `text-input`, `input-label`).
- **Kredit foto:** gaya baru.

### Masuk/daftar

Layout tamu baru, dipakai `x-auth-layout`:
- **Layar lebar:** dua kolom.
  - Kiri: foto kendaraan penuh setinggi layar dengan gradasi gelap di bawah, logo inverse di kiri atas, dan judul pendek + kalimat penjelas di kiri bawah.
  - Kanan: formulir di latar `paper` dengan label kapital kecil (mis. "Akun pelanggan"), judul besar, subjudul, input baru, tombol hitam selebar formulir, dan baris tautan pindah halaman di bawah garis.
- **Layar sempit:** foto jadi pita 160px di atas formulir.

Halaman yang memakainya:

| Halaman | Foto | Isi khusus |
|---|---|---|
| `auth/login` | Honda ADV 160 | — |
| `auth/register` | Honda Scoopy | — |
| `auth/forgot-password`, `reset-password`, `confirm-password`, `verify-email` | Honda Vario 125 | — |
| `mitra/auth/login` | Toyota Innova | label "Panel mitra rental" |
| `mitra/auth/register` | Toyota Avanza | Formulir lebih panjang (termasuk peta pemilih lokasi), jadi kolom kanan bisa digulir sementara foto tetap di tempat. |

Satu baris akun demo tampil di halaman masuk hanya bila `app()->isLocal()`, dalam kotak bergaris putus-putus:
- pelanggan: `pelanggan@rodalokal.test` / `password`;
- mitra: `mitra@rodalokal.test` / `password`.

Teks pada label, tombol, dan pesan error yang sudah ada dipertahankan kecuali yang diubah di spec ini.

### Panel mitra

- **Dashboard:**
  - nama rental + keterangan di atas;
  - banner lokasi jadi strip bergaris kiri kuning;
  - empat statistik yang ada (Pesanan bulan ini, Nilai sewa, Pendapatan bersih, Rating · tingkat terima) jadi satu bilah putih terbagi garis, dengan label kapital kecil dan angka 26px;
  - bagian "Pesanan masuk", "Menunggu konfirmasi pengembalian", "Sedang berjalan", dan riwayat memakai judul `.sec`;
  - kartu pesanan (`order-card`) jadi baris rapat: foto kecil, model + plat, penyewa + status KTP, tanggal, timer kuning sisa menit, nilai diterima rata kanan, dan tombol.
- **Armada:** daftar jadi `.table-plain` dengan foto kecil, model/plat, harga, ketersediaan (tombol ubah), GPS, dan aksi. Formulir tambah/ubah memakai input baru.
- **Lacak armada, Chat, Profil:** ikut gaya panel/tabel/tombol baru; peta tetap.

## Aksesibilitas dan responsif

- Kontras teks memenuhi WCAG AA:
  - `muted` di atas `paper` memenuhi 4,5:1;
  - di atas kuning, teks yang dipakai selalu `plate-ink`.
- Cincin fokus kuning terlihat di semua elemen interaktif.
- `prefers-reduced-motion` tetap dihormati.
- Diperiksa pada lebar 375px (ponsel), 768px, dan 1280px.

## Pengujian

- Semua tes yang ada (199) tetap lulus. Teks yang diuji dipertahankan, atau tesnya disesuaikan bila teksnya memang diganti di spec ini (mis. "Mitra rental" → "Untuk rental").
- **Tes baru:**
  - halaman masuk/daftar pelanggan & mitra tidak lagi memuat logo Laravel;
  - semua halaman tersebut memuat logo Rodalokal;
  - layout tidak lagi memuat `fonts.googleapis.com`;
  - baris akun demo tampil hanya di lingkungan lokal.
- **Pemeriksaan visual di browser:** beranda, detail, bandingkan, checkout, pesanan, masuk/daftar (pelanggan & mitra), dashboard/armada/lacak mitra, masing-masing pada 1280px dan 375px.

## Branch

Pekerjaan dilakukan di branch baru `desain-ulang`, dibuat dari `tahap-2a`. Perubahan foto kendaraan yang belum di-commit dimasukkan sebagai commit pertama di branch itu, karena desain ulang bergantung padanya.
