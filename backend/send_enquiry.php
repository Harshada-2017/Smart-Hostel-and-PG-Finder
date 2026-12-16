
<?php

session_start();

require_once "../config/db.php";

// Check whether student is logged in
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != 'student'
) {
    http_response_code(401);
    echo "Please login as a student.";
    exit();
}


// Accept only POST requests
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get student ID from session
    $user_id = $_SESSION['user_id'];

    // Get form values
    $accommodation_id = $_POST['accommodation_id'] ?? '';
    $message = trim($_POST['message'] ?? '');
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';


    // Check empty fields
    if (
        empty($accommodation_id) ||
        empty($message) ||
        empty($appointment_date) ||
        empty($appointment_time)
    ) {
        echo "Please fill in all enquiry details.";
        exit();
    }


    // Validate accommodation ID
    if (!filter_var($accommodation_id, FILTER_VALIDATE_INT) ||
        $accommodation_id <= 0) {

        echo "Invalid property selected.";
        exit();
    }


    // Insert enquiry into database
    $sql = "INSERT INTO enquiry
            (user_id, accommodation_id, message, appointment_date, appointment_time)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);


    if (!$stmt) {
        echo "Unable to prepare enquiry.";
        exit();
    }


    // Bind values
    $stmt->bind_param(
        "iisss",
        $user_id,
        $accommodation_id,
        $message,
        $appointment_date,
        $appointment_time
    );


    // Execute query
    if ($stmt->execute()) {

        echo "Enquiry sent successfully!";

    } else {

        echo "Error sending enquiry.";

    }


    // Close statement
    $stmt->close();

} else {

    echo "Invalid request.";

}


// Close database connection
$conn->close();

?>
