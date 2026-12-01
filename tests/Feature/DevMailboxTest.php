<?php

namespace Tests\Feature;

use App\Models\DemoMail;
use App\Models\User;
use App\Notifications\RodalokalNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevMailboxTest extends TestCase
{
    use RefreshDatabase;

    private function sampleNotification(): RodalokalNotification
    {
        return new class extends RodalokalNotification
        {
            protected function subject(): string { return 'Uji kotak surat'; }
            protected function body(): string { return 'Isi email uji untuk kotak surat demo.'; }
            protected function url(): string { return route('home'); }
        };
    }

    public function test_sent_mail_is_stored_and_shown_when_preview_enabled(): void
    {
        config(['rodalokal.mail_preview' => true]);
        $user = User::factory()->create(['name' => 'Rina Uji', 'email' => 'rina@uji.test']);

        // notifyNow: kelas anonim tidak bisa diserialisasi ke antrean.
        $user->notifyNow($this->sampleNotification());

        $mail = DemoMail::firstOrFail();
        $this->assertSame('rina@uji.test', $mail->to);
        $this->assertSame('Uji kotak surat · Rodalokal', $mail->subject);
        $this->assertStringContainsString('Isi email uji untuk kotak surat demo.', $mail->html);
        $this->assertStringContainsString('Halo, Rina Uji', $mail->html);

        $this->get('/dev/surat')->assertOk()->assertSee('Uji kotak surat · Rodalokal')->assertSee('rina@uji.test');
        $this->get(route('dev.mails.show', $mail))->assertOk()->assertSee('sandbox=""', false);
        // 'home' mengalihkan ke kota (butuh data kota), jadi pakai halaman publik yang memakai layout situs.
        $this->get(route('photo-credits'))->assertSee(route('dev.mails.index'));

        $this->post(route('dev.mails.clear'))->assertRedirect(route('dev.mails.index'));
        $this->assertSame(0, DemoMail::count());
    }

    public function test_disabled_preview_hides_pages_and_stores_nothing(): void
    {
        config(['rodalokal.mail_preview' => false]);

        User::factory()->create()->notifyNow($this->sampleNotification());

        $this->assertSame(0, DemoMail::count());
        $this->get('/dev/surat')->assertNotFound();

        $mail = DemoMail::create(['to' => 'a@uji.test', 'subject' => 'Lama', 'html' => '<p>x</p>']);
        $this->get(route('dev.mails.show', $mail))->assertNotFound();
        $this->post(route('dev.mails.clear'))->assertNotFound();
        $this->assertSame(1, DemoMail::count());

        $this->get(route('photo-credits'))->assertOk()->assertDontSee('/dev/surat');
    }

    public function test_notification_is_stored_for_the_bell(): void
    {
        $user = User::factory()->create();

        $user->notifyNow($this->sampleNotification());

        $data = $user->notifications()->firstOrFail()->data;
        $this->assertSame('Uji kotak surat', $data['title']);
        $this->assertSame(route('home'), $data['url']);
    }
}
