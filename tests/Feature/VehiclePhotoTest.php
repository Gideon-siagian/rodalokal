<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\Vehicle;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehiclePhotoTest extends TestCase
{
    use RefreshDatabase;

    private function form(array $override = []): array
    {
        return array_merge([
            'type' => 'motor', 'model' => 'Honda Genio', 'year' => 2024, 'transmission' => 'Matic',
            'capacity_label' => '2 orang', 'price_per_day' => 70000, 'deposit' => '',
            'delivery_mode' => 'gratis', 'delivery_fee' => '', 'plate' => 'AB 1234 CD', 'features' => '2 helm',
        ], $override);
    }

    public function test_photo_url_for_bundled_uploaded_and_missing_photo(): void
    {
        Storage::fake('public');

        $this->assertNull(Vehicle::factory()->make(['photo_path' => null])->photoUrl());
        $this->assertSame(asset('images/kendaraan/honda-scoopy.jpg'), Vehicle::factory()->make(['photo_path' => 'images/kendaraan/honda-scoopy.jpg'])->photoUrl());
        $this->assertSame(Storage::disk('public')->url('kendaraan/a.jpg'), Vehicle::factory()->make(['photo_path' => 'kendaraan/a.jpg'])->photoUrl());
    }

    public function test_search_and_detail_show_photo_or_fall_back_to_icon(): void
    {
        $withPhoto = Vehicle::factory()->create(['model' => 'Honda Scoopy', 'photo_path' => 'images/kendaraan/honda-scoopy.jpg']);
        $noPhoto = Vehicle::factory()->create(['model' => 'Honda Genio', 'city_id' => $withPhoto->city_id, 'photo_path' => null]);

        $this->get(route('search', $withPhoto->city))
            ->assertOk()
            ->assertSee('alt="Foto Honda Scoopy"', false)
            ->assertDontSee('alt="Foto Honda Genio"', false);

        $this->get(route('vehicles.show', $withPhoto))->assertSee('images/kendaraan/honda-scoopy.jpg');
        $this->get(route('vehicles.show', $noPhoto))->assertOk()->assertDontSee('alt="Foto Honda Genio"', false);
    }

    public function test_partner_uploads_photo_when_adding_vehicle(): void
    {
        Storage::fake('public');
        $partner = Partner::factory()->create();

        $this->actingAs($partner, 'partner')
            ->post('/mitra/armada', $this->form(['photo' => UploadedFile::fake()->image('genio.jpg', 800, 450)]))
            ->assertRedirect('/mitra/armada');

        $vehicle = Vehicle::firstOrFail();
        $this->assertStringStartsWith('kendaraan/', $vehicle->photo_path);
        Storage::disk('public')->assertExists($vehicle->photo_path);
    }

    public function test_replacing_photo_deletes_old_upload_but_keeps_bundled_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('kendaraan/lama.jpg', 'x');
        $vehicle = Vehicle::factory()->create(['photo_path' => 'kendaraan/lama.jpg']);
        $this->actingAs($vehicle->partner, 'partner');

        $this->put("/mitra/armada/{$vehicle->id}", $this->form(['photo' => UploadedFile::fake()->image('baru.png')]))->assertRedirect('/mitra/armada');
        Storage::disk('public')->assertMissing('kendaraan/lama.jpg');
        Storage::disk('public')->assertExists($vehicle->fresh()->photo_path);

        // Tanpa file baru, foto tetap.
        $kept = $vehicle->fresh()->photo_path;
        $this->put("/mitra/armada/{$vehicle->id}", $this->form())->assertRedirect('/mitra/armada');
        $this->assertSame($kept, $vehicle->fresh()->photo_path);

        // Foto bawaan tidak pernah dihapus dari disk.
        Storage::disk('public')->put('images/kendaraan/honda-scoopy.jpg', 'bawaan');
        $vehicle->update(['photo_path' => 'images/kendaraan/honda-scoopy.jpg']);
        $this->put("/mitra/armada/{$vehicle->id}", $this->form(['photo' => UploadedFile::fake()->image('lagi.jpg')]));
        Storage::disk('public')->assertExists('images/kendaraan/honda-scoopy.jpg');
        $this->assertNotSame('images/kendaraan/honda-scoopy.jpg', $vehicle->fresh()->photo_path);
    }

    public function test_wide_photo_is_stored_as_jpeg_no_wider_than_1600px(): void
    {
        Storage::fake('public');
        $partner = Partner::factory()->create();

        $this->actingAs($partner, 'partner')
            ->post('/mitra/armada', $this->form(['photo' => UploadedFile::fake()->image('wide.png', 3000, 1000)]))
            ->assertRedirect('/mitra/armada');

        $path = Vehicle::firstOrFail()->photo_path;
        $this->assertStringEndsWith('.jpg', $path);
        $info = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame(IMAGETYPE_JPEG, $info[2]);
        $this->assertSame(1600, $info[0]);
        $this->assertSame(533, $info[1]);
    }

    public function test_stored_photo_has_exif_metadata_stripped(): void
    {
        Storage::fake('public');
        $partner = Partner::factory()->create();

        ob_start();
        imagejpeg(imagecreatetruecolor(100, 60));
        $plain = ob_get_clean();
        $exif = "Exif\0\0".'GPS-LATITUDE-RAHASIA';
        $withExif = substr($plain, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($plain, 2);
        $this->assertStringContainsString('Exif', $withExif);

        $this->actingAs($partner, 'partner')
            ->post('/mitra/armada', $this->form(['photo' => UploadedFile::fake()->createWithContent('gps.jpg', $withExif)]))
            ->assertRedirect('/mitra/armada');

        $bytes = Storage::disk('public')->get(Vehicle::firstOrFail()->photo_path);
        $this->assertStringStartsWith("\xFF\xD8", $bytes);
        $this->assertStringNotContainsString('Exif', $bytes);
        $this->assertStringNotContainsString('GPS-LATITUDE-RAHASIA', $bytes);
        $this->assertNotSame($withExif, $bytes);
    }

    public function test_photo_must_be_an_image(): void
    {
        $this->actingAs(Partner::factory()->create(), 'partner')
            ->post('/mitra/armada', $this->form(['photo' => UploadedFile::fake()->create('stnk.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors('photo');
    }

    public function test_demo_vehicles_all_have_existing_photos_and_credits_page_lists_them(): void
    {
        $this->seed(DemoSeeder::class);

        Vehicle::all()->each(function (Vehicle $v) {
            $this->assertNotNull($v->photo_path, "{$v->model} tidak punya foto");
            $this->assertFileExists(public_path($v->photo_path));
        });

        foreach (array_keys(config('vehicle_photos.files')) as $slug) {
            $this->assertFileExists(public_path("images/kendaraan/{$slug}.jpg"));
        }

        $this->get(route('photo-credits'))->assertOk()->assertSee('Wikimedia Commons')->assertSee('Raflypradana01')->assertSee('CC BY-SA 4.0');
        $this->get(route('search', 'yogyakarta'))->assertSee(route('photo-credits'));
    }
}
