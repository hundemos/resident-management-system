<?php
// dashboard/clerk.php - Data Clerk Dashboard (Modern Green)
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'data_clerk') {
    header("Location: ../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_role = $_SESSION['user_role'];
$user_id = $_SESSION['user_id'];

// Statistics
$total_residents = $conn->query("SELECT COUNT(*) as total FROM individual WHERE is_resident=1 AND status='active'")->fetch_assoc()['total'];
$vulnerable_count = $conn->query("SELECT COUNT(*) as total FROM vulnerable_residents WHERE status='active'")->fetch_assoc()['total'];
$assistance_this_month = $conn->query("SELECT COUNT(*) as total FROM support_assistance_log WHERE MONTH(provided_date)=MONTH(CURDATE())")->fetch_assoc()['total'];
$pending_requests = $conn->query("SELECT COUNT(*) as total FROM resident_requests WHERE status='pending'")->fetch_assoc()['total'];

// Recent vulnerable cases (for quick view)
$recent_vulnerable = $conn->query("
    SELECT vr.id, i.fname, i.lname, vr.category, vr.severity 
    FROM vulnerable_residents vr 
    JOIN individual i ON vr.resident_id = i.id 
    WHERE vr.status='active' 
    ORDER BY vr.created_at DESC 
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Clerk Dashboard - RMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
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
            padding: 20px 25px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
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
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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
            font-size: 28px;
            margin-bottom: 10px;
            color: #1f7a63;
            display: block;
        }

        .data-table {
            background: white;
            border-radius: 25px;
            padding: 20px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
            overflow-x: auto;
        }

        .table th,
        .table td {
            vertical-align: middle;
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
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="globalSearch" placeholder="Search residents..."></div>
                <div class="header-right">
                    <div class="notification-bell" onclick="window.location.href='../modules/appointments/manage.php'"><i class="fas fa-bell"></i><span>0</span></div>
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
                    <h2>Data Clerk Dashboard</h2>
                    <p class="mb-0">Welcome, <?php echo $_SESSION['user_fullname'] ?? $_SESSION['username']; ?></p>
                </div>
                <button onclick="window.location.reload()" class="refresh-btn btn btn-light">Refresh</button>
            </div>

            <!-- Statistics -->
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
                            <p>Vulnerable Cases</p>
                            <h2><?php echo number_format($vulnerable_count); ?></h2>
                        </div>
                        <div class="icon red"><i class="fas fa-heartbeat"></i></div>
                    </div>
                </div>
                <div class="modern-card">
                    <div class="card-top">
                        <div>
                            <p>Assistance (This Month)</p>
                            <h2><?php echo number_format($assistance_this_month); ?></h2>
                        </div>
                        <div class="icon blue"><i class="fas fa-gift"></i></div>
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
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="../modules/resident/add.php" class="action-btn"><i class="fas fa-user-plus"></i> Add New Resident</a>
                <a href="../modules/community/support/add-vulnerable.php" class="action-btn"><i class="fas fa-hand-holding-heart"></i> Register Vulnerable</a>
                <a href="../modules/community/support/index.php" class="action-btn"><i class="fas fa-list"></i> View Support Cases</a>
                <a href="../modules/resident/view.php" class="action-btn"><i class="fas fa-search"></i> View Residents</a>
            </div>

            <!-- Recent Vulnerable Cases -->
            <div class="data-table">
                <h5><i class="fas fa-heartbeat text-danger"></i> Recent Vulnerable Residents</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Severity</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_vulnerable && $recent_vulnerable->num_rows > 0): ?>
                                <?php while ($v = $recent_vulnerable->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($v['fname'] . ' ' . $v['lname']); ?></td>
                                        <td><?php echo ucfirst(str_replace('_', ' ', $v['category'])); ?></td>
                                        <td><span class="badge bg-<?php echo $v['severity'] == 'critical' ? 'danger' : ($v['severity'] == 'high' ? 'warning' : 'info'); ?>"><?php echo ucfirst($v['severity']); ?></span></td>
                                        <td><a href="../modules/community/support/view.php?id=<?php echo $v['id']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-eye"></i> View</a></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">No vulnerable residents registered.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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