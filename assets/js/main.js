document.addEventListener('DOMContentLoaded', function () {
    initialiseMap();
    loadWeatherData();
    loadAirQualityData();
    initialiseForecastForm();
});

function initialiseMap() {
    var mapElement = document.getElementById('project-map');

    if (!mapElement) {
        return;
    }

    var latitude = parseFloat(mapElement.dataset.latitude);
    var longitude = parseFloat(mapElement.dataset.longitude);
    var title = mapElement.dataset.title || 'Project location';
    var locationName = mapElement.dataset.location || '';

    if (isNaN(latitude) || isNaN(longitude) || typeof L === 'undefined') {
        mapElement.innerHTML = '<p>Map data is not available.</p>';
        return;
    }

    // Create the Leaflet map and centre it using the project coordinates.
    var map = L.map('project-map').setView([latitude, longitude], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    L.marker([latitude, longitude]).addTo(map)
        .bindPopup('<strong>' + escapeHtml(title) + '</strong><br>' + escapeHtml(locationName))
        .openPopup();
}

function loadWeatherData() {
    var weatherPanel = document.getElementById('weather-panel');

    if (!weatherPanel) {
        return;
    }

    var params = new URLSearchParams({
        lat: weatherPanel.dataset.latitude,
        lon: weatherPanel.dataset.longitude,
        has_crane: weatherPanel.dataset.hasCrane,
        has_digger: weatherPanel.dataset.hasDigger,
        has_dumper_truck: weatherPanel.dataset.hasDumperTruck
    });

    fetch('api/weather.php?' + params.toString())
        .then(handleJsonResponse)
        .then(function (data) {
            if (!data.success) {
                weatherPanel.innerHTML = buildMessageMarkup(data.message, 'error');
                return;
            }

            weatherPanel.innerHTML = ''
                + '<ul class="data-list">'
                + '<li><strong>Temperature:</strong> ' + escapeHtml(data.temperature) + ' &deg;C</li>'
                + '<li><strong>Condition:</strong> ' + escapeHtml(data.description) + '</li>'
                + '<li><strong>Wind Speed:</strong> ' + escapeHtml(data.wind_speed_mph) + ' mph</li>'
                + '<li><strong>Rain:</strong> ' + escapeHtml(data.rain) + '</li>'
                + '</ul>'
                + buildMessageMarkup(data.recommendation, data.message_type);
        })
        .catch(function () {
            weatherPanel.innerHTML = buildMessageMarkup('Weather information could not be loaded.', 'error');
        });
}

function loadAirQualityData() {
    var airQualityPanel = document.getElementById('air-quality-panel');

    if (!airQualityPanel) {
        return;
    }

    var params = new URLSearchParams({
        lat: airQualityPanel.dataset.latitude,
        lon: airQualityPanel.dataset.longitude
    });

    fetch('api/air-quality.php?' + params.toString())
        .then(handleJsonResponse)
        .then(function (data) {
            if (!data.success) {
                airQualityPanel.innerHTML = buildMessageMarkup(data.message, 'error');
                return;
            }

            airQualityPanel.innerHTML = ''
                + '<ul class="data-list">'
                + '<li><strong>AQI Number:</strong> ' + escapeHtml(data.aqi) + '</li>'
                + '<li><strong>AQI Label:</strong> ' + escapeHtml(data.label) + '</li>'
                + '</ul>'
                + buildMessageMarkup(data.recommendation, data.message_type);
        })
        .catch(function () {
            airQualityPanel.innerHTML = buildMessageMarkup('Air quality information could not be loaded.', 'error');
        });
}

function initialiseForecastForm() {
    var form = document.getElementById('forecast-form');
    var resultsPanel = document.getElementById('forecast-results');

    if (!form || !resultsPanel) {
        return;
    }

    form.addEventListener('submit', function (event) {
        event.preventDefault();

        var selectedDate = document.getElementById('selected-date').value;
        var dataType = document.getElementById('data-type').value;

        if (!selectedDate) {
            resultsPanel.innerHTML = buildMessageMarkup('Please choose a date before submitting the form.', 'error');
            return;
        }

        resultsPanel.innerHTML = '<p>Loading selected data...</p>';

        var params = new URLSearchParams({
            lat: resultsPanel.dataset.latitude,
            lon: resultsPanel.dataset.longitude,
            data_type: dataType,
            selected_date: selectedDate
        });

        fetch('api/forecast.php?' + params.toString())
            .then(handleJsonResponse)
            .then(function (data) {
                if (!data.success) {
                    resultsPanel.innerHTML = buildMessageMarkup(data.message, 'info');
                    return;
                }

                var weatherEntries = Array.isArray(data.weather_entries) ? data.weather_entries : [];
                var airQualityEntries = Array.isArray(data.air_quality_entries) ? data.air_quality_entries : [];

                if (weatherEntries.length === 0 && airQualityEntries.length === 0) {
                    resultsPanel.innerHTML = buildMessageMarkup('No weather or air quality entries were returned for the selected date.', 'info');
                    return;
                }

                var heading = data.mode === 'forecast' ? 'Forecast results for ' : 'Historical results for ';
                var output = '<h4>' + escapeHtml(heading + data.selected_date) + '</h4>';

                if (weatherEntries.length > 0) {
                    output += '<h5>Weather</h5><ul class="data-list">';
                    weatherEntries.forEach(function (entry) {
                        output += '<li><strong>' + escapeHtml(entry.time) + '</strong>: '
                            + escapeHtml(entry.description)
                            + ', ' + escapeHtml(entry.temperature) + ' °C';

                        if (entry.wind_speed_mph !== null && entry.wind_speed_mph !== undefined) {
                            output += ', ' + escapeHtml(entry.wind_speed_mph) + ' mph wind';
                        }

                        output += '</li>';
                    });
                    output += '</ul>';
                }

                if (data.weather_message) {
                    output += buildMessageMarkup(data.weather_message, 'info');
                }

                if (airQualityEntries.length > 0) {
                    output += '<h5>Air Quality</h5><ul class="data-list">';
                    airQualityEntries.forEach(function (entry) {
                        output += '<li><strong>' + escapeHtml(entry.time) + '</strong>: AQI '
                            + escapeHtml(entry.aqi) + ' (' + escapeHtml(entry.label) + ')</li>';
                    });
                    output += '</ul>';
                }

                if (data.air_quality_message) {
                    output += buildMessageMarkup(data.air_quality_message, 'info');
                }

                resultsPanel.innerHTML = output;
            })
            .catch(function () {
                resultsPanel.innerHTML = buildMessageMarkup('Forecast or history data could not be loaded.', 'error');
            });
    });
}

function handleJsonResponse(response) {
    return response.json();
}

function buildMessageMarkup(message, type) {
    var messageClass = 'message-info';

    if (type === 'warning') {
        messageClass = 'message-warning';
    } else if (type === 'error') {
        messageClass = 'message-error';
    } else if (type === 'success') {
        messageClass = 'message-success';
    }

    return '<div class="message ' + messageClass + '">' + escapeHtml(message) + '</div>';
}

function escapeHtml(value) {
    // Escape text before writing API data into the page.
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
