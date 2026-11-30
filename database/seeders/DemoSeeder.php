<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\DamageClaimStatus;
use App\Enums\PartnerStatus;
use App\Models\Booking;
use App\Models\City;
use App\Models\DamageClaim;
use App\Models\GpsPosition;
use App\Models\Partner;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\PricingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/** Data contoh. Semua nama rental, orang, dan nomor telepon adalah fiktif. */
class DemoSeeder extends Seeder
{
    private const CITIES = [
        'yogyakarta' => ['Yogyakarta', -7.7926, 110.3658, 'Malioboro', [-8.21, -7.54, 110.00, 110.84]],
        'lombok' => ['Lombok', -8.5833, 116.1167, 'Mataram', [-8.95, -8.20, 115.82, 116.75]],
        'malang' => ['Malang–Batu', -7.9826, 112.6308, 'Alun-alun Malang', [-8.45, -7.70, 112.40, 112.95]],
        'bali' => ['Bali', -8.7180, 115.1686, 'Kuta', [-8.85, -8.06, 114.43, 115.71]],
        'labuan-bajo' => ['Labuan Bajo', -8.4964, 119.8877, 'Pelabuhan Labuan Bajo', [-8.90, -8.25, 119.75, 120.35]],
    ];

    // key => [nama, email, telepon, alamat, area, kota, lat, lng, sejak, waktu balas, jumlah sewa selesai contoh]
    private const PARTNERS = [
        'kaliurang' => ['Kaliurang Motor', 'mitra@rodalokal.test', '0812 3000 4101', 'Jl. Kaliurang Km 9, Ngaglik, Sleman', 'Ngaglik, Sleman', 'yogyakarta', -7.7080, 110.4130, 2019, '± 8 menit', 9],
        'prawirotaman' => ['Prawirotaman Rent', 'prawirotaman@rodalokal.test', '0812 3000 4102', 'Jl. Prawirotaman II, Mergangsan', 'Mergangsan, Kota Yogyakarta', 'yogyakarta', -7.8186, 110.3684, 2017, '± 15 menit', 6],
        'senggigi' => ['Senggigi Ride', 'senggigi@rodalokal.test', '0812 3000 4103', 'Jl. Raya Senggigi, Batu Layar', 'Batu Layar, Lombok Barat', 'lombok', -8.4917, 116.0450, 2020, '± 20 menit', 4],
        'mandalika' => ['Kuta Mandalika Trans', 'mandalika@rodalokal.test', '0812 3000 4104', 'Jl. Pariwisata Kuta, Pujut', 'Pujut, Lombok Tengah', 'lombok', -8.8935, 116.2810, 2021, '± 12 menit', 5],
        'batu' => ['Batu Trans Wisata', 'batu@rodalokal.test', '0812 3000 4105', 'Jl. Diponegoro, Kota Batu', 'Kota Batu', 'malang', -7.8706, 112.5271, 2016, '± 10 menit', 8],
        'sanur' => ['Sanur Scoot', 'sanur@rodalokal.test', '0812 3000 4106', 'Jl. Danau Tamblingan, Sanur', 'Sanur, Denpasar Selatan', 'bali', -8.6886, 115.2610, 2018, '± 9 menit', 7],
        'bajo' => ['Bajo Wheels', 'bajo@rodalokal.test', '0812 3000 4107', 'Jl. Soekarno Hatta, Labuan Bajo', 'Komodo, Manggarai Barat', 'labuan-bajo', -8.4880, 119.8960, 2022, '± 25 menit', 3],
    ];

