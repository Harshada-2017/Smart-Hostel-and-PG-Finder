<?php

session_start();

header("Content-Type: application/json");

require_once "../config/db.php";


// =====================================
// CHECK LOGIN
// =====================================

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role'])
) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login first."
    ]);

    exit();
}


// =====================================
// CHECK REQUEST METHOD
// =====================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Invalid request."
    ]);

    exit();
}


// =====================================
// GET USER DETAILS
// =====================================

$user_id = $_SESSION['user_id'];

$role = $_SESSION['role'];

$password = $_POST['password'] ?? "";


// =====================================
// CHECK PASSWORD
// =====================================

if (empty($password)) {

    echo json_encode([
        "success" => false,
        "message" => "Please enter your password."
    ]);

    exit();
}


// =====================================
// FETCH USER PASSWORD
// =====================================

$sql = "SELECT password, account_status
        FROM users
        WHERE user_id = ? AND LOWER(role) = ?";

$stmt = $conn->prepare($sql);

$stmt->bind_param("is", $user_id, $role);

$stmt->execute();

$result = $stmt->get_result();

$user = $result->fetch_assoc();

$stmt->close();


// =====================================
// CHECK USER
// =====================================

if (!$user) {

    echo json_encode([
        "success" => false,
        "message" => "User account not found."
    ]);

    exit();
}


// =====================================
// VERIFY PASSWORD
// =====================================

if (!password_verify($password, $user['password'])) {

    echo json_encode([
        "success" => false,
        "message" => "Incorrect password."
    ]);

    exit();
}


// =====================================
// DEACTIVATE ACCOUNT
// =====================================

$sql = "UPDATE users
        SET account_status = 'Inactive'
        WHERE user_id = ?";

$stmt = $conn->prepare($sql);

$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {

    $stmt->close();

    // Logout user
    session_unset();

    session_destroy();

    echo json_encode([
        "success" => true,
        "message" => "Your account has been deactivated successfully."
    ]);

} else {

    $stmt->close();

    echo json_encode([
        "success" => false,
        "message" => "Unable to deactivate account."
    ]);
}

$conn->close();

?>