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

    /** After a failure, skip Photon for this long so typing doesn't hang on every key. */
    public const PAUSE_SECONDS = 60;

    private const PAUSE_KEY = 'streets:paused';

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

        if (Cache::has(self::PAUSE_KEY)) {
            return [];
        }

        try {
            // connectTimeout also covers the DNS lookup, so a broken resolver
            // can't hold the request for the system's 20 s default.
            $response = Http::connectTimeout((int) config('services.photon.connect_timeout'))
                ->timeout((int) config('services.photon.timeout'))
                ->withUserAgent('AuditoriaNoturna/1.0 (+'.config('app.url').')')
                ->acceptJson()
                ->get(config('services.photon.url'), [
                    'q' => $query,
                    'bbox' => config('services.photon.bbox'),
                    'layer' => 'street',
                    'limit' => 10,
                ]);
        } catch (Throwable) {
            return $this->pause();
        }

        if (! $response->successful()) {
            return $this->pause();
        }

        $streets = $this->parse($response->json('features') ?? []);
        Cache::put($key, $streets, now()->addDay());

        return $streets;
    }

    /** Empty answers aren't cached; Photon is just left alone for a minute. */
    private function pause(): array
    {
        Cache::put(self::PAUSE_KEY, true, now()->addSeconds(self::PAUSE_SECONDS));

        return [];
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
