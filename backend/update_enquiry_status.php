
<?php
session_start();
require_once "../config/db.php";

header("Content-Type: application/json");

// Function to send JSON response
function sendResponse($success, $message, $code = 200) {
    http_response_code($code);

    echo json_encode([
        "success" => $success,
        "message" => $message
    ]);

    exit();
}

// 1. Check owner login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'owner'
) {
    sendResponse(false, "Please login as an owner.", 401);
}

// 2. Accept only POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendResponse(false, "Invalid request method.", 405);
}

// 3. Validate enquiry ID
$enquiry_id = filter_var(
    $_POST['enquiry_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$enquiry_id || $enquiry_id <= 0) {
    sendResponse(false, "Invalid enquiry ID.", 400);
}

// 4. Validate requested status
$status = $_POST['status'] ?? '';

if (!in_array($status, ['Accepted', 'Rejected'], true)) {
    sendResponse(false, "Invalid status.", 400);
}

// 5. Get logged-in user's ID
$user_id = $_SESSION['user_id'];

// 6. Find owner's ID
$sql = "SELECT owner_id FROM owner WHERE user_id = ?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    sendResponse(false, "Database error.", 500);
}

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$owner = $result->fetch_assoc();

$stmt->close();

if (!$owner) {
    sendResponse(false, "Owner account not found.", 404);
}

$owner_id = $owner['owner_id'];

// 7. Update only this owner's Pending enquiry
$sql = "UPDATE enquiry e
        JOIN accommodation a
        ON e.accommodation_id = a.accommodation_id
        SET e.status = ?
        WHERE e.enquiry_id = ?
        AND a.owner_id = ?
        AND e.status = 'Pending'";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    sendResponse(false, "Database error.", 500);
}

$stmt->bind_param("sii", $status, $enquiry_id, $owner_id);

if (!$stmt->execute()) {
    $stmt->close();
    sendResponse(false, "Unable to update enquiry.", 500);
}

// 8. Check whether a row was updated
if ($stmt->affected_rows === 0) {
    $stmt->close();

    sendResponse(
        false,
        "Enquiry not found, already processed, or access denied.",
        409
    );
}

$stmt->close();

// 9. Send success response
sendResponse(true, "Enquiry status updated successfully.");

?>
