<?php

namespace App\Http\Controllers;

use App\Exceptions\WeatherApiException;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeatherController extends Controller
{
    protected WeatherService $weatherService;

    /**
     * Inject WeatherService.
     */
    public function __construct(WeatherService $weatherService)
    {
        $this->weatherService = $weatherService;
    }

    /**
     * Retrieve weather information for a city.
     */
    public function index(Request $request): JsonResponse
    {
        // Validate the incoming request.
        $validated = $request->validate([
            'city' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $city = trim($validated['city']);

        try {

            // Retrieve weather information.
            $weather = $this->weatherService->getWeather($city);

            $current = $weather['currentConditions'];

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

        } catch (WeatherApiException $exception) {

            return response()->json([

                'success' => false,

                'message' => $exception->getMessage(),

                'data' => null,

            ], $exception->getHttpStatus());

        }
    }
}