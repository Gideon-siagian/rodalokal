<?php

namespace App\Support;

use App\Models\City;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Filter halaman cari, dibaca dari query string (tanggal juga diingat di session). */
final class SearchFilters
{
    public const TYPES = ['semua', 'motor', 'mobil'];

    public const SORTS = ['rekomendasi', 'termurah', 'terdekat', 'rating'];

    public const DRIVER = ['', 'lepas', 'sopir'];

    public function __construct(
        public Carbon $start,
        public Carbon $end,
        public string $type = 'semua',
        public bool $antar = false,
        public bool $tanpaDeposit = false,
        public string $sopir = '',
        public string $urut = 'rekomendasi',
    ) {}

    public static function fromRequest(Request $request): self
    {
        $saved = $request->session()->get('tanggal', []);

        $start = self::date($request->query('mulai', $saved['mulai'] ?? null));
        if (! $start || $start->lt(today())) {
            $start = today()->addDay();
        }
        $end = self::date($request->query('selesai', $saved['selesai'] ?? null));
        if (! $end || $end->lte($start)) {
            $end = $start->copy()->addDays(3);
        }

        $request->session()->put('tanggal', ['mulai' => $start->toDateString(), 'selesai' => $end->toDateString()]);

        $pick = fn (string $key, array $allowed, string $default) => in_array($request->query($key), $allowed, true) ? $request->query($key) : $default;

        return new self(
            start: $start,
            end: $end,
            type: $pick('jenis', self::TYPES, 'semua'),
            antar: $request->boolean('antar'),
            tanpaDeposit: $request->boolean('tanpa_deposit'),
            sopir: $pick('sopir', self::DRIVER, ''),
            urut: $pick('urut', self::SORTS, 'rekomendasi'),
        );
    }

    private static function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $d = Carbon::createFromFormat('!Y-m-d', $value);

            return $d && $d->format('Y-m-d') === $value ? $d->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function days(): int
    {
        return max(1, (int) round($this->start->diffInDays($this->end)));
    }

    /** Query string untuk tautan; nilai null di $override menghapus kunci itu. */
    public function query(array $override = []): array
    {
        $query = array_merge([
            'mulai' => $this->start->toDateString(),
            'selesai' => $this->end->toDateString(),
            'jenis' => $this->type,
            'antar' => $this->antar ? 1 : null,
            'tanpa_deposit' => $this->tanpaDeposit ? 1 : null,
            'sopir' => $this->sopir ?: null,
            'urut' => $this->urut,
        ], $override);

        return array_filter($query, fn ($v) => $v !== null && $v !== '');
    }

    public function url(City $city, array $override = []): string
    {
        return route('search', ['city' => $city->slug, ...$this->query($override)]);
    }

    public function persistentExceptDates(): array
    {
        return array_diff_key($this->query(), array_flip(['mulai', 'selesai']));
    }
}
