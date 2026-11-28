<?php

namespace App\Services;

use App\Exceptions\WeatherApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    /**
     * Retrieve weather information for a city.
     *
     * Results are cached in Redis for 30 minutes.
     *
     * @throws WeatherApiException
     */
 public function getWeather(string $city): array
{
    $city = trim($city);

    $cache = Cache::store('redis');

    // Generate a unique cache key for each city.
    $cacheKey = 'weather:current:' . sha1(
        mb_strtolower($city)
    );

    // Check whether the requested city exists in Redis.
    $cachedWeather = $cache->get($cacheKey);

    // CACHE HIT
    if ($cachedWeather !== null) {

        Log::info('Weather cache HIT.', [
            'city' => $city,
            'cache_key' => $cacheKey,
        ]);

        return $cachedWeather;
    }

    // CACHE MISS
    Log::info('Weather cache MISS.', [
        'city' => $city,
        'cache_key' => $cacheKey,
    ]);

    $apiKey = config('services.visual_crossing.api_key');

    $baseUrl = config('services.visual_crossing.base_url');

    if (empty($baseUrl) || empty($apiKey)) {

        Log::critical('Visual Crossing configuration is missing.');

        throw new WeatherApiException(
            'Weather service is not properly configured.',
            500
        );
    }

    $url = rtrim($baseUrl, '/') . '/' . rawurlencode($city);

    try {

        $response = Http::acceptJson()
            ->timeout(15)
            ->get($url, [
                'key' => $apiKey,
                'unitGroup' => 'metric',
                'include' => 'current',
                'contentType' => 'json',
            ]);

        if ($response->failed()) {

            $externalStatus = $response->status();

            Log::warning('Visual Crossing API request failed.', [
                'city' => $city,
                'external_status' => $externalStatus,
            ]);

            $httpStatus = match ($externalStatus) {
                400 => 422,
                401 => 502,
                429 => 503,
                404 => 502,
                default => 502,
            };

            throw new WeatherApiException(
                'Unable to retrieve weather information at the moment.',
                $httpStatus
            );
        }

        $weather = $response->json();

        if (
            !is_array($weather) ||
            !isset($weather['currentConditions']) ||
            !is_array($weather['currentConditions'])
        ) {

            Log::error('Invalid response received from Visual Crossing.', [
                'city' => $city,
            ]);

            throw new WeatherApiException(
                'Invalid weather data received from the weather provider.',
                502
            );
        }

        // Save successful weather data in Redis for 30 minutes.
        $cache->put(
            $cacheKey,
            $weather,
            now()->addMinutes(30)
        );

        Log::info('Weather successfully cached in Redis.', [
            'city' => $city,
            'cache_key' => $cacheKey,
            'expires_in_minutes' => 30,
        ]);

        return $weather;

    } catch (ConnectionException $exception) {

        Log::error('Unable to connect to Visual Crossing API.', [
            'city' => $city,
            'error' => $exception->getMessage(),
        ]);

        throw new WeatherApiException(
            'Weather service is currently unavailable. Please try again later.',
            503
        );
    }
}
}