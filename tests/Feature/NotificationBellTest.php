<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\User;
use App\Notifications\RodalokalNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationBellTest extends TestCase
{
    use RefreshDatabase;

    private function note(string $title, string $url): RodalokalNotification
    {
        return new class($title, $url) extends RodalokalNotification
        {
            public function __construct(private string $t, private string $u) {}
            protected function subject(): string { return $this->t; }
            protected function body(): string { return 'Isi '.$this->t; }
            protected function url(): string { return $this->u; }
        };
    }

    public function test_customer_bell_list_open_and_read_all(): void
    {
        $user = User::factory()->create();
        $user->notifyNow($this->note('Pesanan diterima', route('bookings.index')));
        $user->notifyNow($this->note('KTP disetujui', route('profile.edit')));
        $this->actingAs($user);

        $this->get(route('bookings.index'))->assertSee('data-bell-count="2"', false);
        $this->get(route('notifications.index'))->assertOk()->assertSee('Pesanan diterima')->assertSee('Isi KTP disetujui');

        $first = $user->notifications()->where('data->title', 'Pesanan diterima')->firstOrFail();
        $this->get(route('notifications.open', $first->id))->assertRedirect(route('bookings.index'));
        $this->assertNotNull($first->fresh()->read_at);
        $this->get(route('bookings.index'))->assertSee('data-bell-count="1"', false);

        $this->post(route('notifications.read-all'))->assertRedirect(route('notifications.index'));
        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_cannot_open_someone_elses_notification(): void
    {
        $other = User::factory()->create();
        $other->notifyNow($this->note('Rahasia', route('home')));

        $this->actingAs(User::factory()->create())
            ->get(route('notifications.open', $other->notifications()->first()->id))->assertNotFound();
    }

    public function test_partner_bell(): void
    {
        $partner = Partner::factory()->create();
        $partner->notifyNow($this->note('Pesanan baru', route('mitra.dashboard')));
        $this->actingAs($partner, 'partner');

        $this->get('/mitra')->assertSee('data-bell-count="1"', false);
        $this->get(route('mitra.notifications.index'))->assertOk()->assertSee('Pesanan baru');

        $id = $partner->notifications()->first()->id;
        $this->get(route('mitra.notifications.open', $id))->assertRedirect(route('mitra.dashboard'));
        $this->post(route('mitra.notifications.read-all'))->assertRedirect(route('mitra.notifications.index'));
        $this->assertSame(0, $partner->unreadNotifications()->count());
    }

    public function test_open_ignores_external_urls(): void
    {
        $user = User::factory()->create();
        $partner = Partner::factory()->create();

        foreach (['https://evil.example/x', '//evil.example/x', "/\t/evil.example"] as $bad) {
            foreach ([$user, $partner] as $who) {
                $n = $who->notifications()->create([
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'type' => 'App\\Notifications\\Uji',
                    'data' => ['title' => 'Uji', 'body' => 'x', 'url' => $bad],
                ]);
                $route = $who instanceof User ? route('notifications.open', $n->id) : route('mitra.notifications.open', $n->id);
                $this->actingAs($who, $who instanceof User ? 'web' : 'partner')->get($route)
                    ->assertRedirect($who instanceof User ? route('home') : route('mitra.dashboard'));
            }
        }
    }

    public function test_guest_sees_no_bell(): void
    {
        // 'home' mengalihkan ke kota (butuh data kota), jadi pakai halaman publik yang memakai layout situs.
        $this->get(route('photo-credits'))->assertOk()->assertDontSee('data-bell-count', false);
    }
}
