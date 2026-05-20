<?php
// modules/reports/index.php - Reports Dashboard (Modern Green)
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] == 'resident') {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_role = $_SESSION['user_role'];

// Handle CSV export
if (isset($_GET['export'])) {
    $export_type = $_GET['export'];
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $export_type . '_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');

    if ($export_type == 'residents') {
        fputcsv($output, ['ID', 'Kebele ID', 'Full Name', 'Sex', 'Phone', 'City', 'Status']);
        $res = $conn->query("SELECT i.id, i.kebele_id, CONCAT(i.fname,' ',i.lname) as name, i.sex, i.phone, a.city, i.status FROM individual i LEFT JOIN address a ON i.id=a.id WHERE i.is_resident=1 ORDER BY i.id");
        while ($row = $res->fetch_assoc()) fputcsv($output, $row);
    } elseif ($export_type == 'requests') {
        fputcsv($output, ['ID', 'Resident', 'Type', 'Subject', 'Status', 'Date']);
        $res = $conn->query("SELECT rr.id, CONCAT(i.fname,' ',i.lname) as resident, rr.request_type, rr.subject, rr.status, DATE(rr.created_at) as date FROM resident_requests rr JOIN individual i ON rr.resident_id=i.id ORDER BY rr.id DESC");
        while ($row = $res->fetch_assoc()) fputcsv($output, $row);
    } elseif ($export_type == 'events') {
        fputcsv($output, ['ID', 'Event Title', 'Type', 'Date', 'Venue', 'Attended']);
        $res = $conn->query("SELECT e.id, e.event_title, e.event_type, e.event_date, e.venue, (SELECT COUNT(*) FROM event_attendance WHERE event_id=e.id AND attendance_status='present') as attended FROM community_events e ORDER BY e.event_date DESC");
        while ($row = $res->fetch_assoc()) fputcsv($output, $row);
    } elseif ($export_type == 'support') {
        fputcsv($output, ['Resident', 'Category', 'Severity', 'Needs', 'Last Assistance']);
        $res = $conn->query("SELECT CONCAT(i.fname,' ',i.lname) as resident, vr.category, vr.severity, vr.needs, vr.last_assistance_date FROM vulnerable_residents vr JOIN individual i ON vr.resident_id=i.id WHERE vr.status='active'");
        while ($row = $res->fetch_assoc()) fputcsv($output, $row);
    }
    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - RMS</title>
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

        .data-card {
            background: white;
            border-radius: 25px;
            padding: 20px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
            transition: transform 0.2s;
        }

        .data-card:hover {
            transform: translateY(-3px);
        }

        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .report-header h5 {
            margin: 0;
        }

        .table-responsive {
            overflow-x: auto;
        }

        .table th,
        .table td {
            vertical-align: middle;
            font-size: 0.85rem;
        }

        .btn-export {
            background: #1f7a63;
            color: white;
            border: none;
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        .btn-export:hover {
            background: #166b57;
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
                    <div class="notification-bell" onclick="window.location.href='../appointments/manage.php'"><i class="fas fa-bell"></i><span>0</span></div>
                    <div class="profile-box" onclick="window.location.href='../../profile.php'">
                        <div class="profile-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
                        <div>
                            <h6 class="mb-0"><?php echo $_SESSION['username']; ?></h6>
                        </div>
                    </div>
                </div>
            </div>
            <div class="welcome-banner">
                <div>
                    <h2>System Reports</h2>
                    <p class="mb-0">View and export key data</p>
                </div>
            </div>

            <!-- Residents Report -->
            <div class="data-card">
                <div class="report-header">
                    <h5><i class="fas fa-users text-primary"></i> Residents List</h5>
                    <a href="?export=residents" class="btn btn-export"><i class="fas fa-download"></i> Export CSV</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Kebele ID</th>
                                <th>Full Name</th>
                                <th>Sex</th>
                                <th>Phone</th>
                                <th>City</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $res = $conn->query("SELECT i.id, i.kebele_id, CONCAT(i.fname,' ',i.lname) as name, i.sex, i.phone, a.city, i.status FROM individual i LEFT JOIN address a ON i.id=a.id WHERE i.is_resident=1 ORDER BY i.id LIMIT 100");
                            while ($row = $res->fetch_assoc()):
                            ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td><?php echo $row['kebele_id']; ?></td>
                                    <td><?php echo $row['name']; ?></td>
                                    <td><?php echo $row['sex']; ?></td>
                                    <td><?php echo $row['phone']; ?></td>
                                    <td><?php echo $row['city']; ?></td>
                                    <td><?php echo $row['status']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Requests Report (only for manager & admin) -->
            <?php if (in_array($user_role, ['super_admin', 'kebele_manager'])): ?>
                <div class="data-card">
                    <div class="report-header">
                        <h5><i class="fas fa-paper-plane text-warning"></i> Resident Requests</h5>
                        <a href="?export=requests" class="btn btn-export"><i class="fas fa-download"></i> Export CSV</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Resident</th>
                                    <th>Type</th>
                                    <th>Subject</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $reqs = $conn->query("SELECT rr.id, CONCAT(i.fname,' ',i.lname) as resident, rr.request_type, rr.subject, rr.status, DATE(rr.created_at) as date FROM resident_requests rr JOIN individual i ON rr.resident_id=i.id ORDER BY rr.id DESC LIMIT 100");
                                while ($r = $reqs->fetch_assoc()):
                                ?>
                                    <tr>
                                        <td><?php echo $r['id']; ?></td>
                                        <td><?php echo $r['resident']; ?></td>
                                        <td><span class="badge bg-secondary"><?php echo ucfirst(str_replace('_', ' ', $r['request_type'])); ?></span></td>
                                        <td><?php echo $r['subject']; ?></td>
                                        <td><span class="badge bg-<?php echo $r['status'] == 'pending' ? 'warning' : ($r['status'] == 'approved' ? 'success' : ($r['status'] == 'completed' ? 'info' : 'danger')); ?>"><?php echo strtoupper($r['status']); ?></span></td>
                                        <td><?php echo $r['date']; ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Events Report -->
            <div class="data-card">
                <div class="report-header">
                    <h5><i class="fas fa-calendar-alt text-info"></i> Community Events</h5>
                    <a href="?export=events" class="btn btn-export"><i class="fas fa-download"></i> Export CSV</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Event Title</th>
                                <th>Type</th>
                                <th>Date</th>
                                <th>Venue</th>
                                <th>Attended</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $ev = $conn->query("SELECT e.id, e.event_title, e.event_type, e.event_date, e.venue, (SELECT COUNT(*) FROM event_attendance WHERE event_id=e.id AND attendance_status='present') as attended FROM community_events e ORDER BY e.event_date DESC LIMIT 50");
                            while ($e = $ev->fetch_assoc()):
                            ?>
                                <tr>
                                    <td><?php echo $e['id']; ?></td>
                                    <td><?php echo $e['event_title']; ?></td>
                                    <td><?php echo $e['event_type']; ?></td>
                                    <td><?php echo $e['event_date']; ?></td>
                                    <td><?php echo $e['venue']; ?></td>
                                    <td><?php echo $e['attended']; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Social Support Report -->
            <div class="data-card">
                <div class="report-header">
                    <h5><i class="fas fa-hand-holding-heart text-danger"></i> Social Support Cases</h5>
                    <a href="?export=support" class="btn btn-export"><i class="fas fa-download"></i> Export CSV</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Resident</th>
                                <th>Category</th>
                                <th>Severity</th>
                                <th>Needs</th>
                                <th>Last Assistance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sup = $conn->query("SELECT CONCAT(i.fname,' ',i.lname) as resident, vr.category, vr.severity, vr.needs, vr.last_assistance_date FROM vulnerable_residents vr JOIN individual i ON vr.resident_id=i.id WHERE vr.status='active' LIMIT 50");
                            while ($s = $sup->fetch_assoc()):
                            ?>
                                <tr>
                                    <td><?php echo $s['resident']; ?></td>
                                    <td><span class="badge bg-secondary"><?php echo ucfirst(str_replace('_', ' ', $s['category'])); ?></span></td>
                                    <td><span class="badge bg-<?php echo $s['severity'] == 'critical' ? 'danger' : ($s['severity'] == 'high' ? 'warning' : 'info'); ?>"><?php echo ucfirst($s['severity']); ?></span></td>
                                    <td><?php echo substr($s['needs'], 0, 80); ?>...</td>
                                    <td><?php echo $s['last_assistance_date'] ? date('M d, Y', strtotime($s['last_assistance_date'])) : 'Never'; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('globalSearch')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') window.location.href = '../resident/search.php?quick=' + encodeURIComponent(this.value);
        });
    </script>
</body>

</html>