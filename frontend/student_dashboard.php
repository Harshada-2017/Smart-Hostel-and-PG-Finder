
<?php
session_start();

// Check whether student is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header("Location: login.html");
    exit();
}

$studentName = $_SESSION['name'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard</title>

    <link rel="stylesheet" href="../css/student_dashboard.css">
</head>

<body>

    <div class="dashboard-container">

        <!-- Sidebar -->
        <aside class="sidebar">

            <h2>StayFinder</h2>

            <nav>
                <a href="student_dashboard.php" class="active">Dashboard</a>
                <a href="search.html">Search</a>
                <a href="student_profile.php">My Profile</a>
                <a href="saved.html">Saved</a>
                <a href="enquiry.html">Enquiry</a>
                <a href="../backend/logout.php">Logout</a>
            </nav>

        </aside>

        <!-- Main Content -->
        <main class="main-content">

            <!-- Welcome Section -->
            <header class="top-header">
                <h2>
                    Welcome, <?php echo htmlspecialchars($studentName); ?>!
                </h2>

                <p>Find a comfortable place to call home.</p>
            </header>

            <!-- Search Section -->
            <section class="search-section">

                <h2>Find Your Perfect Stay</h2>

                <form action="search.html" method="GET">

                    <input
                        type="text"
                        name="location"
                        placeholder="📍 Enter location in Pune"
                    >

                    <select name="room_type">
                        <option value="">🏠 Select room type</option>
                        <option value="Single">Single</option>
                        <option value="Double">Double</option>
                        <option value="Sharing">Sharing</option>
                    </select>

                    <button type="submit">Search</button>

                </form>

            </section>

            <!-- Popular Locations -->
            <section class="locations-section">

                <h2>Popular Locations in Pune</h2>

                <div class="location-container">

                    <a href="search.html?location=Kothrud" class="location-card">
                        <h3>Kothrud</h3>
                        <p>Explore stays in Kothrud</p>
                    </a>

                    <a href="search.html?location=Viman%20Nagar" class="location-card">
                        <h3>Viman Nagar</h3>
                        <p>Explore stays in Viman Nagar</p>
                    </a>

                    <a href="search.html?location=Karve%20Nagar" class="location-card">
                        <h3>Karve Nagar</h3>
                        <p>Explore stays in Karve Nagar</p>
                    </a>

                    <a href="search.html?location=Wakad" class="location-card">
                        <h3>Wakad</h3>
                        <p>Explore stays in Wakad</p>
                    </a>

                </div>

            </section>

        </main>

    </div>

    <script src="../js/student_dashboard.js"></script>

</body>
</html>
