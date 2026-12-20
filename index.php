
<?php
require_once "db.php";

// Calculate demonstration flood risk
function calculateRisk($rainfall, $waterLevel) {
    if ($rainfall >= 100 || $waterLevel >= 5) {
        return "CRITICAL";
    }

    if ($rainfall >= 70 || $waterLevel >= 4) {
        return "HIGH";
    }

    if ($rainfall >= 40 || $waterLevel >= 2.5) {
        return "MODERATE";
    }

    return "LOW";
}

// Automatic warning messages
$messages = [
    "LOW" => "Conditions are currently normal. Continue monitoring.",
    "MODERATE" => "Moderate flood risk detected. Stay alert and monitor local conditions.",
    "HIGH" => "High flood risk detected. Avoid vulnerable riverbank areas.",
    "CRITICAL" => "Critical flood risk detected. Follow official emergency instructions and move to safer ground."
];

// Fetch monitoring locations and latest readings
$sql = "SELECT l.name, l.latitude, l.longitude,
               r.rainfall, r.water_level, r.recorded_at
        FROM locations l
        LEFT JOIN readings r ON l.id = r.location_id
        WHERE r.id = (
            SELECT MAX(r2.id)
            FROM readings r2
            WHERE r2.location_id = l.id
        )
        ORDER BY l.id";

$result = $conn->query($sql);

$locations = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {

        $row['rainfall'] = (float)($row['rainfall'] ?? 0);
        $row['water_level'] = (float)($row['water_level'] ?? 0);

        $row['risk_level'] = calculateRisk(
            $row['rainfall'],
            $row['water_level']
        );

        $row['alert_message'] = $messages[$row['risk_level']];

        $locations[] = $row;
    }
}

// Dashboard statistics
$total = count($locations);
$high = 0;
$critical = 0;

foreach ($locations as $location) {
    if ($location['risk_level'] === 'HIGH') {
        $high++;
    }

    if ($location['risk_level'] === 'CRITICAL') {
        $critical++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>JalSathi AI | Flood Monitoring Dashboard</title>

<link rel="stylesheet"
href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: Arial, sans-serif;
    background: #071426;
    color: #eaf3ff;
}

header {
    padding: 24px 5%;
    background: #0d2039;
    border-bottom: 1px solid #1e4264;
}

header h1 {
    color: #42baff;
    font-size: 28px;
}

header p {
    color: #9eb5cc;
    margin-top: 7px;
}

main {
    padding: 30px 5%;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 18px;
    margin: 25px 0;
}

.card {
    background: #102641;
    border: 1px solid #214566;
    border-radius: 12px;
    padding: 22px;
}

.card p {
    color: #a9bfd4;
    margin-bottom: 12px;
}

.card h2 {
    font-size: 30px;
    color: #42baff;
}

.section-title {
    margin: 30px 0 16px;
}

#map {
    height: 450px;
    width: 100%;
    border-radius: 12px;
    border: 1px solid #214566;
    margin-bottom: 30px;
    z-index: 1;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: #102641;
    border-radius: 12px;
    overflow: hidden;
}

th, td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #214566;
}

th {
    color: #42baff;
}

.risk {
    font-weight: bold;
}

.LOW {
    color: #22c55e;
}

.MODERATE {
    color: #facc15;
}

.HIGH {
    color: #f97316;
}

.CRITICAL {
    color: #ff5c70;
}

.alert-card {
    background: #102641;
    border: 1px solid #214566;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 15px;
}

.note {
    margin-top: 18px;
    color: #a9bfd4;
    font-size: 13px;
    line-height: 1.6;
}

footer {
    padding: 25px 5%;
    color: #91a8bd;
}

@media(max-width: 650px) {
    main {
        overflow-x: auto;
    }

    table {
        min-width: 600px;
    }
}
</style>
</head>

<body>

<header>
    <h1>JalSathi AI</h1>
    <p>Smart Flood Monitoring & Early Warning System</p>
</header>

<main>

    <h2>Monitoring Dashboard</h2>

    <p style="color:#9eb5cc; margin-top:10px;">
        Selected monitoring points along the Koshi River, Nepal
    </p>

    <!-- Dashboard statistics -->

    <div class="stats">

        <div class="card">
            <p>Monitoring Locations</p>
            <h2><?= $total ?></h2>
        </div>

        <div class="card">
            <p>High Risk Locations</p>
            <h2><?= $high ?></h2>
        </div>

        <div class="card">
            <p>Critical Risk Locations</p>
            <h2><?= $critical ?></h2>
        </div>

    </div>

    <!-- Interactive map -->

    <h2 class="section-title">Koshi River Monitoring Map</h2>

    <div id="map"></div>
    <!-- Selected Location Details -->
