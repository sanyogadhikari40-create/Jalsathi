
<?php
require_once "db.php";

function calculateRisk($rainfall, $waterLevel) {
    if ($rainfall >= 100 || $waterLevel >= 5) return "CRITICAL";
    if ($rainfall >= 70 || $waterLevel >= 4) return "HIGH";
    if ($rainfall >= 40 || $waterLevel >= 2.5) return "MODERATE";
    return "LOW";
}

$sql = "
SELECT l.id, l.name, l.latitude, l.longitude,
       r.rainfall, r.water_level, r.recorded_at
FROM locations l
LEFT JOIN readings r ON r.id = (
    SELECT MAX(r2.id)
    FROM readings r2
    WHERE r2.location_id = l.id
)
ORDER BY l.id ASC
";

$result = $conn->query($sql);

if (!$result) {
    die("Database query failed: " . $conn->error);
}

$locations = [];

while ($row = $result->fetch_assoc()) {
    $row['rainfall'] = (float)($row['rainfall'] ?? 0);
    $row['water_level'] = (float)($row['water_level'] ?? 0);
    $row['risk_level'] = calculateRisk(
        $row['rainfall'],
        $row['water_level']
    );

    $locations[] = [
        'id' => (int)$row['id'],
        'name' => $row['name'],
        'latitude' => (float)$row['latitude'],
        'longitude' => (float)$row['longitude'],
        'rainfall' => $row['rainfall'],
        'water_level' => $row['water_level'],
        'risk_level' => $row['risk_level']
    ];
}

$mapJson = json_encode(
    $locations,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);

if ($mapJson === false) {
    $mapJson = "[]";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>JalSathi AI | Flood Monitoring System</title>

<link rel="stylesheet"
href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #07111f;
    color: #e8f1fc;
}

.container {
    width: 92%;
    max-width: 1400px;
    margin: auto;
}

header {
    padding: 25px 0;
    border-bottom: 1px solid #1e344d;
    margin-bottom: 30px;
}

header h1 {
    color: #42baff;
    font-size: 30px;
    margin-bottom: 8px;
}

header p {
    color: #9bb0c7;
    font-size: 14px;
    margin-top: 5px;
}

.section-title {
    font-size: 21px;
    margin: 28px 0 16px;
}

