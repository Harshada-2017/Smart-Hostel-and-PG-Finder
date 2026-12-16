
<?php

require_once __DIR__ . "/../config/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// Redirect back with a specific field error
function registrationError($field, $message, $name, $email, $phone, $role) {

    $url = "../frontend/registration.html?" . http_build_query([
        "field" => $field,
        "error" => $message,
        "name" => $name,
        "email" => $email,
        "phone" => $phone,
        "role" => $role
    ]);

    header("Location: " . $url);
    exit();
}


// Accept only POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../frontend/registration.html");
    exit();
}


// Get form values
$name = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$role = $_POST["role"] ?? "";
$password = $_POST["password"] ?? "";
$confirm_password = $_POST["confirm_password"] ?? "";


// Check empty fields
if ($role === "") {
    registrationError("role", "Please select your role.", $name, $email, $phone, $role);
}

if ($name === "") {
    registrationError("name", "Please enter your full name.", $name, $email, $phone, $role);
}

if ($email === "") {
    registrationError("email", "Please enter your email address.", $name, $email, $phone, $role);
}

if ($phone === "") {
    registrationError("phone", "Please enter your phone number.", $name, $email, $phone, $role);
}

if ($password === "") {
    registrationError("password", "Please enter a password.", $name, $email, $phone, $role);
}

if ($confirm_password === "") {
    registrationError("confirm_password", "Please confirm your password.", $name, $email, $phone, $role);
}


// Validate role
if ($role !== "student" && $role !== "owner") {
    registrationError("role", "Please select Student or Owner.", $name, $email, $phone, $role);
}


// Validate name
if (strlen($name) < 2 || strlen($name) > 100) {
    registrationError("name", "Name must contain 2 to 100 characters.", $name, $email, $phone, $role);
}

if (!preg_match("/^[A-Za-z ]+$/", $name)) {
    registrationError("name", "Name can contain only letters and spaces.", $name, $email, $phone, $role);
}

if (!ctype_upper($name[0])) {
    registrationError("name", "Your name must start with a capital letter.", $name, $email, $phone, $role);
}


// Validate email
if (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    registrationError("email", "Please enter a valid email address.", $name, $email, $phone, $role);
}


// Validate phone
if (!preg_match("/^[0-9]{10}$/", $phone)) {
    registrationError("phone", "Phone number must contain exactly 10 digits.", $name, $email, $phone, $role);
}

if (!preg_match("/^[6-9]/", $phone)) {
    registrationError("phone", "Phone number must start with 6, 7, 8 or 9.", $name, $email, $phone, $role);
}


// Validate password length
if (strlen($password) < 8) {
    registrationError("password", "Password must contain at least 8 characters.", $name, $email, $phone, $role);
}


// Check uppercase letter
if (!preg_match("/[A-Z]/", $password)) {
    registrationError("password", "Password must contain an uppercase letter.", $name, $email, $phone, $role);
}


// Check lowercase letter
if (!preg_match("/[a-z]/", $password)) {
    registrationError("password", "Password must contain a lowercase letter.", $name, $email, $phone, $role);
}


// Check number
if (!preg_match("/[0-9]/", $password)) {
    registrationError("password", "Password must contain a number.", $name, $email, $phone, $role);
}


// Check special character
if (!preg_match("/[^A-Za-z0-9]/", $password)) {
    registrationError("password", "Password must contain a special character.", $name, $email, $phone, $role);
}


// Check confirm password
if ($password !== $confirm_password) {
    registrationError("confirm_password", "Passwords do not match.", $name, $email, $phone, $role);
}


// Database operations
$transactionStarted = false;

try {

    // Check whether email already exists
    $check_sql = "SELECT user_id FROM users WHERE email = ?";
    $check_stmt = mysqli_prepare($conn, $check_sql);

    mysqli_stmt_bind_param($check_stmt, "s", $email);
    mysqli_stmt_execute($check_stmt);

    $check_result = mysqli_stmt_get_result($check_stmt);

    if (mysqli_num_rows($check_result) > 0) {

        mysqli_stmt_close($check_stmt);

        registrationError(
            "email",
            "This email is already registered.",
            $name, $email, $phone, $role
        );
    }

    mysqli_stmt_close($check_stmt);


    // Hash password securely
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);


    // Start transaction
    mysqli_begin_transaction($conn);
    $transactionStarted = true;


    // Insert into users table
    $user_sql = "INSERT INTO users
                 (name, email, phone, role, password)
                 VALUES (?, ?, ?, ?, ?)";

    $user_stmt = mysqli_prepare($conn, $user_sql);

    mysqli_stmt_bind_param(
        $user_stmt,
        "sssss",
        $name,
        $email,
        $phone,
        $role,
        $hashed_password
    );

    mysqli_stmt_execute($user_stmt);

    // Get new user ID
    $user_id = mysqli_insert_id($conn);

    mysqli_stmt_close($user_stmt);


    // Insert into owner table only for owners
    if ($role === "owner") {

        $owner_sql = "INSERT INTO owner
                      (owner_name, address, email, phone, user_id)
                      VALUES (?, '', ?, ?, ?)";

        $owner_stmt = mysqli_prepare($conn, $owner_sql);

        mysqli_stmt_bind_param(
            $owner_stmt,
            "sssi",
            $name,
            $email,
            $phone,
            $user_id
        );

        mysqli_stmt_execute($owner_stmt);

        mysqli_stmt_close($owner_stmt);
    }


    // Commit transaction
    mysqli_commit($conn);
    $transactionStarted = false;


    // Redirect after successful registration
    header("Location: ../frontend/login.html?success=registered");
    exit();


} catch (Throwable $e) {

    // Roll back if transaction started
    if ($transactionStarted) {
        mysqli_rollback($conn);
    }

    // Save technical error in server log
    error_log($e->getMessage());

    registrationError(
        "general",
        "Registration could not be completed. Please try again.",
        $name, $email, $phone, $role
    );
}

?>
