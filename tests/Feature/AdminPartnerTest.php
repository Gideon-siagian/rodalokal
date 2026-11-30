<?php

namespace Tests\Feature;

use App\Enums\PartnerStatus;
use App\Models\Partner;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPartnerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->kycVerified()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_list_by_status_and_detail(): void
    {
        $pending = Partner::factory()->create(['name' => 'Gili Uji', 'status' => 'pending']);
        Partner::factory()->create(['name' => 'Aktif Uji']);
        Vehicle::factory()->for($pending)->create(['model' => 'Honda Uji']);

        $this->actingAs($this->admin())->get('/admin/mitra')->assertOk()->assertSee('Gili Uji')->assertDontSee('Aktif Uji');
        $this->get('/admin/mitra?status=active')->assertSee('Aktif Uji')->assertDontSee('Gili Uji');
        $this->get(route('admin.partners.show', $pending))->assertOk()
            ->assertSee('Honda Uji')->assertSee('Setujui mitra')->assertSee('Tolak pendaftaran')->assertDontSee('Tangguhkan mitra');
        $this->get('/admin')->assertSee('Gili Uji');
    }

    public function test_actions_follow_status_rules(): void
    {
        $admin = $this->admin();
        $partner = Partner::factory()->create(['name' => 'Rental Uji', 'status' => 'pending']);

        $this->actingAs($admin)->post(route('admin.partners.update', [$partner, 'tangguhkan']), ['reason' => 'Coba dulu'])
            ->assertSessionHas('error');

        $this->post(route('admin.partners.update', [$partner, 'tolak']), ['reason' => ''])->assertSessionHasErrors('reason');

        $this->post(route('admin.partners.update', [$partner, 'setujui']))
            ->assertRedirect(route('admin.partners.show', $partner))
            ->assertSessionHas('success', 'Rental Uji disetujui dan kini tampil di pencarian.');
        $this->assertSame(PartnerStatus::Active, $partner->fresh()->status);

        $this->post(route('admin.partners.update', [$partner, 'tangguhkan']), ['reason' => 'Banyak keluhan pelanggan']);
        $this->assertSame(PartnerStatus::Suspended, $partner->fresh()->status);
        $this->get(route('admin.partners.show', $partner))->assertSee('Banyak keluhan pelanggan')->assertSee('Aktifkan lagi');

        $this->post(route('admin.partners.update', [$partner, 'aktifkan']));
        $this->assertSame(PartnerStatus::Active, $partner->fresh()->status);
    }

    public function test_non_admin_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/mitra')->assertForbidden();
    }
}
