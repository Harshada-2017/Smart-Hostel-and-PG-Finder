
<?php

require_once "../config/db.php";

header("Content-Type: application/json");

// Get owner ID from the URL
$owner_id = filter_input(INPUT_GET, "owner_id", FILTER_VALIDATE_INT);

// Validate owner ID
if (!$owner_id || $owner_id <= 0) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => "Invalid owner ID."
    ]);

    exit();
}

// Fetch selected owner's details
$sql = "SELECT
            o.owner_id,
            u.name AS owner_name,
            u.email,
            u.phone,
            o.address
        FROM owner o
        INNER JOIN users u
            ON o.user_id = u.user_id
        WHERE o.owner_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $owner_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$owner = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Check whether owner exists
if (!$owner) {
    http_response_code(404);

    echo json_encode([
        "success" => false,
        "message" => "Owner not found."
    ]);

    exit();
}

// Fetch all properties belonging to this owner
$sql = "SELECT
            a.*,
            (
                SELECT l.status
                FROM listing l
                WHERE l.accommodation_id = a.accommodation_id
                ORDER BY l.listing_id DESC
                LIMIT 1
            ) AS listing_status,
            COALESCE(
                (
                    SELECT l.image_url
                    FROM listing l
                    WHERE l.accommodation_id = a.accommodation_id
                    AND l.image_url IS NOT NULL
                    AND l.image_url != ''
                    ORDER BY l.listing_id DESC
                    LIMIT 1
                ),
                (
                    SELECT li.image_path
                    FROM listing_images li
                    WHERE li.accommodation_id = a.accommodation_id
                    LIMIT 1
                )
            ) AS property_image
        FROM accommodation a
        WHERE a.owner_id = ?
        ORDER BY a.accommodation_id DESC";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $owner_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$properties = [];

while ($row = mysqli_fetch_assoc($result)) {
    $properties[] = $row;
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

// Return owner and property details
echo json_encode([
    "success" => true,
    "owner" => $owner,
    "properties" => $properties
]);

?>
