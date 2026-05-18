<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

function sendWeatherResponse($statusCode, $data)
{
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

if (OPENWEATHER_API_KEY === 'ADD_YOUR_API_KEY_HERE' || OPENWEATHER_API_KEY === '') {
    sendWeatherResponse(500, array('success' => false, 'message' => 'The weather service is not configured yet. Add an OpenWeather API key in the local .env file.'));
}

$latitude = filter_input(INPUT_GET, 'lat', FILTER_VALIDATE_FLOAT);
$longitude = filter_input(INPUT_GET, 'lon', FILTER_VALIDATE_FLOAT);
$hasCrane = filter_input(INPUT_GET, 'has_crane', FILTER_VALIDATE_INT);
$hasDigger = filter_input(INPUT_GET, 'has_digger', FILTER_VALIDATE_INT);
$hasDumperTruck = filter_input(INPUT_GET, 'has_dumper_truck', FILTER_VALIDATE_INT);

if (!isValidLatitude($latitude) || !isValidLongitude($longitude)) {
    sendWeatherResponse(400, array('success' => false, 'message' => 'Latitude or longitude is missing or invalid.'));
}

$weatherUrl = 'https://api.openweathermap.org/data/2.5/weather?lat=' . urlencode($latitude) . '&lon=' . urlencode($longitude) . '&appid=' . urlencode(OPENWEATHER_API_KEY) . '&units=metric';
$weatherResponse = @file_get_contents($weatherUrl);

if ($weatherResponse === false) {
    sendWeatherResponse(502, array('success' => false, 'message' => 'The current weather request failed.'));
}

$weatherData = json_decode($weatherResponse, true);

if (!is_array($weatherData) || !isset($weatherData['main']['temp'], $weatherData['weather'][0]['description'], $weatherData['wind']['speed'])) {
    sendWeatherResponse(502, array('success' => false, 'message' => 'The weather service returned an invalid response.'));
}

$description = strtolower($weatherData['weather'][0]['description']);
$windSpeedMph = round($weatherData['wind']['speed'] * 2.23694, 2);
$rainAmount = isset($weatherData['rain']['1h']) ? $weatherData['rain']['1h'] . ' mm in the last hour' : 'No rain data available';
$recommendation = 'No major weather delay is currently identified.';
$warningType = 'info';

$heavyRainDescriptions = array(
    'heavy intensity rain',
    'very heavy rain',
    'extreme rain'
);

if ($windSpeedMph > 20 && $hasCrane === 1) {
    $recommendation = 'Warning: wind speed is above 20 mph and crane work should not be carried out at the moment.';
    $warningType = 'warning';
} elseif (in_array($description, $heavyRainDescriptions, true) && $hasDigger === 1 && $hasDumperTruck === 1) {
    $recommendation = 'Warning: heavy rainfall conditions may delay work involving diggers and dumper trucks.';
    $warningType = 'warning';
}

sendWeatherResponse(200, array(
    'success' => true,
    'temperature' => round($weatherData['main']['temp'], 1),
    'description' => $weatherData['weather'][0]['description'],
    'wind_speed_mph' => $windSpeedMph,
    'rain' => $rainAmount,
    'recommendation' => $recommendation,
    'message_type' => $warningType
));
?>
