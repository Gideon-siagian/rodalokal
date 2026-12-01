# Rodalokal tahap 2D: rencana implementasi notifikasi email & lonceng

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Kejadian penting dikirim ke pelanggan, mitra, dan admin lewat email dan lonceng di aplikasi. Kotak surat demo dipakai untuk uji lokal. Spec: `docs/superpowers/specs/2026-12-01-rodalokal-tahap2d-notifikasi-design.md`.

**Architecture:**
- Satu kelas Notification per kejadian, semuanya turunan `RodalokalNotification` (`ShouldQueue`, saluran `mail` + `database`).
- Antrean `database` memakai `after_commit`.
- Pemicu dipanggil di service yang sudah ada.
- Lonceng memakai tabel `notifications` bawaan Laravel.
- Kotak surat demo menyimpan email dari event `MessageSent`.

**Tech Stack:** Laravel 12 Notifications & Mail, Blade, PHPUnit (`Notification::fake`), SQLite.

## Aturan pelaksana

- Kerja di `D:\rodalokal`, branch `tahap-2d-notifikasi`.
- **Tulis file hanya dengan tool Write/Edit, termasuk file tes baru.** Jangan memakai Python, PowerShell, awk, atau `sed -i`.
  - Pengecualian: perintah artisan (`vendor:publish`, `make:*`) boleh membuat file. Setelah itu, edit hasilnya dengan Edit.
- Cek setiap file yang diubah:
  ```bash
  iconv -f UTF-8 -t UTF-8 <file> >/dev/null && echo OK
  ```
  Bash adalah Git Bash; gunakan path `/d/rodalokal`.
- Ikuti TDD: tes gagal, implementasi, lalu tes lulus.
- Baca dulu setiap file sebelum mengubahnya, dan pertahankan semua perilaku yang ada.
- Jalankan `cd /d/rodalokal && npm run build && php artisan test`. Awalnya 277 tes, dan semuanya harus lulus.
- Commit setiap akhir task. Pesan commit diakhiri baris `Co-Authored-By` dari system reminder agen.
- Helper global `rupiah(int)` sudah ada. Tanggal diformat dengan `translatedFormat('j M')` (locale `id`).

---

### Task 1: Fondasi — tabel, antrean after-commit, kelas dasar, AdminNotifier, kotak surat demo, email bermerek

**Files:**
- Create:
  - migrasi tabel `notifications` (`php artisan make:notifications-table`)
  - `database/migrations/2026_12_01_000001_create_demo_mails_table.php`
  - `app/Models/DemoMail.php`
  - `app/Notifications/RodalokalNotification.php`
  - `app/Services/AdminNotifier.php`
  - `app/Http/Controllers/DevMailController.php`
  - `resources/views/dev/mails/index.blade.php`
  - `resources/views/dev/mails/show.blade.php`
- Modify:
  - `config/queue.php`
  - `config/rodalokal.php`
  - `app/Providers/AppServiceProvider.php`
  - `routes/web.php`
  - `resources/views/components/site-layout.blade.php`
  - template email hasil publish (`resources/views/vendor/mail/html/*`)
- Test: `tests/Feature/DevMailboxTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/DevMailboxTest.php`**

```php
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
        $this->get(route('dev.mails.show', $mail))->assertOk()->assertSee('sandbox', false);
        $this->get(route('home'))->assertSee(route('dev.mails.index'));

        $this->post(route('dev.mails.clear'))->assertRedirect(route('dev.mails.index'));
        $this->assertSame(0, DemoMail::count());
    }

    public function test_disabled_preview_hides_pages_and_stores_nothing(): void
    {
        config(['rodalokal.mail_preview' => false]);

        User::factory()->create()->notifyNow($this->sampleNotification());

        $this->assertSame(0, DemoMail::count());
        $this->get('/dev/surat')->assertNotFound();
        $this->get(route('home'))->assertDontSee('/dev/surat');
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
```

Run:
```bash
php artisan test --filter=DevMailboxTest
```
Expected: FAIL.

- [ ] **Step 2: Tabel notifikasi + `after_commit`**

Run:
```bash
cd /d/rodalokal && php artisan make:notifications-table
```
Expected: migrasi baru `…_create_notifications_table.php` terbentuk.

Lalu di `config/queue.php`, pada koneksi `'database'`, ubah `'after_commit' => false` menjadi `'after_commit' => true`.

- [ ] **Step 3: Migrasi `database/migrations/2026_12_01_000001_create_demo_mails_table.php`**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_mails', function (Blueprint $table) {
            $table->id();
            $table->string('to');
            $table->string('subject');
            $table->longText('html');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_mails');
    }
};
```

- [ ] **Step 4: `app/Models/DemoMail.php`**

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Salinan email yang "terkirim" di lingkungan lokal (kotak surat demo). */
class DemoMail extends Model
{
    protected $fillable = ['to', 'subject', 'html'];
}
```

- [ ] **Step 5: `config/rodalokal.php`**

```php
    // Kotak surat demo /dev/surat: simpan & tampilkan email terkirim. Bawaan: aktif hanya di APP_ENV=local.
    'mail_preview' => (bool) env('RODALOKAL_MAIL_PREVIEW', env('APP_ENV', 'production') === 'local'),
```

- [ ] **Step 6: `app/Notifications/RodalokalNotification.php`**

```php
<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Dasar semua notifikasi Rodalokal: email + lonceng, lewat antrean (setelah transaksi selesai). */
abstract class RodalokalNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** Judul (subjek email & judul di lonceng). */
    abstract protected function subject(): string;

    /** Satu paragraf isi. */
    abstract protected function body(): string;

    /** Halaman tujuan tombol/tautan. */
    abstract protected function url(): string;

    protected function actionText(): string
    {
        return 'Lihat detail';
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject().' · Rodalokal')
            ->greeting('Halo, '.$notifiable->name)
            ->line($this->body())
            ->action($this->actionText(), $this->url())
            ->salutation('Salam, tim Rodalokal');
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->subject(), 'body' => $this->body(), 'url' => $this->url()];
    }
}
```

- [ ] **Step 7: `app/Services/AdminNotifier.php`**

```php
<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;

class AdminNotifier
{
    public static function send(Notification $notification): void
    {
        $admins = User::where('is_admin', true)->get();

        if ($admins->isNotEmpty()) {
            Notifier::send($admins, $notification);
        }
    }
}
```

- [ ] **Step 8: Listener di `app/Providers/AppServiceProvider.php`**

Tambahkan impor `use App\Models\DemoMail;`, `use Illuminate\Mail\Events\MessageSent;`, dan `use Illuminate\Support\Facades\Event;`. Lalu, di `boot()`, tambahkan:
```php
        Event::listen(MessageSent::class, function (MessageSent $event) {
            if (! config('rodalokal.mail_preview')) {
                return;
            }

            $message = $event->message;
            DemoMail::create([
                'to' => collect($message->getTo())->map(fn ($address) => $address->getAddress())->implode(', '),
                'subject' => (string) $message->getSubject(),
                'html' => (string) ($message->getHtmlBody() ?? nl2br(e((string) $message->getTextBody()))),
            ]);
        });
```

