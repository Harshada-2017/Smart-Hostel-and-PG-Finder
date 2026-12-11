
<?php
session_start();

include "config/db.php";

$message = "";

if (isset($_POST['login'])) {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Check empty fields
    if (empty($email) || empty($password)) {

        $message = "Please enter email and password.";

    }

    // Validate email
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Enter a valid email address.";

    }

    else {

        // Find user using email
        $sql = "SELECT * FROM users WHERE email = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {

            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) == 1) {

                $user = mysqli_fetch_assoc($result);

                // Verify password
                if (password_verify($password, $user['password'])) {

                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['role'] = $user['role'];

                    // Redirect according to role
                    if ($user['role'] == "student") {

                        header("Location: student_dashboard.php");
                        exit();

                    } elseif ($user['role'] == "owner") {

                        header("Location: owner_dashboard.php");
                        exit();

                    } else {

                        $message = "Invalid user role.";

                    }

                } else {

                    $message = "Incorrect password.";

                }

            } else {

                $message = "Email is not registered.";

            }

            mysqli_stmt_close($stmt);

        } else {

            $message = "Database query error.";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - PG Hostel Finder</title>

    <link rel="stylesheet" href="css/login.css">

</head>

<body>

    <div class="container">

        <h1>Welcome Back!</h1>

        <p class="subtitle">
            Login to continue to PG and Hostel Finder.
        </p>

        <?php
        if ($message != "") {
            echo "<p class='error-message'>" .
                 htmlspecialchars($message) . "</p>";
        }
        ?>

        <form action="login.php" method="POST">

            <label>Email Address</label>

            <input type="email"
                   name="email"
                   placeholder="Enter your email"
                   required>


            <label>Password</label>

            <div class="password-box">

                <input type="password"
                       name="password"
                       id="password"
                       placeholder="Enter your password"
                       required>

                <button type="button"
                        class="show-button"
                        onclick="togglePassword()">
                    Show
                </button>

            </div>

            <p class="forgot-link">
                <a href="forgot_password.php">Forgot Password?</a>
            </p>

            <button type="submit"
                    name="login"
                    class="login-button">
                Login
            </button>

        </form>

        <p class="register-link">
            Don't have an account?
            <a href="registration.php">Register</a>
        </p>

    </div>

    <script>

        function togglePassword() {

            var passwordField = document.getElementById("password");

            var button = document.querySelector(".show-button");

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
