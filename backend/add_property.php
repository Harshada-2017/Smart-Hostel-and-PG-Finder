
<?php

session_start();

require_once "../config/db.php";

// =====================================
// CHECK OWNER LOGIN
// =====================================

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'owner'
) {
    header("Location: ../frontend/login.html");
    exit();
}

// =====================================
// CHECK POST REQUEST
// =====================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../Owner/add_property.html");
    exit();
}

$uploaded_files = [];
$conn->begin_transaction();

try {

    // =====================================
    // GET OWNER ID
    // =====================================

    $user_id = $_SESSION['user_id'];

    $stmt = $conn->prepare(
        "SELECT owner_id FROM owner WHERE user_id = ?"
    );

    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $owner_result = $stmt->get_result();

    if ($owner_result->num_rows === 0) {
        throw new Exception("Owner details not found.");
    }

    $owner = $owner_result->fetch_assoc();
    $owner_id = $owner['owner_id'];

    $stmt->close();

    // =====================================
    // GET FORM DATA
    // =====================================

    $accommodation_id = !empty($_POST['accommodation_id'])
        ? (int) $_POST['accommodation_id']
        : 0;

    $property_name = trim($_POST['property_name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $full_address = trim($_POST['full_address'] ?? '');
    $monthly_rent = trim($_POST['monthly_rent'] ?? '');
    $room_type = trim($_POST['room_type'] ?? '');
    $availability = trim($_POST['availability'] ?? '');
    $property_type = trim($_POST['property_type'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $description = trim($_POST['description'] ?? '');

    $facilities_array = $_POST['facilities'] ?? [];

    // =====================================
    // VALIDATE REQUIRED FIELDS
    // =====================================

    if (
        $property_name === '' ||
        $location === '' ||
        $full_address === '' ||
        $monthly_rent === '' ||
        $room_type === '' ||
        $availability === '' ||
        $property_type === '' ||
        $contact === '' ||
        $description === ''
    ) {
        throw new Exception("Please fill all required fields.");
    }

    if (
        !is_numeric($monthly_rent) ||
        !is_finite((float)$monthly_rent) ||
        (float)$monthly_rent <= 0
    ) {
        throw new Exception("Please enter a valid monthly rent.");
    }

    if (!preg_match('/^[7-9][0-9]{9}$/', $contact)) {
        throw new Exception("Please enter a valid 10-digit contact number and contact number should start with 7,8,9.");
    }

    if (!in_array($property_type, ['PG', 'Hostel'], true)) {
        throw new Exception("Invalid property type.");
    }

    if (!in_array($availability, ['Available', 'Full'], true)) {
        throw new Exception("Invalid availability.");
    }

    $allowed_facilities = [
        'Wi-Fi',
        'Meals',
        'Laundry',
        'AC',
        'Study Area'
    ];

    foreach ($facilities_array as $facility) {
        if (!in_array($facility, $allowed_facilities, true)) {
            throw new Exception("Invalid facility selected.");
        }
    }

    $facilities = implode(", ", $facilities_array);

    // =====================================
    // CHECK PROPERTY OWNERSHIP WHEN EDITING
    // =====================================

    $existing_property = null;
    $old_image_path = "";

    if ($accommodation_id > 0) {

        $stmt = $conn->prepare(
            "SELECT accommodation_id
             FROM accommodation
             WHERE accommodation_id = ? AND owner_id = ?"
        );

        $stmt->bind_param(
            "ii",
            $accommodation_id,
            $owner_id
        );

        $stmt->execute();

        $property_result = $stmt->get_result();

        if ($property_result->num_rows === 0) {
            throw new Exception("Property not found or access denied.");
        }

        $stmt->close();

        // =====================================
        // GET LATEST LISTING AND CHECK STATUS
        // =====================================

        $stmt = $conn->prepare(
            "SELECT listing_id, image_url, status
             FROM listing
             WHERE accommodation_id = ? AND owner_id = ?
             ORDER BY listing_id DESC
             LIMIT 1"
        );

        $stmt->bind_param(
            "ii",
            $accommodation_id,
            $owner_id
        );

        $stmt->execute();

        $listing_result = $stmt->get_result();
        $existing_property = $listing_result->fetch_assoc();

        $stmt->close();

        // =====================================
        // PREVENT EDITING REMOVED PROPERTY
        // =====================================

        if (
            $existing_property &&
            strtolower($existing_property['status']) === 'removed'
        ) {
            throw new Exception(
                "This property has been removed by the administrator. You cannot edit it."
            );
        }

        if ($existing_property) {
            $old_image_path = $existing_property['image_url'] ?? "";
        }
    }

    // =====================================
    // CHECK DUPLICATE PROPERTY
    // =====================================

    $sql = "SELECT accommodation_id
            FROM accommodation
            WHERE owner_id = ?
            AND LOWER(property_name) = LOWER(?)
            AND LOWER(full_address) = LOWER(?)";

    if ($accommodation_id > 0) {
        $sql .= " AND accommodation_id != ?";
    }

    $stmt = $conn->prepare($sql);

    if ($accommodation_id > 0) {
        $stmt->bind_param(
            "issi",
            $owner_id,
            $property_name,
            $full_address,
            $accommodation_id
        );
    } else {
        $stmt->bind_param(
            "iss",
            $owner_id,
            $property_name,
            $full_address
        );
    }

    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        throw new Exception("This property already exists.");
    }

    $stmt->close();

    // =====================================
    // VALIDATE COVER PHOTO
    // =====================================

    $image_path = $old_image_path;

    $upload_directory = "../uploads/properties/";

    $allowed_types = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    $cover_uploaded = isset($_FILES['cover_photo']) &&
        $_FILES['cover_photo']['error'] !== UPLOAD_ERR_NO_FILE;

    if ($accommodation_id === 0 && !$cover_uploaded) {
        throw new Exception("Please upload a cover photo.");
    }

    if (!is_dir($upload_directory)) {
        if (!mkdir($upload_directory, 0777, true)) {
            throw new Exception("Unable to create upload folder.");
        }
    }

    if ($cover_uploaded) {

        if ($_FILES['cover_photo']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("Cover photo upload failed.");
        }

        if ($_FILES['cover_photo']['size'] > 5 * 1024 * 1024) {
            throw new Exception("Cover photo must be less than 5 MB.");
        }

        $file_tmp = $_FILES['cover_photo']['tmp_name'];

        $mime_type = mime_content_type($file_tmp);

        if (!isset($allowed_types[$mime_type])) {
            throw new Exception("Only JPG, PNG and WEBP photos are allowed.");
        }

        $file_extension = $allowed_types[$mime_type];

        $file_name = "property_" .
                     bin2hex(random_bytes(16)) .
                     "." . $file_extension;

        $image_path = "uploads/properties/" . $file_name;

        $destination = $upload_directory . $file_name;

        if (!move_uploaded_file($file_tmp, $destination)) {
            throw new Exception("Unable to upload cover photo.");
        }

        $uploaded_files[] = $destination;
    }

    // =====================================
    // VALIDATE ADDITIONAL PHOTOS
    // =====================================

    $additional_uploads = [];

    if (
        isset($_FILES['additional_photos']) &&
        !empty($_FILES['additional_photos']['name'][0])
    ) {

        $total_photos = count($_FILES['additional_photos']['name']);

        if ($total_photos > 5) {
            throw new Exception("You can upload a maximum of 5 additional photos.");
        }

        for ($i = 0; $i < $total_photos; $i++) {

            if ($_FILES['additional_photos']['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($_FILES['additional_photos']['error'][$i] !== UPLOAD_ERR_OK) {
                throw new Exception("Additional photo upload failed.");
            }

            if ($_FILES['additional_photos']['size'][$i] > 5 * 1024 * 1024) {
                throw new Exception("Each additional photo must be less than 5 MB.");
            }

            $tmp_name = $_FILES['additional_photos']['tmp_name'][$i];

            $mime_type = mime_content_type($tmp_name);

            if (!isset($allowed_types[$mime_type])) {
                throw new Exception("Only JPG, PNG and WEBP photos are allowed.");
            }

            $additional_uploads[] = [
                'tmp_name' => $tmp_name,
                'extension' => $allowed_types[$mime_type]
            ];
        }
    }

    // =====================================
    // ADD OR UPDATE ACCOMMODATION
    // =====================================

    if ($accommodation_id === 0) {

        // ADD NEW PROPERTY

        $sql = "INSERT INTO accommodation
        (
            owner_id,
            property_name,
            location,
            room_type,
            monthly_rent,
            availability,
            full_address,
            property_type,
            facilities,
            contact
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "isssdsssss",
            $owner_id,
            $property_name,
            $location,
            $room_type,
            $monthly_rent,
            $availability,
            $full_address,
            $property_type,
            $facilities,
            $contact
        );

        $stmt->execute();

        $accommodation_id = $conn->insert_id;

        $stmt->close();

        // ADD NEW LISTING

        $sql = "INSERT INTO listing
        (
            title,
            description,
            image_url,
            status,
            created_date,
            owner_id,
            accommodation_id
        )
        VALUES (?, ?, ?, 'pending', NOW(), ?, ?)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "sssii",
            $property_name,
            $description,
            $image_path,
            $owner_id,
            $accommodation_id
        );

        $stmt->execute();

        $stmt->close();

        // SAVE COVER PHOTO

        $stmt = $conn->prepare(
            "INSERT INTO listing_images
             (accommodation_id, image_path)
             VALUES (?, ?)"
        );

        $stmt->bind_param(
            "is",
            $accommodation_id,
            $image_path
        );

        $stmt->execute();

        $stmt->close();

    } else {

        // UPDATE EXISTING PROPERTY

        $sql = "UPDATE accommodation
                SET property_name = ?,
                    location = ?,
                    room_type = ?,
                    monthly_rent = ?,
                    availability = ?,
                    full_address = ?,
                    property_type = ?,
                    facilities = ?,
                    contact = ?
                WHERE accommodation_id = ?
                AND owner_id = ?";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "sssdsssssii",
            $property_name,
            $location,
            $room_type,
            $monthly_rent,
            $availability,
            $full_address,
            $property_type,
            $facilities,
            $contact,
            $accommodation_id,
            $owner_id
        );

        $stmt->execute();

        $stmt->close();

        // UPDATE EXISTING LISTING

        if ($existing_property) {

            $listing_id = $existing_property['listing_id'];

            // REJECTED PROPERTY BECOMES PENDING AFTER UPDATE

            $sql = "UPDATE listing
                    SET title = ?,
                        description = ?,
                        image_url = ?,
                        status = CASE
                            WHEN status = 'Rejected' THEN 'Pending'
                            ELSE status
                        END
                    WHERE listing_id = ?
                    AND owner_id = ?";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "sssii",
                $property_name,
                $description,
                $image_path,
                $listing_id,
                $owner_id
            );

            $stmt->execute();

            $stmt->close();

        } else {

            // CREATE LISTING IF IT DOES NOT EXIST

            $sql = "INSERT INTO listing
            (
                title,
                description,
                image_url,
                status,
                created_date,
                owner_id,
                accommodation_id
            )
            VALUES (?, ?, ?, 'pending', NOW(), ?, ?)";

            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "sssii",
                $property_name,
                $description,
                $image_path,
                $owner_id,
                $accommodation_id
            );

            $stmt->execute();

            $stmt->close();
        }

        // UPDATE COVER PHOTO PATH IF A NEW PHOTO WAS UPLOADED

        if ($cover_uploaded) {

            $stmt = $conn->prepare(
                "UPDATE listing_images
                 SET image_path = ?
                 WHERE accommodation_id = ?
                 AND image_path = ?"
            );

            $stmt->bind_param(
                "sis",
                $image_path,
                $accommodation_id,
                $old_image_path
            );

            $stmt->execute();

            $updated_rows = $stmt->affected_rows;

            $stmt->close();

            if ($updated_rows === 0) {

                $stmt = $conn->prepare(
                    "INSERT INTO listing_images
                     (accommodation_id, image_path)
                     VALUES (?, ?)"
                );

                $stmt->bind_param(
                    "is",
                    $accommodation_id,
                    $image_path
                );

                $stmt->execute();

                $stmt->close();
            }
        }
    }

    // =====================================
    // SAVE ADDITIONAL PHOTOS
    // =====================================

    foreach ($additional_uploads as $photo) {

        $extra_file_name = "property_" .
                           bin2hex(random_bytes(16)) .
                           "." . $photo['extension'];

        $extra_image_path = "uploads/properties/" . $extra_file_name;

        $extra_destination = $upload_directory . $extra_file_name;

        if (!move_uploaded_file(
            $photo['tmp_name'],
            $extra_destination
        )) {
            throw new Exception("Additional photo upload failed.");
        }

        $uploaded_files[] = $extra_destination;

        $stmt = $conn->prepare(
            "INSERT INTO listing_images
             (accommodation_id, image_path)
             VALUES (?, ?)"
        );

        $stmt->bind_param(
            "is",
            $accommodation_id,
            $extra_image_path
        );

        $stmt->execute();

        $stmt->close();
    }

    // =====================================
    // COMMIT DATABASE CHANGES
    // =====================================

    $conn->commit();

    // =====================================
    // DELETE OLD COVER PHOTO AFTER SUCCESSFUL UPDATE
    // =====================================

    if (
        $accommodation_id > 0 &&
        $cover_uploaded &&
        !empty($old_image_path)
    ) {

        $old_file = "../" . $old_image_path;

        if (file_exists($old_file)) {
            unlink($old_file);
        }
    }

    // =====================================
    // REDIRECT AFTER SUCCESS
    // =====================================

    header("Location: ../frontend/my_properties.html?success=1");
    exit();

} catch (Throwable $e) {

    // Undo database changes
    $conn->rollback();

    // Remove newly uploaded photos if saving failed
    foreach ($uploaded_files as $file) {

        if (file_exists($file)) {
            unlink($file);
        }
    }

    die("Property could not be saved: " . htmlspecialchars($e->getMessage()));
}

?>