.card {
    background: linear-gradient(145deg, #14263b, #0e1c2e);
    border: 1px solid #243c57;
    border-radius: 13px;
    padding: 22px;
    margin-bottom: 16px;
}

.stats {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 15px;
}

.stat-card p {
    color: #a9bdd3;
    font-size: 13px;
    margin-bottom: 13px;
}

.stat-card h2 {
    font-size: 32px;
}

.blue { color: #42baff; }
.green { color: #22c55e; }
.yellow { color: #facc15; }
.orange { color: #f97316; }
.red { color: #ef4444; }

#map {
    height: 480px;
    width: 100%;
    border-radius: 10px;
    z-index: 1;
}

.map-info {
    margin-top: 20px;
    padding: 18px;
    background: #0a192b;
    border: 1px solid #29415c;
    border-radius: 10px;
}

.map-info h3 {
    color: #42baff;
    margin-bottom: 15px;
}

.map-legend {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px;
    border-radius: 8px;
    background: #14263b;
}

.legend-dot {
    width: 13px;
    height: 13px;
    border-radius: 50%;
    flex-shrink: 0;
}

.legend-item strong {
    font-size: 13px;
    display: block;
    margin-bottom: 4px;
}

.legend-item small {
    color: #9bb0c7;
    font-size: 11px;
}

.map-explanation,
.chart-note {
    color: #9bb0c7;
    font-size: 12px;
    line-height: 1.7;
    margin-top: 15px;
}

button {
    background: #168bd2;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 7px;
    cursor: pointer;
    font-weight: bold;
    margin-top: 15px;
}

button:hover {
    background: #0872b5;
}

.details p {
    margin-top: 13px;
    color: #c4d4e6;
    line-height: 1.6;
}

#simulation-status {
    margin-top: 14px;
    color: #facc15;
    line-height: 1.6;
}

.location-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

.location-table th,
.location-table td {
    padding: 14px 12px;
    text-align: left;
    border-bottom: 1px solid #29415c;
    font-size: 14px;
}

.location-table th {
    color: #42baff;
    background: #102137;
}

.location-table tbody tr {
    cursor: pointer;
}

.location-table tbody tr:hover,
.location-table tbody tr.selected-row {
    background: #1c3855;
}

.chart-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.chart-card {
    min-width: 0;
}

.chart-card h3 {
    color: #42baff;
    font-size: 16px;
    margin-bottom: 18px;
}

.chart-container {
    position: relative;
    height: 290px;
    width: 100%;
}

.alert-card {
    border-left: 4px solid #ef4444;
    margin-bottom: 12px;
}

.alert-card p {
    margin-top: 8px;
    color: #c4d4e6;
    line-height: 1.5;
}

.guidance-action {
    padding: 14px;
    margin-top: 15px;
    background: #19283a;
    border-radius: 8px;
    line-height: 1.7;
}

.evacuate-note {
    border: 1px solid #42516a;
    background: #19283a;
    padding: 15px;
    margin-top: 18px;
    border-radius: 8px;
    line-height: 1.7;
    color: #c4d4e6;
}

.disclaimer {
    margin: 25px 0;
    padding: 17px;
    background: #19283a;
    border: 1px solid #42516a;
    border-radius: 10px;
    color: #c4d4e6;
    font-size: 13px;
    line-height: 1.7;
}

footer {
    text-align: center;
    color: #8298b1;
    padding: 25px 0;
    border-top: 1px solid #1e344d;
    margin-top: 35px;
    font-size: 13px;
}

.leaflet-popup-content-wrapper,
.leaflet-popup-tip {
    background: #14263b;
    color: #e8f1fc;
}

@media(max-width: 950px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .map-legend {
        grid-template-columns: repeat(2, 1fr);
    }

    .chart-grid {
        grid-template-columns: 1fr;
    }
}

@media(max-width: 550px) {
    .stats,
    .map-legend {
        grid-template-columns: 1fr;
    }

    #map {
        height: 350px;
    }

    .container {
        width: 94%;
    }
}
</style>
</head>

<body>

<div class="container">

<header>
    <h1>JalSathi AI</h1>
    <p>Smart Flood Monitoring and Early Warning System</p>
    <p>Koshi River Monitoring Area, Nepal</p>
</header>

<h2 class="section-title">Monitoring Overview</h2>

<div class="stats">

    <div class="card stat-card">
        <p>Total Monitoring Locations</p>
        <h2 class="blue" id="total-count">0</h2>
    </div>

    <div class="card stat-card">
        <p>Low Risk Locations</p>
        <h2 class="green" id="low-count">0</h2>
    </div>

    <div class="card stat-card">
        <p>Moderate Risk Locations</p>
        <h2 class="yellow" id="moderate-count">0</h2>
    </div>

    <div class="card stat-card">
        <p>High Risk Locations</p>
        <h2 class="orange" id="high-count">0</h2>
    </div>

    <div class="card stat-card">
        <p>Critical Risk Locations</p>
        <h2 class="red" id="critical-count">0</h2>
    </div>

</div>

<h2 class="section-title">Flood Alert Simulation</h2>

<div class="card">
    <h3 class="blue">Simulate Rising Water Levels</h3>

    <p style="color:#a9bdd3;margin-top:12px;">
        Demonstrate how JalSathi AI responds when water levels rise.
    </p>

    <button onclick="simulateWaterRise()">
        Simulate Water-Level Rise
    </button>

    <button onclick="resetSimulation()" style="background:#475569;">
        Reset Simulation
    </button>

    <p id="simulation-status">Simulation not started.</p>
</div>

<h2 class="section-title">Interactive Flood Risk Map</h2>

<div class="card">

    <div id="map"></div>

    <div class="map-info">
        <h3>Flood Risk Map Legend</h3>

        <div class="map-legend">

            <div class="legend-item">
                <span class="legend-dot" style="background:#22c55e;"></span>
                <div>
                    <strong style="color:#22c55e;">LOW RISK</strong>
                    <small>Low demo risk level</small>
                </div>
            </div>

            <div class="legend-item">
                <span class="legend-dot" style="background:#facc15;"></span>
                <div>
                    <strong style="color:#facc15;">MODERATE</strong>
                    <small>Continue monitoring</small>
                </div>
            </div>

            <div class="legend-item">
                <span class="legend-dot" style="background:#f97316;"></span>
                <div>
                    <strong style="color:#f97316;">HIGH RISK</strong>
                    <small>Elevated demo risk</small>
                </div>
            </div>

            <div class="legend-item">
                <span class="legend-dot" style="background:#ef4444;"></span>
                <div>
                    <strong style="color:#ef4444;">CRITICAL</strong>
                    <small>Highest demo risk</small>
                </div>
            </div>

        </div>

        <p class="map-explanation">
            Click a marker to view its monitoring information.
            Coloured circles are illustrative risk zones, not
            official flood boundaries.
        </p>
    </div>

</div>

<h2 class="section-title">Flood Risk & Evacuation Guidance</h2>

<div class="card details">

    <h3 class="blue" id="guidance-title">
        Select a monitoring location
    </h3>

    <p id="guidance-risk">
        Select a marker or table row to view its risk assessment.
    </p>

    <p id="guidance-message">
        Guidance will appear according to the selected
        demonstration risk level.
    </p>

    <div class="guidance-action">
        <strong style="color:#42baff;">Recommended Action</strong>
        <p id="guidance-action">
            Always follow official local emergency instructions.
        </p>
    </div>

    <div class="evacuate-note">
        <strong style="color:#42baff;">
            Evacuation Centre & Route Information
        </strong>

        <p style="margin-top:10px;">
            Verified evacuation-centre information has not yet
            been connected. This prototype does not identify
            confirmed safe destinations or evacuation routes.
        </p>

        <p>
            People should follow local authority instructions
            and use officially designated evacuation centres.
        </p>
    </div>

</div>

<h2 class="section-title">Rainfall & Water-Level Analytics</h2>

<div class="chart-grid">

    <div class="card chart-card">
        <h3>Rainfall Comparison</h3>

        <div class="chart-container">
            <canvas id="rainfallChart"></canvas>
        </div>

        <p class="chart-note">
            Demonstration rainfall readings in millimetres.
        </p>
    </div>

    <div class="card chart-card">
        <h3>Water-Level Comparison</h3>

        <div class="chart-container">
            <canvas id="waterChart"></canvas>
        </div>

        <p class="chart-note">
            Demonstration water-level readings in metres.
        </p>
    </div>

</div>

<h2 class="section-title">Monitoring Location Details</h2>

<div class="card details">

    <h3 class="blue" id="detail-name">
        Select a map marker or table row
    </h3>

    <p id="detail-rainfall">Rainfall: --</p>
    <p id="detail-water">Water Level: --</p>
    <p id="detail-risk">Risk Level: --</p>
    <p id="detail-warning">Warning: --</p>

</div>

<h2 class="section-title">Monitoring Data</h2>

<p style="color:#9bb0c7;font-size:12px;margin-bottom:10px;">
    Click a row to select the location on the map.
</p>

<div class="card" style="overflow-x:auto;">

    <table class="location-table">

        <thead>
            <tr>
                <th>Location</th>
                <th>Rainfall</th>
                <th>Water Level</th>
                <th>Risk</th>
            </tr>
        </thead>

        <tbody id="location-table-body"></tbody>

    </table>

</div>

<h2 class="section-title">Flood Risk Warnings</h2>

<div id="alerts-container"></div>

<div class="disclaimer">
    <strong>Demonstration Notice:</strong>
    This prototype uses demonstration readings.
    Risk thresholds and map zones are illustrative and are not
    scientifically validated flood forecasts or official hazard
    boundaries. Charts and simulation use demonstration data,
    not live sensor readings. No destinations or routes shown
    are verified safe evacuation points. Follow official
    government warnings and local emergency instructions.
</div>

<footer>
    JalSathi AI | Student Hackathon Prototype
    <br>
    Smart Flood Monitoring and Early Warning System
</footer>

</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

const originalLocations = <?= $mapJson ?>;

let locations = JSON.parse(JSON.stringify(originalLocations));

let selectedLocationId = null;

const riskColors = {
    LOW: '#22c55e',
    MODERATE: '#facc15',
    HIGH: '#f97316',
    CRITICAL: '#ef4444'
};

const map = L.map('map').setView([26.72, 87.07], 10);

L.tileLayer(
    'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
    {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }
).addTo(map);

let mapLayers = [];
let markerLayers = {};

// RAINFALL CHART

const rainfallChart = new Chart(
    document.getElementById('rainfallChart'),
    {
        type: 'bar',

        data: {
            labels: locations.map(location => location.name),

            datasets: [{
                label: 'Rainfall (mm)',

                data: locations.map(location => location.rainfall),

                backgroundColor: '#42baff',

                borderRadius: 6
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    labels: {
                        color: '#e8f1fc'
                    }
                }
            },

            scales: {
                x: {
                    ticks: { color: '#c4d4e6' },
                    grid: { color: '#29415c' }
                },

                y: {
                    beginAtZero: true,
                    ticks: { color: '#c4d4e6' },
                    grid: { color: '#29415c' }
                }
            }
        }
    }
);

// WATER LEVEL CHART

const waterChart = new Chart(
    document.getElementById('waterChart'),
    {
        type: 'bar',

        data: {
            labels: locations.map(location => location.name),

            datasets: [{
                label: 'Water Level (m)',

                data: locations.map(location => location.water_level),

                backgroundColor: '#22c55e',

                borderRadius: 6
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    labels: {
                        color: '#e8f1fc'
                    }
                }
            },

            scales: {
                x: {
                    ticks: { color: '#c4d4e6' },
                    grid: { color: '#29415c' }
                },

                y: {
                    beginAtZero: true,
                    ticks: { color: '#c4d4e6' },
                    grid: { color: '#29415c' }
                }
            }
        }
    }
);

function calculateRisk(rainfall, waterLevel) {

    if (rainfall >= 100 || waterLevel >= 5) {
        return 'CRITICAL';
    }

    if (rainfall >= 70 || waterLevel >= 4) {
        return 'HIGH';
    }

    if (rainfall >= 40 || waterLevel >= 2.5) {
        return 'MODERATE';
    }

    return 'LOW';
}

function getWarning(risk) {

    const warnings = {

        LOW:
        'Conditions are within the low-risk demonstration range.',

        MODERATE:
        'Moderate demo risk detected. Continue monitoring.',

        HIGH:
        'High demo risk detected. Follow official local warnings.',

        CRITICAL:
        'Critical demo risk detected. Follow official emergency guidance.'
    };

    return warnings[risk];
}

// EVACUATION GUIDANCE

function updateGuidance(location) {

    const title = document.getElementById('guidance-title');

    const risk = document.getElementById('guidance-risk');

    const message = document.getElementById('guidance-message');

    const action = document.getElementById('guidance-action');

    title.textContent = 'Guidance: ' + location.name;

    risk.textContent =
        'Current demonstration risk: ' + location.risk_level;

    risk.style.color = riskColors[location.risk_level];

    const guidance = {

        LOW: {
            message:
                'The demonstration readings indicate a low risk level.',

            action:
                'Continue monitoring official weather and flood updates.'
        },

        MODERATE: {
            message:
                'The demonstration readings indicate a moderate risk level.',

            action:
                'Stay alert, monitor official warnings and prepare to follow local instructions.'
        },

        HIGH: {
            message:
                'The demonstration readings indicate a high risk level.',

            action:
                'Avoid flood-prone areas. Follow local authority instructions and prepare to move if instructed.'
        },

        CRITICAL: {
            message:
                'The demonstration readings indicate a critical risk level.',

            action:
                'Treat this as an urgent demonstration warning. Follow official evacuation instructions and do not enter floodwater.'
        }

    };

    message.textContent = guidance[location.risk_level].message;

    action.textContent = guidance[location.risk_level].action;
}

// LOCATION DETAILS

function selectLocation(location) {

    selectedLocationId = location.id;

    document.getElementById('detail-name').textContent =
        location.name;

    document.getElementById('detail-rainfall').textContent =
        'Rainfall: ' + location.rainfall.toFixed(2) + ' mm';

    document.getElementById('detail-water').textContent =
        'Water Level: ' + location.water_level.toFixed(2) + ' m';

    const riskElement = document.getElementById('detail-risk');

    riskElement.textContent =
        'Risk Level: ' + location.risk_level;

    riskElement.style.color =
        riskColors[location.risk_level];

    document.getElementById('detail-warning').textContent =
        'Warning: ' + getWarning(location.risk_level);

    document.querySelectorAll(
        '.location-table tbody tr'
    ).forEach(row => {

        row.classList.toggle(
            'selected-row',
            Number(row.dataset.locationId) === location.id
        );

    });

    updateGuidance(location);
}

// STATISTICS

function updateStatistics() {

    const counts = {
        LOW: 0,
        MODERATE: 0,
        HIGH: 0,
        CRITICAL: 0
    };

    locations.forEach(location => {
        counts[location.risk_level]++;
    });

    document.getElementById('total-count').textContent =
        locations.length;

    document.getElementById('low-count').textContent =
        counts.LOW;

    document.getElementById('moderate-count').textContent =
        counts.MODERATE;

    document.getElementById('high-count').textContent =
        counts.HIGH;

    document.getElementById('critical-count').textContent =
        counts.CRITICAL;
}

// TABLE

function updateTable() {

    const tbody =
        document.getElementById('location-table-body');

    tbody.innerHTML = '';

    locations.forEach(location => {

        const row = document.createElement('tr');

        row.dataset.locationId = location.id;

        const nameCell = document.createElement('td');
        nameCell.textContent = location.name;

        const rainfallCell = document.createElement('td');
        rainfallCell.textContent =
            location.rainfall.toFixed(2) + ' mm';

        const waterCell = document.createElement('td');
        waterCell.textContent =
            location.water_level.toFixed(2) + ' m';

        const riskCell = document.createElement('td');
        riskCell.textContent = location.risk_level;

        riskCell.style.color =
            riskColors[location.risk_level];

        riskCell.style.fontWeight = 'bold';

        row.appendChild(nameCell);
        row.appendChild(rainfallCell);
        row.appendChild(waterCell);
        row.appendChild(riskCell);

        row.addEventListener('click', function() {

            selectLocation(location);

            map.setView(
                [location.latitude, location.longitude],
                13
            );

            if (markerLayers[location.id]) {
                markerLayers[location.id].openPopup();
            }

        });

        tbody.appendChild(row);

    });
}

// ALERTS

function updateAlerts() {

    const container =
        document.getElementById('alerts-container');

    container.innerHTML = '';

    const warningLocations = locations.filter(location =>
        location.risk_level === 'HIGH' ||
        location.risk_level === 'CRITICAL'
    );

    if (warningLocations.length === 0) {

        container.innerHTML =
            '<div class="card">No high-risk or critical demonstration warnings.</div>';

        return;
    }

    warningLocations.forEach(location => {

        const card = document.createElement('div');

        card.className = 'card alert-card';

        card.style.borderLeftColor =
            riskColors[location.risk_level];

        const heading = document.createElement('h3');

        heading.style.color =
            riskColors[location.risk_level];

        heading.textContent =
            location.risk_level + ' RISK — ' + location.name;

        const message = document.createElement('p');

        message.textContent =
            getWarning(location.risk_level);

        const water = document.createElement('p');

        water.textContent =
            'Water Level: ' + location.water_level.toFixed(2) + ' m';

        card.appendChild(heading);
        card.appendChild(message);
        card.appendChild(water);

        container.appendChild(card);

    });
}

// MAP

function updateMap() {

    mapLayers.forEach(layer => {
        map.removeLayer(layer);
    });

    mapLayers = [];
    markerLayers = {};

    locations.forEach(location => {

        const color =
            riskColors[location.risk_level];

        const radius = {
            LOW: 500,
            MODERATE: 800,
            HIGH: 1100,
            CRITICAL: 1400
        }[location.risk_level];

        const zone = L.circle(
            [location.latitude, location.longitude],
            {
                radius: radius,
                color: color,
                fillColor: color,
                fillOpacity: 0.16,
                weight: 2
            }
        ).addTo(map);

        const marker = L.circleMarker(
            [location.latitude, location.longitude],
            {
                radius: 9,
                color: '#ffffff',
                weight: 2,
                fillColor: color,
                fillOpacity: 1
            }
        ).addTo(map);

        marker.bindPopup(`
            <strong>${escapeHTML(location.name)}</strong><br>
            Rainfall: ${location.rainfall.toFixed(2)} mm<br>
            Water Level: ${location.water_level.toFixed(2)} m<br>
            Risk:
            <strong style="color:${color}">
                ${location.risk_level}
            </strong><br>
            ${escapeHTML(getWarning(location.risk_level))}
        `);

        marker.on('click', function() {
            selectLocation(location);
        });

        zone.on('click', function() {
            selectLocation(location);
            marker.openPopup();
        });

        mapLayers.push(zone, marker);

        markerLayers[location.id] = marker;

    });
}

// CHART UPDATE

function updateCharts() {

    rainfallChart.data.labels =
        locations.map(location => location.name);

    rainfallChart.data.datasets[0].data =
        locations.map(location => location.rainfall);

    waterChart.data.labels =
        locations.map(location => location.name);

    waterChart.data.datasets[0].data =
        locations.map(location => location.water_level);

    rainfallChart.update();

    waterChart.update();
}

// REFRESH EVERYTHING

function refreshDashboard() {

    updateStatistics();

    updateTable();

    updateAlerts();

    updateMap();

    updateCharts();

    if (locations.length > 0) {

        const selected = locations.find(
            location => location.id === selectedLocationId
        ) || locations[0];

        selectLocation(selected);

    }

}

// WATER LEVEL SIMULATION

function simulateWaterRise() {

    if (locations.length === 0) return;

    locations.forEach(location => {

        location.water_level += 0.8;

        location.risk_level = calculateRisk(
            location.rainfall,
            location.water_level
        );

    });

    refreshDashboard();

    const highestRisk =
        ['CRITICAL', 'HIGH', 'MODERATE', 'LOW'].find(risk =>
            locations.some(location =>
                location.risk_level === risk
            )
        );

    document.getElementById('simulation-status').textContent =
        'Simulation active: Water levels increased by 0.8 m. Highest demo risk: ' +
        highestRisk;

    alert(
        'JalSathi AI — DEMONSTRATION ALERT\n\n' +
        'Simulated water levels increased by 0.8 metres.\n' +
        'Highest calculated demo risk: ' + highestRisk +
        '\n\nThis is not a real flood warning.'
    );

}

// RESET

function resetSimulation() {

    locations =
        JSON.parse(JSON.stringify(originalLocations));

    document.getElementById('simulation-status').textContent =
        'Simulation reset. Original demonstration readings restored.';

    refreshDashboard();

}

// HTML ESCAPING

function escapeHTML(value) {

    return String(value).replace(/[&<>"']/g, function(char) {

        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[char];

    });

}

// INITIAL LOAD

refreshDashboard();

if (locations.length > 0) {

    map.fitBounds(
        locations.map(location => [
            location.latitude,
            location.longitude
        ]),
        { padding: [35, 35] }
    );

}

</script>

</body>
</html>
