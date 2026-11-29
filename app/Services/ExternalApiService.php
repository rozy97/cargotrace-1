<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExternalApiService
{
    /**
     * Fetch live operational weather context from Open-Meteo (free, no API key required).
     *
     * @return array<string, mixed>
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        $baseUrl = rtrim((string) config('services.open_meteo.base_url', 'https://api.open-meteo.com/v1'), '/');

        try {
            $response = Http::timeout(5)->get("{$baseUrl}/forecast", [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,wind_speed_10m,weather_code',
            ]);

            if (! $response->successful()) {
                return [
                    'available' => false,
                    'message' => 'Weather data temporarily unavailable',
                ];
            }

            $current = $response->json('current');

            if (! is_array($current) || ! isset($current['temperature_2m'])) {
                return [
                    'available' => false,
                    'message' => 'Weather data temporarily unavailable',
                ];
            }

            $code = (int) ($current['weather_code'] ?? 0);

            return [
                'available' => true,
                'temperature_c' => (float) $current['temperature_2m'],
                'wind_speed_kmh' => (float) ($current['wind_speed_10m'] ?? 0),
                'weather_code' => $code,
                'condition' => $this->mapWeatherCode($code),
                'observed_at' => $current['time'] ?? null,
                'note' => 'Live operational weather context only — not a predictive delay claim.',
            ];
        } catch (\Throwable $e) {
            Log::warning('Open-Meteo weather fetch failed', ['error' => $e->getMessage()]);

            return [
                'available' => false,
                'message' => 'Weather data temporarily unavailable',
            ];
        }
    }

    /**
     * Geocode a city or port name using Nominatim OpenStreetMap API.
     *
     * @return array{latitude: float, longitude: float, display_name: string}|null
     */
    public function geocode(string $query): ?array
    {
        $baseUrl = rtrim((string) config('services.nominatim.base_url', 'https://nominatim.openstreetmap.org'), '/');
        $userAgent = (string) config('services.nominatim.user_agent', 'CargoTrace/1.0 (contact@cargotrace.local)');

        try {
            $response = Http::timeout(5)
                ->withHeaders(['User-Agent' => $userAgent])
                ->get("{$baseUrl}/search", [
                    'q' => $query,
                    'format' => 'json',
                    'limit' => 1,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $results = $response->json();

            if (! is_array($results) || empty($results[0]['lat']) || empty($results[0]['lon'])) {
                return null;
            }

            return [
                'latitude' => round((float) $results[0]['lat'], 7),
                'longitude' => round((float) $results[0]['lon'], 7),
                'display_name' => (string) ($results[0]['display_name'] ?? $query),
            ];
        } catch (\Throwable $e) {
            Log::warning('Nominatim geocoding failed', ['query' => $query, 'error' => $e->getMessage()]);

            return null;
        }
    }

    protected function mapWeatherCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear Sky',
            in_array($code, [1, 2, 3], true) => 'Partly Cloudy',
            in_array($code, [45, 48], true) => 'Fog / Mist',
            in_array($code, [51, 53, 55, 61, 63, 65, 80, 81, 82], true) => 'Rain / Showers',
            in_array($code, [71, 73, 75, 77, 85, 86], true) => 'Snow',
            in_array($code, [95, 96, 99], true) => 'Thunderstorm',
            default => 'Variable Conditions',
        };
    }
}