- [ ] **Step 9: `app/Http/Controllers/DevMailController.php`**

```php
<?php

namespace App\Http\Controllers;

use App\Models\DemoMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DevMailController extends Controller
{
    private function ensureEnabled(): void
    {
        abort_unless(config('rodalokal.mail_preview'), 404);
    }

    public function index(): View
    {
        $this->ensureEnabled();

        return view('dev.mails.index', ['mails' => DemoMail::latest('id')->paginate(30)]);
    }

    public function show(DemoMail $demoMail): View
    {
        $this->ensureEnabled();

        return view('dev.mails.show', ['mail' => $demoMail]);
    }

    public function clear(): RedirectResponse
    {
        $this->ensureEnabled();
        DemoMail::query()->delete();

        return redirect()->route('dev.mails.index')->with('success', 'Kotak surat demo dikosongkan.');
    }
}
```

- [ ] **Step 10: Rute di `routes/web.php`**

Tambahkan impor `use App\Http\Controllers\DevMailController;`. Lalu, di area publik (dekat rute `photo-credits`), tambahkan:
```php
Route::prefix('dev/surat')->name('dev.mails.')->group(function () {
    Route::get('/', [DevMailController::class, 'index'])->name('index');
    Route::post('/kosongkan', [DevMailController::class, 'clear'])->name('clear');
    Route::get('/{demoMail}', [DevMailController::class, 'show'])->name('show');
});
```

- [ ] **Step 11: `resources/views/dev/mails/index.blade.php`**

```blade
<x-site-layout title="Kotak surat demo">
    <div class="wrap max-w-4xl py-10">
        <div class="section-head">
            <div>
                <h1 class="text-3xl">Kotak surat demo</h1>
                <p>Email yang dikirim aplikasi di komputer lokal. Halaman ini tidak ada di produksi.</p>
            </div>
            @if ($mails->isNotEmpty())
                <form method="POST" action="{{ route('dev.mails.clear') }}" onsubmit="return confirm('Hapus semua email demo?')">@csrf<button class="btn-out btn-sm">Kosongkan</button></form>
            @endif
        </div>
        <div class="mt-5 overflow-hidden rounded-2xl border border-line bg-white shadow-soft">
            @forelse ($mails as $mail)
                <a href="{{ route('dev.mails.show', $mail) }}" class="flex flex-wrap items-baseline justify-between gap-2 border-b border-line px-4 py-3 text-sm last:border-b-0 hover:bg-mint">
                    <span><b>{{ $mail->subject }}</b> <span class="text-muted">· {{ $mail->to }}</span></span>
                    <span class="text-xs text-muted">{{ $mail->created_at->diffForHumans() }}</span>
                </a>
            @empty
                <p class="px-4 py-10 text-center text-sm text-muted">Belum ada email. Coba buat pesanan atau aksi lain, lalu muat ulang halaman ini (pastikan <code>php artisan queue:work</code> berjalan).</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $mails->links() }}</div>
    </div>
</x-site-layout>
```

- [ ] **Step 12: `resources/views/dev/mails/show.blade.php`**

```blade
<x-site-layout :title="$mail->subject">
    <div class="wrap max-w-4xl py-10">
        <a href="{{ route('dev.mails.index') }}" class="link text-sm">← Kotak surat demo</a>
        <h1 class="mt-2 text-2xl">{{ $mail->subject }}</h1>
        <p class="text-sm text-muted">Kepada {{ $mail->to }} · {{ $mail->created_at->translatedFormat('j M Y H.i') }}</p>
        <iframe sandbox="" srcdoc="{{ $mail->html }}" title="Isi email" class="mt-5 h-[640px] w-full rounded-2xl border border-line bg-white"></iframe>
    </div>
</x-site-layout>
```

- [ ] **Step 13: Tautan di footer `resources/views/components/site-layout.blade.php`**

Di kolom "Tentang" pada footer, setelah tautan "Kredit foto", tambahkan:
```blade
                @if (config('rodalokal.mail_preview'))
                    <a class="ml-3 mt-2 inline-block font-semibold text-white hover:underline" href="{{ route('dev.mails.index') }}">Kotak surat demo</a>
                @endif
```

- [ ] **Step 14: Email bermerek**

Run:
```bash
cd /d/rodalokal && php artisan vendor:publish --tag=laravel-mail
```

Lalu edit dua file hasil publish dengan Edit:
- `resources/views/vendor/mail/html/header.blade.php`: ganti isi `<a>` (logo Laravel atau `{{ $slot }}`) menjadi `<span style="color:#0B7A5C;font-size:22px;font-weight:700;">rodalokal</span>`. Pertahankan struktur tabel yang ada.
- `resources/views/vendor/mail/html/themes/default.css`:
  - ubah warna latar `.button-primary` (dan `border-*` miliknya) menjadi `#0B7A5C`;
  - ubah warna `a` menjadi `#0B7A5C`.

- [ ] **Step 15: Tes + build + commit**

```bash
php artisan migrate --force && npm run build && php artisan test
git add -A app config database resources routes tests
git commit -m "feat(2d): fondasi notifikasi — tabel, antrean setelah commit, kelas dasar, kotak surat demo, email bermerek"
```

---

### Task 2: Lonceng — komponen, halaman notifikasi pelanggan/admin dan mitra

**Files:**
- Create:
  - `resources/views/components/notification-bell.blade.php`
  - `app/Http/Controllers/NotificationController.php`
  - `app/Http/Controllers/Mitra/NotificationController.php`
  - `resources/views/notifications/index.blade.php`
  - `resources/views/mitra/notifications/index.blade.php`
  - `resources/views/partials/notification-list.blade.php`
- Modify:
  - `routes/web.php`
  - `app/Providers/AppServiceProvider.php`
  - `resources/views/components/site-layout.blade.php`
  - `resources/views/components/mitra-layout.blade.php`
  - `resources/views/components/admin-layout.blade.php`
- Test: `tests/Feature/NotificationBellTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/NotificationBellTest.php`**

```php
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

    public function test_guest_sees_no_bell(): void
    {
        $this->get(route('home'))->assertDontSee('data-bell-count', false);
    }
}
```

Catatan untuk pelaksana:
- `route('home')` mengalihkan ke halaman pencarian kota. Bila tes tamu gagal karena redirect, pakai `->followingRedirects()` atau periksa halaman tujuan.
- `data->title` adalah query kolom JSON. SQLite mendukungnya.

Run:
```bash
php artisan test --filter=NotificationBellTest
```
Expected: FAIL.

- [ ] **Step 2: `resources/views/components/notification-bell.blade.php`**

