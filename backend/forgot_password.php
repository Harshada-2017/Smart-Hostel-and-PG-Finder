
<?php

session_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header("Content-Type: application/json");

require_once "../config/db.php";
require_once "../vendor/autoload.php";

$mailConfig = require "../config/mail.php";

// Send JSON response
function sendResponse($success, $message) {
    echo json_encode([
        "success" => $success,
        "message" => $message
    ]);
    exit();
}

// Get requested action
$action = $_POST['action'] ?? '';

$email = trim($_POST['email'] ?? '');

// Validate email
if (
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 255
) {
    sendResponse(false, "Please enter a valid email address.");
}


// =====================================
// STEP 1: SEND OTP
// =====================================

if ($action === "send_otp") {

    // Check registered email
    $sql = "SELECT user_id FROM users
            WHERE LOWER(email) = LOWER(?)";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$user) {
        sendResponse(true,
            "If the email is registered, an OTP will be sent."
        );
    }

    // Check resend cooldown
    $checkSql = "SELECT id,
                TIMESTAMPDIFF(SECOND, created_at, NOW()) AS elapsed
                FROM password_reset_otps
                WHERE email = ?
                ORDER BY id DESC LIMIT 1";

    $checkStmt = mysqli_prepare($conn, $checkSql);
    mysqli_stmt_bind_param($checkStmt, "s", $email);
    mysqli_stmt_execute($checkStmt);

    $checkResult = mysqli_stmt_get_result($checkStmt);
    $existing = mysqli_fetch_assoc($checkResult);

    mysqli_stmt_close($checkStmt);

    if ($existing && $existing['elapsed'] < 60) {
        sendResponse(false,
            "Please wait before requesting another OTP."
        );
    }

    // Generate 4-digit OTP
    $otp = (string) random_int(1000, 9999);

    // Hash OTP before storing
    $otpHash = password_hash($otp, PASSWORD_DEFAULT);

    // OTP expires after 5 minutes
    $expiry = date("Y-m-d H:i:s", time() + 300);

    // Remove previous OTP
    $deleteSql = "DELETE FROM password_reset_otps WHERE email = ?";

    $deleteStmt = mysqli_prepare($conn, $deleteSql);
    mysqli_stmt_bind_param($deleteStmt, "s", $email);
    mysqli_stmt_execute($deleteStmt);
    mysqli_stmt_close($deleteStmt);

    // Store new OTP
    $insertSql = "INSERT INTO password_reset_otps
                  (email, otp_hash, expires_at, attempts)
                  VALUES (?, ?, ?, 0)";

    $insertStmt = mysqli_prepare($conn, $insertSql);
    mysqli_stmt_bind_param(
        $insertStmt,
        "sss",
        $email,
        $otpHash,
        $expiry
    );

    if (!mysqli_stmt_execute($insertStmt)) {
        mysqli_stmt_close($insertStmt);
        sendResponse(false, "Unable to generate OTP.");
    }

    mysqli_stmt_close($insertStmt);

    // Send email using PHPMailer
    $mail = new PHPMailer(true);

    try {

        $mail->isSMTP();
        $mail->Host = $mailConfig['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $mailConfig['username'];
        $mail->Password = $mailConfig['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $mailConfig['port'];

        $mail->setFrom(
            $mailConfig['username'],
            'PGFinder'
        );

        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = "PGFinder Password Reset OTP";

        $mail->Body = "
            <h2>PGFinder Password Reset</h2>
            <p>Your OTP is:</p>
            <h1>$otp</h1>
            <p>This OTP expires in 5 minutes.</p>
            <p>Do not share this OTP with anyone.</p>
        ";

        $mail->AltBody = "Your PGFinder OTP is $otp. It expires in 5 minutes.";

        $mail->send();

        unset($_SESSION['password_reset_verified_email']);
        unset($_SESSION['password_reset_verified_at']);

        sendResponse(true, "OTP sent successfully to your email.");

    } catch (Exception $e) {

        // Remove OTP if email sending fails
        $deleteStmt = mysqli_prepare(
            $conn,
            "DELETE FROM password_reset_otps WHERE email = ?"
        );

        mysqli_stmt_bind_param($deleteStmt, "s", $email);
        mysqli_stmt_execute($deleteStmt);
        mysqli_stmt_close($deleteStmt);

        sendResponse(false, "Unable to send OTP. Please try again.");
    }
}


// =====================================
// STEP 2: VERIFY OTP
// =====================================

elseif ($action === "verify_otp") {

    $otp = trim($_POST['otp'] ?? '');

    // Check OTP format
    if (!preg_match('/^[0-9]{4}$/', $otp)) {
        sendResponse(false, "Enter a valid 4-digit OTP.");
    }

    $sql = "SELECT id, otp_hash, expires_at, attempts
            FROM password_reset_otps
            WHERE email = ?
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $otpData = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$otpData) {
        sendResponse(false, "OTP not found. Please request a new OTP.");
    }

    // Check expiry
    if (strtotime($otpData['expires_at']) < time()) {

        $deleteStmt = mysqli_prepare(
            $conn,
            "DELETE FROM password_reset_otps WHERE email = ?"
        );

        mysqli_stmt_bind_param($deleteStmt, "s", $email);
        mysqli_stmt_execute($deleteStmt);
        mysqli_stmt_close($deleteStmt);

        sendResponse(false, "OTP expired. Please request a new OTP.");
    }

    // Maximum 5 attempts
    if ($otpData['attempts'] >= 5) {
        sendResponse(false, "Maximum attempts reached. Please request a new OTP.");
    }

    // Verify OTP
    if (!password_verify($otp, $otpData['otp_hash'])) {

        $updateSql = "UPDATE password_reset_otps
                      SET attempts = attempts + 1
                      WHERE id = ?";

        $updateStmt = mysqli_prepare($conn, $updateSql);
        mysqli_stmt_bind_param($updateStmt, "i", $otpData['id']);
        mysqli_stmt_execute($updateStmt);
        mysqli_stmt_close($updateStmt);

        sendResponse(false, "Incorrect OTP. Please try again.");
    }

    // OTP verified
    $_SESSION['password_reset_verified_email'] = $email;
    $_SESSION['password_reset_verified_at'] = time();

    // Prevent OTP from being verified again
    $updateSql = "UPDATE password_reset_otps
                  SET attempts = 5
                  WHERE id = ?";

    $updateStmt = mysqli_prepare($conn, $updateSql);
    mysqli_stmt_bind_param($updateStmt, "i", $otpData['id']);
    mysqli_stmt_execute($updateStmt);
    mysqli_stmt_close($updateStmt);

    sendResponse(true, "OTP verified successfully.");
}


