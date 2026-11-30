<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminKycTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->kycVerified()->create(['email' => 'admin@rodalokal.test']);
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_access_control(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs(User::factory()->create())->get('/admin/kyc')->assertForbidden();
        $this->actingAs($this->admin())->get('/admin')->assertOk()->assertSee('data-admin-sidebar', false);
    }

    public function test_admin_login_redirects_to_admin_and_navbar_shows_link(): void
    {
        $this->admin();

        $this->post('/login', ['email' => 'admin@rodalokal.test', 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
        $this->get(route('bookings.index'))->assertSee(route('admin.dashboard'));

        $this->post('/logout');
        $customer = User::factory()->create();
        $this->actingAs($customer)->get(route('bookings.index'))->assertDontSee(route('admin.dashboard'));
    }

    public function test_make_admin_command(): void
    {
        $user = User::factory()->create(['email' => 'calon@rodalokal.test']);

        $this->artisan('rodalokal:jadikan-admin', ['email' => 'calon@rodalokal.test'])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);

        $this->artisan('rodalokal:jadikan-admin', ['email' => 'tidakada@rodalokal.test'])->assertFailed();
    }

    public function test_registration_cannot_set_admin_flag(): void
    {
        $this->post('/register', [
            'name' => 'Penyusup', 'email' => 'penyusup@contoh.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'is_admin' => '1',
        ]);

        $this->assertFalse(User::where('email', 'penyusup@contoh.test')->firstOrFail()->is_admin);
    }

    public function test_queue_and_detail_pages(): void
    {
        $pending = User::factory()->kycPending()->create(['name' => 'Sari Antre']);
        Booking::factory()->create(['user_id' => $pending->id]);

        $this->actingAs($this->admin())->get('/admin/kyc')->assertOk()->assertSee('Sari Antre')->assertSee('1 pesanan');
        $this->get('/admin')->assertSee('Sari Antre');
        $this->get(route('admin.kyc.show', $pending))->assertOk()
            ->assertSee(route('kyc.file', [$pending, 'ktp']))
            ->assertSee('Setujui KTP')->assertSee('Tolak KTP');
    }

    public function test_admin_can_open_kyc_file_but_other_customers_cannot(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('kyc/contoh/ktp.jpg', 'gambar');
        $owner = User::factory()->kycPending()->create();

        $this->actingAs($this->admin())->get(route('kyc.file', [$owner, 'ktp']))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('kyc.file', [$owner, 'ktp']))->assertForbidden();
    }

    public function test_approve_and_reject_actions(): void
    {
        $admin = $this->admin();
        $a = User::factory()->kycPending()->create(['name' => 'Ani']);
        $b = User::factory()->kycPending()->create(['name' => 'Beni']);
        $waiting = Booking::factory()->create(['user_id' => $b->id]);

        $this->actingAs($admin)->post(route('admin.kyc.update', [$a, 'setujui']))
            ->assertRedirect(route('admin.kyc.index'))->assertSessionHas('success', 'KTP Ani disetujui.');
        $this->assertTrue($a->fresh()->isKycVerified());

        $this->post(route('admin.kyc.update', [$b, 'tolak']), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post(route('admin.kyc.update', [$b, 'tolak']), ['reason' => str_repeat('a', 251)])->assertSessionHasErrors('reason');
        $this->assertTrue($b->fresh()->isKycPending());

        $this->post(route('admin.kyc.update', [$b, 'tolak']), ['reason' => 'Selfie tidak cocok dengan KTP'])
            ->assertSessionHas('success', 'KTP Beni ditolak. 1 pesanan menunggu dibatalkan dengan uang kembali 100%.');
        $this->assertTrue($b->fresh()->isKycRejected());
        $this->assertSame(BookingStatus::Dibatalkan, $waiting->fresh()->status);

        $this->post(route('admin.kyc.update', [$a, 'setujui']))->assertSessionHas('error', 'KTP ini tidak sedang menunggu pemeriksaan.');
    }
}
