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

        // Generate a unique cache key for each city.
        $cacheKey = 'weather:current:' . sha1(
            mb_strtolower($city)
        );

        // Check Redis first.
        // If the data is missing, execute the callback
        // and cache its successful result for 30 minutes.
        return Cache::store('redis')->remember(
            $cacheKey,
            now()->addMinutes(30),
            function () use ($city): array {

                $apiKey = config('services.visual_crossing.api_key');

                $baseUrl = config('services.visual_crossing.base_url');

                // Verify API configuration.
                if (empty($baseUrl) || empty($apiKey)) {

                    Log::critical(
                        'Visual Crossing configuration is missing.'
                    );

                    throw new WeatherApiException(
                        'Weather service is not properly configured.',
                        500
                    );
                }

                // Build the API URL.
                $url = rtrim($baseUrl, '/') . '/' . rawurlencode($city);

                try {

                    // Send request to Visual Crossing.
                    $response = Http::acceptJson()
                        ->timeout(15)
                        ->get($url, [
                            'key' => $apiKey,
                            'unitGroup' => 'metric',
                            'include' => 'current',
                            'contentType' => 'json',
                        ]);

                    // Handle unsuccessful responses.
                    if ($response->failed()) {

                        $externalStatus = $response->status();

                        Log::warning(
                            'Visual Crossing API request failed.',
                            [
                                'city' => $city,
                                'external_status' => $externalStatus,
                            ]
                        );

                        // Map external API errors to our API responses.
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

                    // Convert response into an array.
                    $weather = $response->json();

                    // Validate the returned weather structure.
                    if (
                        !is_array($weather) ||
                        !isset($weather['currentConditions']) ||
                        !is_array($weather['currentConditions'])
                    ) {

                        Log::error(
                            'Invalid response received from Visual Crossing.',
                            [
                                'city' => $city,
                            ]
                        );

                        throw new WeatherApiException(
                            'Invalid weather data received from the weather provider.',
                            502
                        );
                    }

                    // Return data so Laravel can cache it.
                    return $weather;

                } catch (ConnectionException $exception) {

                    Log::error(
                        'Unable to connect to Visual Crossing API.',
                        [
                            'city' => $city,
                            'error' => $exception->getMessage(),
                        ]
                    );

                    throw new WeatherApiException(
                        'Weather service is currently unavailable. Please try again later.',
                        503
                    );
                }
            }
        );
    }
}