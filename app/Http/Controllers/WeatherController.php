<?php

namespace App\Http\Controllers;

use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeatherController extends Controller
{
    protected WeatherService $weatherService;

    /**
     * Inject WeatherService into the controller.
     */
    public function __construct(WeatherService $weatherService)
    {
        $this->weatherService = $weatherService;
    }

    /**
     * Retrieve weather information for a requested city.
     */
    public function index(Request $request): JsonResponse
    {
        // Validate incoming request.
        $validated = $request->validate([
            'city' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        // Retrieve city from request.
        $city = $validated['city'];

        // Fetch weather information.
        $weather = $this->weatherService->getWeather($city);

        // Extract current weather conditions.
        $current = $weather['currentConditions'] ?? [];

        // Return structured JSON response.
        return response()->json([
            'success' => true,
            'message' => 'Weather information retrieved successfully.',

            'data' => [
                'city' => $weather['resolvedAddress'] ?? $city,

                'temperature' => $current['temp'] ?? null,

                'feels_like' => $current['feelslike'] ?? null,

                'humidity' => $current['humidity'] ?? null,

                'conditions' => $current['conditions'] ?? null,

                'wind_speed' => $current['windspeed'] ?? null,

                'pressure' => $current['pressure'] ?? null,

                'visibility' => $current['visibility'] ?? null,

                'uv_index' => $current['uvindex'] ?? null,

                'datetime' => $current['datetime'] ?? null,

                'timezone' => $weather['timezone'] ?? null,
            ],
        ], 200);
    }
}