```blade
@props(['href', 'count' => 0, 'light' => false])
<a href="{{ $href }}" data-bell-count="{{ $count }}" aria-label="Notifikasi{{ $count ? ' ('.$count.' belum dibaca)' : '' }}" @class([
    'relative inline-grid h-9 w-9 place-items-center rounded-full transition focus:outline-none focus-visible:ring-2 focus-visible:ring-brand/40',
    'text-brand-deep hover:bg-white/70' => ! $light,
    'text-brand-tint hover:bg-white/10' => $light,
])>
    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
    @if ($count)
        <span class="absolute -right-0.5 -top-0.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-red-600 px-1 text-[11px] font-bold text-white">{{ $count > 9 ? '9+' : $count }}</span>
    @endif
</a>
```

- [ ] **Step 3: `resources/views/partials/notification-list.blade.php`**

```blade
{{-- $notifications, $openRoute (nama rute dengan parameter id), $readAllRoute --}}
<div class="section-head">
    <div><h1 class="text-[26px] text-brand-deep">Notifikasi</h1><p>Kabar terbaru tentang pesanan dan akunmu.</p></div>
    @if ($notifications->whereNull('read_at')->isNotEmpty())
        <form method="POST" action="{{ route($readAllRoute) }}">@csrf<button class="btn-out btn-sm">Tandai semua dibaca</button></form>
    @endif
</div>
<div class="mt-5 overflow-hidden rounded-2xl border border-line bg-white shadow-soft">
    @forelse ($notifications as $n)
        <a href="{{ route($openRoute, $n->id) }}" @class(['flex gap-3 border-b border-line px-4 py-3 text-sm last:border-b-0 hover:bg-mint', 'bg-brand-soft/40' => ! $n->read_at])>
            <span @class(['mt-1.5 h-2 w-2 shrink-0 rounded-full', 'bg-brand' => ! $n->read_at, 'bg-transparent' => $n->read_at])></span>
            <span class="min-w-0 flex-1">
                <span @class(['block', 'font-bold' => ! $n->read_at, 'font-semibold' => $n->read_at])>{{ $n->data['title'] ?? 'Notifikasi' }}</span>
                <span class="block text-muted">{{ $n->data['body'] ?? '' }}</span>
            </span>
            <span class="whitespace-nowrap text-xs text-muted">{{ $n->created_at->diffForHumans() }}</span>
        </a>
    @empty
        <p class="px-4 py-10 text-center text-muted">Belum ada notifikasi.</p>
    @endforelse
</div>
```

- [ ] **Step 4: `app/Http/Controllers/NotificationController.php`**

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', ['notifications' => $request->user()->notifications()->latest()->limit(30)->get()]);
    }

    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return redirect()->to($notification->data['url'] ?? route('home'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()->route('notifications.index');
    }
}
```

- [ ] **Step 5: `app/Http/Controllers/Mitra/NotificationController.php`**

```php
<?php

namespace App\Http\Controllers\Mitra;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends MitraController
{
    public function index(): View
    {
        return view('mitra.notifications.index', ['notifications' => $this->partner()->notifications()->latest()->limit(30)->get()]);
    }

    public function open(string $id): RedirectResponse
    {
        $notification = $this->partner()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return redirect()->to($notification->data['url'] ?? route('mitra.dashboard'));
    }

    public function readAll(): RedirectResponse
    {
        $this->partner()->unreadNotifications->markAsRead();

        return redirect()->route('mitra.notifications.index');
    }
}
```

- [ ] **Step 6: View halaman**

`resources/views/notifications/index.blade.php`:
```blade
<x-site-layout title="Notifikasi">
    <div class="wrap max-w-3xl py-8">
        @include('partials.notification-list', ['openRoute' => 'notifications.open', 'readAllRoute' => 'notifications.read-all'])
    </div>
</x-site-layout>
```
`resources/views/mitra/notifications/index.blade.php`:
```blade
<x-mitra-layout title="Notifikasi">
    <div class="max-w-3xl">
        @include('partials.notification-list', ['openRoute' => 'mitra.notifications.open', 'readAllRoute' => 'mitra.notifications.read-all'])
    </div>
