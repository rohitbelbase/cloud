<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

function sendAirQualityResponse($statusCode, $data)
{
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

if (OPENWEATHER_API_KEY === 'ADD_YOUR_API_KEY_HERE' || OPENWEATHER_API_KEY === '') {
    sendAirQualityResponse(500, array('success' => false, 'message' => 'The air quality service is not configured yet. Add an OpenWeather API key in the local .env file.'));
}

$latitude = filter_input(INPUT_GET, 'lat', FILTER_VALIDATE_FLOAT);
$longitude = filter_input(INPUT_GET, 'lon', FILTER_VALIDATE_FLOAT);

if (!isValidLatitude($latitude) || !isValidLongitude($longitude)) {
    sendAirQualityResponse(400, array('success' => false, 'message' => 'Latitude or longitude is missing or invalid.'));
}

$airQualityUrl = 'https://api.openweathermap.org/data/2.5/air_pollution?lat=' . urlencode($latitude) . '&lon=' . urlencode($longitude) . '&appid=' . urlencode(OPENWEATHER_API_KEY);
$airQualityResponse = @file_get_contents($airQualityUrl);

if ($airQualityResponse === false) {
    sendAirQualityResponse(502, array('success' => false, 'message' => 'The air quality request failed.'));
}

$airQualityData = json_decode($airQualityResponse, true);

if (!is_array($airQualityData) || !isset($airQualityData['list'][0]['main']['aqi'])) {
    sendAirQualityResponse(502, array('success' => false, 'message' => 'The air quality service returned an invalid response.'));
}

$aqi = (int) $airQualityData['list'][0]['main']['aqi'];
$aqiLabel = getAirQualityLabel($aqi);
$messageType = 'info';

if ($aqi === 1 || $aqi === 2) {
    $recommendation = 'Air quality is ' . $aqiLabel . '. Work involving earth moving equipment can continue.';
} else {
    $recommendation = 'Air quality is ' . $aqiLabel . '. Work involving earth moving equipment such as diggers or dumper trucks should not be carried out.';
    $messageType = 'warning';
}

sendAirQualityResponse(200, array(
    'success' => true,
    'aqi' => $aqi,
    'label' => $aqiLabel,
    'recommendation' => $recommendation,
    'message_type' => $messageType
));
?>
