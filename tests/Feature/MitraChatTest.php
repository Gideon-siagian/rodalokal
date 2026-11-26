<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\Partner;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ContactMasker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MitraChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_partner_sees_thread_and_reply_is_masked(): void
    {
        $vehicle = Vehicle::factory()->create();
        $user = User::factory()->create(['name' => 'Sinta Maharani']);
        Message::post($vehicle, $user, 'user', 'Boleh dibawa ke Gunungkidul?', new ContactMasker);

        $this->actingAs($vehicle->partner, 'partner')->get('/mitra/chat')
            ->assertOk()
            ->assertSee('Sinta Maharani')
            ->assertSee('Boleh dibawa ke Gunungkidul?');

        $this->post("/mitra/chat/{$vehicle->id}/{$user->id}", ['body' => 'Boleh kak, WA saya 0812 3000 4101'])
            ->assertRedirect("/mitra/chat?v={$vehicle->id}&u={$user->id}");

        $reply = Message::latest('id')->first();
        $this->assertSame('partner', $reply->sender);
        $this->assertSame('Boleh kak, •••• saya ••••', $reply->body);
    }

    public function test_partner_cannot_start_unsolicited_chat(): void
    {
        $vehicle = Vehicle::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($vehicle->partner, 'partner')
            ->post("/mitra/chat/{$vehicle->id}/{$user->id}", ['body' => 'Halo'])
            ->assertForbidden();

        $this->assertSame(0, Message::count());
    }

    public function test_partner_cannot_open_thread_with_user_who_never_wrote(): void
    {
        $vehicle = Vehicle::factory()->create();
        $user = User::factory()->create(['name' => 'Rahasia Pengguna']);

        $this->actingAs($vehicle->partner, 'partner')
            ->get("/mitra/chat?v={$vehicle->id}&u={$user->id}")
            ->assertNotFound()
            ->assertDontSee('Rahasia Pengguna');
    }

    public function test_other_partner_is_forbidden(): void
    {
        $vehicle = Vehicle::factory()->create();
        $user = User::factory()->create();
        Message::post($vehicle, $user, 'user', 'Halo', new ContactMasker);
        $this->actingAs(Partner::factory()->create(), 'partner');

        $this->get("/mitra/chat?v={$vehicle->id}&u={$user->id}")->assertForbidden();
        $this->post("/mitra/chat/{$vehicle->id}/{$user->id}", ['body' => 'Halo'])->assertForbidden();
    }
}
