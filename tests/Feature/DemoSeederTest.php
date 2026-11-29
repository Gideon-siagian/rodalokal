<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\City;
use App\Models\Partner;
use App\Models\Vehicle;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_data_is_complete_and_usable(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(5, City::count());
        $this->assertSame(7, Partner::count());
        $this->assertSame(18, Vehicle::count());
        $this->assertSame(2, Booking::where('status', BookingStatus::Berjalan)->count());
        $this->assertSame(1, Booking::where('status', BookingStatus::MenungguKonfirmasi)->count());
        $this->assertSame(1, Booking::where('status', BookingStatus::MenungguKonfirmasiKembali)->count());

        foreach (City::all() as $city) {
            $this->get(route('search', $city))->assertOk();
        }

        $this->post('/login', ['email' => 'pelanggan@rodalokal.test', 'password' => 'password'])->assertRedirect();
        $this->get('/pesanan')->assertOk()->assertSee('Prawirotaman Rent');
        $this->post('/logout');

        $this->post('/mitra/login', ['email' => 'mitra@rodalokal.test', 'password' => 'password'])->assertRedirect('/mitra');
        $this->get('/mitra')->assertOk()->assertSee('Rina Anggraini');
        $this->get('/mitra')->assertSee('Menunggu konfirmasi pengembalian')->assertSee('Konfirmasi kendaraan kembali');
        $this->get('/mitra/lacak')->assertOk()->assertSee('Agus Wibowo')->assertSee('Dewi Rahma');

        $this->postJson('/api/gps/posisi', ['lat' => -7.75, 'lng' => 110.40, 'speed' => 30], ['X-Device-Token' => 'demo-token-vario'])->assertCreated();
    }
}
