<?php

namespace Tests\Feature;

use App\Enums\DamageClaimStatus;
use App\Models\DamageClaim;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminClaimTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->kycVerified()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_queue_detail_and_partial_decision(): void
    {
        $claim = DamageClaim::factory()->disputed()->create(['amount' => 200000, 'description' => 'Bemper depan penyok.']);
        DamageClaim::factory()->create(['description' => 'Belum dibantah.']);

        $this->actingAs($this->admin())->get('/admin/klaim')->assertOk()->assertSee('Bemper depan penyok.')->assertDontSee('Belum dibantah.');
        $this->get('/admin')->assertSee('Sengketa klaim');
        $this->get(route('admin.claims.show', $claim))->assertOk()
            ->assertSee('Lecet itu sudah ada saat serah terima.')
            ->assertSee(route('claims.photo', [$claim, 0]))
            ->assertSee('Putuskan');

        $this->post(route('admin.claims.decide', $claim), ['approved_amount' => 300000, 'note' => 'Terlalu besar.'])->assertSessionHasErrors('approved_amount');
        $this->post(route('admin.claims.decide', $claim), ['approved_amount' => 50000, 'note' => 'pendek'])->assertSessionHasErrors('note');

        $this->post(route('admin.claims.decide', $claim), ['approved_amount' => 50000, 'note' => 'Hanya bemper yang terbukti rusak baru.'])
            ->assertRedirect(route('admin.claims.index'))->assertSessionHas('success');
        $this->assertSame(DamageClaimStatus::Diputuskan, $claim->fresh()->status);
        $this->assertSame(50000, $claim->booking->fresh()->deposit_deduction);

        $this->get('/admin/klaim?tab=riwayat')->assertSee('Bemper depan penyok.');
    }

    public function test_reject_button_sets_zero(): void
    {
        $claim = DamageClaim::factory()->disputed()->create();

        $this->actingAs($this->admin())->post(route('admin.claims.decide', $claim), ['approved_amount' => '', 'tolak' => '1', 'note' => 'Foto serah terima menunjukkan kerusakan lama.'])
            ->assertSessionHas('success');
        $this->assertSame(0, $claim->fresh()->approved_amount);
    }

    public function test_non_admin_forbidden_and_undisputed_claim_cannot_be_decided(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/klaim')->assertForbidden();

        $claim = DamageClaim::factory()->create();
        $this->actingAs($this->admin())->post(route('admin.claims.decide', $claim), ['approved_amount' => 1000, 'note' => 'Coba putuskan saja.'])
            ->assertSessionHas('error');
    }
}
