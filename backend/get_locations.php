<?php

include("../config/db.php");

// Fetch all Pune locations
$sql = "SELECT location_name FROM pune_locations ORDER BY location_name";

$result = mysqli_query($conn, $sql);

$locations = [];

while ($row = mysqli_fetch_assoc($result)) {
    $locations[] = $row["location_name"];
}

// Send locations in JSON format
header("Content-Type: application/json");

echo json_encode($locations);

?>