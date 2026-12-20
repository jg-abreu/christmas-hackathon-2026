<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Street suggestions for the "Área" field, from Photon (OpenStreetMap data).
 *
 * The server asks Photon, not the visitor's browser, so the visitor's IP never
 * reaches a third party. Answers are cached for a day, so a popular street
 * only costs one request to the public Photon server.
 */
class StreetSearch
{
    public const MIN_LENGTH = 3;

    public const MAX_LENGTH = 80;

    public const MAX_RESULTS = 6;

    /** @return list<array{name: string, district: ?string, label: string}> */
    public function search(string $query): array
    {
        $query = Str::of($query)->squish()->limit(self::MAX_LENGTH, '')->toString();
        if (mb_strlen($query) < self::MIN_LENGTH) {
            return [];
        }

        $key = 'streets:'.sha1(mb_strtolower($query));
        if (($cached = Cache::get($key)) !== null) {
            return $cached;
        }

        try {
            $response = Http::timeout((int) config('services.photon.timeout'))
                ->withUserAgent('AuditoriaNoturna/1.0 (+'.config('app.url').')')
                ->acceptJson()
                ->get(config('services.photon.url'), [
                    'q' => $query,
                    'bbox' => config('services.photon.bbox'),
                    'layer' => 'street',
                    'limit' => 10,
                ]);
        } catch (Throwable) {
            return [];
        }

        // A failure isn't cached: the next keystroke can try again.
        if (! $response->successful()) {
            return [];
        }

        $streets = $this->parse($response->json('features') ?? []);
        Cache::put($key, $streets, now()->addDay());

        return $streets;
    }

    /** @return list<array{name: string, district: ?string, label: string}> */
    private function parse(array $features): array
    {
        $city = config('services.photon.city');
        $streets = [];

        foreach ($features as $feature) {
            $p = $feature['properties'] ?? [];
            $name = trim((string) ($p['name'] ?? ''));
            if ($name === '' || ($p['osm_key'] ?? 'highway') !== 'highway') {
                continue;
            }
            // The box is a rectangle, so it also catches a few streets in
            // Niterói or Duque de Caxias. Drop them when Photon says so.
            if (isset($p['city']) && $p['city'] !== $city) {
                continue;
            }

            $district = $p['district'] ?? $p['locality'] ?? null;
            $label = $district ? "{$name}, {$district}" : $name;
            $streets[mb_strtolower($label)] ??= ['name' => $name, 'district' => $district, 'label' => $label];
        }

        return array_slice(array_values($streets), 0, self::MAX_RESULTS);
    }
}
