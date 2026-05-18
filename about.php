<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'About | ' . SITE_NAME;
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-panel">
    <div>
        <p class="section-tag">About This Project</p>
        <h2>Purpose and references</h2>
        <p>This page explains what the dashboard is for and lists the main ideas, APIs and libraries used in this project.  </p>
    </div>
</section>

<section class="content-stack">
    <article class="panel">
        <h3>Project Purpose</h3>
    </article>

    <article class="panel">
        <h3>Technologies Used</h3>
        <p>PHP, HTML5, CSS, JavaScript, MySQL or MariaDB, Azure Virtual Machine deployment style, OpenStreetMap and Leaflet. </p>
    </article>

    <article class="panel">
        <h3>APIs and External References</h3>
        <p>Leaflet is used to display OpenStreetMap tiles and markers. OpenWeather is used for weather, air pollution, forecast and historical requests where the API plan allows them.</p>
    </article>

    <article class="panel">
        <h3>Sustainability Consideration</h3>
    </article>

    <article class="panel">
        <h3>Accessibility and Usability</h3>
        <p>The interface uses clear headings, readable colors, labelled form controls and a layout that works on desktop and mobile screens.</p>
    </article>

    <article class="panel">
        <h3>Acknowledgement</h3>
    </article>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