    // [mitra, jenis, model, tahun, transmisi, kapasitas, harga, deposit, antar (null/0/angka), sopir, plat, perlengkapan, tersedia]
    private const VEHICLES = [
        ['kaliurang', 'motor', 'Honda Vario 125', 2024, 'Matic', '2 orang', 85000, 0, 15000, false, 'AB 4821 KJ', ['2 helm', 'Jas hujan'], true],
        ['kaliurang', 'motor', 'Honda Scoopy', 2023, 'Matic', '2 orang', 80000, 0, 15000, false, 'AB 3175 XA', ['2 helm'], true],
        ['kaliurang', 'motor', 'Honda BeAT Street', 2023, 'Matic', '2 orang', 65000, 0, 15000, false, 'AB 5702 RA', ['2 helm'], true],
        ['kaliurang', 'motor', 'Yamaha Fazzio', 2024, 'Matic', '2 orang', 95000, 0, 15000, false, 'AB 2934 TY', ['2 helm', 'Jas hujan'], true],
        ['prawirotaman', 'motor', 'Yamaha NMAX 155', 2024, 'Matic', '2 orang', 150000, 300000, 0, false, 'AB 2260 HN', ['2 helm', 'Holder HP'], true],
        ['prawirotaman', 'motor', 'Honda Vario 125', 2023, 'Matic', '2 orang', 90000, 0, 0, false, 'AB 6618 PW', ['2 helm', 'Holder HP'], true],
        ['prawirotaman', 'mobil', 'Toyota Avanza', 2023, 'Manual', '7 kursi', 350000, 500000, 50000, false, 'AB 1749 UD', ['Lepas kunci'], true],
        ['prawirotaman', 'mobil', 'Toyota Innova Reborn', 2022, 'Matic', '7 kursi', 750000, 0, 0, true, 'AB 1583 PL', ['Dengan sopir', '12 jam', 'BBM termasuk'], true],
        ['senggigi', 'motor', 'Honda ADV 160', 2024, 'Matic', '2 orang', 180000, 500000, 0, false, 'DR 5241 KB', ['2 helm', 'Box belakang'], true],
        ['mandalika', 'motor', 'Honda BeAT', 2022, 'Matic', '2 orang', 70000, 0, 20000, false, 'DR 6107 LT', ['2 helm'], true],
        ['mandalika', 'mobil', 'Mitsubishi Xpander', 2023, 'Matic', '7 kursi', 450000, 1000000, 75000, false, 'DR 1872 AM', ['Lepas kunci'], true],
        ['batu', 'mobil', 'Toyota Hiace Premio', 2022, 'Manual', '14 kursi', 1300000, 0, 0, true, 'N 7730 BT', ['Dengan sopir', 'Rombongan', 'BBM termasuk'], true],
        ['batu', 'mobil', 'Honda Brio', 2023, 'Matic', '5 kursi', 300000, 500000, null, false, 'N 1456 AR', ['Lepas kunci'], false],
        ['batu', 'motor', 'Yamaha Aerox 155', 2023, 'Matic', '2 orang', 120000, 0, 25000, false, 'N 6319 EF', ['2 helm'], true],
        ['sanur', 'motor', 'Honda PCX 160', 2024, 'Matic', '2 orang', 170000, 0, 0, false, 'DK 3864 FA', ['2 helm', 'Holder HP'], true],
        ['sanur', 'motor', 'Honda Scoopy', 2024, 'Matic', '2 orang', 90000, 0, 0, false, 'DK 4127 GE', ['2 helm', 'Jas hujan'], true],
        ['bajo', 'motor', 'Kawasaki KLX 150', 2022, 'Manual', '2 orang', 250000, 500000, 30000, false, 'EB 2955 MB', ['Trail', '2 helm'], true],
        ['bajo', 'mobil', 'Toyota Rush', 2021, 'Manual', '7 kursi', 650000, 0, 0, true, 'EB 1068 KD', ['Dengan sopir', 'BBM termasuk'], true],
    ];

    // Token perangkat GPS demo untuk armada Kaliurang Motor (dipakai simulator/curl di README).
    private const GPS = [
        'AB 4821 KJ' => ['GT06-0001', 'demo-token-vario'],
        'AB 3175 XA' => ['GT06-0002', 'demo-token-scoopy'],
        'AB 5702 RA' => ['GT06-0003', 'demo-token-beat'],
        'AB 2934 TY' => ['GT06-0004', 'demo-token-fazzio'],
    ];

    public function __construct(private PricingService $pricing) {}

