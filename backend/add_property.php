
<?php
session_start();
require_once "../config/db.php";

// Check owner login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != 'owner'
) {
    header("Location: ../frontend/login.html");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user_id = $_SESSION['user_id'];

    // Get owner ID
    $sql = "SELECT owner_id FROM owner WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $owner = $result->fetch_assoc();

    if (!$owner) {
        die("Owner not found.");
    }

    $owner_id = $owner['owner_id'];

    // Get form details
    $property_name = trim($_POST['property_name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $full_address = trim($_POST['full_address'] ?? '');
    $monthly_rent = trim($_POST['monthly_rent'] ?? '');
    $room_type = trim($_POST['room_type'] ?? '');
    $availability = trim($_POST['availability'] ?? '');
    $property_type = trim($_POST['property_type'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Check required fields
    if (
        $property_name == '' ||
        $location == '' ||
        $full_address == '' ||
        $monthly_rent == '' ||
        $room_type == '' ||
        $availability == '' ||
        $property_type == '' ||
        $contact == '' ||
        $description == ''
    ) {
        die("Please fill in all required fields.");
    }

    // Check database column lengths
    if (
        strlen($property_name) > 100 ||
        strlen($location) > 100 ||
        strlen($room_type) > 50 ||
        strlen($availability) > 20 ||
        strlen($property_type) > 50 ||
        strlen($contact) > 15
    ) {
        die("One or more fields are too long.");
    }

    // Validate property type
    $allowed_property_types = ["PG", "Hostel"];

    if (!in_array($property_type, $allowed_property_types, true)) {
        die("Invalid property type.");
    }

    // Validate rent
    if (
        !is_numeric($monthly_rent) ||
        !is_finite((float)$monthly_rent) ||
        (float)$monthly_rent <= 0 ||
        (float)$monthly_rent > 99999999.99
    ) {
        die("Please enter a valid rent amount.");
    }

    // Validate contact number
    $contact = preg_replace('/[\s-]/', '', $contact);

    if (!preg_match('/^\+?[0-9]{10,15}$/', $contact)) {
        die("Please enter a valid contact number.");
    }

    // Validate facilities
    $allowed_facilities = [
        "Wi-Fi",
        "Meals",
        "Laundry",
        "AC",
        "Study Area"
    ];

    $selected_facilities = $_POST['facilities'] ?? [];

    if (!is_array($selected_facilities)) {
        die("Invalid facilities selection.");
    }

    foreach ($selected_facilities as $facility) {
        if (!in_array($facility, $allowed_facilities, true)) {
            die("Invalid facility selected.");
        }
    }

    $facilities = implode(", ", array_unique($selected_facilities));

    // Check duplicate property for the same owner
    $sql = "SELECT accommodation_id
            FROM accommodation
            WHERE owner_id = ?
            AND LOWER(property_name) = LOWER(?)
            AND LOWER(full_address) = LOWER(?)";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "iss",
        $owner_id,
        $property_name,
        $full_address
    );

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        die("You have already added this property at this address.");
    }

    // Allowed image types
    $allowed_types = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    // Check cover photo
    if (
        !isset($_FILES['cover_photo']) ||
        $_FILES['cover_photo']['error'] == UPLOAD_ERR_NO_FILE
    ) {
        die("Please upload a cover photo.");
    }

    if ($_FILES['cover_photo']['error'] != UPLOAD_ERR_OK) {
        die("There was an error uploading the cover photo.");
    }

    if (
        $_FILES['cover_photo']['size'] <= 0 ||
        $_FILES['cover_photo']['size'] > 5 * 1024 * 1024
    ) {
        die("Cover photo must not exceed 5 MB.");
    }

    // Check actual cover photo type
    $file_info = finfo_open(FILEINFO_MIME_TYPE);

    if ($file_info === false) {
        die("Could not check the uploaded image.");
    }

    $file_type = finfo_file(
        $file_info,
        $_FILES['cover_photo']['tmp_name']
    );

    finfo_close($file_info);

    if (!isset($allowed_types[$file_type])) {
        die("Only JPG, PNG and WEBP images are allowed.");
    }

    // Prepare additional photos
    $additional_uploads = [];
    $additional_files = $_FILES['additional_photos'] ?? null;

    if (
        $additional_files !== null &&
        isset($additional_files['name']) &&
        is_array($additional_files['name'])
    ) {
        $total_photos = count($additional_files['name']);

        if ($total_photos > 5) {
            die("You can upload a maximum of 5 additional photos.");
        }

        for ($i = 0; $i < $total_photos; $i++) {

            // Ignore empty file selections
            if ($additional_files['error'][$i] == UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ($additional_files['error'][$i] != UPLOAD_ERR_OK) {
                die("There was an error uploading an additional photo.");
            }

            // Check additional photo size
            if (
                $additional_files['size'][$i] <= 0 ||
                $additional_files['size'][$i] > 5 * 1024 * 1024
            ) {
                die("Each additional photo must not exceed 5 MB.");
            }

            // Check actual image type
            $file_info = finfo_open(FILEINFO_MIME_TYPE);

            if ($file_info === false) {
                die("Could not check an additional photo.");
            }

            $extra_type = finfo_file(
                $file_info,
                $additional_files['tmp_name'][$i]
            );

            finfo_close($file_info);

            if (!isset($allowed_types[$extra_type])) {
                die("Only JPG, PNG and WEBP images are allowed.");
            }

            // Store validated photo information
            $additional_uploads[] = [
                'tmp_name' => $additional_files['tmp_name'][$i],
                'extension' => $allowed_types[$extra_type]
            ];
        }
    }

    // Start database transaction
    $uploaded_files = [];

    try {

        $conn->begin_transaction();

        // Create upload folder if it does not exist
        $upload_folder = "../uploads/properties/";

        if (!is_dir($upload_folder)) {
            if (!mkdir($upload_folder, 0755, true)) {
                throw new Exception("Upload folder could not be created.");
            }
        }

        // Generate unique cover photo name
        $file_name = "property_" .
                     bin2hex(random_bytes(16)) .
                     "." . $allowed_types[$file_type];

        $image_path = "uploads/properties/" . $file_name;
        $uploaded_file = "../" . $image_path;

        // Move cover photo
        if (!move_uploaded_file(
            $_FILES['cover_photo']['tmp_name'],
            $uploaded_file
        )) {
            throw new Exception("Cover photo upload failed.");
        }

        $uploaded_files[] = $uploaded_file;

        // Save accommodation details
        $sql = "INSERT INTO accommodation
        (
            owner_id,
            property_name,
            location,
            room_type,
            monthly_rent,
            availabililty,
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

        // Save listing details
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

        // Save cover photo path in listing_images
        $sql = "INSERT INTO listing_images
        (accommodation_id, image_path)
        VALUES (?, ?)";

        $stmt = $conn->prepare($sql);

        $stmt->bind_param(
            "is",
            $accommodation_id,
            $image_path
        );

        $stmt->execute();

        // Save each additional photo
        foreach ($additional_uploads as $photo) {

            // Generate a unique photo name
            $extra_file_name = "property_" .
                               bin2hex(random_bytes(16)) .
                               "." . $photo['extension'];

            $extra_image_path = "uploads/properties/" . $extra_file_name;
            $extra_uploaded_file = "../" . $extra_image_path;

            // Move additional photo
            if (!move_uploaded_file(
                $photo['tmp_name'],
                $extra_uploaded_file
            )) {
                throw new Exception("Additional photo upload failed.");
            }

            $uploaded_files[] = $extra_uploaded_file;

            // Save additional photo path in listing_images
            $stmt = $conn->prepare($sql);

            $stmt->bind_param(
                "is",
                $accommodation_id,
                $extra_image_path
            );

            $stmt->execute();
        }

        // Save all database changes
        $conn->commit();

        // Return to owner dashboard
        header("Location: ../frontend/owner_dashboard.html?success=1");
        exit();

    } catch (Throwable $e) {

        // Undo database changes
        $conn->rollback();

        // Remove all uploaded photos if saving failed
        foreach ($uploaded_files as $file) {
            if (file_exists($file)) {
                unlink($file);
            }
        }

        die("Property could not be saved. Please try again.");
    }
}
?>
