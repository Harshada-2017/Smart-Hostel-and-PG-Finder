
<?php
session_start();

include "../config/db.php";

$message = "";

if (isset($_POST['register'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($name) || empty($email) || empty($phone) ||
        empty($role) || empty($password) || empty($confirm_password)) {

        $message = "Please fill all fields.";

    }
    elseif (!preg_match("/^[A-Za-z ]{2,100}$/", $name)) {
        $message = "Enter a valid name using only letters and spaces.";
    }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";
    }
    elseif (!preg_match("/^[6-9][0-9]{9}$/", $phone)) {
        $message = "Enter a valid 10-digit mobile number.";
    }
    elseif ($role != "student" && $role != "owner") {
        $message = "Please select Student or Owner.";
    }
    elseif (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
    }
    elseif (!preg_match("/[A-Z]/", $password)) {
        $message = "Password must contain an uppercase letter.";
    }
    elseif (!preg_match("/[a-z]/", $password)) {
        $message = "Password must contain a lowercase letter.";
    }
    elseif (!preg_match("/[0-9]/", $password)) {
        $message = "Password must contain a number.";
    }
    elseif (!preg_match("/[^A-Za-z0-9]/", $password)) {
        $message = "Password must contain a special character.";
    }
    elseif ($password != $confirm_password) {
        $message = "Passwords do not match.";
    }
    else {

        // Check duplicate email
        $check_sql = "SELECT user_id FROM users WHERE email = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);

        if ($check_stmt) {

            mysqli_stmt_bind_param($check_stmt, "s", $email);
            mysqli_stmt_execute($check_stmt);
            mysqli_stmt_store_result($check_stmt);

            if (mysqli_stmt_num_rows($check_stmt) > 0) {

                $message = "Email already registered. Please login.";

            } else {

                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Insert user details
                $sql = "INSERT INTO users (name, email, phone, role, password)
                        VALUES (?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "sssss",
                        $name,
                        $email,
                        $phone,
                        $role,
                        $hashed_password
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        mysqli_stmt_close($stmt);
                        mysqli_stmt_close($check_stmt);

                        header("Location: ../frontend/login.html?registered=success");
                        exit();

                    } else {
                        $message = "Registration failed. Please try again.";
                    }

                    mysqli_stmt_close($stmt);

                } else {
                    $message = "Database query error.";
                }
            }

            mysqli_stmt_close($check_stmt);

        } else {
            $message = "Unable to check email.";
        }
    }
}

// Return errors to registration page
if ($message != "") {
    $_SESSION['registration_error'] = $message;
    header("Location: ../frontend/registration.html?error=1");
    exit();
}
?>
