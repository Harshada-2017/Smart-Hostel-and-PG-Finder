
<?php

session_start();

header("Content-Type: application/json");

// Check whether student is logged in
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != 'student'
) {
    http_response_code(401);

    echo json_encode([
        "error" => "Please login first."
    ]);

    exit();
}

include("../config/db.php");

// Get filter values sent by JavaScript
$location = trim($_POST["location"] ?? "");
$property_types = $_POST["property_type"] ?? [];
$room_type = trim($_POST["room_type"] ?? "");
$facilities = $_POST["facilities"] ?? [];

// Make sure checkbox values are arrays
if (!is_array($property_types)) {
    $property_types = [];
}

if (!is_array($facilities)) {
    $facilities = [];
}

// Base query: fetch approved and available properties
$sql = "SELECT DISTINCT
            a.accommodation_id,
            a.property_name,
            a.location,
            a.full_address,
            a.property_type,
            a.room_type,
            a.monthly_rent,
            a.availability,
            a.facilities,
            a.contact,
            COALESCE(
                NULLIF(l.image_url, ''),
                (
                    SELECT li.image_path
                    FROM listing_images li
                    WHERE li.accommodation_id = a.accommodation_id
                    LIMIT 1
                )
            ) AS property_image

        FROM accommodation a

        INNER JOIN listing l
        ON a.accommodation_id = l.accommodation_id

        WHERE LOWER(l.status) = 'approved'
        AND a.availability IN ('Available', 'Limited')";

$params = [];
$types = "";

// Location filter
if ($location !== "") {

    $sql .= " AND a.location LIKE ?";

    $params[] = "%" . $location . "%";
    $types .= "s";
}

// PG / Hostel filter
if (!empty($property_types)) {

    $placeholders = implode(
        ",",
        array_fill(0, count($property_types), "?")
    );

    $sql .= " AND a.property_type IN ($placeholders)";

    foreach ($property_types as $type) {

        $params[] = $type;
        $types .= "s";

    }
}

// Room type filter
if ($room_type !== "") {

    $sql .= " AND a.room_type = ?";

    $params[] = $room_type;
    $types .= "s";
}

// Facilities filter
foreach ($facilities as $facility) {

    $sql .= " AND a.facilities LIKE ?";

    $params[] = "%" . $facility . "%";
    $types .= "s";
}

// Show latest properties first
$sql .= " ORDER BY a.accommodation_id DESC";

// Prepare query
$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {

    http_response_code(500);

    echo json_encode([
        "error" => "Query preparation failed."
    ]);

    exit();

}

// Bind filter values
if (!empty($params)) {

    $bind_params = [$types];

    foreach ($params as $key => $value) {
        $bind_params[] = &$params[$key];
    }

    call_user_func_array(
        "mysqli_stmt_bind_param",
        array_merge([$stmt], $bind_params)
    );

}

// Execute query
mysqli_stmt_execute($stmt);

// Get results
$result = mysqli_stmt_get_result($stmt);

$properties = [];

// Store properties in an array
while ($row = mysqli_fetch_assoc($result)) {

    $properties[] = $row;

}

// Send results in JSON format
echo json_encode($properties);

// Close connections
mysqli_stmt_close($stmt);
mysqli_close($conn);

?>
