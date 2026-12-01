<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\Partner;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    private City $city;

    private Partner $partner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->city = City::factory()->create(['name' => 'Yogyakarta', 'slug' => 'yogyakarta']);
        $this->partner = Partner::factory()->for($this->city)->create(['name' => 'Kaliurang Motor']);
    }

    public function test_home_redirects_to_first_city(): void
    {
        $this->get('/')->assertRedirect('/sewa/yogyakarta');
    }

    public function test_lists_only_vehicles_in_that_city(): void
    {
        Vehicle::factory()->for($this->partner)->create(['model' => 'Honda Scoopy']);
        $bali = City::factory()->create(['name' => 'Bali', 'slug' => 'bali']);
        Vehicle::factory()->for(Partner::factory()->for($bali))->create(['model' => 'Honda PCX 160']);

        $this->get('/sewa/yogyakarta')
            ->assertOk()
            ->assertSee('1 kendaraan tersedia')
            ->assertSee('Kendaraan di Yogyakarta')
            ->assertSee('Honda Scoopy')
            ->assertDontSee('Honda PCX 160')
            ->assertSee('AB 48•• KJ');
    }

    public function test_type_filter_and_sort_by_price(): void
    {
        Vehicle::factory()->for($this->partner)->create(['model' => 'Yamaha NMAX', 'price_per_day' => 150000]);
        Vehicle::factory()->for($this->partner)->create(['model' => 'Honda BeAT', 'price_per_day' => 65000]);
        Vehicle::factory()->for($this->partner)->mobil()->create(['model' => 'Toyota Avanza']);

        $this->get('/sewa/yogyakarta?jenis=motor&urut=termurah')
            ->assertSee('2 kendaraan tersedia')
            ->assertSee('Motor di Yogyakarta')
            ->assertDontSee('Toyota Avanza')
            ->assertSeeInOrder(['Honda BeAT', 'Yamaha NMAX']);
    }

    public function test_card_total_matches_checkout_quote_without_delivery(): void
    {
        $vehicle = Vehicle::factory()->for($this->partner)->create(['model' => 'Honda Vario', 'price_per_day' => 85000]);
        $start = today()->addDays(2);
        $end = today()->addDays(5);
        $quote = app(\App\Services\PricingService::class)->quote($vehicle, $start, $end, false);

        $this->get('/sewa/yogyakarta?mulai='.$start->toDateString().'&selesai='.$end->toDateString())
            ->assertSee(rupiah($quote->total));
    }

    public function test_booked_vehicle_is_marked_full_for_overlapping_dates(): void
    {
        $vehicle = Vehicle::factory()->for($this->partner)->create();
        Booking::factory()->for($vehicle)->create(['start_date' => today()->addDays(2), 'end_date' => today()->addDays(5)]);

        $query = http_build_query(['mulai' => today()->addDays(3)->toDateString(), 'selesai' => today()->addDays(4)->toDateString()]);
        $this->get('/sewa/yogyakarta?'.$query)->assertSee('Penuh');
    }

    public function test_search_form_redirects_and_remembers_dates(): void
    {
        $start = today()->addDays(5)->toDateString();
        $end = today()->addDays(7)->toDateString();

        $this->get("/cari?kota=yogyakarta&mulai={$start}&selesai={$end}")
            ->assertRedirect("/sewa/yogyakarta?mulai={$start}&selesai={$end}&jenis=semua&urut=rekomendasi")
            ->assertSessionHas('tanggal', ['mulai' => $start, 'selesai' => $end]);
    }

    public function test_invalid_dates_fall_back_to_valid_range(): void
    {
        $this->get('/sewa/yogyakarta?mulai=kemarin&selesai=2000-01-01')
            ->assertOk()
            ->assertSessionHas('tanggal', ['mulai' => today()->addDay()->toDateString(), 'selesai' => today()->addDays(4)->toDateString()]);
    }

    public function test_overflow_date_is_rejected(): void
    {
        $this->get('/sewa/yogyakarta?mulai='.(today()->year + 1).'-02-31')
            ->assertOk()
            ->assertSessionHas('tanggal', fn ($t) => $t['mulai'] === today()->addDay()->toDateString());
    }

    public function test_search_map_does_not_expose_exact_location(): void
    {
        $partner = Partner::factory()->for($this->city)->create(['lat' => -7.7081234, 'lng' => 110.4132345]);
        Vehicle::factory()->for($partner)->create();

        $this->get('/sewa/yogyakarta')->assertOk()
            ->assertDontSee('-7.7081234', false)
            ->assertDontSee('110.4132345', false);
    }

    public function test_suspended_partner_vehicles_are_hidden(): void
    {
        Vehicle::factory()->for($this->partner)->create(['model' => 'Honda Scoopy']);
        $suspended = Partner::factory()->for($this->city)->create(['status' => 'suspended']);
        Vehicle::factory()->for($suspended)->create(['model' => 'Yamaha NMAX']);

        $this->get('/sewa/yogyakarta')
            ->assertOk()
            ->assertSee('Honda Scoopy')
            ->assertDontSee('Yamaha NMAX');
    }
}
