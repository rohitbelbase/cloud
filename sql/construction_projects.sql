CREATE DATABASE IF NOT EXISTS construction_dashboard;
USE construction_dashboard;

DROP TABLE IF EXISTS project_resources;
DROP TABLE IF EXISTS resources;
DROP TABLE IF EXISTS projects;

CREATE TABLE projects (
    project_id INT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    manager_name VARCHAR(100) NOT NULL,
    location_name VARCHAR(200) NOT NULL,
    latitude DECIMAL(12, 8) NOT NULL,
    longitude DECIMAL(12, 8) NOT NULL,
    status VARCHAR(50) NOT NULL
);

CREATE TABLE resources (
    resource_id INT PRIMARY KEY,
    resource_name VARCHAR(100) NOT NULL UNIQUE,
    conditions_of_use TEXT NOT NULL
);

CREATE TABLE project_resources (
    project_id INT NOT NULL,
    resource_id INT NOT NULL,
    PRIMARY KEY (project_id, resource_id),
    CONSTRAINT fk_project_resources_project
        FOREIGN KEY (project_id) REFERENCES projects(project_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_project_resources_resource
        FOREIGN KEY (resource_id) REFERENCES resources(resource_id)
        ON DELETE CASCADE
);

INSERT INTO projects (project_id, title, description, manager_name, location_name, latitude, longitude, status) VALUES
(1, 'NESST', 'A new university building with lab spaces, meeting rooms, breakout areas, kitchen areas and WC facilities.', 'Chelsea Dawson', 'Northumbria University, Ellison Terrace, Newcastle upon Tyne, NE1 8ST', 54.9764147, -1.6066367, 'In Progress'),
(2, 'CHASE', 'A new university building with lab spaces, meeting rooms, breakout areas, kitchen areas and WC facilities.', 'Peter Duncan', 'Northumbria University, Ellison Terrace, Newcastle upon Tyne, NE1 8ST', 54.9791916, -1.6064864, 'In Progress'),
(3, 'HMRC', 'An office space for a public sector client to include gym space, staff rooms with kitchen areas, toilet facilities, meeting rooms and breakout areas.', 'Dan Smith', 'New Bridge Street, Newcastle upon Tyne, NE1 2SW', 54.9741918, -1.6113037, 'Planned'),
(4, 'St James Park', 'An extension to the existing football stadium to include a clubhouse for coaching non-professional players and hosting events. To include a small field, an exhibition room, toilet facilities and a kitchen.', 'Chelsea Dawson', 'Newcastle United Football Co Ltd, St. James Park, Strawberry Place, Newcastle upon Tyne, NE1 4ST', 54.9747090, -1.6204767, 'Planned');

INSERT INTO resources (resource_id, resource_name, conditions_of_use) VALUES
(1, 'Crane', 'Do not use in high wind'),
(2, 'Drill', 'Do not use in heavy rain'),
(3, 'Dumper Truck', 'Do not use in heavy rain. Has CO2 emissions so do not use if air quality readings are moderate or poorer.'),
(4, 'Digger', 'Do not use in heavy rain. Has CO2 emissions so do not use if air quality readings are moderate or poorer.'),
(5, 'Loader', 'Do not use in heavy rain. Has CO2 emissions so do not use if air quality readings are moderate or poorer.'),
(6, 'Concrete mixer', 'Do not use in heavy rain');

INSERT INTO project_resources (project_id, resource_id) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(1, 5),
(2, 1),
(2, 2),
(2, 3),
(2, 4),
(2, 5),
(3, 1),
(3, 3),
(3, 4),
(3, 5),
(3, 6),
(4, 1),
(4, 3),
(4, 5),
(4, 6);
