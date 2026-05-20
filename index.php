<?php
// index.php - Complete Modern Dashboard (All Modules Integrated)
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_role = $_SESSION['user_role'];
$user_id   = $_SESSION['user_id'];

/* =========================
   COMPLETE STATISTICS
========================= */
$total_residents   = $conn->query("SELECT COUNT(*) as total FROM individual WHERE status='active'")->fetch_assoc()['total'];
$total_houses      = $conn->query("SELECT COUNT(*) as total FROM house")->fetch_assoc()['total'];
$total_families    = $conn->query("SELECT COUNT(*) as total FROM family WHERE status='active'")->fetch_assoc()['total'];
$total_announcements = $conn->query("SELECT COUNT(*) as total FROM announcements WHERE status='active'")->fetch_assoc()['total'];
$upcoming_events   = $conn->query("SELECT COUNT(*) as total FROM community_events WHERE status IN ('scheduled','ongoing')")->fetch_assoc()['total'];
$vulnerable_count  = $conn->query("SELECT COUNT(*) as total FROM vulnerable_residents WHERE status='active'")->fetch_assoc()['total'];
$pending_requests  = $conn->query("SELECT COUNT(*) as total FROM resident_requests WHERE status='pending'")->fetch_assoc()['total'];
$expiring_ids      = $conn->query("SELECT COUNT(*) as total FROM individual WHERE id_card_expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetch_assoc()['total'];

// Pending appointments (role-based)
if ($user_role == 'super_admin') {
    $pending_appointments = $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE status='pending'")->fetch_assoc()['cnt'];
} else {
    $pending_appointments = $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE staff_id='$user_id' AND status='pending'")->fetch_assoc()['cnt'];
}

/* =========================
   CHART DATA – Age distribution
========================= */
$resident_distribution = [];
$result = $conn->query("
    SELECT 
        CASE
            WHEN TIMESTAMPDIFF(YEAR, bdate, CURDATE()) < 18 THEN 'Children'
            WHEN TIMESTAMPDIFF(YEAR, bdate, CURDATE()) BETWEEN 18 AND 35 THEN 'Youth'
            WHEN TIMESTAMPDIFF(YEAR, bdate, CURDATE()) BETWEEN 36 AND 60 THEN 'Adults'
            ELSE 'Senior'
        END as age_group,
        COUNT(*) as count
    FROM individual
    WHERE status='active' AND bdate IS NOT NULL
    GROUP BY age_group
");
while ($row = $result->fetch_assoc()) {
    $resident_distribution[] = $row;
}

/* =========================
   RECENT ANNOUNCEMENTS
========================= */
$recent_announcements = [];
$res = $conn->query("SELECT * FROM announcements WHERE status='active' ORDER BY created_at DESC LIMIT 5");
while ($row = $res->fetch_assoc()) {
    $recent_announcements[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modern Dashboard - RMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #d9ebe4;
            overflow-x: hidden;
            color: #1e293b;
        }

        .main-layout {
            width: 100%;
            min-height: 100vh;
            display: flex;
            padding: 30px;
            gap: 25px;
        }

        .modern-sidebar {
            width: 260px;
            background: #1f7a63;
            border-radius: 30px;
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
        }

        .sidebar-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 50px;
        }

        .sidebar-menu {
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-height: 60vh;
            overflow-y: auto;
        }

        .sidebar-menu a {
            text-decoration: none;
            color: white;
            padding: 12px 18px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            gap: 14px;
            transition: 0.3s;
            font-weight: 500;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.15);
        }

        .logout-box a {
            text-decoration: none;
            background: white;
            color: #1f7a63;
            padding: 14px 18px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }

        .dashboard-content {
            flex: 1;
            background: #f7f5f5;
            border-radius: 35px;
            padding: 30px;
            box-shadow: 0 10px 35px rgba(0, 0, 0, 0.12);
        }

        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .search-box {
            width: 300px;
            background: white;
            border-radius: 40px;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .search-box input {
            border: none;
            outline: none;
            width: 100%;
            background: transparent;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .notification-bell {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: #1f7a63;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            cursor: pointer;
        }

        .notification-bell span {
            position: absolute;
            top: -5px;
            right: -5px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #ef4444;
            color: white;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .profile-box {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }

        .profile-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: #1f7a63;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }

        .welcome-banner {
            background: #1f7a63;
            border-radius: 25px;
            padding: 25px 30px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .welcome-banner h2 {
            font-weight: 700;
            margin-bottom: 5px;
        }

        .refresh-btn {
            border: none;
            background: white;
            color: #1f7a63;
            padding: 12px 22px;
            border-radius: 14px;
            font-weight: 600;
            transition: 0.3s;
            cursor: pointer;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .modern-card {
            background: white;
            border-radius: 24px;
            padding: 20px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
            transition: 0.3s;
        }

        .modern-card:hover {
            transform: translateY(-5px);
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-top p {
            color: #64748b;
            margin-bottom: 5px;
        }

        .card-top h2 {
            font-size: 28px;
            font-weight: 700;
        }

        .icon {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .green {
            background: #1f7a63;
        }

        .blue {
            background: #0ea5e9;
        }

        .orange {
            background: #f59e0b;
        }

        .red {
            background: #ef4444;
        }

        .purple {
            background: #8b5cf6;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 25px;
        }

        .chart-card,
        .side-card {
            background: white;
            border-radius: 25px;
            padding: 25px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
        }

        .section-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .chart-box {
            height: 300px;
        }

        .quick-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .action-btn {
            background: #eef7f3;
            border-radius: 18px;
            padding: 15px;
            text-align: center;
            transition: 0.3s;
            text-decoration: none;
            color: #1f2937;
            display: block;
        }

        .action-btn:hover {
            background: #d7efe6;
            transform: translateY(-4px);
        }

        .action-btn i {
            font-size: 24px;
            margin-bottom: 8px;
            color: #1f7a63;
            display: block;
        }

        .action-btn span {
            font-size: 13px;
            font-weight: 500;
        }

        .announcement-card {
            background: white;
            border-radius: 25px;
            padding: 25px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
            margin-top: 25px;
        }

        .announcement-item {
            padding: 12px;
            border-radius: 18px;
            background: #f8fafc;
            margin-bottom: 12px;
        }

        @media(max-width:1100px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        @media(max-width:900px) {
            .main-layout {
                flex-direction: column;
                padding: 15px;
            }

            .modern-sidebar {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <div class="main-layout">

        <!-- SIDEBAR - Complete Menu -->
        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/resident_system/includes/sidebar.php'; ?>>

        <!-- MAIN CONTENT -->
        <main class="dashboard-content">

            <!-- TOP HEADER -->
            <div class="top-header">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="globalSearch" placeholder="Search residents, houses...">
                </div>
                <div class="header-right">
                    <div class="notification-bell" onclick="window.location.href='modules/appointments/manage.php'">
                        <i class="fas fa-bell"></i>
                        <span><?php echo $pending_appointments; ?></span>
                    </div>
                    <div class="profile-box" onclick="window.location.href='profile.php'">
                        <div class="profile-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
                        <div>
                            <h6 class="mb-0"><?php echo $_SESSION['username']; ?></h6>
                        </div>
                    </div>
                </div>
            </div>

            <!-- WELCOME BANNER -->
            <div class="welcome-banner">
                <div>
                    <h2>Welcome Back <?php echo $_SESSION['username']; ?></h2>
                    <p class="mb-0"><?php echo date('l, F j, Y'); ?></p>
                </div>
                <button onclick="window.location.reload()" class="refresh-btn">Refresh</button>
            </div>

            <!-- STATS GRID (8 cards) -->
            <div class="stats-grid">
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Total Residents</p>
                            <h2><?php echo number_format($total_residents); ?></h2>
                        </div>
                        <div class="icon green"><i class="fas fa-users"></i></div>
                    </div>
                </div>
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Total Houses</p>
                            <h2><?php echo number_format($total_houses); ?></h2>
                        </div>
                        <div class="icon blue"><i class="fas fa-home"></i></div>
                    </div>
                </div>
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Total Families</p>
                            <h2><?php echo number_format($total_families); ?></h2>
                        </div>
                        <div class="icon orange"><i class="fas fa-user-friends"></i></div>
                    </div>
                </div>
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Announcements</p>
                            <h2><?php echo number_format($total_announcements); ?></h2>
                        </div>
                        <div class="icon purple"><i class="fas fa-bullhorn"></i></div>
                    </div>
                </div>
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Upcoming Events</p>
                            <h2><?php echo number_format($upcoming_events); ?></h2>
                        </div>
                        <div class="icon blue"><i class="fas fa-calendar"></i></div>
                    </div>
                </div>
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Vulnerable</p>
                            <h2><?php echo number_format($vulnerable_count); ?></h2>
                        </div>
                        <div class="icon red"><i class="fas fa-heartbeat"></i></div>
                    </div>
                </div>
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Pending Requests</p>
                            <h2><?php echo number_format($pending_requests); ?></h2>
                        </div>
                        <div class="icon orange"><i class="fas fa-clock"></i></div>
                    </div>
                </div>
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Expiring IDs</p>
                            <h2><?php echo number_format($expiring_ids); ?></h2>
                        </div>
                        <div class="icon red"><i class="fas fa-id-card"></i></div>
                    </div>
                </div>
            </div>

            <!-- DASHBOARD GRID (CHART + QUICK ACTIONS) -->
            <div class="dashboard-grid">
                <div class="chart-card">
                    <div class="section-title">Resident Analytics (Age Groups)</div>
                    <div class="chart-box"><canvas id="residentChart"></canvas></div>
                </div>
                <div class="side-card">
                    <div class="section-title">Quick Actions</div>
                    <div class="quick-actions">
                        <a href="modules/resident/add.php" class="action-btn"><i class="fas fa-user-plus"></i><span>Add Resident</span></a>
                        <a href="modules/idcard/issue.php" class="action-btn"><i class="fas fa-id-card"></i><span>Issue ID</span></a>
                        <a href="modules/community/announcements/add.php" class="action-btn"><i class="fas fa-bullhorn"></i><span>Post Announcement</span></a>
                        <a href="modules/community/events/create.php" class="action-btn"><i class="fas fa-calendar-plus"></i><span>Create Event</span></a>
                        <a href="modules/community/support/add-vulnerable.php" class="action-btn"><i class="fas fa-hand-holding-heart"></i><span>Support Case</span></a>
                        <a href="modules/requests/index.php" class="action-btn"><i class="fas fa-paper-plane"></i><span>View Requests</span></a>
                    </div>
                </div>
            </div>

            <!-- RECENT ANNOUNCEMENTS -->
            <div class="announcement-card">
                <div class="section-title"><i class="fas fa-bullhorn"></i> Recent Announcements</div>
                <?php if (count($recent_announcements) > 0): ?>
                    <?php foreach ($recent_announcements as $ann): ?>
                        <div class="announcement-item">
                            <strong><?php echo htmlspecialchars($ann['title']); ?></strong>
                            <p class="text-muted small mb-0"><?php echo nl2br(htmlspecialchars(substr($ann['message'], 0, 100))); ?>...</p>
                            <small><?php echo date('M d, Y', strtotime($ann['created_at'])); ?></small>
                            <span class="badge bg-secondary"><?php echo $ann['announcement_type']; ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-muted">No announcements yet.</p>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Chart.js
        const ctx = document.getElementById('residentChart').getContext('2d');
        const chartData = <?php
                            $labels = [];
                            $values = [];
                            foreach ($resident_distribution as $d) {
                                $labels[] = $d['age_group'];
                                $values[] = $d['count'];
                            }
                            echo json_encode(['labels' => $labels, 'values' => $values]);
                            ?>;
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: chartData.labels,
                datasets: [{
                    data: chartData.values,
                    backgroundColor: ['#1f7a63', '#0ea5e9', '#f59e0b', '#ef4444'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let total = context.dataset.data.reduce((a, b) => a + b, 0);
                                let percentage = ((context.raw / total) * 100).toFixed(1);
                                return `${context.label}: ${context.raw} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });

        // Global search
        document.getElementById('globalSearch')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') window.location.href = 'modules/resident/search.php?quick=' + encodeURIComponent(this.value);
        });
    </script>
</body>

</html>