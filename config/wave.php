<?php


return [
    // Latitude and longitude for Weligama Beach, Sri Lanka
    'latitude' => (float) env('LATITUDE', 5.9750),
    'longitude' => (float) env('LONGITUDE', 80.4297),

    // Ideal swell directions (South-Southwest swells in degrees)
    // Weligama works best with SW swells (180°–225°)
    'ideal_swell_directions' => explode(',', env('IDEAL_SWELL_DIRECTIONS', '180,200,225')),

    // Ideal wind directions (North/Northeast offshore winds in degrees)
    // Offshore winds from N/NE (0°–45°) keep waves clean
    // 'ideal_wind_directions' => explode(',', env('IDEAL_WIND_DIRECTIONS', '0,90')),
    'ideal_wind_directions' => array_map('trim', explode(',', env('IDEAL_WIND_DIRECTIONS', '0-45'))),


    // Direction tolerance (±30° range for Weligama’s broader swell window)
    'direction_tolerance' => (int) env('DIRECTION_TOLERANCE', 30),

    // Wave height range (in meters)
    // Weligama is beginner-friendly; 0.5m–2.0m is ideal
    'min_wave_height' => (float) env('MIN_WAVE_HEIGHT', 0.5),
    'max_wave_height' => (float) env('MAX_WAVE_HEIGHT', 2.0),

    // Swell period range (in seconds)
    // 10s–16s is ideal for clean, rideable waves
    'min_swell_period' => (int) env('MIN_SWELL_PERIOD', 8),
    'max_swell_period' => (int) env('MAX_SWELL_PERIOD', 18),

    // Maximum wind speed (in m/s)
    // <5 m/s (10 knots) keeps conditions clean
    'max_wind_speed' => (int) env('MAX_WIND_SPEED', 8),
];