</x-mitra-layout>
```

- [ ] **Step 7: Rute di `routes/web.php`**

1. Tambahkan impor `use App\Http\Controllers\NotificationController;` dan `use App\Http\Controllers\Mitra\NotificationController as MitraNotificationController;`.
2. Di grup `Route::middleware('auth')`, tambahkan:
   ```php
       Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
       Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
       Route::get('/notifikasi/{id}', [NotificationController::class, 'open'])->name('notifications.open');
   ```
3. Di grup mitra yang sudah login, tambahkan:
   ```php
           Route::get('/notifikasi', [MitraNotificationController::class, 'index'])->name('notifications.index');
           Route::post('/notifikasi/baca-semua', [MitraNotificationController::class, 'readAll'])->name('notifications.read-all');
           Route::get('/notifikasi/{id}', [MitraNotificationController::class, 'open'])->name('notifications.open');
   ```

- [ ] **Step 8: Jumlah belum dibaca di `AppServiceProvider`**

1. Di composer `components.site-layout`, tambahkan:
   ```php
   $view->with('unreadCount', Auth::guard('web')->user()?->unreadNotifications()->count() ?? 0);
   ```
2. Di composer `components.mitra-layout`, tambahkan:
   ```php
   $view->with('unreadCount', $partner ? $partner->unreadNotifications()->count() : 0);
   ```
   (`$partner` sudah ada di closure itu.)
3. Di composer `components.admin-layout`, tambahkan:
   ```php
   $view->with('unreadCount', Auth::guard('web')->user()?->unreadNotifications()->count() ?? 0);
   ```

- [ ] **Step 9: Pasang lonceng di layout**

- **`site-layout.blade.php`:** di blok `@auth` sisi kanan header, sebelum tautan nama pengguna, tambahkan:
  ```blade
  <x-notification-bell :href="route('notifications.index')" :count="$unreadCount" />
  ```
- **`mitra-layout.blade.php`:** di bagian logo sidebar, sejajar dengan logo, tambahkan:
  ```blade
  <x-notification-bell :href="route('mitra.notifications.index')" :count="$unreadCount" />
  ```
  Bungkus logo dan lonceng dalam `flex items-center justify-between` supaya rapi di desktop dan di ponsel.
- **`admin-layout.blade.php`:** tambahkan dengan cara yang sama, memakai `:light="true"`:
  ```blade
  <x-notification-bell :href="route('notifications.index')" :count="$unreadCount" :light="true" />
  ```

- [ ] **Step 10: Tes + build + commit**

```bash
npm run build && php artisan test
git add app resources routes tests
git commit -m "feat(2d): lonceng notifikasi untuk pelanggan, admin, dan mitra"
```

---

### Task 3: Notifikasi pesanan & pengembalian

**Files:**
- Create (di `app/Notifications/`):
  - `PesananBaru.php`
  - `PesananDiterima.php`
  - `PesananDitutup.php`
  - `PesananDibatalkanPelanggan.php`
  - `KendaraanDikembalikan.php`
  - `SewaSelesai.php`
- Modify:
  - `app/Services/BookingService.php`
  - `app/Services/KycReview.php` (kirim `PesananBaru` untuk pesanan yang tadinya tertahan)
  - `app/Services/DamageClaimService.php` (`confirmReturn(..., notify: false)`)
- Test: `tests/Feature/BookingNotificationsTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/BookingNotificationsTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\KendaraanDikembalikan;
use App\Notifications\PesananBaru;
use App\Notifications\PesananDibatalkanPelanggan;
use App\Notifications\PesananDiterima;
use App\Notifications\PesananDitutup;
use App\Notifications\SewaSelesai;
use App\Services\BookingService;
use App\Services\DamageClaimService;
use App\Services\KycReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookingNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function data(): array
    {
        return [
            'start_date' => today()->addDays(3)->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
            'deliver' => false, 'delivery_address' => null, 'note' => null, 'payment_method' => 'qris', 'gps_consent' => true,
        ];
    }

    private function service(): BookingService
    {
        return app(BookingService::class);
    }

    public function test_new_booking_notifies_partner_only_when_kyc_verified(): void
    {
        Notification::fake();

        $verified = $this->service()->create(User::factory()->kycVerified()->create(), Vehicle::factory()->create(), $this->data());
        Notification::assertSentTo($verified->partner, PesananBaru::class);

        $held = $this->service()->create(User::factory()->kycPending()->create(), Vehicle::factory()->create(), $this->data());
        Notification::assertNotSentTo($held->partner, PesananBaru::class);

        app(KycReview::class)->approve($held->user);
        Notification::assertSentTo($held->partner, PesananBaru::class);
    }

    public function test_accept_reject_expire_notify_customer(): void
    {
        Notification::fake();

        $a = Booking::factory()->create();
        $this->service()->accept($a);
        Notification::assertSentTo($a->user, PesananDiterima::class, fn ($n) => $n->toArray($a->user)['url'] === route('bookings.show', $a));

        $b = Booking::factory()->create();
        $this->service()->reject($b);
        Notification::assertSentTo($b->user, PesananDitutup::class, fn ($n) => str_contains($n->toArray($b->user)['title'], 'ditolak'));

        $c = Booking::factory()->create(['confirm_deadline' => now()->subMinute()]);
        $this->service()->expireOverdue();
        Notification::assertSentTo($c->user, PesananDitutup::class, fn ($n) => str_contains($n->toArray($c->user)['title'], 'kedaluwarsa'));
    }

    public function test_customer_cancel_and_return_flow_notifications(): void
    {
        Notification::fake();

        $cancel = Booking::factory()->create();
        $this->service()->cancelByCustomer($cancel);
        Notification::assertSentTo($cancel->partner, PesananDibatalkanPelanggan::class);

        $running = Booking::factory()->active()->create();
        $this->service()->requestReturn($running);
        Notification::assertSentTo($running->partner, KendaraanDikembalikan::class);

        $this->service()->confirmReturn($running->fresh(), 'mitra');
        Notification::assertSentTo($running->user, SewaSelesai::class);
    }

    public function test_return_with_claim_sends_no_sewa_selesai(): void
    {
        Notification::fake();
        $booking = Booking::factory()->returnRequested()->create(['deposit' => 300000]);

        app(DamageClaimService::class)->fileClaim($booking, 100000, 'Lecet di bodi samping kiri.', ['claims/x/1.jpg']);

        Notification::assertNotSentTo($booking->user, SewaSelesai::class);
    }

    public function test_mail_content_is_indonesian_and_branded(): void
    {
        $booking = Booking::factory()->create();
        $mail = (new PesananDiterima($booking))->toMail($booking->user);

        $this->assertSame("Pesanan {$booking->code} diterima rental · Rodalokal", $mail->subject);
        $this->assertSame('Halo, '.$booking->user->name, $mail->greeting);
    }
}
```

Run:
```bash
php artisan test --filter=BookingNotificationsTest
```
Expected: FAIL.

- [ ] **Step 2: Kelas notifikasi pesanan**

Semua file berikut ada di `app/Notifications/` dengan namespace `App\Notifications`.

`PesananBaru.php`:
```php
<?php

namespace App\Notifications;

use App\Models\Booking;

class PesananBaru extends RodalokalNotification
{
    public function __construct(public Booking $booking) {}

    protected function subject(): string
    {
        return "Pesanan baru {$this->booking->code}";
    }

    protected function body(): string
    {
        $b = $this->booking;
        $deadline = $b->confirm_deadline ? ' Jawab sebelum '.$b->confirm_deadline->translatedFormat('j M H.i').' agar tidak kedaluwarsa.' : '';

        return "{$b->user->name} memesan {$b->vehicle->model} untuk {$b->start_date->translatedFormat('j M')} – {$b->end_date->translatedFormat('j M Y')}.".$deadline;
    }

    protected function url(): string
    {
        return route('mitra.dashboard');
    }

    protected function actionText(): string
    {
        return 'Jawab pesanan';
    }
}
```

`PesananDiterima.php`:
```php
<?php

namespace App\Notifications;

use App\Models\Booking;

class PesananDiterima extends RodalokalNotification
{
    public function __construct(public Booking $booking) {}

    protected function subject(): string
    {
        return "Pesanan {$this->booking->code} diterima rental";
    }

    protected function body(): string
    {
        $b = $this->booking;

        return "{$b->partner->name} menerima pesanan {$b->vehicle->model} untuk {$b->start_date->translatedFormat('j M')} – {$b->end_date->translatedFormat('j M Y')}. Kontak dan alamat rental sekarang terbuka di halaman pesanan.";
    }

    protected function url(): string
    {
        return route('bookings.show', $this->booking);
    }

    protected function actionText(): string
    {
        return 'Lihat pesanan';
    }
}
```

`PesananDitutup.php`:
```php
<?php

namespace App\Notifications;

use App\Enums\BookingStatus;
use App\Models\Booking;

/** Pesanan ditutup oleh rental/sistem: ditolak, kedaluwarsa, atau batal otomatis. */
class PesananDitutup extends RodalokalNotification
{
    public function __construct(public Booking $booking) {}

    protected function subject(): string
    {
        return match ($this->booking->status) {
            BookingStatus::Ditolak => "Pesanan {$this->booking->code} ditolak rental",
            BookingStatus::Kedaluwarsa => "Pesanan {$this->booking->code} kedaluwarsa",
            default => "Pesanan {$this->booking->code} dibatalkan",
        };
    }

    protected function body(): string
    {
        $b = $this->booking;
        $reason = $b->cancel_reason
            ? rtrim($b->cancel_reason, '.').'.'
            : match ($b->status) {
                BookingStatus::Ditolak => "{$b->partner->name} tidak bisa melayani tanggal ini.",
                BookingStatus::Kedaluwarsa => 'Rental tidak menjawab dalam batas waktu.',
                default => 'Pesanan dibatalkan.',
            };
        $refund = $b->refund_amount > 0 ? ' Uang '.rupiah($b->refund_amount)." ({$b->refund_percent}%) dikembalikan ke metode pembayaranmu dalam 1×24 jam." : '';

        return $reason.$refund;
    }

    protected function url(): string
    {
        return route('bookings.show', $this->booking);
    }

