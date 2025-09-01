<?php

namespace App\Http\Controllers;

use App\Mail\SurfForecastMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AdvancedWaveDataController extends Controller
{
    /**
     * Fetch and return wave data based on check-in date.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getWaveData(Request $request)
    {
        $checkInDate = $request->input('checkInDate');
        if (!$checkInDate) {
            return response()->json(['error' => 'Check-in date is required'], 400);
        }

        Log::debug('Received checkInDate: ' . $checkInDate);

        $localTimezone = new \DateTimeZone('Asia/Colombo');
        try {
            $checkInDate = Carbon::parse($checkInDate, $localTimezone);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Invalid date format',
                'details' => 'Expected format: YYYY-MM-DD (e.g., 2025-04-11), received: ' . $checkInDate,
                'exception' => $e->getMessage()
            ], 400);
        }

        $lat = config('wave.latitude');
        $lng = config('wave.longitude');

        $start = $checkInDate->copy()->startOfDay()->setTimezone('UTC');
        $end = $start->copy()->addDays(3)->endOfDay();

        $data = $this->fetchStormglassData($lat, $lng, $start->timestamp, $end->timestamp);
        if (!$data) {
            return response()->json(['error' => 'Failed to fetch wave data from Stormglass API'], 500);
        }

        $waveData = $this->processWaveData($data, $checkInDate, $localTimezone);

        $surcharge = gs('surf_suitable_surchage');
        $waveData['surcharge'] = $surcharge;
        $waveData['today']['surcharge_applied'] = $waveData['today']['suitable'] === 'Yes' ? $surcharge : 0;
        foreach ($waveData['forecast'] as &$day) {
            $day['surcharge_applied'] = $day['suitable'] === 'Yes' ? $surcharge : 0;
        }

        return response()->json(['success' => $waveData]);
    }

    /**
     * Fetch data from Stormglass API.
     *
     * @param float $lat Latitude
     * @param float $lng Longitude
     * @param int $startTimestamp Start timestamp in UTC
     * @param int $endTimestamp End timestamp in UTC
     * @return array|null
     */
    private function fetchStormglassData($lat, $lng, $startTimestamp, $endTimestamp)
    {
        $params = implode(',', [
            'waveHeight',
            'swellHeight',
            'swellPeriod',
            'swellDirection',
            'wavePeriod',
            'windSpeed',
            'windDirection'
        ]);

        $response = Http::withHeaders([
            'Authorization' => env('STORMGLASS_API_KEY'),
        ])->timeout(15)->get('https://api.stormglass.io/v2/weather/point', [
                    'lat' => $lat,
                    'lng' => $lng,
                    'params' => $params,
                    'start' => $startTimestamp,
                    'end' => $endTimestamp,
                    'source' => 'sg',
                ]);

        if (!$response->successful()) {
            Log::error('Stormglass API request failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);
            return null;
        }

        return $response->json();
    }

    /**
     * Process wave data into daily summaries, filtering for 6:00–18:00 local time.
     *
     * @param array $data API response data
     * @param Carbon $checkInDate Check-in date in local timezone
     * @param \DateTimeZone $localTimezone Local timezone (Asia/Colombo)
     * @return array
     */
    private function processWaveData($data, Carbon $checkInDate, \DateTimeZone $localTimezone)
    {
        if (!isset($data['hours']) || !is_array($data['hours'])) {
            Log::warning('Invalid Stormglass data structure', ['data' => $data]);
            return $this->defaultWaveData($checkInDate);
        }

        $waveData = [];
        for ($i = 0; $i < 4; $i++) {
            $localDate = $checkInDate->copy()->addDays($i);
            $dateStr = $localDate->format('Y-m-d');

            $startOfDayLocal = $localDate->copy()->startOfDay();
            $endOfDayLocal = $localDate->copy()->endOfDay();
            $startOfDayUtc = $startOfDayLocal->copy()->setTimezone('UTC');
            $endOfDayUtc = $endOfDayLocal->copy()->setTimezone('UTC');

            $dayData = collect($data['hours'])
                ->filter(fn($hour) => Carbon::parse($hour['time'])->between($startOfDayUtc, $endOfDayUtc))
                ->map(fn($hour) => $this->extractHourlyData($hour))
                ->filter(fn($data) => !is_null($data['waveHeight']) && !is_null($data['swellHeight']))
                ->toArray();

            $waveData[] = empty($dayData)
                ? $this->defaultDayData($dateStr)
                : $this->calculateDayStats($dayData, $dateStr);
        }

        return [
            'today' => $waveData[0],
            'forecast' => array_slice($waveData, 1),
        ];
    }

    /**
     * Extract relevant hourly data from Stormglass API response.
     *
     * @param array $hour Hourly data from API
     * @return array
     */
    private function extractHourlyData($hour)
    {
        return [
            'waveHeight' => $hour['waveHeight']['sg'] ?? null,
            'swellHeight' => $hour['swellHeight']['sg'] ?? null,
            'swellPeriod' => $hour['swellPeriod']['sg'] ?? null,
            'swellDirection' => $hour['swellDirection']['sg'] ?? null,
            'wavePeriod' => $hour['wavePeriod']['sg'] ?? null,
            'windSpeed' => $hour['windSpeed']['sg'] ?? null,
            'windDirection' => $hour['windDirection']['sg'] ?? null,
        ];
    }

    /**
     * Calculate daily wave statistics and suitability.
     *
     * @param array $dayData Filtered hourly data for a day
     * @param string $dateStr Date string (Y-m-d)
     * @return array
     */
    private function calculateDayStats($dayData, $dateStr)
    {
        $waveHeights = array_column($dayData, 'waveHeight');
        $maxWave = max($waveHeights);
        $minWave = min($waveHeights);
        $avgWave = array_sum($waveHeights) / count($waveHeights);

        $suitability = $this->determineSurfSuitability($dayData);

        return [
            'date' => $dateStr,
            'high' => round($maxWave, 2) . 'm',
            'low' => round($minWave, 2) . 'm',
            'avg' => round($avgWave, 2) . 'm',
            'suitable' => $suitability['suitable'],
            'details' => $suitability['details'],
        ];
    }

    /**
     * Determine if the day's conditions are suitable for surfing.
     *
     * @param array $dayData Hourly data for the day
     * @return array
     */
    private function determineSurfSuitability(array $dayData)
    {
        $default = ['suitable' => 'No', 'details' => 'Insufficient data'];
        if (empty($dayData))
            return $default;

        $metrics = $this->calculateMetrics($dayData);
        if (!$metrics['hasRequiredData']) {
            return ['suitable' => 'No', 'details' => 'Missing critical wave or swell data'];
        }

        $conditions = $this->evaluateConditions($metrics);
        return $conditions['isSuitable']
            ? [
                'suitable' => 'Yes',
                'details' => sprintf(
                    'Good conditions: Swell %.2fm, Period %.1fs, Wind %.1fm/s, Swell Dir %.1f°, Wind Dir %.1f°',
                    $metrics['avgSwellHeight'],
                    $metrics['avgSwellPeriod'],
                    $metrics['avgWindSpeed'],
                    $metrics['avgSwellDirection'],
                    $metrics['avgWindDirection']
                ),
            ]
            : [
                'suitable' => 'No',
                'details' => $conditions['details'],
            ];
    }

    /**
     * Calculate average metrics from daily data, including directions.
     *
     * @param array $dayData Hourly data for the day
     * @return array
     */
    private function calculateMetrics($dayData)
    {
        $swellHeights = array_filter(array_column($dayData, 'swellHeight'));
        $swellPeriods = array_filter(array_column($dayData, 'swellPeriod'));
        $swellDirections = array_filter(array_column($dayData, 'swellDirection'));
        $windSpeeds = array_filter(array_column($dayData, 'windSpeed'));
        $windDirections = array_filter(array_column($dayData, 'windDirection'));

        return [
            'hasRequiredData' => !empty($swellHeights) && !empty($swellPeriods),
            'avgSwellHeight' => empty($swellHeights) ? 0 : array_sum($swellHeights) / count($swellHeights),
            'avgSwellPeriod' => empty($swellPeriods) ? 0 : array_sum($swellPeriods) / count($swellPeriods),
            'avgWindSpeed' => empty($windSpeeds) ? 0 : array_sum($windSpeeds) / count($windSpeeds),
            'avgSwellDirection' => empty($swellDirections) ? 0 : array_sum($swellDirections) / count($swellDirections),
            'avgWindDirection' => empty($windDirections) ? 0 : array_sum($windDirections) / count($windDirections),
            'swellDirections' => $swellDirections,
            'windDirections' => $windDirections,
        ];
    }

    /**
     * Evaluate surfing conditions based on metrics.
     *
     * @param array $metrics Calculated metrics
     * @return array
     */
    private function evaluateConditions($metrics)
    {
        $isHeightGood = $metrics['avgSwellHeight'] >= config('wave.min_wave_height')
            && $metrics['avgSwellHeight'] <= config('wave.max_wave_height');
        $isPeriodGood = $metrics['avgSwellPeriod'] >= config('wave.min_swell_period')
            && $metrics['avgSwellPeriod'] <= config('wave.max_swell_period');
        $isWindGood = $metrics['avgWindSpeed'] <= config('wave.max_wind_speed');

        $isSwellDirectionGood = $this->isDirectionAcceptable(
            $metrics['swellDirections'],
            config('wave.ideal_swell_directions')
        );
        $isWindDirectionGood = $this->isWindDirectionAcceptable(
            $metrics['windDirections'],
            config('wave.ideal_wind_directions')
        );

        $isSuitable = $isHeightGood && $isPeriodGood && $isWindGood && $isSwellDirectionGood && $isWindDirectionGood;
        $details = [];
        if (!$isHeightGood)
            $details[] = sprintf("Swell height (%.2fm) out of range", $metrics['avgSwellHeight']);
        if (!$isPeriodGood)
            $details[] = sprintf("Swell period (%.1fs) out of range", $metrics['avgSwellPeriod']);
        if (!$isSwellDirectionGood)
            $details[] = 'Swell direction off';
        if (!$isWindGood)
            $details[] = sprintf("Wind too strong (%.1fm/s)", $metrics['avgWindSpeed']);
        if (!$isWindDirectionGood)
            $details[] = 'Wind direction unfavorable';

        return [
            'isSuitable' => $isSuitable,
            'details' => implode(', ', $details),
        ];
    }

    /**
     * Check if any direction falls within tolerance of ideal directions.
     *
     * @param array $directions Observed directions
     * @param array $idealDirections Ideal directions
     * @return bool
     */
    private function isDirectionAcceptable(array $directions, array $idealDirections)
    {
        foreach ($directions as $dir) {
            foreach ($idealDirections as $ideal) {
                $deviation = min(abs($dir - $ideal), 360 - abs($dir - $ideal));
                if ($deviation <= config('wave.direction_tolerance')) {
                    return true;
                }
            }
        }
        return false;
    }


    private function isWindDirectionAcceptable($direction, $idealRanges)
    {
        $direction = (int) $direction;

        foreach ($idealRanges as $range) {
            // If it's a range like "0-45"
            if (strpos($range, '-') !== false) {
                [$min, $max] = array_map('intval', explode('-', $range));
                if ($direction >= $min && $direction <= $max) {
                    return true;
                }
            } else {
                // If it's a single value like "90"
                if ($direction === (int) $range) {
                    return true;
                }
            }
        }

        return false;
    }


    /**
     * Return default wave data when API data is unavailable.
     *
     * @param Carbon $checkInDate
     * @return array
     */
    private function defaultWaveData(Carbon $checkInDate)
    {
        return [
            'today' => $this->defaultDayData($checkInDate->format('Y-m-d')),
            'forecast' => [],
        ];
    }

    /**
     * Return default data for a single day.
     *
     * @param string $date
     * @return array
     */
    private function defaultDayData($date)
    {
        return [
            'date' => $date,
            'high' => 'N/A',
            'low' => 'N/A',
            'avg' => 'N/A',
            'suitable' => 'Unknown',
            'details' => 'No data available',
        ];
    }

    /**
     * Share wave data via email.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function shareWaveData(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'waveData' => 'required|array',
        ]);

        $email = $request->input('email');
        $waveData = $request->input('waveData');

        try {
            Mail::to($email)->send(new SurfForecastMail($waveData));
            return response()->json(['message' => 'Surf forecast sent to your email!']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to send surf forecast: ' . $e->getMessage()], 500);
        }
    }
}