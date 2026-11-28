<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeatherController extends Controller
{
    /**
     * Return hardcoded weather information.
     */
    public function index(): JsonResponse
    {
        $weather = [
            'city' => 'Dar es Salaam',
            'country' => 'Tanzania',
            'temperature' => 29.5,
            'feels_like' => 33.0,
            'humidity' => 75,
            'conditions' => 'Partially cloudy',
            'wind_speed' => 12.0,
        ];

        return response()->json([
            'success' => true,
            'message' => 'Weather information retrieved successfully.',
            'data' => $weather,
        ], 200);
    }
}