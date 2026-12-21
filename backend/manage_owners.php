
<?php

session_start();

header("Content-Type: application/json");

require_once "../config/db.php";


// =====================================
// CHECK ADMIN LOGIN
// =====================================

if (!isset($_SESSION['admin_id'])) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Admin login required."
    ]);

    exit();
}


// =====================================
// DELETE OWNER - POST REQUEST
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $owner_id = isset($_POST['owner_id'])
        ? (int) $_POST['owner_id']
        : 0;

    $admin_id = (int) $_SESSION['admin_id'];

    if ($owner_id <= 0) {

        echo json_encode([
            "success" => false,
            "message" => "Invalid owner ID."
        ]);

        exit();
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {

        $conn->begin_transaction();


        // Find owner and linked user

        $stmt = $conn->prepare(
            "SELECT user_id FROM owner WHERE owner_id = ?"
        );

        $stmt->bind_param("i", $owner_id);

        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 0) {

            throw new Exception("Owner not found.");

        }

        $owner = $result->fetch_assoc();

        $user_id = (int) $owner['user_id'];

        $stmt->close();


        if ($user_id <= 0) {

            throw new Exception("Owner account link not found.");

        }


        // Mark owner account as Deleted

        $stmt = $conn->prepare(
            "UPDATE users
             SET account_status = 'Deleted'
             WHERE user_id = ?"
        );

        $stmt->bind_param("i", $user_id);

        $stmt->execute();

        $stmt->close();


        // Mark all owner's properties as Removed

        $stmt = $conn->prepare(
            "UPDATE listing
             SET status = 'Removed',
                 admin_id = ?
             WHERE owner_id = ?"
        );

        $stmt->bind_param("ii", $admin_id, $owner_id);

        $stmt->execute();

        $stmt->close();


        // Save changes

        $conn->commit();


        echo json_encode([
            "success" => true,
            "message" => "Owner account deleted successfully. Their properties have been removed, and student enquiry and saved-property history has been preserved."
        ]);

        exit();

    } catch (Exception $e) {

        $conn->rollback();

        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Unable to delete owner. " . $e->getMessage()
        ]);

        exit();

    }
}


// =====================================
// LOAD OWNERS - GET REQUEST
// =====================================

if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $sql = "SELECT
                o.owner_id,
                o.owner_name,
                o.email,
                o.phone,
                COALESCE(NULLIF(u.address, ''), o.address) AS address,
                u.created_at,
                COALESCE(u.account_status, 'Unknown') AS account_status
            FROM owner o
            LEFT JOIN users u
                ON o.user_id = u.user_id
            WHERE COALESCE(u.account_status, 'Unknown') <> 'Deleted'
            ORDER BY o.owner_id DESC";

    $result = mysqli_query($conn, $sql);

    if (!$result) {

        http_response_code(500);

        echo json_encode([
            "success" => false,
            "message" => "Unable to fetch owner details."
        ]);

        exit();
    }


    $owners = [];

    while ($row = mysqli_fetch_assoc($result)) {

        $owners[] = $row;

    }


    echo json_encode([
        "success" => true,
        "owners" => $owners
    ]);

    exit();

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
