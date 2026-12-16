
<?php
session_start();

require_once "../config/db.php";

/*// Check whether admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}*/

// Total users
$sql = "SELECT COUNT(*) AS total FROM users";
$result = mysqli_query($conn, $sql);
$total_users = mysqli_fetch_assoc($result)['total'];

// Total students
$sql = "SELECT COUNT(*) AS total FROM users WHERE role = 'student'";
$result = mysqli_query($conn, $sql);
$total_students = mysqli_fetch_assoc($result)['total'];

// Total owners
$sql = "SELECT COUNT(*) AS total FROM users WHERE role = 'owner'";
$result = mysqli_query($conn, $sql);
$total_owners = mysqli_fetch_assoc($result)['total'];

// Total properties
$sql = "SELECT COUNT(*) AS total FROM accommodation";
$result = mysqli_query($conn, $sql);
$total_properties = mysqli_fetch_assoc($result)['total'];

// Recently joined users
$sql = "SELECT name, role, created_at
        FROM users
        ORDER BY created_at DESC
        LIMIT 5";

$recent_users = mysqli_query($conn, $sql);

// Prepare registration graph data for the last 6 months
$months = [];
$student_data = [];
$owner_data = [];

for ($i = 5; $i >= 0; $i--) {
    $month_date = date("Y-m", strtotime("-$i months"));

    $months[] = date("M Y", strtotime($month_date));

    $student_data[$month_date] = 0;
    $owner_data[$month_date] = 0;
}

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
    if ($row['role'] == 'student' && isset($student_data[$row['month']])) {
        $student_data[$row['month']] = (int)$row['total'];
    }

    if ($row['role'] == 'owner' && isset($owner_data[$row['month']])) {
        $owner_data[$row['month']] = (int)$row['total'];
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | PG Finder</title>

    <!--<link rel="stylesheet" href="../css/admin_dashboard.css">-->

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

<div class="admin-container">

    <!-- Sidebar -->
    <aside class="sidebar">

        <h2>PG Finder</h2>
        <p class="admin-label">ADMIN PANEL</p>

        <nav>
            <a href="admin_dashboard.php" class="active">Dashboard</a>
            <a href="manage_users.php">Manage Users</a>
            <a href="owner_verification.php">Owner Verification</a>
            <a href="manage_properties.php">Manage Properties</a>
            <a href="admin_logout.php" class="logout">Logout</a>
        </nav>

    </aside>


    <!-- Main Content -->
    <main class="main-content">

        <div class="top-header">
            <div>
                <h1>Dashboard Overview</h1>
                <p>Welcome to PG Finder Admin Panel</p>
            </div>
        </div>


        <!-- Dashboard Cards -->
        <section class="dashboard-cards">

            <div class="stat-card">
                <h3>Total Users</h3>
                <p><?php echo $total_users; ?></p>
            </div>

            <div class="stat-card">
                <h3>Total Students</h3>
                <p><?php echo $total_students; ?></p>
            </div>

            <div class="stat-card">
                <h3>Total Owners</h3>
                <p><?php echo $total_owners; ?></p>
            </div>

            <div class="stat-card">
                <h3>Total Properties</h3>
                <p><?php echo $total_properties; ?></p>
            </div>

        </section>


        <!-- Registration Graph -->
        <section class="content-card">

            <h2>User Registrations</h2>

            <div class="chart-container">
                <canvas id="registrationChart"></canvas>
            </div>

        </section>


        <!-- Recently Joined Users -->
        <section class="content-card">

            <h2>Recently Joined Users</h2>

            <div class="table-container">

                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Registration Date</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($recent_users && mysqli_num_rows($recent_users) > 0) { ?>

                            <?php while ($user = mysqli_fetch_assoc($recent_users)) { ?>

                                <tr>
                                    <td>
                                        <?php echo htmlspecialchars($user['name']); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars(ucfirst($user['role'])); ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo $user['created_at']
                                            ? date("d M Y", strtotime($user['created_at']))
                                            : "Not available";
                                        ?>
                                    </td>
                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>
                                <td colspan="3">No users registered yet.</td>
                            </tr>

                        <?php } ?>

                    </tbody>
                </table>

            </div>

        </section>

    </main>

</div>


<!-- Graph JavaScript -->
<script>

const ctx = document.getElementById('registrationChart');

new Chart(ctx, {
    type: 'line',

    data: {
        labels: <?php echo json_encode($months); ?>,

        datasets: [
            {
                label: 'Students',
                data: <?php echo json_encode(array_values($student_data)); ?>,
                borderColor: '#3478C9',
                backgroundColor: '#3478C9',
                tension: 0.3
            },
            {
                label: 'Owners',
                data: <?php echo json_encode(array_values($owner_data)); ?>,
                borderColor: '#E5A443',
                backgroundColor: '#E5A443',
                tension: 0.3
            }
        ]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        }
    }
});

</script>

</body>
</html>
