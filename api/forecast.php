<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

function sendForecastResponse($statusCode, $data)
{
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

/**
 * Performs a simple API request and returns decoded JSON or null on failure.
 *
 * @param string $url
 * @return array|null
 */
function getApiJson($url)
{
    $response = @file_get_contents($url);

    if ($response === false) {
        return null;
    }

    $data = json_decode($response, true);

    return is_array($data) ? $data : null;
}

if (OPENWEATHER_API_KEY === 'ADD_YOUR_API_KEY_HERE' || OPENWEATHER_API_KEY === '') {
    sendForecastResponse(500, array('success' => false, 'message' => 'The forecast service is not configured yet. Add an OpenWeather API key in the local .env file.'));
}

$latitude = filter_input(INPUT_GET, 'lat', FILTER_VALIDATE_FLOAT);
$longitude = filter_input(INPUT_GET, 'lon', FILTER_VALIDATE_FLOAT);
$dataType = filter_input(INPUT_GET, 'data_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$selectedDate = filter_input(INPUT_GET, 'selected_date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

if (!isValidLatitude($latitude) || !isValidLongitude($longitude)) {
    sendForecastResponse(400, array('success' => false, 'message' => 'Latitude or longitude is missing or invalid.'));
}

if ($dataType !== 'forecast' && $dataType !== 'history') {
    sendForecastResponse(400, array('success' => false, 'message' => 'The selected data type is invalid.'));
}

$dateObject = DateTime::createFromFormat('Y-m-d', (string) $selectedDate);

if (!$dateObject || $dateObject->format('Y-m-d') !== $selectedDate) {
    sendForecastResponse(400, array('success' => false, 'message' => 'Please choose a valid date.'));
}

$today = new DateTime('today');
$selectedTimestamp = $dateObject->getTimestamp();

if ($dataType === 'forecast') {
    if ($dateObject < $today) {
        sendForecastResponse(400, array('success' => false, 'message' => 'Forecast dates must be today or in the future.'));
    }

    $daysDifference = (int) $today->diff($dateObject)->format('%a');

    if ($daysDifference > 7) {
        sendForecastResponse(400, array('success' => false, 'message' => 'This student dashboard supports forecast dates within the next 8 days only.'));
    }

    $forecastUrl = 'https://api.openweathermap.org/data/2.5/forecast?lat=' . urlencode($latitude) . '&lon=' . urlencode($longitude) . '&appid=' . urlencode(OPENWEATHER_API_KEY) . '&units=metric';
    $airForecastUrl = 'https://api.openweathermap.org/data/2.5/air_pollution/forecast?lat=' . urlencode($latitude) . '&lon=' . urlencode($longitude) . '&appid=' . urlencode(OPENWEATHER_API_KEY);
    $forecastData = getApiJson($forecastUrl);
    $airForecastData = getApiJson($airForecastUrl);

    if (!is_array($forecastData) || !isset($forecastData['list']) || !is_array($forecastData['list'])) {
        sendForecastResponse(502, array('success' => false, 'message' => 'The weather forecast service returned an invalid response.'));
    }

    $weatherEntries = array();

    foreach ($forecastData['list'] as $entry) {
        if (isset($entry['dt_txt']) && strpos($entry['dt_txt'], $selectedDate) === 0) {
            $weatherEntries[] = array(
                'time' => $entry['dt_txt'],
                'temperature' => isset($entry['main']['temp']) ? round($entry['main']['temp'], 1) : null,
                'description' => isset($entry['weather'][0]['description']) ? $entry['weather'][0]['description'] : 'Unavailable',
                'wind_speed_mph' => isset($entry['wind']['speed']) ? round($entry['wind']['speed'] * 2.23694, 2) : null
            );
        }
    }

    $airQualityEntries = array();
    $airQualityMessage = '';

    if (is_array($airForecastData) && isset($airForecastData['list']) && is_array($airForecastData['list'])) {
        foreach ($airForecastData['list'] as $entry) {
            if (isset($entry['dt']) && date('Y-m-d', $entry['dt']) === $selectedDate) {
                $aqi = isset($entry['main']['aqi']) ? (int) $entry['main']['aqi'] : 0;
                $airQualityEntries[] = array(
                    'time' => date('Y-m-d H:i', $entry['dt']),
                    'aqi' => $aqi,
                    'label' => getAirQualityLabel($aqi)
                );
            }
        }
    } else {
        $airQualityMessage = 'Air quality forecast data could not be returned for this request.';
    }

    if (empty($weatherEntries) && empty($airQualityEntries)) {
        sendForecastResponse(200, array(
            'success' => false,
            'message' => 'No weather or air quality forecast entries were returned for the selected date. OpenWeather forecast endpoints may only provide a limited number of days on a student or trial account.'
        ));
    }

    sendForecastResponse(200, array(
        'success' => true,
        'mode' => 'forecast',
        'selected_date' => $selectedDate,
        'weather_entries' => $weatherEntries,
        'air_quality_entries' => $airQualityEntries,
        'air_quality_message' => $airQualityMessage
    ));
}

if ($dateObject >= $today) {
    sendForecastResponse(400, array('success' => false, 'message' => 'Historical dates must be earlier than today.'));
}

$historyUrl = 'https://api.openweathermap.org/data/3.0/onecall/timemachine?lat=' . urlencode($latitude) . '&lon=' . urlencode($longitude) . '&dt=' . urlencode($selectedTimestamp) . '&appid=' . urlencode(OPENWEATHER_API_KEY) . '&units=metric';
$airHistoryUrl = 'https://api.openweathermap.org/data/2.5/air_pollution/history?lat=' . urlencode($latitude) . '&lon=' . urlencode($longitude) . '&start=' . urlencode($selectedTimestamp) . '&end=' . urlencode($selectedTimestamp + 86399) . '&appid=' . urlencode(OPENWEATHER_API_KEY);
$historyData = getApiJson($historyUrl);
$airHistoryData = getApiJson($airHistoryUrl);
$weatherEntries = array();
$airQualityEntries = array();
$weatherMessage = '';
$airQualityMessage = '';

if (is_array($historyData) && isset($historyData['data']) && is_array($historyData['data'])) {
    foreach ($historyData['data'] as $entry) {
        $weatherEntries[] = array(
            'time' => isset($entry['dt']) ? date('Y-m-d H:i', $entry['dt']) : 'Unavailable',
            'temperature' => isset($entry['temp']) ? round($entry['temp'], 1) : null,
            'description' => isset($entry['weather'][0]['description']) ? $entry['weather'][0]['description'] : 'Unavailable'
        );
    }
} elseif (is_array($historyData) && isset($historyData['hourly']) && is_array($historyData['hourly'])) {
    foreach ($historyData['hourly'] as $entry) {
        $weatherEntries[] = array(
            'time' => isset($entry['dt']) ? date('Y-m-d H:i', $entry['dt']) : 'Unavailable',
            'temperature' => isset($entry['temp']) ? round($entry['temp'], 1) : null,
            'description' => isset($entry['weather'][0]['description']) ? $entry['weather'][0]['description'] : 'Unavailable'
        );
    }
} else {
    $weatherMessage = 'Historical weather data is not available for this request. The selected OpenWeather plan may not support time machine access.';
}

if (is_array($airHistoryData) && isset($airHistoryData['list']) && is_array($airHistoryData['list'])) {
    foreach ($airHistoryData['list'] as $entry) {
        $aqi = isset($entry['main']['aqi']) ? (int) $entry['main']['aqi'] : 0;
        $airQualityEntries[] = array(
            'time' => isset($entry['dt']) ? date('Y-m-d H:i', $entry['dt']) : 'Unavailable',
            'aqi' => $aqi,
            'label' => getAirQualityLabel($aqi)
        );
    }
} else {
    $airQualityMessage = 'Historical air quality data is not available for this request or may be limited by the API service.';
}

if (empty($weatherEntries) && empty($airQualityEntries)) {
    sendForecastResponse(200, array(
        'success' => false,
        'message' => 'Historical weather and air quality data could not be returned for the selected date. This may happen when the API plan limits time-based access.'
    ));
}

sendForecastResponse(200, array(
    'success' => true,
    'mode' => 'history',
    'selected_date' => $selectedDate,
    'weather_entries' => $weatherEntries,
    'air_quality_entries' => $airQualityEntries,
    'weather_message' => $weatherMessage,
    'air_quality_message' => $airQualityMessage
));
?>
