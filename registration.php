
<?php
session_start();

include "config/db.php";

$message = "";

if (isset($_POST['register'])) {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Check empty fields
    if (empty($name) || empty($email) || empty($phone) ||
        empty($role) || empty($password) || empty($confirm_password)) {

        $message = "Please fill all fields.";

    }

    // Name validation
    elseif (!preg_match("/^[A-Za-z ]{2,100}$/", $name)) {

        $message = "Enter a valid name using only letters and spaces.";

    }

    // Email validation
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Enter a valid email address.";

    }

    // Phone validation
    elseif (!preg_match("/^[6-9][0-9]{9}$/", $phone)) {

        $message = "Enter a valid 10-digit mobile number.";

    }

    // Role validation
    elseif ($role != "student" && $role != "owner") {

        $message = "Please select Student or Owner.";

    }

    // Password length
    elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";

    }

    // Uppercase validation
    elseif (!preg_match("/[A-Z]/", $password)) {

        $message = "Password must contain an uppercase letter.";

    }

    // Lowercase validation
    elseif (!preg_match("/[a-z]/", $password)) {

        $message = "Password must contain a lowercase letter.";

    }

    // Number validation
    elseif (!preg_match("/[0-9]/", $password)) {

        $message = "Password must contain a number.";

    }

    // Special character validation
    elseif (!preg_match("/[^A-Za-z0-9]/", $password)) {

        $message = "Password must contain a special character.";

    }

    // Confirm password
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

                        $_SESSION['user_id'] = mysqli_insert_id($conn);
                        $_SESSION['name'] = $name;
                        $_SESSION['role'] = $role;

                        mysqli_stmt_close($stmt);
                        mysqli_stmt_close($check_stmt);

                        // Redirect according to role
                        if ($role == "student") {

                            header("Location: student_dashboard.php");

                        } else {

                            header("Location: owner_dashboard.php");

                        }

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
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registration - PG Hostel Finder</title>

    <link rel="stylesheet" href="css/registration.css">

</head>

<body>

    <div class="container">

        <h1>Create Your Account</h1>

        <p class="subtitle">
            Register to find or list PG and Hostel properties.
        </p>

        <?php
        if ($message != "") {
            echo "<p class='error-message'>" .
                 htmlspecialchars($message) . "</p>";
        }
        ?>

        <form action="registration.php" method="POST">

            <label>Register As</label>

            <select name="role" required>

                <option value="">Select Role</option>
                <option value="student">Student</option>
                <option value="owner">Owner</option>

            </select>


            <label>Full Name</label>

            <input type="text"
                   name="name"
                   placeholder="Enter your full name"
                   minlength="2"
                   maxlength="100"
                   pattern="[A-Za-z ]{2,100}"
                   required>


            <label>Email Address</label>

            <input type="email"
                   name="email"
                   placeholder="Enter your email"
                   maxlength="100"
                   required>


            <label>Phone Number</label>

            <input type="tel"
                   name="phone"
                   placeholder="Enter 10-digit mobile number"
                   pattern="[6-9][0-9]{9}"
                   maxlength="10"
                   inputmode="numeric"
                   required>


            <label>Password</label>

            <div class="password-box">

                <input type="password"
                       name="password"
                       id="password"
                       placeholder="Create password"
                       minlength="8"
                       required>

                <button type="button"
                        class="show-button"
                        onclick="togglePassword('password', this)">
                    Show
                </button>

            </div>

            <p class="password-hint">
                Minimum 8 characters with uppercase, lowercase,
                number and special character.
            </p>


            <label>Confirm Password</label>

            <div class="password-box">

                <input type="password"
                       name="confirm_password"
                       id="confirm_password"
                       placeholder="Confirm password"
                       required>

                <button type="button"
                        class="show-button"
                        onclick="togglePassword('confirm_password', this)">
                    Show
                </button>

            </div>


            <button type="button"
                    class="google-button"
                    onclick="alert('Google OAuth will be connected later.')">
                Continue with Google
            </button>


            <button type="submit"
                    name="register"
                    class="register-button">
                Register
            </button>

        </form>


        <p class="login-link">
            Already have an account?
            <a href="login.php">Login</a>
        </p>

    </div>


    <script>

        function togglePassword(fieldId, button) {

            var passwordField = document.getElementById(fieldId);

            if (passwordField.type == "password") {

                passwordField.type = "text";
                button.innerHTML = "Hide";

            } else {

                passwordField.type = "password";
                button.innerHTML = "Show";

            }

        }

    </script>

</body>

</html>
