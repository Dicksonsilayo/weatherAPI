<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WeatherService
{
    /**
     * Retrieve weather information from Visual Crossing.
     */
    public function getWeather(string $city): array
    {
        // Retrieve configuration.
        $baseUrl = config('services.visual_crossing.base_url');

        $apiKey = config('services.visual_crossing.api_key');

        // Construct the API URL.
        $url = $baseUrl . '/' . rawurlencode($city);

        // Send HTTP GET request.
        $response = Http::acceptJson()
            ->timeout(15)
            ->get($url, [
                'key' => $apiKey,
                'unitGroup' => 'metric',
                'include' => 'current',
                'contentType' => 'json',
            ]);

        // Check whether the external API returned an error.
        $response->throw();

        // Convert JSON response into a PHP array.
        return $response->json();
    }
}
