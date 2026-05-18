<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Home | ' . SITE_NAME;
$projects = array();
$errorMessage = '';

try {
    $database = getDatabaseConnection();
    $statement = $database->query('SELECT project_id, title, location_name, status FROM projects ORDER BY project_id ASC');
    $projects = $statement->fetchAll();
} catch (PDOException $exception) {
    $errorMessage = 'The project list could not be loaded at the moment.';
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-panel">
    <div>
        <p class="section-tag">Construction Dashboard</p>
        <h2>Construction projects with map, weather and air quality data</h2>
    </div>
</section>

<section aria-labelledby="projects-heading">
    <div class="section-heading">
        <div>
            <p class="section-tag">Project List</p>
            <h2 id="projects-heading">Construction Projects</h2>
        </div>
    </div>

    <?php if ($errorMessage !== ''): ?>
        <div class="message message-error" role="alert">
            <?php echo escapeOutput($errorMessage); ?>
        </div>
    <?php elseif (empty($projects)): ?>
        <div class="message message-info">
            No projects are currently available in the database.
        </div>
    <?php else: ?>
        <div class="card-grid">
            <?php foreach ($projects as $project): ?>
                <article class="project-card">
                    <div class="card-top">
                        <span class="status-badge <?php echo escapeOutput(getStatusClass($project['status'])); ?>">
                            <?php echo escapeOutput($project['status']); ?>
                        </span>
                    </div>
                    <h3><?php echo escapeOutput($project['title']); ?></h3>
                    <p class="card-location"><?php echo escapeOutput($project['location_name']); ?></p>
                    <a class="button-link" href="project.php?id=<?php echo escapeOutput($project['project_id']); ?>">View project details</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
