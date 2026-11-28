<?php

namespace App\Services;

use App\Exceptions\WeatherApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    /**
     * Retrieve weather information from Visual Crossing.
     */
    public function getWeather(string $city): array
    {
        $baseUrl = config('services.visual_crossing.base_url');

        $apiKey = config('services.visual_crossing.api_key');

        // Ensure the external API is properly configured.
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

            // Check whether Visual Crossing returned an error.
            if ($response->failed()) {

                $status = $response->status();

                // Record diagnostic information.
                Log::warning('Visual Crossing API request failed.', [
                    'city' => $city,
                    'status' => $status,
                    'response' => $response->body(),
                ]);

                // Translate external API errors into our API errors.
                if ($status === 400) {

                    throw new WeatherApiException(
                        'The requested location or weather parameters could not be processed.',
                        422
                    );
                }

                if ($status === 401) {

                    throw new WeatherApiException(
                        'Weather provider authentication failed.',
                        502
                    );
                }

                if ($status === 429) {

                    throw new WeatherApiException(
                        'Weather provider usage limit exceeded. Please try again later.',
                        503
                    );
                }

                if ($status === 404 || $status >= 500) {

                    throw new WeatherApiException(
                        'Weather provider is currently experiencing problems.',
                        502
                    );
                }

                throw new WeatherApiException(
                    'Unable to retrieve weather information.',
                    502
                );
            }

            // Convert the JSON response into a PHP array.
            $weather = $response->json();

            // Verify the response structure.
            if (
                !is_array($weather) ||
                !isset($weather['currentConditions']) ||
                !is_array($weather['currentConditions'])
            ) {

                Log::error('Invalid weather response received.', [
                    'city' => $city,
                ]);

                throw new WeatherApiException(
                    'Weather provider returned an invalid response.',
                    502
                );
            }

            return $weather;

        } catch (ConnectionException $exception) {

            Log::error('Weather provider connection failed.', [
                'city' => $city,
                'error' => $exception->getMessage(),
            ]);

            throw new WeatherApiException(
                'Unable to connect to the weather provider.',
                503
            );

        }
    }
}