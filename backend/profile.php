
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

    exit;

}


$userId = (int) $_SESSION['user_id'];

$role = strtolower(trim($_SESSION['role']));


// =====================================
// ALLOW ONLY STUDENT AND OWNER
// =====================================

if ($role !== "student" && $role !== "owner") {

    http_response_code(403);

    echo json_encode([
        "success" => false,
        "message" => "Access denied."
    ]);

    exit;

}


// =====================================
// LOAD PROFILE
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $sql = "SELECT user_id, name, email, phone, address, role,account_status
            FROM users
            WHERE user_id = ? AND LOWER(role) = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param("is", $userId, $role);

    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 0) {

        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Profile not found."
        ]);

        exit;

    }

    $user = $result->fetch_assoc();

    echo json_encode([
        "success" => true,
        "profile" => $user
    ]);

    exit;

}


// =====================================
// UPDATE PROFILE
// =====================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');

    $email = trim($_POST['email'] ?? '');

    $phone = trim($_POST['phone'] ?? '');

    $address = trim($_POST['address'] ?? '');


    // CHECK EMPTY REQUIRED FIELDS

    if ($name === '' || $email === '' || $phone === '') {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Please fill all the required fields."
        ]);

        exit;

    }


    // CHECK ADDRESS LENGTH

    if (strlen($address) > 255) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Address cannot exceed 255 characters."
        ]);

        exit;

    }


    // CHECK EMAIL FORMAT

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Please enter a valid email address."
        ]);

        exit;

    }


    // =====================================
    // CHECK DUPLICATE EMAIL
    // =====================================

    $checkSql = "SELECT user_id
                 FROM users
                 WHERE email = ? AND user_id != ?";

    $checkStmt = $conn->prepare($checkSql);

    $checkStmt->bind_param("si", $email, $userId);

    $checkStmt->execute();

    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {

        http_response_code(409);

        echo json_encode([
            "success" => false,
            "message" => "This email address is already registered."
        ]);

        exit;

    }


    // =====================================
    // UPDATE USER DETAILS
    // =====================================

    $sql = "UPDATE users
            SET name = ?, email = ?, phone = ?, address = ?
            WHERE user_id = ? AND LOWER(role) = ?";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ssssis",
        $name,
        $email,
        $phone,
        $address,
        $userId,
        $role
    );


    if ($stmt->execute()) {

        // UPDATE SESSION NAME

        $_SESSION['name'] = $name;


        // RETURN UPDATED PROFILE

        echo json_encode([
            "success" => true,
            "message" => "Profile updated successfully!",
            "profile" => [
                "name" => $name,
                "email" => $email,
                "phone" => $phone,
                "address" => $address,
                "role" => $role
            ]
        ]);

    }

    else {

        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Unable to update profile."
        ]);

    }

    exit;

}


// =====================================
// INVALID REQUEST
// =====================================

http_response_code(405);

echo json_encode([
    "success" => false,
    "message" => "Invalid request method."
]);

?>
