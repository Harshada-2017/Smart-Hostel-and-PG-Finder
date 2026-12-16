
<?php
session_start();

header("Content-Type: application/json");

include "../config/db.php";

// Check whether student is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);

    exit();
}

// Get selected location
$location = isset($_GET['location']) ? trim($_GET['location']) : "";

// Fetch approved and available properties
$sql = "SELECT
            a.accommodation_id,
            a.property_name,
            a.location,
            a.room_type,
            a.monthly_rent,
            a.availability,
            a.property_type,
            a.facilities,
            a.contact,
            l.description,
            l.image_url
        FROM accommodation a
        INNER JOIN listing l
        ON a.accommodation_id = l.accommodation_id
        WHERE l.status = 'approved'
        AND a.availability IN ('Available', 'Limited')";

if ($location != "") {
    $sql .= " AND a.location LIKE ?";
}

$stmt = $conn->prepare($sql);

if ($location != "") {
    $searchLocation = "%" . $location . "%";
    $stmt->bind_param("s", $searchLocation);
}

// Execute query
$stmt->execute();

$result = $stmt->get_result();

$properties = [];

// Store properties in an array
while ($row = $result->fetch_assoc()) {
    $properties[] = $row;
}

// Send data in JSON format
echo json_encode([
    "success" => true,
    "student_name" => $_SESSION['name'],
    "properties" => $properties
]);

$stmt->close();
$conn->close();
?>