    public function run(): void
    {
        $cities = [];
        foreach (self::CITIES as $slug => [$name, $lat, $lng, $label, [$minLat, $maxLat, $minLng, $maxLng]]) {
            $cities[$slug] = City::create([
                'name' => $name, 'slug' => $slug, 'center_lat' => $lat, 'center_lng' => $lng, 'center_label' => $label,
                'zone_min_lat' => $minLat, 'zone_max_lat' => $maxLat, 'zone_min_lng' => $minLng, 'zone_max_lng' => $maxLng,
            ]);
        }

        $partners = [];
        foreach (self::PARTNERS as $key => [$name, $email, $phone, $address, $area, $city, $lat, $lng, $since, $resp]) {
            $partners[$key] = Partner::create([
                'name' => $name, 'email' => $email, 'password' => 'password', 'phone' => $phone, 'address' => $address,
                'area' => $area, 'city_id' => $cities[$city]->id, 'lat' => $lat, 'lng' => $lng,
                'since_year' => $since, 'response_label' => $resp,
            ]);
        }

        $vehicles = [];
        foreach (self::VEHICLES as [$partner, $type, $model, $year, $trans, $cap, $price, $deposit, $delivery, $driver, $plate, $features, $available]) {
            $vehicle = Vehicle::create([
                'partner_id' => $partners[$partner]->id, 'city_id' => $partners[$partner]->city_id, 'type' => $type,
                'model' => $model, 'year' => $year, 'transmission' => $trans, 'capacity_label' => $cap,
                'price_per_day' => $price, 'deposit' => $deposit, 'delivery_fee' => $delivery, 'with_driver' => $driver,
                'plate' => $plate, 'features' => $features, 'is_available' => $available,
                'photo_path' => ($slug = config("vehicle_photos.models.{$model}")) ? "images/kendaraan/{$slug}.jpg" : null,
            ]);
            if (isset(self::GPS[$plate])) {
                $vehicle->forceFill(['gps_device_id' => self::GPS[$plate][0], 'gps_device_token' => hash('sha256', self::GPS[$plate][1])])->save();
            }
            $vehicles[$plate] = $vehicle;
        }

        $customer = function (string $name, string $email, string $phone): User {
            $user = new User(['name' => $name, 'email' => $email, 'password' => 'password', 'phone' => $phone]);
            $user->forceFill(['email_verified_at' => now(), 'kyc_status' => 'verified', 'kyc_verified_at' => now()])->save();

            return $user;
        };

        $budi = $customer('Budi Santoso', 'pelanggan@rodalokal.test', '0812 1111 2222');
        $rina = $customer('Rina Anggraini', 'rina@contoh.test', '0813 5555 0101');
        $agus = $customer('Agus Wibowo', 'agus@contoh.test', '0813 5555 0192');
        $dewi = $customer('Dewi Rahma', 'dewi@contoh.test', '0813 5555 0247');
        $others = collect(range(1, 6))->map(fn ($n) => $customer("Pelanggan Contoh {$n}", "contoh{$n}@contoh.test", '0813 5555 03'.str_pad((string) $n, 2, '0', STR_PAD_LEFT)));

        // Riwayat sewa selesai + rating, supaya statistik dan peringkat terisi.
        $ratings = [5, 5, 4, 5, 4, 5, 5, 3, 5];
        foreach (self::PARTNERS as $key => $row) {
            $fleet = collect($vehicles)->where('partner_id', $partners[$key]->id)->values();
            for ($k = 0; $k < $row[10]; $k++) {
                $start = today()->subDays(8 + $k * 3);
                $this->booking($others[$k % 6], $fleet[$k % $fleet->count()], $start, $start->copy()->addDays(2), BookingStatus::Selesai, [
                    'rating' => $ratings[$k % count($ratings)],
                ]);
            }
        }

        // Pesanan milik akun pelanggan demo.
        $this->booking($budi, $vehicles['AB 6618 PW'], today()->subDays(30), today()->subDays(28), BookingStatus::Selesai, [
            'rating' => 5, 'review' => 'Motor bersih, serah terima cepat.',
        ]);

        // Kaliurang Motor: 1 menunggu konfirmasi, 2 sedang disewa.
        $this->booking($rina, $vehicles['AB 3175 XA'], today()->addDay(), today()->addDays(3), BookingStatus::MenungguKonfirmasi, [
            'deliver' => true, 'delivery_address' => 'Hotel Tentrem, kamar 210',
            'paid_at' => now()->subMinutes(14), 'confirm_deadline' => now()->addMinutes(46), 'created_at' => now()->subMinutes(14),
        ]);
        $active = [
            $this->booking($agus, $vehicles['AB 4821 KJ'], today()->subDay(), today()->addDay(), BookingStatus::Berjalan, [
                'confirmed_at' => now()->subDay(), 'handed_over_at' => now()->subHours(20),
            ]),
            $this->booking($dewi, $vehicles['AB 5702 RA'], today(), today()->addDays(2), BookingStatus::Berjalan, [
                'confirmed_at' => now()->subHours(5), 'handed_over_at' => now()->subHours(3),
            ]),
        ];
        foreach ($active as $i => $booking) {
            GpsPosition::create([
                'vehicle_id' => $booking->vehicle_id, 'booking_id' => $booking->id,
                'lat' => -7.7500 - $i * 0.02, 'lng' => 110.3900 + $i * 0.01, 'speed_kmh' => 28, 'recorded_at' => now(),
            ]);
        }

        // Kaliurang Motor: 1 menunggu konfirmasi pengembalian (alur tahap 2A).
        $returning = $this->booking($others[0], $vehicles['AB 2934 TY'], today()->subDays(3), today(), BookingStatus::MenungguKonfirmasiKembali, [
            'confirmed_at' => now()->subDays(4), 'handed_over_at' => now()->subDays(3), 'return_requested_at' => now()->subHours(2),
        ]);
        GpsPosition::create([
            'vehicle_id' => $returning->vehicle_id, 'booking_id' => $returning->id,
            'lat' => -7.7085, 'lng' => 110.4128, 'speed_kmh' => 0, 'recorded_at' => now()->subMinutes(5),
        ]);

        // Tahap 2B: admin, pelanggan dengan KTP menunggu pemeriksaan, dan mitra baru menunggu verifikasi.
        $admin = $customer('Admin Rodalokal', 'admin@rodalokal.test', '0812 0000 0001');
        $admin->forceFill(['is_admin' => true])->save();

        $sari = new User(['name' => 'Sari Pelanggan Baru', 'email' => 'sari@rodalokal.test', 'password' => 'password', 'phone' => '0813 5555 0400']);
        $sari->forceFill(['email_verified_at' => now(), 'kyc_status' => 'pending'])->save();
        $sari->forceFill([
            'ktp_path' => $this->sampleImage("kyc/{$sari->id}/ktp-contoh.png", 'CONTOH KTP - DATA PALSU'),
            'selfie_path' => $this->sampleImage("kyc/{$sari->id}/selfie-contoh.png", 'CONTOH SELFIE - DATA PALSU'),
        ])->save();
        $this->booking($sari, $vehicles['AB 4821 KJ'], today()->addDays(4), today()->addDays(6), BookingStatus::MenungguKonfirmasi, [
            'paid_at' => now()->subMinutes(10), 'confirm_deadline' => null, 'created_at' => now()->subMinutes(10),
        ]);

        $gili = new Partner([
            'name' => 'Gili Scooter', 'email' => 'gili@rodalokal.test', 'password' => 'password', 'phone' => '0812 3000 4108',
            'address' => 'Jl. Raya Senggigi Km 8, Batu Layar', 'area' => 'Batu Layar, Lombok Barat', 'city_id' => $cities['lombok']->id,
            'lat' => -8.4700, 'lng' => 116.0430, 'since_year' => (int) now()->year, 'response_label' => '± 15 menit',
        ]);
        $gili->forceFill(['status' => PartnerStatus::Pending])->save();
        foreach ([['Honda Scoopy', 'DR 7711 GS', 'honda-scoopy'], ['Honda BeAT', 'DR 7712 GS', 'honda-beat']] as [$model, $plate, $slug]) {
            Vehicle::create([
                'partner_id' => $gili->id, 'city_id' => $gili->city_id, 'type' => 'motor', 'model' => $model, 'year' => 2024,
                'transmission' => 'Matic', 'capacity_label' => '2 orang', 'price_per_day' => 90000, 'deposit' => 0, 'delivery_fee' => 20000,
                'with_driver' => false, 'plate' => $plate, 'features' => ['2 helm'], 'is_available' => true,
                'photo_path' => "images/kendaraan/{$slug}.jpg",
            ]);
        }

        // Tahap 2C: klaim kerusakan — satu menunggu tanggapan pelanggan demo, satu dibantah (untuk admin).
        $nmaxBooking = $this->booking($budi, $vehicles['AB 2260 HN'], today()->subDays(3), today(), BookingStatus::Selesai, [
            'returned_at' => now()->subHours(3), 'deposit_settled_at' => null, 'return_confirmed_by' => 'mitra',
        ]);
        DamageClaim::create([
            'booking_id' => $nmaxBooking->id, 'amount' => 150000,
            'description' => 'Lecet di bodi samping kiri dan spion kanan retak.',
            'photos' => [
                $this->sampleImage("claims/{$nmaxBooking->id}/contoh-1.png", 'CONTOH FOTO KERUSAKAN - DATA DEMO'),
                $this->sampleImage("claims/{$nmaxBooking->id}/contoh-2.png", 'CONTOH FOTO KERUSAKAN 2 - DATA DEMO'),
            ],
            'status' => DamageClaimStatus::Diajukan,
        ])->forceFill(['created_at' => now()->subHours(3)])->save();

        $avanzaBooking = $this->booking($others[1], $vehicles['AB 1749 UD'], today()->subDays(4), today()->subDay(), BookingStatus::Selesai, [
            'returned_at' => now()->subDay(), 'deposit_settled_at' => null, 'return_confirmed_by' => 'mitra',
        ]);
        DamageClaim::create([
            'booking_id' => $avanzaBooking->id, 'amount' => 400000, 'description' => 'Bemper depan penyok.',
            'photos' => [$this->sampleImage("claims/{$avanzaBooking->id}/contoh-1.png", 'CONTOH FOTO KERUSAKAN - DATA DEMO')],
            'status' => DamageClaimStatus::Dibantah,
            'customer_note' => 'Penyok itu sudah ada saat serah terima, ada di foto kondisi awal.',
            'responded_at' => now()->subHours(20),
        ])->forceFill(['created_at' => now()->subDay()])->save();
    }

