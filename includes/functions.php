<?php
require_once __DIR__ . '/../config/config.php';

/**
 * Escapes output for safe HTML rendering.
 *
 * @param mixed $value
 * @return string
 */
function escapeOutput($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Validates a latitude value.
 *
 * @param mixed $latitude
 * @return bool
 */
function isValidLatitude($latitude)
{
    return is_numeric($latitude) && $latitude >= -90 && $latitude <= 90;
}

/**
 * Validates a longitude value.
 *
 * @param mixed $longitude
 * @return bool
 */
function isValidLongitude($longitude)
{
    return is_numeric($longitude) && $longitude >= -180 && $longitude <= 180;
}

/**
 * Returns a status class name for simple visual styling.
 *
 * @param string $status
 * @return string
 */
function getStatusClass($status)
{
    $normalisedStatus = strtolower(trim($status));

    if ($normalisedStatus === 'planned') {
        return 'status-planned';
    }

    if ($normalisedStatus === 'in progress') {
        return 'status-progress';
    }

    if ($normalisedStatus === 'delayed') {
        return 'status-delayed';
    }

    if ($normalisedStatus === 'completed') {
        return 'status-completed';
    }

    return 'status-default';
}

/**
 * Checks whether a project resource list contains a named item.
 *
 * @param array $resources
 * @param string $resourceName
 * @return bool
 */
function projectHasResource($resources, $resourceName)
{
    foreach ($resources as $resource) {
        if (isset($resource['resource_name']) && strtolower($resource['resource_name']) === strtolower($resourceName)) {
            return true;
        }
    }

    return false;
}

/**
 * Converts OpenWeather AQI score to a readable label.
 *
 * @param int $aqi
 * @return string
 */
function getAirQualityLabel($aqi)
{
    $labels = array(
        1 => 'Good',
        2 => 'Fair',
        3 => 'Moderate',
        4 => 'Poor',
        5 => 'Very Poor'
    );

    return isset($labels[$aqi]) ? $labels[$aqi] : 'Unknown';
}
?>
