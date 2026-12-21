
<?php

session_start();

header("Content-Type: application/json");

require_once "../config/db.php";

// =====================================
// CHECK ADMIN LOGIN
// =====================================

if (!isset($_SESSION['admin_id'])) {

    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please login as admin."
    ]);

    exit();
}


// =====================================
// TOTAL USERS
// =====================================

$sql = "SELECT COUNT(*) AS total FROM users";

$result = mysqli_query($conn, $sql);

$total_users = mysqli_fetch_assoc($result)['total'];


// =====================================
// TOTAL STUDENTS
// =====================================

$sql = "SELECT COUNT(*) AS total
        FROM users
        WHERE role = 'student'";

$result = mysqli_query($conn, $sql);

$total_students = mysqli_fetch_assoc($result)['total'];


// =====================================
// TOTAL OWNERS
// =====================================

$sql = "SELECT COUNT(*) AS total
        FROM users
        WHERE role = 'owner'";

$result = mysqli_query($conn, $sql);

$total_owners = mysqli_fetch_assoc($result)['total'];


// =====================================
// TOTAL PROPERTIES
// =====================================

$sql = "SELECT COUNT(*) AS total FROM accommodation";

$result = mysqli_query($conn, $sql);

$total_properties = mysqli_fetch_assoc($result)['total'];


// =====================================
// RECENTLY JOINED USERS
// =====================================

$sql = "SELECT name, email, role, created_at
        FROM users
        ORDER BY created_at DESC
        LIMIT 5";

$result = mysqli_query($conn, $sql);

$recent_users = [];

while ($user = mysqli_fetch_assoc($result)) {

    $recent_users[] = [

        "name" => $user['name'],

        "email" => $user['email'],

        "role" => ucfirst($user['role']),

        "joined_date" => $user['created_at']
            ? date("d M Y", strtotime($user['created_at']))
            : "Not available"

    ];

}


// =====================================
// LAST SIX MONTHS REGISTRATION DATA
// =====================================

$months = [];

$student_data = [];

$owner_data = [];

for ($i = 5; $i >= 0; $i--) {

    $month_date = date("Y-m", strtotime("-$i months"));

    $months[] = date("M Y", strtotime($month_date));

    $student_data[$month_date] = 0;

    $owner_data[$month_date] = 0;

}


// =====================================
// FETCH REGISTRATION COUNTS
// =====================================

$sql = "SELECT
            DATE_FORMAT(created_at, '%Y-%m') AS month,
            role,
            COUNT(*) AS total
        FROM users
        WHERE created_at >= DATE_FORMAT(
            DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01'
        )
        GROUP BY month, role";

$result = mysqli_query($conn, $sql);

while ($row = mysqli_fetch_assoc($result)) {

    if (
        $row['role'] == 'student' &&
        isset($student_data[$row['month']])
    ) {

        $student_data[$row['month']] = (int)$row['total'];

    }

    if (
        $row['role'] == 'owner' &&
        isset($owner_data[$row['month']])
    ) {

        $owner_data[$row['month']] = (int)$row['total'];

    }

}


// =====================================
// SEND DASHBOARD DATA
// =====================================

echo json_encode([

    "success" => true,

    "totals" => [

        "users" => (int)$total_users,

        "students" => (int)$total_students,

        "owners" => (int)$total_owners,

        "properties" => (int)$total_properties

    ],

    "recent_users" => $recent_users,

    "monthly_registrations" => [

        "months" => $months,

        "students" => array_values($student_data),

        "owners" => array_values($owner_data)

    ]

]);

?>
