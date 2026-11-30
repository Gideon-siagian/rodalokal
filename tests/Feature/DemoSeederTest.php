<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\City;
use App\Models\Partner;
use App\Models\Vehicle;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_is_complete_and_usable(): void
    {
        Storage::fake('local');
        $this->seed(DemoSeeder::class);

        $this->assertSame(5, City::count());
        $this->assertSame(8, Partner::count());
        $this->assertSame(20, Vehicle::count());
        $this->assertSame(2, Booking::where('status', BookingStatus::Berjalan)->count());
        $this->assertSame(2, Booking::where('status', BookingStatus::MenungguKonfirmasi)->count());
        $this->assertSame(1, Booking::where('status', BookingStatus::MenungguKonfirmasiKembali)->count());
        $this->assertSame(2, \App\Models\DamageClaim::count());

        foreach (City::all() as $city) {
            $this->get(route('search', $city))->assertOk();
        }

        $this->post('/login', ['email' => 'pelanggan@rodalokal.test', 'password' => 'password'])->assertRedirect();
        $this->get('/pesanan')->assertOk()->assertSee('Prawirotaman Rent');
        $nmax = Booking::whereHas('claim', fn ($q) => $q->where('status', 'diajukan'))->firstOrFail();
        $this->get(route('bookings.show', $nmax))->assertSee('Klaim kerusakan dari Prawirotaman Rent')->assertSee('Terima potongan');
        $this->post('/logout');

        $this->post('/mitra/login', ['email' => 'mitra@rodalokal.test', 'password' => 'password'])->assertRedirect('/mitra');
        $this->get('/mitra')->assertOk()->assertSee('Rina Anggraini');
        $this->get('/mitra')->assertSee('Menunggu konfirmasi pengembalian')->assertSee('Konfirmasi kendaraan kembali');
        $this->get('/mitra/lacak')->assertOk()->assertSee('Agus Wibowo')->assertSee('Dewi Rahma');

        $this->post('/mitra/logout');
        $this->get(route('search', City::where('slug', 'lombok')->firstOrFail()))->assertDontSee('Gili Scooter');

        // Middleware auth:partner menggeser guard bawaan dalam proses tes yang sama; kembalikan ke web.
        Auth::shouldUse('web');
        $this->post('/login', ['email' => 'admin@rodalokal.test', 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
        $this->get('/admin/kyc')->assertOk()->assertSee('Sari Pelanggan Baru');
        $this->get('/admin/mitra')->assertOk()->assertSee('Gili Scooter');
        $this->get('/admin/klaim')->assertOk()->assertSee('Bemper depan penyok.');
        $this->post('/logout');

        $this->postJson('/api/gps/posisi', ['lat' => -7.75, 'lng' => 110.40, 'speed' => 30], ['X-Device-Token' => 'demo-token-vario'])->assertCreated();
    }
}
