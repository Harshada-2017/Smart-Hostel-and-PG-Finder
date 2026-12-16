
<?php

require_once "../config/db.php";

header("Content-Type: application/json");

// Fetch all owners and their property count
$sql = "SELECT
            o.owner_id,
            u.name AS owner_name,
            u.email,
            u.phone,
            o.address,
            COUNT(a.accommodation_id) AS total_properties
        FROM owner o
        INNER JOIN users u
            ON o.user_id = u.user_id
        LEFT JOIN accommodation a
            ON o.owner_id = a.owner_id
        GROUP BY
            o.owner_id,
            u.full_name,
            u.email,
            u.phone,
            o.address
        ORDER BY o.owner_id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to fetch owners."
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

mysqli_close($conn);

?>
