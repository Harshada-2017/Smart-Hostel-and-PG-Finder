
<?php

session_start();

header("Content-Type: application/json");

require_once "../config/db.php";

// =====================================
// CHECK OWNER LOGIN
// =====================================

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

    // =====================================
    // GET OWNER ID
    // =====================================

    $sql = "SELECT owner_id
            FROM owner
            WHERE user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $owner = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$owner) {
        throw new Exception("Owner profile not found.");
    }

    $owner_id = (int) $owner['owner_id'];


    // =====================================
    // DELETE PROPERTY
    // =====================================

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $data = json_decode(
            file_get_contents("php://input"),
            true
        );

        $accommodation_id = isset($data['accommodation_id'])
            ? (int) $data['accommodation_id']
            : 0;

        if ($accommodation_id <= 0) {
            throw new Exception("Invalid property ID.");
        }


        // Verify property belongs to logged-in owner.

        $sql = "SELECT accommodation_id
                FROM accommodation
                WHERE accommodation_id = ?
                AND owner_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $accommodation_id, $owner_id);
        $stmt->execute();

        $property = $stmt->get_result()->fetch_assoc();

        $stmt->close();

        if (!$property) {
            throw new Exception("Property not found.");
        }


        // =====================================
        // COLLECT IMAGE PATHS
        // =====================================

        $image_paths = [];


        // Get cover images.

        $sql = "SELECT image_url
                FROM listing
                WHERE accommodation_id = ?
                AND owner_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $accommodation_id, $owner_id);
        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {

            if (!empty($row['image_url'])) {
                $image_paths[] = $row['image_url'];
            }

        }

        $stmt->close();


        // Get additional images.

        $sql = "SELECT image_path
                FROM listing_images
                WHERE accommodation_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $accommodation_id);
        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {

            if (!empty($row['image_path'])) {
                $image_paths[] = $row['image_path'];
            }

        }

        $stmt->close();


        // =====================================
        // DELETE DATABASE RECORDS
        // =====================================

        $conn->begin_transaction();

        try {

            // Delete recommendation records.

            $sql = "DELETE FROM recommendation
                    WHERE accommodation_id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $accommodation_id);
            $stmt->execute();
            $stmt->close();


            // Delete additional image records.

            $sql = "DELETE FROM listing_images
                    WHERE accommodation_id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $accommodation_id);
            $stmt->execute();
            $stmt->close();


            // Delete listing records.

            $sql = "DELETE FROM listing
                    WHERE accommodation_id = ?
                    AND owner_id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $accommodation_id, $owner_id);
            $stmt->execute();
            $stmt->close();


            // Delete accommodation record.

            $sql = "DELETE FROM accommodation
                    WHERE accommodation_id = ?
                    AND owner_id = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $accommodation_id, $owner_id);
            $stmt->execute();

            if ($stmt->affected_rows !== 1) {
                throw new Exception("Property could not be deleted.");
            }

            $stmt->close();

            $conn->commit();

        } catch (Throwable $e) {

            $conn->rollback();

            throw $e;

        }


        // =====================================
        // DELETE UPLOADED IMAGE FILES
        // =====================================

        $upload_directory = realpath(
            __DIR__ . "/../uploads/properties"
        );

        if ($upload_directory !== false) {

            foreach (array_unique($image_paths) as $image_path) {

                $filename = basename(
                    str_replace("\\", "/", $image_path)
                );

                if (
                    $filename === "" ||
                    $filename === "." ||
                    $filename === ".."
                ) {
                    continue;
                }

                $file = $upload_directory .
                        DIRECTORY_SEPARATOR . $filename;

                if (is_file($file)) {
                    unlink($file);
                }

            }

        }


        echo json_encode([
            "success" => true,
            "message" => "Property deleted successfully."
        ]);

        exit();

    }


    // =====================================
    // CHECK REQUEST METHOD
    // =====================================

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {

        http_response_code(405);

        echo json_encode([
            "success" => false,
            "message" => "Invalid request method."
        ]);

        exit();

    }


    // =====================================
    // FETCH OWNER'S PROPERTIES
    // =====================================

    $sql = "SELECT

                a.accommodation_id,
                a.property_name,
                a.location,
                a.full_address,
                a.monthly_rent,
                a.room_type,
                a.availability,
                a.property_type,
                a.facilities,
                a.contact,

                l.listing_id,
                l.description,
                l.status,
                l.image_url

            FROM accommodation a

            LEFT JOIN listing l

                ON l.listing_id = (

                    SELECT MAX(l2.listing_id)

                    FROM listing l2

                    WHERE l2.accommodation_id = a.accommodation_id
                    AND l2.owner_id = a.owner_id

                )

            WHERE a.owner_id = ?

            ORDER BY a.accommodation_id DESC";


    $stmt = $conn->prepare($sql);

    $stmt->bind_param("i", $owner_id);

    $stmt->execute();

    $result = $stmt->get_result();

    $properties = [];


    // =====================================
    // FETCH PROPERTY DETAILS AND IMAGES
    // =====================================

    while ($row = $result->fetch_assoc()) {

        $accommodation_id = (int) $row['accommodation_id'];


        // Fetch additional images.

        $image_sql = "SELECT image_path

                      FROM listing_images

                      WHERE accommodation_id = ?";

        $image_stmt = $conn->prepare($image_sql);

        $image_stmt->bind_param("i", $accommodation_id);

        $image_stmt->execute();

        $image_result = $image_stmt->get_result();

        $images = [];

        while ($image = $image_result->fetch_assoc()) {

            if (!empty($image['image_path'])) {

                $images[] = $image['image_path'];

            }

        }

        $row['additional_images'] = $images;

        $properties[] = $row;

        $image_stmt->close();

    }

    $stmt->close();


    // =====================================
    // SEND RESPONSE TO JAVASCRIPT
    // =====================================

    echo json_encode([

        "success" => true,

        "properties" => $properties

    ]);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([

        "success" => false,

        "message" => "Unable to process your property request."

    ]);

}

?>