    protected function actionText(): string
    {
        return 'Cari kendaraan lain';
    }
}
```

`PesananDibatalkanPelanggan.php`:
```php
<?php

namespace App\Notifications;

use App\Models\Booking;

class PesananDibatalkanPelanggan extends RodalokalNotification
{
    public function __construct(public Booking $booking) {}

    protected function subject(): string
    {
        return "Pesanan {$this->booking->code} dibatalkan penyewa";
    }

    protected function body(): string
    {
        $b = $this->booking;

        return "{$b->user->name} membatalkan pesanan {$b->vehicle->model} untuk {$b->start_date->translatedFormat('j M')} – {$b->end_date->translatedFormat('j M Y')}. Tanggal itu kembali tersedia.";
    }

    protected function url(): string
    {
        return route('mitra.dashboard');
    }
}
```

`KendaraanDikembalikan.php`:
```php
<?php

namespace App\Notifications;

use App\Models\Booking;

class KendaraanDikembalikan extends RodalokalNotification
{
    public function __construct(public Booking $booking) {}

    protected function subject(): string
    {
        return "{$this->booking->vehicle->model} ditandai sudah dikembalikan";
    }

    protected function body(): string
    {
        $b = $this->booking;
        $auto = $b->return_requested_at?->copy()->addHours((int) config('rodalokal.return_auto_confirm_hours'))->translatedFormat('j M H.i');

        return "{$b->user->name} menandai {$b->vehicle->model} ({$b->vehicle->plate}) sudah dikembalikan. Periksa kondisinya lalu konfirmasi; bila tidak, sistem mengonfirmasi otomatis {$auto}.";
    }

    protected function url(): string
    {
        return route('mitra.dashboard');
    }

    protected function actionText(): string
    {
        return 'Konfirmasi pengembalian';
    }
}
```

`SewaSelesai.php`:
```php
<?php

namespace App\Notifications;

use App\Models\Booking;

class SewaSelesai extends RodalokalNotification
{
    public function __construct(public Booking $booking) {}

    protected function subject(): string
    {
        return "Sewa {$this->booking->code} selesai";
    }

    protected function body(): string
    {
        $b = $this->booking;
        $deposit = $b->deposit ? ' Deposit '.rupiah($b->deposit).' dikembalikan dalam 1×24 jam.' : '';

        return "{$b->partner->name} mengonfirmasi {$b->vehicle->model} sudah kembali. Terima kasih sudah menyewa lewat Rodalokal.".$deposit;
    }

    protected function url(): string
    {
        return route('bookings.show', $this->booking);
    }

    protected function actionText(): string
    {
        return 'Beri nilai rental';
    }
}
```

- [ ] **Step 3: Pemicu di `app/Services/BookingService.php`**

Tambahkan impor untuk keenam kelas notifikasi di atas. Lalu:

| Method | Perubahan |
|---|---|
| `create()` | Simpan hasil `Cache::lock(...)->block(...)` ke `$booking`. Setelah itu, bila `$user->isKycVerified()`, jalankan `$booking->partner->notify(new PesananBaru($booking));` lalu `return $booking;`. Struktur `try/catch LockTimeoutException` tetap sama. |
| `accept()` | Setelah `update`, tambahkan `$booking->user->notify(new PesananDiterima($booking));` |
| `reject()` | Setelah `closeWithRefund`, tambahkan `$booking->user->notify(new PesananDitutup($booking));` |
| `expire()` | Setelah `closeWithRefund`, tambahkan `$booking->user->notify(new PesananDitutup($booking));` |
| `expireStaleKycHolds()` | Di dalam closure, setelah `closeWithRefund(...)`, tambahkan `$b->user->notify(new PesananDitutup($b));` |
| `cancelByCustomer()` | Setelah `closeWithRefund`, tambahkan `$booking->partner->notify(new PesananDibatalkanPelanggan($booking));` |
| `requestReturn()` | Setelah `update`, tambahkan `$booking->partner->notify(new KendaraanDikembalikan($booking));` |
| `confirmReturn()` | Ubah tanda tangan menjadi `confirmReturn(Booking $booking, string $by, bool $notify = true): void`. Setelah transaksi dan `$booking->refresh()`, tambahkan `if ($notify) { $booking->user->notify(new SewaSelesai($booking)); }` |

- [ ] **Step 4: `app/Services/DamageClaimService.php`**

Di `fileClaim`, ubah panggilan `$this->bookings->confirmReturn($locked, 'mitra')` menjadi `$this->bookings->confirmReturn($locked, 'mitra', notify: false)`.

- [ ] **Step 5: `app/Services/KycReview.php::approve`**

Sebelum update `confirm_deadline`, ambil daftar pesanan yang tertahan:
```php
            $held = $user->bookings()->where('status', BookingStatus::MenungguKonfirmasi)->whereNull('confirm_deadline')->get();
```
Biarkan update `confirm_deadline` yang sudah ada tetap jalan. Setelah transaksi selesai, kirim notifikasi ke mitra:
```php
        foreach ($held as $booking) {
            $booking->refresh();
            $booking->partner->notify(new \App\Notifications\PesananBaru($booking));
        }
