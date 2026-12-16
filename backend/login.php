
<?php
session_start();

include "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        header("Location: ../frontend/login.html?error=empty");
        exit();
    }

    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {

        if (password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] == "student") {
                header("Location: student_dashboard.php");
                exit();
            }
            elseif ($user['role'] == "owner") {
                header("Location: ../frontend/owner_dashboard.html");
                exit();
            }

        } else {
            header("Location: ../frontend/login.html?error=invalid");
            exit();
        }

    } else {
        header("Location: ../frontend/login.html?error=invalid");
        exit();
    }

    mysqli_stmt_close($stmt);
}
?>
