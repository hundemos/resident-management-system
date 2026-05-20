<?php
// resident/dashboard.php - Resident Portal (Modern Green)
session_start();
if (!isset($_SESSION['resident_login']) || $_SESSION['resident_login'] !== true) {
    header("Location: ../resident-login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$resident_id = $_SESSION['resident_id'];
$resident = $conn->query("SELECT i.*, a.city, a.kebele FROM individual i LEFT JOIN address a ON i.id=a.id WHERE i.id=$resident_id")->fetch_assoc();

// Get ACTIVE announcements (status='active' and not expired)
$announcements = $conn->query("
    SELECT * FROM announcements 
    WHERE status = 'active' 
    AND (expiry_date IS NULL OR expiry_date >= CURDATE())
    ORDER BY 
        CASE priority 
            WHEN 'urgent' THEN 1
            WHEN 'high' THEN 2
            WHEN 'medium' THEN 3
            ELSE 4
        END,
        created_at DESC
");

// Get upcoming events
$events = $conn->query("
    SELECT * FROM community_events 
    WHERE status IN ('scheduled', 'ongoing') 
    AND event_date >= CURDATE()
    ORDER BY event_date ASC
    LIMIT 5
");

// Get resident's own requests
$my_requests = $conn->query("
    SELECT * FROM resident_requests 
    WHERE resident_id = $resident_id 
    ORDER BY created_at DESC 
    LIMIT 5
");

// Get resident's upcoming appointments
$appointments = $conn->query("
    SELECT a.*, u.full_name as staff_name 
    FROM appointments a 
    JOIN users u ON a.staff_id = u.id 
    WHERE a.resident_id = $resident_id 
    AND a.appointment_date >= CURDATE()
    ORDER BY a.appointment_date ASC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Dashboard - RMS</title>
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
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .modern-card {
            background: white;
            border-radius: 24px;
            padding: 20px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
            text-align: center;
        }

        .announcement-card,
        .event-card,
        .request-card,
        .appointment-card {
            background: white;
            border-radius: 20px;
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            border-left: 4px solid #1f7a63;
        }

        .priority-urgent {
            border-left-color: #dc3545;
            background: #fff5f5;
        }

        .priority-high {
            border-left-color: #fd7e14;
            background: #fff8f0;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 15px;
            border-left: 4px solid #1f7a63;
            padding-left: 12px;
        }

        .btn-sm {
            border-radius: 12px;
        }

        @media(max-width:900px) {
            .main-layout {
                flex-direction: column;
                padding: 15px;
            }

            .modern-sidebar {
                width: 100%;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="main-layout">
        <aside class="modern-sidebar">
            <div>
                <div class="sidebar-logo"><i class="fas fa-bolt"></i> Resident Portal</div>
                <nav class="sidebar-menu">
                    <a href="dashboard.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    <a href="new-request.php"><i class="fas fa-paper-plane"></i> Submit Request</a>
                    <a href="my-requests.php"><i class="fas fa-list"></i> My Requests</a>
                    <a href="book-appointment.php"><i class="fas fa-calendar-plus"></i> Book Appointment</a>
                    <a href="my-appointments.php"><i class="fas fa-calendar-check"></i> My Appointments</a>
                    <a href="../profile.php"><i class="fas fa-user-edit"></i> My Profile</a>
                    <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </nav>
            </div>
            <div class="logout-box"><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
        </aside>

        <main class="dashboard-content">
            <div class="top-header">
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="globalSearch" placeholder="Search..."></div>
                <div class="header-right">
                    <div class="notification-bell" onclick="window.location.href='my-appointments.php'"><i class="fas fa-bell"></i><span>0</span></div>
                    <div class="profile-box" onclick="window.location.href='../profile.php'">
                        <div class="profile-avatar"><?php echo strtoupper(substr($_SESSION['resident_name'], 0, 1)); ?></div>
                        <div>
                            <h6 class="mb-0"><?php echo $_SESSION['resident_name']; ?></h6>
                        </div>
                    </div>
                </div>
            </div>
            <div class="welcome-banner">
                <div>
                    <h2>Welcome, <?php echo htmlspecialchars($resident['fname']); ?>!</h2>
                    <p>Kebele ID: <?php echo $resident['kebele_id']; ?></p>
                </div>
                <button onclick="window.location.reload()" class="btn btn-light">Refresh</button>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="modern-card"><i class="fas fa-bullhorn fa-2x text-warning mb-2"></i>
                    <h3><?php echo $announcements->num_rows; ?></h3>
                    <p>Announcements</p>
                </div>
                <div class="modern-card"><i class="fas fa-calendar-alt fa-2x text-info mb-2"></i>
                    <h3><?php echo $events->num_rows; ?></h3>
                    <p>Upcoming Events</p>
                </div>
                <div class="modern-card"><i class="fas fa-paper-plane fa-2x text-primary mb-2"></i>
                    <h3><?php echo $my_requests->num_rows; ?></h3>
                    <p>My Requests</p>
                </div>
            </div>

            <div class="row">
                <!-- Announcements Section -->
                <div class="col-md-6">
                    <div class="section-title"><i class="fas fa-bullhorn"></i> Latest Announcements</div>
                    <?php if ($announcements->num_rows > 0): ?>
                        <?php while ($ann = $announcements->fetch_assoc()):
                            $priority_class = '';
                            if ($ann['priority'] == 'urgent') $priority_class = 'priority-urgent';
                            elseif ($ann['priority'] == 'high') $priority_class = 'priority-high';
                        ?>
                            <div class="announcement-card <?php echo $priority_class; ?>">
                                <div class="d-flex justify-content-between">
                                    <strong><?php echo htmlspecialchars($ann['title']); ?></strong>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($ann['created_at'])); ?></small>
                                </div>
                                <p class="mt-2"><?php echo nl2br(htmlspecialchars($ann['message'])); ?></p>
                                <span class="badge bg-secondary"><?php echo ucfirst($ann['announcement_type']); ?></span>
                                <?php if ($ann['priority'] == 'urgent'): ?>
                                    <span class="badge bg-danger ms-1">URGENT</span>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="alert alert-info">No announcements at this time.</div>
                    <?php endif; ?>
                </div>

                <!-- Events Section -->
                <div class="col-md-6">
                    <div class="section-title"><i class="fas fa-calendar-alt"></i> Upcoming Events</div>
                    <?php if ($events->num_rows > 0): ?>
                        <?php while ($ev = $events->fetch_assoc()): ?>
                            <div class="event-card">
                                <div class="d-flex justify-content-between">
                                    <strong><?php echo htmlspecialchars($ev['event_title']); ?></strong>
                                    <?php if ($ev['event_date'] == date('Y-m-d')): ?>
                                        <span class="badge bg-success">Today</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-muted small mb-1">
                                    <i class="fas fa-calendar"></i> <?php echo date('l, M d, Y', strtotime($ev['event_date'])); ?>
                                    <?php if ($ev['event_time']): ?> at <?php echo date('h:i A', strtotime($ev['event_time'])); ?><?php endif; ?>
                                </p>
                                <p class="text-muted small"><i class="fas fa-map-marker-alt"></i> <?php echo $ev['venue'] ?: 'Venue TBD'; ?></p>
                                <p><?php echo nl2br(htmlspecialchars(substr($ev['description'], 0, 150))); ?>...</p>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="alert alert-info">No upcoming events.</div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- My Requests -->
            <div class="section-title mt-4"><i class="fas fa-paper-plane"></i> My Recent Requests</div>
            <?php if ($my_requests->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Response</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($req = $my_requests->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($req['created_at'])); ?></td>
                                    <td><span class="badge bg-secondary"><?php echo ucfirst(str_replace('_', ' ', $req['request_type'])); ?></span></td>
                                    <td><?php echo htmlspecialchars($req['subject']); ?></td>
                                    <td><span class="badge bg-<?php echo $req['status'] == 'pending' ? 'warning' : ($req['status'] == 'approved' ? 'success' : ($req['status'] == 'completed' ? 'info' : 'danger')); ?>"><?php echo strtoupper($req['status']); ?></span></td>
                                    <td><?php echo htmlspecialchars($req['admin_response'] ?? 'Awaiting...'); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">You have not submitted any requests. <a href="new-request.php">Submit one now</a>.</div>
            <?php endif; ?>

            <!-- Upcoming Appointments -->
            <div class="section-title mt-4"><i class="fas fa-calendar-check"></i> Upcoming Appointments</div>
            <?php if ($appointments->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>With</th>
                                <th>Type</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($apt = $appointments->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?></td>
                                    <td><?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></td>
                                    <td><?php echo htmlspecialchars($apt['staff_name']); ?></td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $apt['appointment_type'])); ?></td>
                                    <td><span class="badge bg-<?php echo $apt['status'] == 'pending' ? 'warning' : ($apt['status'] == 'confirmed' ? 'success' : 'secondary'); ?>"><?php echo strtoupper($apt['status']); ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">No upcoming appointments. <a href="book-appointment.php">Book one now</a>.</div>
            <?php endif; ?>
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