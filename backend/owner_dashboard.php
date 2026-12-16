
<?php

session_start();

header("Content-Type: application/json");

require_once "../config/db.php";

// Check owner login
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

try {

    $user_id = (int) $_SESSION['user_id'];

    // Get owner details
    $sql = "SELECT owner_id, owner_name
            FROM owner
            WHERE user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $owner = $stmt->get_result()->fetch_assoc();

    if (!$owner) {
        throw new Exception("Owner profile not found.");
    }

    $owner_id = (int) $owner['owner_id'];
    $owner_name = $owner['owner_name'];

    // Total properties
    $sql = "SELECT COUNT(*) AS total
            FROM accommodation
            WHERE owner_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $owner_id);
    $stmt->execute();

    $total_properties = (int) $stmt->get_result()->fetch_assoc()['total'];

    // Total listings
    $sql = "SELECT COUNT(*) AS total
            FROM listing
            WHERE owner_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $owner_id);
    $stmt->execute();

    $total_listings = (int) $stmt->get_result()->fetch_assoc()['total'];

    // Active listings
    $sql = "SELECT COUNT(*) AS total
            FROM listing
            WHERE owner_id = ?
            AND LOWER(status) IN ('active', 'approved')";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $owner_id);
    $stmt->execute();

    $active_listings = (int) $stmt->get_result()->fetch_assoc()['total'];

    // Pending listings
    $sql = "SELECT COUNT(*) AS total
            FROM listing
            WHERE owner_id = ?
            AND LOWER(status) = 'pending'";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $owner_id);
    $stmt->execute();

    $pending_listings = (int) $stmt->get_result()->fetch_assoc()['total'];

    // Recent properties
    $sql = "SELECT
                a.accommodation_id,
                a.property_name,
                a.location,
                a.monthly_rent,
                a.availability AS availability,
                a.property_type,
                l.status
            FROM accommodation a
            LEFT JOIN listing l
                ON a.accommodation_id = l.accommodation_id
            WHERE a.owner_id = ?
            ORDER BY a.accommodation_id DESC
            LIMIT 5";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $owner_id);
    $stmt->execute();

    $result = $stmt->get_result();

    $recent_properties = [];

    while ($row = $result->fetch_assoc()) {
        $recent_properties[] = $row;
    }

    // Send data to frontend
    echo json_encode([
        "success" => true,
        "owner_name" => $owner_name,
        "total_properties" => $total_properties,
        "total_listings" => $total_listings,
        "active_listings" => $active_listings,
        "pending_listings" => $pending_listings,
        "recent_properties" => $recent_properties
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to load dashboard information."
    ]);

}

?>
