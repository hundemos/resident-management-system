<?php
// modules/appointments/manage.php - Staff Appointment Management (Modern Green)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_role = $_SESSION['user_role'];
$staff_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Update appointment status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $appointment_id = (int)$_POST['appointment_id'];
    $status = $_POST['status'];
    $admin_notes = $conn->real_escape_string($_POST['admin_notes']);
    $stmt = $conn->prepare("UPDATE appointments SET status = ?, admin_notes = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $admin_notes, $appointment_id);
    if ($stmt->execute()) {
        $message = "Appointment updated successfully!";
        $message_type = "success";
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "danger";
    }
}

// Get appointments based on role
if ($user_role == 'super_admin') {
    $appointments = $conn->query("
        SELECT a.*, i.fname, i.lname, i.kebele_id, i.phone, u.full_name as staff_name
        FROM appointments a
        JOIN individual i ON a.resident_id = i.id
        JOIN users u ON a.staff_id = u.id
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
    ");
} else {
    $stmt = $conn->prepare("
        SELECT a.*, i.fname, i.lname, i.kebele_id, i.phone
        FROM appointments a
        JOIN individual i ON a.resident_id = i.id
        WHERE a.staff_id = ?
        ORDER BY a.appointment_date ASC, a.appointment_time ASC
    ");
    $stmt->bind_param("i", $staff_id);
    $stmt->execute();
    $appointments = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments - RMS</title>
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

        .btn-sm {
            border-radius: 12px;
        }

        .today-row {
            background: #e8f5e9;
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
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="globalSearch" placeholder="Search appointments..."></div>
                <div class="header-right">
                    <div class="notification-bell" onclick="window.location.href='manage.php'"><i class="fas fa-bell"></i><span>0</span></div>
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
                    <h2>Appointment Management</h2>
                    <p class="mb-0">View and manage resident appointments</p>
                </div>
                <a href="availability.php" class="btn btn-light"><i class="fas fa-clock"></i> Set Availability</a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show"><?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <div class="data-table">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-dark">
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Resident</th>
                                <th>Kebele ID</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($appointments && $appointments->num_rows > 0): ?>
                                <?php while ($apt = $appointments->fetch_assoc()): ?>
                                    <tr class="<?php echo ($apt['appointment_date'] == date('Y-m-d')) ? 'today-row' : ''; ?>">
                                        <td><?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?>
                                            <?php if ($apt['appointment_date'] == date('Y-m-d')): ?><span class="badge bg-success ms-1">Today</span><?php endif; ?>
                                        </td>
                                        <td><?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></td>
                                        <td><strong><?php echo htmlspecialchars($apt['fname'] . ' ' . $apt['lname']); ?></strong><br><small class="text-muted"><?php echo $apt['phone']; ?></small></td>
                                        <td><?php echo $apt['kebele_id']; ?></td>
                                        <td><span class="badge bg-secondary"><?php echo ucfirst(str_replace('_', ' ', $apt['appointment_type'])); ?></span></td>
                                        <td>
                                            <span class="badge bg-<?php echo $apt['status'] == 'pending' ? 'warning' : ($apt['status'] == 'confirmed' ? 'success' : ($apt['status'] == 'completed' ? 'info' : 'danger')); ?>">
                                                <?php echo strtoupper($apt['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary manage-btn"
                                                data-id="<?php echo $apt['id']; ?>"
                                                data-resident="<?php echo htmlspecialchars($apt['fname'] . ' ' . $apt['lname']); ?>"
                                                data-kebele_id="<?php echo $apt['kebele_id']; ?>"
                                                data-type="<?php echo $apt['appointment_type']; ?>"
                                                data-date="<?php echo date('M d, Y', strtotime($apt['appointment_date'])); ?>"
                                                data-time="<?php echo date('h:i A', strtotime($apt['appointment_time'])); ?>"
                                                data-purpose="<?php echo htmlspecialchars($apt['purpose']); ?>"
                                                data-status="<?php echo $apt['status']; ?>"
                                                data-notes="<?php echo htmlspecialchars($apt['admin_notes']); ?>">
                                                <i class="fas fa-edit"></i> Manage
                                            </button>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center">No appointments found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Manage Appointment Modal -->
    <div class="modal fade" id="manageModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-calendar-check"></i> Manage Appointment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="appointment_id" id="appointment_id">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Resident:</strong> <span id="resident_name"></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Kebele ID:</strong> <span id="kebele_id"></span></p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Date:</strong> <span id="app_date"></span></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Time:</strong> <span id="app_time"></span></p>
                            </div>
                        </div>
                        <div class="mb-3">
                            <p><strong>Type:</strong> <span id="app_type"></span></p>
                        </div>
                        <div class="mb-3">
                            <p><strong>Purpose:</strong></p>
                            <div class="bg-light p-2 rounded" id="app_purpose"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Update Status</label>
                            <select name="status" class="form-select" required>
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                                <option value="no_show">No Show</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Staff Notes (visible to resident)</label>
                            <textarea name="admin_notes" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_status" class="btn btn-primary">Update Appointment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const manageBtns = document.querySelectorAll('.manage-btn');
        const modal = new bootstrap.Modal(document.getElementById('manageModal'));
        manageBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('appointment_id').value = this.dataset.id;
                document.getElementById('resident_name').textContent = this.dataset.resident;
                document.getElementById('kebele_id').textContent = this.dataset.kebele_id;
                document.getElementById('app_date').textContent = this.dataset.date;
                document.getElementById('app_time').textContent = this.dataset.time;
                document.getElementById('app_type').textContent = this.dataset.type.replace(/_/g, ' ').toUpperCase();
                document.getElementById('app_purpose').textContent = this.dataset.purpose || 'No purpose specified';
                const statusSelect = document.querySelector('select[name="status"]');
                statusSelect.value = this.dataset.status;
                document.querySelector('textarea[name="admin_notes"]').value = this.dataset.notes || '';
                modal.show();
            });
        });
        document.getElementById('globalSearch')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') window.location.href = 'manage.php?search=' + encodeURIComponent(this.value);
        });
    </script>
</body>

</html>