// =====================================
// STEP 3: RESET PASSWORD
// =====================================

elseif ($action === "reset_password") {

    // Check successful OTP verification
    if (
        !isset($_SESSION['password_reset_verified_email']) ||
        !isset($_SESSION['password_reset_verified_at']) ||
        strtolower($_SESSION['password_reset_verified_email']) !== strtolower($email) ||
        time() - $_SESSION['password_reset_verified_at'] > 600
    ) {
        sendResponse(false, "Please verify your OTP first.");
    }

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Password validation
    if (
        strlen($password) < 8 ||
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/[0-9]/', $password) ||
        !preg_match('/[^A-Za-z0-9]/', $password)
    ) {
        sendResponse(false,
            "Password must contain 8 characters, uppercase, lowercase, number and special character."
        );
    }

    // Confirm password
    if ($password !== $confirmPassword) {
        sendResponse(false, "Passwords do not match.");
    }

    // Hash new password
    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );

    // Update user password
    $sql = "UPDATE users SET password = ?
            WHERE LOWER(email) = LOWER(?)";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $hashedPassword,
        $email
    );

    if (mysqli_stmt_execute($stmt) &&
        mysqli_stmt_affected_rows($stmt) === 1) {

        mysqli_stmt_close($stmt);

        // Delete used OTP
        $deleteSql = "DELETE FROM password_reset_otps WHERE email = ?";

        $deleteStmt = mysqli_prepare($conn, $deleteSql);
        mysqli_stmt_bind_param($deleteStmt, "s", $email);
        mysqli_stmt_execute($deleteStmt);
        mysqli_stmt_close($deleteStmt);

        // Clear verification session
        unset($_SESSION['password_reset_verified_email']);
        unset($_SESSION['password_reset_verified_at']);

        sendResponse(true, "Password reset successfully.");
    }

    mysqli_stmt_close($stmt);

    sendResponse(false, "Unable to update password.");
}

else {

    sendResponse(false, "Invalid request.");
}

?>
