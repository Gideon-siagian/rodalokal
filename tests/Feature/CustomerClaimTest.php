<?php

namespace Tests\Feature;

use App\Enums\DamageClaimStatus;
use App\Models\Booking;
use App\Models\DamageClaim;
use App\Models\User;
use App\Services\DamageClaimService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerClaimTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_sees_claim_and_accepts(): void
    {
        $claim = DamageClaim::factory()->create(['amount' => 120000, 'description' => 'Spion kanan retak parah.']);
        $booking = $claim->booking;
        $this->actingAs($booking->user);

        $this->get(route('bookings.show', $booking))->assertOk()
            ->assertSee('Klaim kerusakan dari '.$booking->partner->name)
            ->assertSee('Spion kanan retak parah.')
            ->assertSee('ditahan sampai klaim selesai')
            ->assertSee(route('claims.photo', [$claim, 0]))
            ->assertSee('Terima potongan');

        $this->post(route('claims.respond', [$booking, 'terima']))->assertRedirect(route('bookings.show', $booking))->assertSessionHas('success');
        $this->assertSame(DamageClaimStatus::DiterimaPelanggan, $claim->fresh()->status);
        $this->get(route('bookings.show', $booking))->assertSee('Deposit '.rupiah(180000).' dikembalikan (dipotong '.rupiah(120000).')');
    }

    public function test_full_deduction_and_zero_decision_texts(): void
    {
        $full = DamageClaim::factory()->create(['amount' => 300000]);
        $this->actingAs($full->booking->user)->post(route('claims.respond', [$full->booking, 'terima']))
            ->assertSessionHas('success', 'Potongan diterima. Seluruh deposit dipakai untuk klaim kerusakan.');
        $this->get(route('bookings.show', $full->booking))->assertSee('Deposit '.rupiah(300000).' dipakai seluruhnya untuk klaim kerusakan.');

        $rejected = DamageClaim::factory()->disputed()->create();
        app(DamageClaimService::class)->decide($rejected, 0, 'Foto serah terima menunjukkan kerusakan lama.');
        $this->actingAs($rejected->booking->user)->get(route('bookings.show', $rejected->booking))
            ->assertSee('Deposit '.rupiah(300000).' dikembalikan.');
    }

    public function test_customer_disputes_with_note(): void
    {
        $claim = DamageClaim::factory()->create();
        $booking = $claim->booking;
        $this->actingAs($booking->user);

        $this->post(route('claims.respond', [$booking, 'bantah']), ['note' => 'pendek'])->assertSessionHasErrors('note');
        $this->post(route('claims.respond', [$booking, 'bantah']), ['note' => 'Lecet itu sudah ada sejak serah terima.'])
            ->assertSessionHas('success');

        $this->assertSame(DamageClaimStatus::Dibantah, $claim->fresh()->status);
        $this->get(route('bookings.show', $booking))->assertSee('Lecet itu sudah ada sejak serah terima.')->assertSee('Admin Rodalokal sedang memeriksa');
    }

    public function test_other_customer_cannot_respond_and_completed_booking_without_claim_shows_full_refund(): void
    {
        $claim = DamageClaim::factory()->create();

        $this->actingAs(User::factory()->create())->post(route('claims.respond', [$claim->booking, 'terima']))->assertForbidden();

        $plain = Booking::factory()->completed()->create(['deposit' => 300000]);
        $this->actingAs($plain->user)->get(route('bookings.show', $plain))->assertSee('Deposit '.rupiah(300000).' dikembalikan.');
    }
}
