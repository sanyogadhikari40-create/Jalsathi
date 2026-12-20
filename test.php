<?php
require_once "db.php";

$sql = "SELECT * FROM locations";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>JalSathi AI - Database Test</title>
</head>
<body>

<h1>JalSathi AI Monitoring Locations</h1>

<?php
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<h3>" . htmlspecialchars($row['name']) . "</h3>";
        echo "Latitude: " . $row['latitude'] . "<br>";
        echo "Longitude: " . $row['longitude'] . "<hr>";
    }
} else {
    echo "No locations found.";
}
?>

</body>
</html>