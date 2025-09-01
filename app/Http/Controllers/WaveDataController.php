<?php

namespace App\Http\Controllers;

use DateTime;
use DateTimeZone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class WaveDataController extends Controller
{
    public function getWaveData(Request $request)
    {
        // Get check-in date & location (hardcoded lat/lng for now)
        $checkInDate = $request->checkInDate;
        $lat = 5.9475;  // Replace with dynamic user input
        $lng = 80.4271;

        // Assuming $checkInDate is in local time (e.g., "2025-03-10" in UTC+5:30)
        $localDateTime = new DateTime($checkInDate, new DateTimeZone('Asia/Colombo')); // UTC+5:30
        $localDateTime->setTime(0, 0, 0); // Start at midnight local time

        // Convert to UTC
        $utcDateTime = clone $localDateTime;
        $utcDateTime->setTimezone(new DateTimeZone('UTC'));

        // Convert to UNIX timestamps
        $timestamp = $utcDateTime->getTimestamp(); // Start timestamp in UTC
        $endTimestamp = $timestamp + (3 * 24 * 60 * 60); // End timestamp (3 days later) in UTC

        // Stormglass API URL
        $apiUrl = "https://api.stormglass.io/v2/weather/point";

        // API Request to Stormglass
        $response = Http::withHeaders([
            'Authorization' => env('STORMGLASS_API_KEY'),
        ])->get($apiUrl, [
            'lat' => $lat,
            'lng' => $lng,
            'params' => 'waveHeight',
            'start' => $timestamp,
            'end' => $endTimestamp, // Get 3-day forecast
        ]);

        // Decode API response
        $data = $response->json();

        if (!$response->successful()) {
            return response()->json(['error' => 'Failed to fetch wave data'], 500);
        }

        // Process Wave Data
        $waveData = $this->processWaveData($data, $checkInDate);

        return response()->json(['success' => $waveData]);
    }

    private function processWaveData($data, $checkInDate)
    {
        // Check if 'hours' key exists and is an array
        if (!isset($data['hours']) || !is_array($data['hours'])) {
            return [
                'today' => [
                    'date' => $checkInDate,
                    'high' => "N/A",
                    'low' => "N/A",
                    'avg' => "N/A",
                    'suitable' => "Unknown",
                ],
                'forecast' => [],
            ];
        }

        $waveData = [];

        // Loop through 4 days starting from check-in date
        for ($i = 0; $i < 4; $i++) {
            $date = date('Y-m-d', strtotime($checkInDate . " +$i days"));

            // Filter hourly data for the specific date (UTC-based)
            $dayData = collect($data['hours'])
                ->filter(function ($hour) use ($date) {
                    // Extract date from UTC timestamp (e.g., "2025-03-10T18:00:00+00:00")
                    $hourDate = substr($hour['time'], 0, 10); // Get "YYYY-MM-DD"
                    return $hourDate === $date;
                })
                ->pluck('waveHeight.sg') // Use 'sg' source as per your original code
                ->filter() // Remove null or empty values
                ->toArray();

            // Handle missing or empty data for the day
            if (empty($dayData)) {
                $waveData[] = [
                    'date' => $date,
                    'high' => "N/A",
                    'low' => "N/A",
                    'avg' => "N/A",
                    'suitable' => "Unknown",
                ];
                continue;
            }

            // Calculate wave stats
            $maxWave = max($dayData);
            $minWave = min($dayData);
            $avgWave = array_sum($dayData) / count($dayData);

            $waveData[] = [
                'date' => $date,
                'high' => round($maxWave, 2) . "m",
                'low' => round($minWave, 2) . "m",
                'avg' => round($avgWave, 2) . "m",
                'suitable' => $maxWave > 1.2 && $minWave > 0.5 ? 'Yes' : 'No',
            ];
        }

        return [
            'today' => $waveData[0],
            'forecast' => array_slice($waveData, 1),
        ];
    }
}
