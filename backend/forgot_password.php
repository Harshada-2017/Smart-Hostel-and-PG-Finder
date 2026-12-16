
<?php

session_start();

include "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../frontend/forgot_password.html");
    exit();
}

$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

// Check empty fields
if (
    empty($email) ||
    empty($phone) ||
    empty($password) ||
    empty($confirm_password)
) {
    header("Location: ../frontend/forgot_password.html?status=error");
    exit();
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: ../frontend/forgot_password.html?status=error");
    exit();
}

// Validate phone number
if (!preg_match('/^[6-9][0-9]{9}$/', $phone)) {
    header("Location: ../frontend/forgot_password.html?status=error");
    exit();
}

// Check password requirements
if (
    strlen($password) < 8 ||
    !preg_match('/[A-Z]/', $password) ||
    !preg_match('/[a-z]/', $password) ||
    !preg_match('/[0-9]/', $password) ||
    !preg_match('/[^A-Za-z0-9]/', $password)
) {
    header("Location: ../frontend/forgot_password.html?status=password");
    exit();
}

// Confirm passwords
if ($password !== $confirm_password) {
    header("Location: ../frontend/forgot_password.html?status=mismatch");
    exit();
}

// Find user using email and phone
$sql = "SELECT user_id FROM users WHERE email = ? AND phone = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    header("Location: ../frontend/forgot_password.html?status=error");
    exit();
}

mysqli_stmt_bind_param($stmt, "ss", $email, $phone);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if ($user = mysqli_fetch_assoc($result)) {

    // Hash the new password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Update password
    $update_sql = "UPDATE users SET password = ? WHERE user_id = ?";

    $update_stmt = mysqli_prepare($conn, $update_sql);

    if ($update_stmt) {

        mysqli_stmt_bind_param(
            $update_stmt,
            "si",
            $hashed_password,
            $user['user_id']
        );

        if (mysqli_stmt_execute($update_stmt)) {

            mysqli_stmt_close($update_stmt);
            mysqli_stmt_close($stmt);

            header("Location: ../frontend/forgot_password.html?status=success");
            exit();

        }

        mysqli_stmt_close($update_stmt);
    }

} else {

    mysqli_stmt_close($stmt);

    header("Location: ../frontend/forgot_password.html?status=notfound");
    exit();
}

mysqli_stmt_close($stmt);

header("Location: ../frontend/forgot_password.html?status=error");
exit();

?>