    /** Gambar contoh polos (bukan KTP atau foto sungguhan) untuk mencoba panel admin. */
    private function sampleImage(string $path, string $text): string
    {
        $img = imagecreatetruecolor(640, 400);
        imagefill($img, 0, 0, imagecolorallocate($img, 226, 243, 237));
        $ink = imagecolorallocate($img, 8, 64, 47);
        imagerectangle($img, 12, 12, 627, 387, $ink);
        imagestring($img, 5, 40, 180, $text, $ink);
        imagestring($img, 3, 40, 210, 'Data demo Rodalokal untuk mencoba panel admin.', $ink);

        ob_start();
        imagepng($img);
        Storage::disk('local')->put($path, ob_get_clean());
        imagedestroy($img);

        return $path;
    }

    private function booking(User $user, Vehicle $vehicle, Carbon $start, Carbon $end, BookingStatus $status, array $extra = []): Booking
    {
        $deliver = (bool) ($extra['deliver'] ?? false);
        $quote = $this->pricing->quote($vehicle, $start, $end, $deliver);
        $paidAt = $start->copy()->subDay()->setTime(10, 0);

        $booking = new Booking;
        $booking->forceFill([
            'code' => Booking::newCode(),
            'user_id' => $user->id,
            'vehicle_id' => $vehicle->id,
            'partner_id' => $vehicle->partner_id,
            'start_date' => $start,
            'end_date' => $end,
            'deliver' => $deliver,
            ...$quote->toBookingAttributes(),
            'status' => $status,
            'payment_method' => 'qris',
            'paid_at' => $paidAt,
            'confirm_deadline' => $paidAt->copy()->addHour(),
            'confirmed_at' => $status === BookingStatus::Selesai ? $paidAt->copy()->addMinutes(10) : null,
            'handed_over_at' => $status === BookingStatus::Selesai ? $start->copy()->setTime(9, 0) : null,
            'returned_at' => $status === BookingStatus::Selesai ? $end->copy()->setTime(9, 0) : null,
            'payout_status' => $status === BookingStatus::Selesai ? 'released' : 'held',
            'gps_consent_at' => $paidAt,
            'created_at' => $paidAt,
            'deposit_settled_at' => $status === BookingStatus::Selesai ? $end->copy()->setTime(9, 0) : null,
            ...$extra,
        ])->save();

        return $booking;
    }
}
