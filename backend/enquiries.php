
<?php
session_start();

require_once "../config/db.php";

// Send response in JSON format
header("Content-Type: application/json");

// Check whether owner is logged in
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'owner'
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login as an owner."
    ]);

    exit();
}

// Get logged-in user's ID from session
$user_id = $_SESSION['user_id'];

// Find the owner's ID
$sql = "SELECT owner_id FROM owner WHERE user_id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Database error."
    ]);
    exit();
}

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$owner = $result->fetch_assoc();

$stmt->close();

// Check whether owner record exists
if (!$owner) {
    http_response_code(404);

    echo json_encode([
        "success" => false,
        "message" => "Owner account not found."
    ]);

    exit();
}

$owner_id = $owner['owner_id'];

// Fetch enquiries belonging only to this owner
$sql = "SELECT
            e.enquiry_id,
            e.message,
            e.enquiry_date,
            e.appointment_date,
            e.appointment_time,
            e.status,
            u.name AS student_name,
            u.email AS student_email,
            u.phone AS student_phone,
            a.property_name

        FROM enquiry e

        JOIN users u
            ON e.user_id = u.user_id

        JOIN accommodation a
            ON e.accommodation_id = a.accommodation_id

        WHERE a.owner_id = ?

        ORDER BY e.enquiry_date DESC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to fetch enquiries."
    ]);

    exit();
}

$stmt->bind_param("i", $owner_id);
$stmt->execute();

$result = $stmt->get_result();

$enquiries = [];

while ($row = $result->fetch_assoc()) {
    $enquiries[] = $row;
}

$stmt->close();

// Send enquiries to JavaScript
echo json_encode([
    "success" => true,
    "data" => $enquiries
]);

?>
