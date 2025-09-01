<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Surf Forecast</title>
</head>
<body class="font-sans bg-gray-100 text-gray-800">
    <div class="max-w-lg mx-auto my-5 bg-white rounded-lg shadow-md overflow-hidden">
        <div class="bg-blue-600 text-white p-5 text-center">
            <h1 class="text-2xl font-bold m-0">Your Surf Forecast</h1>
        </div>
        <div class="p-5">
            <div class="mb-5">
                <h2 class="text-xl font-semibold text-blue-600 mb-3">Today ({{ $waveData['today']['date'] }})</h2>
                <table class="w-full border-collapse mb-4">
                    <tr class="border-b">
                        <th class="p-3 text-left bg-gray-50 font-bold">Highest Wave Height</th>
                        <td class="p-3">{{ $waveData['today']['high'] }}</td>
                    </tr>
                    <tr class="border-b">
                        <th class="p-3 text-left bg-gray-50 font-bold">Lowest Wave Height</th>
                        <td class="p-3">{{ $waveData['today']['low'] }}</td>
                    </tr>
                    <tr class="border-b">
                        <th class="p-3 text-left bg-gray-50 font-bold">Average Wave Height</th>
                        <td class="p-3">{{ $waveData['today']['avg'] }}</td>
                    </tr>
                    <tr class="border-b">
                        <th class="p-3 text-left bg-gray-50 font-bold">Suitable for Surfing</th>
                        <td class="{{ $waveData['today']['suitable'] === 'Yes' ? 'text-green-600' : ($waveData['today']['suitable'] === 'No' ? 'text-red-600' : 'text-gray-500') }} font-bold p-3">
                            {{ $waveData['today']['suitable'] }}
                            <span class="text-sm text-gray-600">({{ $waveData['today']['details'] }})</span>
                        </td>
                    </tr>
                </table>
            </div>

            <div class="mb-5">
                <h2 class="text-xl font-semibold text-blue-600 mb-3">3-Day Forecast</h2>
                @foreach ($waveData['forecast'] as $day)
                    <h3 class="text-lg font-medium text-gray-700 mb-2">{{ $day['date'] }}</h3>
                    <table class="w-full border-collapse mb-4">
                        <tr class="border-b">
                            <th class="p-3 text-left bg-gray-50 font-bold">Highest Wave Height</th>
                            <td class="p-3">{{ $day['high'] }}</td>
                        </tr>
                        <tr class="border-b">
                            <th class="p-3 text-left bg-gray-50 font-bold">Lowest Wave Height</th>
                            <td class="p-3">{{ $day['low'] }}</td>
                        </tr>
                        <tr class="border-b">
                            <th class="p-3 text-left bg-gray-50 font-bold">Average Wave Height</th>
                            <td class="p-3">{{ $day['avg'] }}</td>
                        </tr>
                        <tr class="border-b">
                            <th class="p-3 text-left bg-gray-50 font-bold">Suitable for Surfing</th>
                            <td class="{{ $day['suitable'] === 'Yes' ? 'text-green-600' : ($day['suitable'] === 'No' ? 'text-red-600' : 'text-gray-500') }} font-bold p-3">
                                {{ $day['suitable'] }}
                                <span class="text-sm text-gray-600">({{ $day['details'] }})</span>
                            </td>
                        </tr>
                    </table>
                @endforeach
            </div>
        </div>
        <div class="bg-gray-100 p-3 text-center text-sm text-gray-600">
            <p>Thank you for choosing us! For more details, visit <a href="{{ url('/') }}" class="text-blue-600 hover:underline">{{ env('APP_NAME') }}</a>.</p>
            <p>© {{ date('Y') }} {{ env('APP_NAME') }}. All rights reserved.</p>
        </div>
    </div>
</body>
</html>