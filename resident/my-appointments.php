<?php
// resident/my-appointments.php - My Appointments (Modern Green)
session_start();
if (!isset($_SESSION['resident_login']) || $_SESSION['resident_login'] !== true) {
    header("Location: ../resident-login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);
$resident_id = $_SESSION['resident_id'];

// Cancel appointment
if (isset($_GET['cancel'])) {
    $id = (int)$_GET['cancel'];
    $conn->query("UPDATE appointments SET status='cancelled', cancellation_reason='Cancelled by resident' WHERE id=$id AND resident_id=$resident_id");
    echo "<script>alert('Appointment cancelled.'); window.location.href='my-appointments.php';</script>";
}

$appointments = $conn->query("SELECT a.*, u.full_name as staff_name, u.role as staff_role FROM appointments a JOIN users u ON a.staff_id = u.id WHERE a.resident_id = $resident_id ORDER BY a.appointment_date DESC, a.appointment_time DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Request - Resident Portal</title>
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

        .form-card {
            background: white;
            border-radius: 25px;
            padding: 25px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
            max-width: 700px;
            margin: 0 auto;
        }

        .btn-primary {
            background: #1f7a63;
            border: none;
        }

        .btn-primary:hover {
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
        <aside class="modern-sidebar">
            <div>
                <div class="sidebar-logo"><i class="fas fa-bolt"></i> Resident Portal</div>
                <nav class="sidebar-menu">
                    <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    <a href="new-request.php" class="active"><i class="fas fa-paper-plane"></i> Submit Request</a>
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
            <div class="welcome-banner">
                <div>
                    <h2>My Appointments</h2>
                    <p class="mb-0">View your scheduled appointments</p>
                </div><a href="book-appointment.php" class="btn btn-light"><i class="fas fa-plus"></i> New Appointment</a>
            </div>
            <div class="data-table">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Staff</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Staff Notes</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($apt = $appointments->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?></td>
                                    <td><?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></td>
                                    <td><?php echo htmlspecialchars($apt['staff_name']); ?><br><small><?php echo ucfirst(str_replace('_', ' ', $apt['staff_role'])); ?></small></td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $apt['appointment_type'])); ?></td>
                                    <td><span class="badge bg-<?php echo $apt['status'] == 'pending' ? 'warning' : ($apt['status'] == 'confirmed' ? 'success' : ($apt['status'] == 'completed' ? 'info' : 'danger')); ?>"><?php echo strtoupper($apt['status']); ?></span></td>
                                    <td><?php echo nl2br(htmlspecialchars($apt['admin_notes'] ?? '')); ?></td>
                                    <td>
                                        <?php if ($apt['status'] == 'pending' || $apt['status'] == 'confirmed'): ?>
                                            <a href="?cancel=<?php echo $apt['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this appointment?')">Cancel</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>

</html>