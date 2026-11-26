<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Message;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehiclePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_details_but_not_exact_address_or_phone(): void
    {
        $vehicle = Vehicle::factory()->create(['model' => 'Honda Vario 125']);

        $this->get(route('vehicles.show', $vehicle))
            ->assertOk()
            ->assertSee('Honda Vario 125')
            ->assertSee('AB 48•• KJ')
            ->assertSee('Ngaglik, Sleman')
            ->assertDontSee('Jl. Kaliurang Km 9')
            ->assertDontSee('0812 3000 4101')
            ->assertSee('Masuk</a> untuk bertanya', false);
    }

    public function test_price_follows_dates_and_delivery_choice(): void
    {
        $vehicle = Vehicle::factory()->create();
        $query = ['mulai' => today()->addDays(3)->toDateString(), 'selesai' => today()->addDays(6)->toDateString(), 'antar' => 1];

        $this->get(route('vehicles.show', $vehicle).'?'.http_build_query($query))
            ->assertSee('Rp85.000 × 3 hari')
            ->assertSee('Rp275.000');
    }

    public function test_guest_cannot_chat(): void
    {
        $vehicle = Vehicle::factory()->create();

        $this->post(route('chat.store', $vehicle), ['body' => 'halo'])->assertRedirect(route('login'));
    }

    public function test_chat_masks_contact_before_confirmed_booking(): void
    {
        $user = User::factory()->create();
        $vehicle = Vehicle::factory()->create();

        $this->actingAs($user)
            ->post(route('chat.store', $vehicle), ['body' => 'minta WA 0812 3456 7890'])
            ->assertRedirect(route('vehicles.show', $vehicle).'#chat')
            ->assertSessionHas('info');

        $message = Message::firstOrFail();
        $this->assertSame('minta •••• ••••', $message->body);
        $this->assertTrue($message->was_masked);

        $this->get(route('vehicles.show', $vehicle))->assertSee('minta •••• ••••');
    }

    public function test_chat_is_not_masked_after_confirmed_booking(): void
    {
        $user = User::factory()->kycVerified()->create();
        $vehicle = Vehicle::factory()->create();
        Booking::factory()->for($user)->for($vehicle)->confirmed()->create();

        $this->actingAs($user)->post(route('chat.store', $vehicle), ['body' => 'saya di 0812 3456 7890']);

        $this->assertSame('saya di 0812 3456 7890', Message::firstOrFail()->body);
    }
}