```
Variabel `$held` harus terlihat di luar closure transaksi. Lewatkan dengan `use (&$held)`, atau kembalikan dari closure.

- [ ] **Step 6: Tes + commit**

```bash
php artisan test
git add app tests
git commit -m "feat(2d): notifikasi pesanan baru, diterima, ditutup, dibatalkan, dikembalikan, dan sewa selesai"
```

---

### Task 4: Notifikasi KTP, mitra, admin, dan peringatan pelacakan

**Files:**
- Create (di `app/Notifications/`):
  - `KtpDisetujui.php`
  - `KtpDitolak.php`
  - `KtpMenunggu.php`
  - `MitraBaru.php`
  - `StatusMitraBerubah.php`
  - `PeringatanLacak.php`
- Modify:
  - `app/Services/KycReview.php`
  - `app/Services/PartnerReview.php`
  - `app/Http/Controllers/CheckoutController.php`
  - `app/Http/Controllers/Mitra/AuthController.php`
  - `app/Services/TrackingService.php`
- Test: `tests/Feature/AccountNotificationsTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/AccountNotificationsTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\City;
use App\Models\Partner;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\KtpDisetujui;
use App\Notifications\KtpDitolak;
use App\Notifications\KtpMenunggu;
use App\Notifications\MitraBaru;
use App\Notifications\PeringatanLacak;
use App\Notifications\StatusMitraBerubah;
use App\Services\KycReview;
use App\Services\PartnerReview;
use App\Services\TrackingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->kycVerified()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    public function test_kyc_upload_notifies_admins_and_review_notifies_customer(): void
    {
        Notification::fake();
        Storage::fake('local');
        $admin = $this->admin();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('checkout.store', Vehicle::factory()->create()), [
            'name' => 'Pelanggan Baru', 'phone' => '081211112222',
            'start_date' => today()->addDays(3)->toDateString(), 'end_date' => today()->addDays(5)->toDateString(),
            'payment_method' => 'qris', 'gps_consent' => '1',
            'ktp' => UploadedFile::fake()->image('ktp.jpg'), 'selfie' => UploadedFile::fake()->image('selfie.jpg'),
        ]);
        Notification::assertSentTo($admin, KtpMenunggu::class);

        app(KycReview::class)->approve($user->fresh());
        Notification::assertSentTo($user, KtpDisetujui::class);

        $other = User::factory()->kycPending()->create();
        Booking::factory()->create(['user_id' => $other->id]);
        app(KycReview::class)->reject($other, 'Foto KTP buram');
        Notification::assertSentTo($other, KtpDitolak::class, fn ($n) => str_contains($n->toArray($other)['body'], 'Foto KTP buram') && str_contains($n->toArray($other)['body'], '1 pesanan'));
    }

    public function test_partner_registration_and_status_changes(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $city = City::factory()->create();

        $this->post('/mitra/register', [
            'name' => 'Rental Baru', 'email' => 'baru@rodalokal.test', 'phone' => '081200001111',
            'address' => 'Jl. Magelang Km 5', 'area' => 'Mlati, Sleman', 'city_id' => $city->id,
            'lat' => $city->center_lat, 'lng' => $city->center_lng,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ]);
        Notification::assertSentTo($admin, MitraBaru::class);

        $partner = Partner::where('email', 'baru@rodalokal.test')->firstOrFail();
        app(PartnerReview::class)->approve($partner);
        Notification::assertSentTo($partner, StatusMitraBerubah::class, fn ($n) => str_contains($n->toArray($partner)['title'], 'aktif'));

        app(PartnerReview::class)->suspend($partner->fresh(), 'Banyak keluhan pelanggan');
        Notification::assertSentTo($partner, StatusMitraBerubah::class, fn ($n) => str_contains($n->toArray($partner)['body'], 'Banyak keluhan pelanggan'));
    }

    public function test_tracking_alert_notifies_partner(): void
    {
        Notification::fake();
        $booking = Booking::factory()->active()->create();

        app(TrackingService::class)->detectSignalLoss();

        $booking->refresh();
        if ($booking->alerts()->exists()) {
            Notification::assertSentTo($booking->partner, PeringatanLacak::class);
        } else {
            $this->markTestIncomplete('Factory active() tidak memicu peringatan sinyal hilang; sesuaikan data agar posisi terakhir sudah lama.');
        }
    }
}
```

Catatan untuk pelaksana, terkait `test_tracking_alert_notifies_partner`:
- Baca `TrackingService` (`recordPosition` / `detectSignalLoss`) dan `tests/Feature/TrackingServiceTest.php` untuk melihat cara tes yang ada memicu peringatan.
- Tulis ulang tes ini supaya **pasti** memicu satu peringatan, misalnya dengan mengikuti pola tes sinyal hilang yang sudah ada, lalu assert `PeringatanLacak` terkirim ke mitra.
- Hapus cabang `markTestIncomplete`.

Run:
```bash
php artisan test --filter=AccountNotificationsTest
```
Expected: FAIL.

- [ ] **Step 2: Kelas notifikasi**

`KtpDisetujui.php`:
```php
<?php

namespace App\Notifications;

class KtpDisetujui extends RodalokalNotification
{
    protected function subject(): string
    {
        return 'KTP-mu disetujui';
    }

    protected function body(): string
    {
        return 'Identitasmu sudah terverifikasi. Rental kini bisa menerima pesananmu, dan kamu tidak perlu mengunggah KTP lagi.';
    }

    protected function url(): string
    {
        return route('bookings.index');
    }

    protected function actionText(): string
    {
        return 'Lihat pesanan';
    }
}
```

`KtpDitolak.php`:
```php
<?php

namespace App\Notifications;

class KtpDitolak extends RodalokalNotification
{
    public function __construct(public string $reason, public int $cancelled) {}

    protected function subject(): string
    {
        return 'Verifikasi KTP ditolak';
    }

    protected function body(): string
    {
        $cancelled = $this->cancelled ? " {$this->cancelled} pesanan yang menunggu dibatalkan dengan uang kembali 100%." : '';

        return 'Alasan: '.rtrim($this->reason, '.').'.'.$cancelled.' Unggah ulang foto KTP dan selfie yang jelas saat memesan berikutnya.';
    }

    protected function url(): string
    {
        return route('profile.edit');
    }
}
```

`KtpMenunggu.php`:
```php
<?php

namespace App\Notifications;

use App\Models\User;

class KtpMenunggu extends RodalokalNotification
{
    public function __construct(public User $customer) {}

    protected function subject(): string
    {
        return 'KTP baru menunggu pemeriksaan';
    }

    protected function body(): string
    {
        return "{$this->customer->name} mengunggah KTP dan selfie. Pesanannya tertahan sampai KTP diperiksa.";
    }

    protected function url(): string
    {
        return route('admin.kyc.show', $this->customer);
    }

    protected function actionText(): string
    {
        return 'Periksa KTP';
    }
}
```

`MitraBaru.php`:
```php
<?php

namespace App\Notifications;

use App\Models\Partner;

class MitraBaru extends RodalokalNotification
{
    public function __construct(public Partner $partner) {}

    protected function subject(): string
    {
        return "Rental baru mendaftar: {$this->partner->name}";
    }

    protected function body(): string
    {
        return "{$this->partner->name} ({$this->partner->area}) mendaftar sebagai mitra dan menunggu verifikasi.";
    }

    protected function url(): string
    {
        return route('admin.partners.show', $this->partner);
    }

    protected function actionText(): string
    {
        return 'Periksa mitra';
    }
}
```

`StatusMitraBerubah.php`:
```php
<?php

namespace App\Notifications;

use App\Enums\PartnerStatus;
use App\Models\Partner;

class StatusMitraBerubah extends RodalokalNotification
{
    public function __construct(public Partner $partner) {}

    protected function subject(): string
    {
        return match ($this->partner->status) {
            PartnerStatus::Active => 'Rentalmu aktif di Rodalokal',
            PartnerStatus::Rejected => 'Pendaftaran rental ditolak',
            PartnerStatus::Suspended => 'Akun rental ditangguhkan',
            PartnerStatus::Pending => 'Rentalmu sedang diverifikasi',
        };
    }

    protected function body(): string
    {
        $reason = $this->partner->status_reason ? ' Alasan: '.rtrim($this->partner->status_reason, '.').'.' : '';

        return match ($this->partner->status) {
            PartnerStatus::Active => 'Kendaraanmu kini tampil di pencarian dan bisa dipesan pelanggan.',
            PartnerStatus::Rejected => 'Pendaftaran rentalmu belum bisa kami setujui.'.$reason,
            PartnerStatus::Suspended => 'Akun rentalmu ditangguhkan dan kendaraan tidak tampil di pencarian.'.$reason.' Hubungi admin Rodalokal untuk informasi lebih lanjut.',
            PartnerStatus::Pending => 'Data rentalmu sedang diperiksa admin.',
        };
    }

