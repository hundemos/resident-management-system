<?php
// dashboard/manager.php - Kebele Manager Dashboard (Modern Green)
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'kebele_manager') {
    header("Location: ../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_id = $_SESSION['user_id'];

// Statistics
$total_residents = $conn->query("SELECT COUNT(*) as total FROM individual WHERE status='active'")->fetch_assoc()['total'];
$total_houses = $conn->query("SELECT COUNT(*) as total FROM house")->fetch_assoc()['total'];
$total_families = $conn->query("SELECT COUNT(*) as total FROM family WHERE status='active'")->fetch_assoc()['total'];
$pending_requests = $conn->query("SELECT COUNT(*) as total FROM resident_requests WHERE status='pending'")->fetch_assoc()['total'];
$upcoming_events = $conn->query("SELECT COUNT(*) as total FROM community_events WHERE status IN ('scheduled','ongoing')")->fetch_assoc()['total'];
$pending_appointments = $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE staff_id='$user_id' AND status='pending'")->fetch_assoc()['cnt'];

// Recent announcements (same as admin)
$recent_announcements = [];
$res = $conn->query("SELECT * FROM announcements WHERE status='active' ORDER BY created_at DESC LIMIT 5");
while ($row = $res->fetch_assoc()) $recent_announcements[] = $row;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> Manager Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Same styles as index.php (modern green) – copy exact CSS from the provided index.php */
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

        .quick-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 30px;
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

        .announcement-card {
            background: white;
            border-radius: 25px;
            padding: 25px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
        }

        .announcement-item {
            padding: 12px;
            border-radius: 18px;
            background: #f8fafc;
            margin-bottom: 12px;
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
        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/resident_system/includes/sidebar.php'; ?>

        <main class="dashboard-content">
            <div class="top-header">
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="globalSearch" placeholder="Search..."></div>
                <div class="header-right">
                    <div class="notification-bell" onclick="window.location.href='../modules/appointments/manage.php'"><i class="fas fa-bell"></i><span><?php echo $pending_appointments; ?></span></div>
                    <div class="profile-box" onclick="window.location.href='../profile.php'">
                        <div class="profile-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
                        <div>
                            <h6 class="mb-0"><?php echo $_SESSION['username']; ?></h6>
                        </div>
                    </div>
                </div>
            </div>
            <div class="welcome-banner">
                <div>
                    <h2>Welcome Back</h2>
                    <p><?php echo date('l, F j, Y'); ?></p>
                </div><button onclick="window.location.reload()" class="refresh-btn">Refresh</button>
            </div>

            <div class="stats-grid">
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Total Residents</p>
                            <h2><?php echo $total_residents; ?></h2>
                        </div>
                        <div class="icon green"><i class="fas fa-users"></i></div>
                    </div>
                </div>
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Total Houses</p>
                            <h2><?php echo $total_houses; ?></h2>
                        </div>
                        <div class="icon blue"><i class="fas fa-home"></i></div>
                    </div>
                </div>
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Total Families</p>
                            <h2><?php echo $total_families; ?></h2>
                        </div>
                        <div class="icon orange"><i class="fas fa-user-friends"></i></div>
                    </div>
                </div>
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Pending Requests</p>
                            <h2><?php echo $pending_requests; ?></h2>
                        </div>
                        <div class="icon red"><i class="fas fa-clock"></i></div>
                    </div>
                </div>
            </div>

            <div class="quick-actions">
                <a href="../modules/requests/index.php?status=pending" class="action-btn"><i class="fas fa-check-circle"></i><span>Approve Requests</span></a>
                <a href="../modules/community/announcements/add.php" class="action-btn"><i class="fas fa-bullhorn"></i><span>Post Announcement</span></a>
                <a href="../modules/community/events/create.php" class="action-btn"><i class="fas fa-calendar-plus"></i><span>Schedule Event</span></a>
                <a href="../modules/reports/index.php" class="action-btn"><i class="fas fa-chart-line"></i><span>View Reports</span></a>
            </div>

            <div class="announcement-card">
                <div class="section-title"><i class="fas fa-bullhorn"></i> Recent Announcements</div>
                <?php foreach ($recent_announcements as $ann): ?>
                    <div class="announcement-item"><strong><?php echo $ann['title']; ?></strong>
                        <p class="text-muted small"><?php echo substr($ann['message'], 0, 100); ?>...</p><small><?php echo date('M d, Y', strtotime($ann['created_at'])); ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('globalSearch')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') window.location.href = '../modules/resident/search.php?quick=' + encodeURIComponent(this.value);
        });
    </script>
</body>

</html>