<div class="card" id="location-details" style="margin-bottom:30px;">
    <h2 style="color:#42baff; margin-bottom:15px;">
        Location Details
    </h2>

    <p id="detail-name">Select a marker on the map.</p>

    <p id="detail-rainfall" style="margin-top:10px;"></p>
    <p id="detail-water" style="margin-top:10px;"></p>
    <p id="detail-risk" style="margin-top:10px;"></p>

    <p id="detail-warning" style="margin-top:12px; line-height:1.6;"></p>
</div>

    <!-- Monitoring data table -->

    <h2 class="section-title">Flood Monitoring Data</h2>

    <table>
        <tr>
            <th>Location</th>
            <th>Rainfall (mm)</th>
            <th>Water Level (m)</th>
            <th>Risk Level</th>
        </tr>

        <?php foreach ($locations as $location): ?>

        <tr>
            <td><?= htmlspecialchars($location['name']) ?></td>

            <td><?= number_format($location['rainfall'], 2) ?></td>

            <td><?= number_format($location['water_level'], 2) ?></td>

            <td class="risk <?= htmlspecialchars($location['risk_level']) ?>">
                <?= htmlspecialchars($location['risk_level']) ?>
            </td>
        </tr>

        <?php endforeach; ?>

    </table>

    <!-- Automatic warning panel -->

    <h2 class="section-title">Flood Early Warning Alerts</h2>

    <?php foreach ($locations as $location): ?>

    <div class="alert-card"
         style="border-left:5px solid
         <?= $location['risk_level'] === 'CRITICAL' ? '#ef4444' :
         ($location['risk_level'] === 'HIGH' ? '#f97316' :
         ($location['risk_level'] === 'MODERATE' ? '#facc15' : '#22c55e')) ?>;">

        <h3 class="<?= htmlspecialchars($location['risk_level']) ?>">
            <?= htmlspecialchars($location['risk_level']) ?> RISK
        </h3>

        <p>
            <strong>Location:</strong>
            <?= htmlspecialchars($location['name']) ?>
        </p>

        <p>
            <?= htmlspecialchars($location['alert_message']) ?>
        </p>

        <p class="note">
            Reading time:
            <?= htmlspecialchars($location['recorded_at'] ?? 'Not available') ?>
        </p>

    </div>

    <?php endforeach; ?>

    <p class="note">
        Demonstration notice: All readings and risk thresholds are
        illustrative prototype data. They are not live sensor readings,
        validated flood predictions or official emergency warnings.
    </p>

</main>

<footer>
    © 2026 JalSathi AI | Student Hackathon Prototype
</footer>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>

// Initialize map
const map = L.map('map').setView([26.72, 87.07], 10);

// OpenStreetMap layer
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);

// PHP data transferred to JavaScript
const locations = <?= json_encode(
    $locations,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?>;

// Marker colours
const colors = {
    LOW: '#22c55e',
    MODERATE: '#facc15',
    HIGH: '#f97316',
    CRITICAL: '#ef4444'
};

// Display monitoring locations
locations.forEach(location => {

    const color = colors[location.risk_level] || '#22c55e';

    const marker = L.circleMarker(
        [location.latitude, location.longitude],
        {
            radius: 10,
            color: color,
            fillColor: color,
            fillOpacity: 0.9,
            weight: 2
        }
    ).addTo(map);

    const popup = `
        <b>${location.name}</b><br>
        Rainfall: ${location.rainfall.toFixed(2)} mm<br>
        Water level: ${location.water_level.toFixed(2)} m<br>
        Risk: <b>${location.risk_level}</b><br>
        Warning: ${location.alert_message}
    `;

    marker.bindPopup(popup);

marker.on('click', function () {

    document.getElementById('detail-name').innerHTML =
        '<strong>Location:</strong> ' + location.name;

    document.getElementById('detail-rainfall').innerHTML =
        '<strong>Rainfall:</strong> ' + location.rainfall.toFixed(2) + ' mm';

    document.getElementById('detail-water').innerHTML =
        '<strong>Water Level:</strong> ' + location.water_level.toFixed(2) + ' m';

    const riskColors = {
    LOW: '#22c55e',
    MODERATE: '#facc15',
    HIGH: '#f97316',
    CRITICAL: '#ef4444'
};

document.getElementById('detail-risk').innerHTML =
    '<strong>Risk Level:</strong> <span style="color:' +
    riskColors[location.risk_level] + '; font-weight:bold;">' +
    location.risk_level + '</span>';

    document.getElementById('detail-warning').innerHTML =
        '<strong>Warning:</strong> ' + location.alert_message;

});

});

</script>

</body>
</html>