    protected function url(): string
    {
        return $this->partner->status === PartnerStatus::Suspended ? route('home') : route('mitra.dashboard');
    }
}
```

`PeringatanLacak.php`:
```php
<?php

namespace App\Notifications;

use App\Enums\AlertType;
use App\Models\TrackingAlert;

class PeringatanLacak extends RodalokalNotification
{
    public function __construct(public TrackingAlert $alert) {}

    private function label(): string
    {
        return match ($this->alert->type) {
            AlertType::KeluarZona => 'Kendaraan keluar zona sewa',
            AlertType::SinyalHilang => 'Sinyal GPS kendaraan hilang',
        };
    }

    protected function subject(): string
    {
        return 'Peringatan: '.$this->label().' — '.$this->alert->vehicle->model;
    }

    protected function body(): string
    {
        $a = $this->alert;

        return $this->label()." pada {$a->vehicle->model} ({$a->vehicle->plate}) yang disewa {$a->booking->user->name}. Periksa posisinya di peta dan hubungi penyewa bila perlu.";
    }

    protected function url(): string
    {
        return route('mitra.tracking.index');
    }

    protected function actionText(): string
    {
        return 'Buka peta lacak';
    }
}
```

Periksa bahwa `TrackingAlert` punya relasi `vehicle` dan `booking`, dan bahwa `type` di-cast ke `AlertType`. Bila belum di-cast, bandingkan nilai string di `match`.

- [ ] **Step 3: Pemicu**

- **`KycReview::approve`:** setelah transaksi, tambahkan `$user->notify(new KtpDisetujui);`. Notifikasi `PesananBaru` dari Task 3 tetap ada.
- **`KycReview::reject`:** setelah transaksi, ambil jumlah pembatalan dari hasil transaksi, lalu tambahkan `$user->notify(new KtpDitolak($reason, $count));` sebelum `return $count;`.
- **`PartnerReview::move`:** setelah `save()`, tambahkan `$partner->notify(new StatusMitraBerubah($partner));`.
- **`CheckoutController::store`:** di dalam blok unggah KTP (saat status menjadi `pending`), setelah `$user->save()`, tambahkan:
  ```php
  \App\Services\AdminNotifier::send(new \App\Notifications\KtpMenunggu($user));
  ```
  Notifikasi ini hanya dikirim bila unggahan terjadi. Simpan penanda boolean di dalam blok `if` itu, lalu kirim setelah `$user->save()`.
- **`Mitra\AuthController::register`:** setelah mitra tersimpan, tambahkan `AdminNotifier::send(new MitraBaru($partner));`.
- **`TrackingService`:** pada kedua `TrackingAlert::create([...])`, simpan hasilnya ke `$alert`, lalu tambahkan:
  ```php
  $alert->vehicle->partner->notify(new \App\Notifications\PeringatanLacak($alert));
  ```

- [ ] **Step 4: Tes + commit**

```bash
php artisan test
git add app tests
git commit -m "feat(2d): notifikasi KTP, pendaftaran & status mitra, dan peringatan pelacakan"
```

---

### Task 5: Notifikasi klaim kerusakan

**Files:**
- Create (di `app/Notifications/`):
  - `KlaimDiajukan.php`
  - `KlaimDitanggapi.php`
  - `KlaimDibantah.php`
  - `KlaimSelesaiPelanggan.php`
  - `KlaimSelesaiMitra.php`
- Modify: `app/Services/DamageClaimService.php`
- Test: `tests/Feature/ClaimNotificationsTest.php`

- [ ] **Step 1: Tes yang gagal — `tests/Feature/ClaimNotificationsTest.php`**

```php
<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DamageClaim;
use App\Models\User;
use App\Notifications\KlaimDiajukan;
use App\Notifications\KlaimDibantah;
use App\Notifications\KlaimDitanggapi;
use App\Notifications\KlaimSelesaiMitra;
use App\Notifications\KlaimSelesaiPelanggan;
use App\Services\DamageClaimService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ClaimNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_claim_lifecycle_notifications(): void
    {
        Notification::fake();
        $admin = User::factory()->kycVerified()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $service = app(DamageClaimService::class);

        $booking = Booking::factory()->returnRequested()->create(['deposit' => 300000]);
        $claim = $service->fileClaim($booking, 150000, 'Spion kanan retak parah.', ['claims/x/1.jpg']);
        Notification::assertSentTo($booking->user, KlaimDiajukan::class, fn ($n) => str_contains($n->toArray($booking->user)['body'], 'Spion kanan retak parah.'));

        $service->dispute($claim, 'Retak itu sudah ada sebelum saya sewa.');
        Notification::assertSentTo($booking->partner, KlaimDitanggapi::class);
        Notification::assertSentTo($admin, KlaimDibantah::class);

        $service->decide($claim->fresh(), 50000, 'Hanya sebagian kerusakan yang baru.');
        Notification::assertSentTo($booking->user, KlaimSelesaiPelanggan::class);
        Notification::assertSentTo($booking->partner, KlaimSelesaiMitra::class);
    }

    public function test_accept_and_auto_accept_notify(): void
    {
        Notification::fake();
        $service = app(DamageClaimService::class);

        $claim = DamageClaim::factory()->create();
        $service->accept($claim);
        Notification::assertSentTo($claim->booking->partner, KlaimDitanggapi::class, fn ($n) => str_contains($n->toArray($claim->booking->partner)['title'], 'diterima'));
        Notification::assertSentTo($claim->booking->partner, KlaimSelesaiMitra::class);

        $old = DamageClaim::factory()->create(['created_at' => now()->subHours(49)]);
        $service->autoAcceptExpired();
        Notification::assertSentTo($old->booking->user, KlaimSelesaiPelanggan::class);
        Notification::assertSentTo($old->booking->partner, KlaimSelesaiMitra::class);
    }
}
```

Run:
```bash
php artisan test --filter=ClaimNotificationsTest
```
Expected: FAIL.

- [ ] **Step 2: Kelas notifikasi klaim**

`KlaimDiajukan.php`:
```php
<?php

namespace App\Notifications;

use App\Models\DamageClaim;

class KlaimDiajukan extends RodalokalNotification
{
    public function __construct(public DamageClaim $claim) {}

    protected function subject(): string
    {
        return "Klaim kerusakan untuk pesanan {$this->claim->booking->code}";
    }

    protected function body(): string
    {
        $c = $this->claim;

        return "{$c->booking->partner->name} mengajukan potongan deposit ".rupiah($c->amount).': '.rtrim($c->description, '.').'. Tanggapi sebelum '.$c->responseDeadline()->translatedFormat('j M H.i').'; bila tidak, potongan dianggap diterima.';
    }

    protected function url(): string
    {
        return route('bookings.show', $this->claim->booking);
    }

    protected function actionText(): string
    {
        return 'Tanggapi klaim';
    }
}
```

`KlaimDitanggapi.php`:
```php
<?php

namespace App\Notifications;

use App\Enums\DamageClaimStatus;
use App\Models\DamageClaim;

