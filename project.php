<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$project = null;
$resources = array();
$errorMessage = '';

if ($projectId === false || $projectId === null || $projectId < 1) {
    $errorMessage = 'The project ID is missing or invalid.';
} else {
    try {
        $database = getDatabaseConnection();

        $projectStatement = $database->prepare('SELECT project_id, title, description, manager_name, location_name, latitude, longitude, status FROM projects WHERE project_id = :project_id');
        $projectStatement->bindValue(':project_id', $projectId, PDO::PARAM_INT);
        $projectStatement->execute();
        $project = $projectStatement->fetch();

        if (!$project) {
            $errorMessage = 'The project could not be found.';
        } else {
            $resourceStatement = $database->prepare(
                'SELECT r.resource_name, r.conditions_of_use
                 FROM resources r
                 INNER JOIN project_resources pr ON r.resource_id = pr.resource_id
                 WHERE pr.project_id = :project_id
                 ORDER BY r.resource_name ASC'
            );
            $resourceStatement->bindValue(':project_id', $projectId, PDO::PARAM_INT);
            $resourceStatement->execute();
            $resources = $resourceStatement->fetchAll();
        }
    } catch (PDOException $exception) {
        $errorMessage = 'Project information could not be loaded.';
    }
}

$pageTitle = $project ? $project['title'] . ' | ' . SITE_NAME : 'Project Details | ' . SITE_NAME;
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($errorMessage !== ''): ?>
    <section>
        <div class="message message-error" role="alert">
            <p><?php echo escapeOutput($errorMessage); ?></p>
            <p><a href="index.php">Return to the dashboard</a></p>
        </div>
    </section>
<?php else: ?>
    <section class="project-hero">
        <div>
            <p class="section-tag">Project Detail</p>
            <h2><?php echo escapeOutput($project['title']); ?></h2>
            <p><?php echo escapeOutput($project['description']); ?></p>
        </div>
        <div class="project-summary">
            <p><strong>Manager:</strong> <?php echo escapeOutput($project['manager_name']); ?></p>
            <p><strong>Location:</strong> <?php echo escapeOutput($project['location_name']); ?></p>
            <p><strong>Status:</strong> <span class="status-badge <?php echo escapeOutput(getStatusClass($project['status'])); ?>"><?php echo escapeOutput($project['status']); ?></span></p>
        </div>
    </section>

    <section class="detail-grid">
        <article class="panel">
            <h3>Allocated Resources</h3>
            <?php if (empty($resources)): ?>
                <p>No resources have been found.</p>
            <?php else: ?>
                <ul class="resource-list">
                    <?php foreach ($resources as $resource): ?>
                        <li>
                            <strong><?php echo escapeOutput($resource['resource_name']); ?></strong><br>
                            <span><?php echo escapeOutput($resource['conditions_of_use']); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>

        <article class="panel">
            <h3>Project Coordinates</h3>
            <p><strong>Latitude:</strong> <?php echo escapeOutput($project['latitude']); ?></p>
            <p><strong>Longitude:</strong> <?php echo escapeOutput($project['longitude']); ?></p>
            <p>This location is used for the map marker, weather request and air quality request.</p>
        </article>
    </section>

    <section class="panel" aria-labelledby="map-heading">
        <h3 id="map-heading">Project Location Map</h3>
        <div
            id="project-map"
            class="map-box"
            data-latitude="<?php echo escapeOutput($project['latitude']); ?>"
            data-longitude="<?php echo escapeOutput($project['longitude']); ?>"
            data-title="<?php echo escapeOutput($project['title']); ?>"
            data-location="<?php echo escapeOutput($project['location_name']); ?>"
        ></div>
    </section>

    <section class="environment-grid">
        <article class="panel">
            <h3>Current Weather</h3>
            <div
                id="weather-panel"
                class="data-panel"
                data-latitude="<?php echo escapeOutput($project['latitude']); ?>"
                data-longitude="<?php echo escapeOutput($project['longitude']); ?>"
                data-project-id="<?php echo escapeOutput($project['project_id']); ?>"
                data-has-crane="<?php echo projectHasResource($resources, 'crane') ? '1' : '0'; ?>"
                data-has-digger="<?php echo projectHasResource($resources, 'digger') ? '1' : '0'; ?>"
                data-has-dumper-truck="<?php echo projectHasResource($resources, 'dumper truck') ? '1' : '0'; ?>"
            >
                <p>Loading current weather dat...</p>
            </div>
        </article>

        <article class="panel">
            <h3>Current Air Quality</h3>
            <div
                id="air-quality-panel"
                class="data-panel"
                data-latitude="<?php echo escapeOutput($project['latitude']); ?>"
                data-longitude="<?php echo escapeOutput($project['longitude']); ?>"
            >
                <p>Loading current air quality data...</p>
            </div>
        </article>
    </section>

    <section class="panel" aria-labelledby="forecast-heading">
        <div class="section-heading">
            <div>
                <p class="section-tag">Selected Date Data</p>
                <h3 id="forecast-heading">Weather and Air Quality Forecast / History</h3>
            </div>
        </div>

        <p>Choose a future date for forecast data or a past date for history data If the API does not allow the request the page will show an error message.</p>

        <form id="forecast-form" class="forecast-form">
            <div class="form-group">
                <label for="data-type">Data type</label>
                <select id="data-type" name="data_type">
                    <option value="forecast">Forecast</option>
                    <option value="history">History</option>
                </select>
            </div>

            <div class="form-group">
                <label for="selected-date">Select date</label>
                <input type="date" id="selected-date" name="selected_date" required>
            </div>

            <button type="submit" class="button-link button-submit">Check selected date</button>
        </form>

        <div
            id="forecast-results"
            class="data-panel"
            data-latitude="<?php echo escapeOutput($project['latitude']); ?>"
            data-longitude="<?php echo escapeOutput($project['longitude']); ?>"
        >
            <p>Select a forecast or history date to load information.</p>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