/** Ke mitra: pelanggan menerima atau membantah klaim. */
class KlaimDitanggapi extends RodalokalNotification
{
    public function __construct(public DamageClaim $claim) {}

    private function disputed(): bool
    {
        return $this->claim->status === DamageClaimStatus::Dibantah;
    }

    protected function subject(): string
    {
        return "Klaim {$this->claim->booking->code} ".($this->disputed() ? 'dibantah penyewa' : 'diterima penyewa');
    }

    protected function body(): string
    {
        $c = $this->claim;

        return $this->disputed()
            ? "{$c->booking->user->name} membantah klaim ".rupiah($c->amount).': '.rtrim((string) $c->customer_note, '.').'. Admin Rodalokal akan memeriksa dan memutuskan.'
            : "{$c->booking->user->name} menerima potongan deposit ".rupiah($c->amount).'.';
    }

    protected function url(): string
    {
        return route('mitra.dashboard');
    }
}
```

`KlaimDibantah.php`:
```php
<?php

namespace App\Notifications;

use App\Models\DamageClaim;

/** Ke admin: klaim dibantah, perlu keputusan. */
class KlaimDibantah extends RodalokalNotification
{
    public function __construct(public DamageClaim $claim) {}

    protected function subject(): string
    {
        return "Klaim {$this->claim->booking->code} dibantah";
    }

    protected function body(): string
    {
        $c = $this->claim;

        return "{$c->booking->user->name} membantah klaim ".rupiah($c->amount)." dari {$c->booking->partner->name}. Periksa foto bukti dan putuskan potongan deposit.";
    }

    protected function url(): string
    {
        return route('admin.claims.show', $this->claim);
    }

    protected function actionText(): string
    {
        return 'Putuskan klaim';
    }
}
```

`KlaimSelesaiPelanggan.php`:
```php
<?php

namespace App\Notifications;

use App\Models\DamageClaim;

class KlaimSelesaiPelanggan extends RodalokalNotification
{
    public function __construct(public DamageClaim $claim) {}

    protected function subject(): string
    {
        return "Klaim kerusakan {$this->claim->booking->code} selesai";
    }

    protected function body(): string
    {
        $c = $this->claim;
        $refund = $c->booking->depositRefund();
        $rest = $refund > 0 ? ' Sisa deposit '.rupiah($refund).' dikembalikan dalam 1×24 jam.' : ' Seluruh deposit dipakai untuk klaim kerusakan.';
        $note = $c->admin_note ? ' Catatan admin: '.rtrim($c->admin_note, '.').'.' : '';

        return 'Potongan deposit '.rupiah((int) $c->approved_amount).'.'.$rest.$note;
    }

    protected function url(): string
    {
        return route('bookings.show', $this->claim->booking);
    }
}
```

`KlaimSelesaiMitra.php`:
```php
<?php

namespace App\Notifications;

use App\Models\DamageClaim;

class KlaimSelesaiMitra extends RodalokalNotification
{
    public function __construct(public DamageClaim $claim) {}

    protected function subject(): string
    {
        return "Klaim {$this->claim->booking->code} selesai";
    }

    protected function body(): string
    {
        $c = $this->claim;
        $note = $c->admin_note ? ' Catatan admin: '.rtrim($c->admin_note, '.').'.' : '';

        return 'Potongan deposit '.rupiah((int) $c->approved_amount).' masuk ke pendapatanmu, dicairkan 1×24 jam.'.$note;
    }

    protected function url(): string
    {
        return route('mitra.dashboard');
    }
}
```

- [ ] **Step 3: Pemicu di `app/Services/DamageClaimService.php`**

Semua notifikasi dikirim **setelah** transaksi selesai, memakai `$claim` yang sudah di-refresh. Antrean `after_commit` juga sudah menjamin urutan ini.

| Method | Notifikasi |
|---|---|
| `fileClaim` | Simpan klaim yang dibuat ke variabel. Sebelum `return`: `$claim->booking->user->notify(new KlaimDiajukan($claim));` |
| `accept` | `$claim->booking->partner->notify(new KlaimDitanggapi($claim));` dan `$claim->booking->partner->notify(new KlaimSelesaiMitra($claim));` |
| `dispute` | `$claim->booking->partner->notify(new KlaimDitanggapi($claim));` dan `AdminNotifier::send(new KlaimDibantah($claim));` |
| `decide` | `$claim->booking->user->notify(new KlaimSelesaiPelanggan($claim));` dan `$claim->booking->partner->notify(new KlaimSelesaiMitra($claim));` |
| `autoAcceptExpired` | Untuk setiap klaim yang diterima otomatis, setelah transaksinya: notifikasi `KlaimSelesaiPelanggan` ke pelanggan dan `KlaimSelesaiMitra` ke mitra. |

Pastikan `$claim->booking` di-refresh setelah settle supaya `depositRefund()` benar, misalnya dengan `$claim->load('booking')`.

- [ ] **Step 4: Tes + commit**

```bash
php artisan test
git add app tests
git commit -m "feat(2d): notifikasi klaim kerusakan untuk pelanggan, mitra, dan admin"
```

---

### Task 6: README dan pengecekan akhir

**Files:**
- Modify: `README.md`

- [ ] **Step 1: README**

1. Di bagian cara menjalankan (dev), tambahkan bahwa notifikasi butuh proses antrean:
   ```bash
   php artisan queue:work
   ```
   (`composer dev` sudah menjalankan `queue:listen`.)
2. Tambahkan bagian baru setelah "Klaim kerusakan & deposit":
   ```markdown
   ## Notifikasi

   Kejadian penting dikirim lewat **email** dan muncul di **lonceng** (navbar pelanggan/admin, sidebar mitra): pesanan baru/diterima/ditolak/kedaluwarsa/dibatalkan, pengembalian, KTP disetujui/ditolak, status mitra, peringatan pelacakan, dan klaim kerusakan. Admin menerima kabar KTP baru, mitra baru, dan klaim yang dibantah.

   - Notifikasi dikirim lewat antrean setelah data tersimpan — jalankan `php artisan queue:work`.
   - **Kotak surat demo**: di lingkungan lokal, semua email yang "terkirim" bisa dibaca di `/dev/surat` (tautan di footer). Halaman ini mati di produksi; atur lewat `RODALOKAL_MAIL_PREVIEW`.
   - Untuk mengirim email sungguhan, isi `MAIL_MAILER`, `MAIL_HOST`, dll. di `.env` (mis. SMTP penyedia email).
   ```
3. Di "## Catatan untuk tahap 2", hapus `Notifikasi email/WhatsApp.`. Ganti dengan `Notifikasi WhatsApp (email & lonceng sudah ada).`

- [ ] **Step 2: Tes + seed + commit**

```bash
npm run build && php artisan test && php artisan migrate:fresh --seed --force
git add README.md
git commit -m "docs(2d): README notifikasi, antrean, dan kotak surat demo"
```

Catatan: seeder tidak mengirim notifikasi, karena data dibuat lewat `create`/`forceFill`, bukan lewat service. Bila ternyata ada notifikasi terkirim saat seed, laporkan.
