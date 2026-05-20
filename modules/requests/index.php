<?php
// modules/requests/index.php - Resident Request Management (Modern Green)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_role = $_SESSION['user_role'];
$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Handle response submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['respond'])) {
    $request_id = (int)$_POST['request_id'];
    $status = $_POST['status'];
    $response = $conn->real_escape_string($_POST['response']);
    $stmt = $conn->prepare("UPDATE resident_requests SET status = ?, admin_response = ?, responded_by = ?, responded_at = NOW() WHERE id = ?");
    $stmt->bind_param("ssii", $status, $response, $user_id, $request_id);
    if ($stmt->execute()) {
        $message = "Response saved!";
        $message_type = "success";
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "danger";
    }
}

// Filters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$type_filter = isset($_GET['type']) ? $_GET['type'] : 'all';
$sql = "SELECT rr.*, i.fname, i.lname, i.phone, i.kebele_id 
        FROM resident_requests rr
        JOIN individual i ON rr.resident_id = i.id
        WHERE 1=1";
if ($status_filter != 'all') $sql .= " AND rr.status = '$status_filter'";
if ($type_filter != 'all') $sql .= " AND rr.request_type = '$type_filter'";
$sql .= " ORDER BY 
    CASE rr.status WHEN 'pending' THEN 1 WHEN 'reviewing' THEN 2 ELSE 3 END,
    rr.created_at DESC";
$requests = $conn->query($sql);
$stats = [];
$stats['pending'] = $conn->query("SELECT COUNT(*) as c FROM resident_requests WHERE status='pending'")->fetch_assoc()['c'];
$stats['approved'] = $conn->query("SELECT COUNT(*) as c FROM resident_requests WHERE status='approved'")->fetch_assoc()['c'];
$stats['completed'] = $conn->query("SELECT COUNT(*) as c FROM resident_requests WHERE status='completed'")->fetch_assoc()['c'];
$stats['rejected'] = $conn->query("SELECT COUNT(*) as c FROM resident_requests WHERE status='rejected'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Requests - RMS</title>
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
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 24px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
            transition: 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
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

        @media(max-width:900px) {
            .main-layout {
                flex-direction: column;
                padding: 15px;
            }

            .modern-sidebar {
                width: 100%;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="main-layout">
        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/resident_system/includes/sidebar.php'; ?>

        <main class="dashboard-content">
            <div class="top-header">
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="globalSearch" placeholder="Search requests..."></div>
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
                    <h2>Resident Requests</h2>
                    <p class="mb-0">View and respond to resident service requests</p>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show"><?php echo $message; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card"><i class="fas fa-clock fa-2x text-warning mb-2"></i>
                    <h2><?php echo $stats['pending']; ?></h2>
                    <p>Pending</p>
                </div>
                <div class="stat-card"><i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                    <h2><?php echo $stats['approved']; ?></h2>
                    <p>Approved</p>
                </div>
                <div class="stat-card"><i class="fas fa-check-double fa-2x text-info mb-2"></i>
                    <h2><?php echo $stats['completed']; ?></h2>
                    <p>Completed</p>
                </div>
                <div class="stat-card"><i class="fas fa-times-circle fa-2x text-danger mb-2"></i>
                    <h2><?php echo $stats['rejected']; ?></h2>
                    <p>Rejected</p>
                </div>
            </div>

            <div class="data-table">
                <form method="GET" class="row g-3 mb-3">
                    <div class="col-md-4"><label>Status</label><select name="status" class="form-select" onchange="this.form.submit()">
                            <option value="all" <?php echo ($status_filter == 'all') ? 'selected' : ''; ?>>All</option>
                            <option value="pending" <?php echo ($status_filter == 'pending') ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo ($status_filter == 'approved') ? 'selected' : ''; ?>>Approved</option>
                            <option value="completed" <?php echo ($status_filter == 'completed') ? 'selected' : ''; ?>>Completed</option>
                            <option value="rejected" <?php echo ($status_filter == 'rejected') ? 'selected' : ''; ?>>Rejected</option>
                        </select></div>
                    <div class="col-md-4"><label>Type</label><select name="type" class="form-select" onchange="this.form.submit()">
                            <option value="all" <?php echo ($type_filter == 'all') ? 'selected' : ''; ?>>All Types</option>
                            <option value="id_renewal" <?php echo ($type_filter == 'id_renewal') ? 'selected' : ''; ?>>ID Renewal</option>
                            <option value="address_change" <?php echo ($type_filter == 'address_change') ? 'selected' : ''; ?>>Address Change</option>
                            <option value="support_request" <?php echo ($type_filter == 'support_request') ? 'selected' : ''; ?>>Support Request</option>
                            <option value="complaint" <?php echo ($type_filter == 'complaint') ? 'selected' : ''; ?>>Complaint</option>
                        </select></div>
                    <div class="col-md-4"><label>&nbsp;</label>
                        <div><a href="index.php" class="btn btn-secondary w-100">Clear Filters</a></div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Date</th>
                                <th>Resident</th>
                                <th>Kebele ID</th>
                                <th>Type</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($requests && $requests->num_rows > 0): ?>
                                <?php while ($req = $requests->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $req['id']; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($req['created_at'])); ?></td>
                                        <td><?php echo htmlspecialchars($req['fname'] . ' ' . $req['lname']); ?><br><small class="text-muted"><?php echo $req['phone']; ?></small></td>
                                        <td><?php echo $req['kebele_id']; ?></td>
                                        <td><span class="badge bg-secondary"><?php echo ucfirst(str_replace('_', ' ', $req['request_type'])); ?></span></td>
                                        <td><?php echo htmlspecialchars($req['subject']); ?></td>
                                        <td><span class="badge bg-<?php echo $req['status'] == 'pending' ? 'warning' : ($req['status'] == 'approved' ? 'success' : ($req['status'] == 'completed' ? 'info' : 'danger')); ?>"><?php echo strtoupper($req['status']); ?></span></td>
                                        <td><button class="btn btn-sm btn-primary respond-btn" data-id="<?php echo $req['id']; ?>" data-resident="<?php echo htmlspecialchars($req['fname'] . ' ' . $req['lname']); ?>" data-type="<?php echo $req['request_type']; ?>" data-subject="<?php echo htmlspecialchars($req['subject']); ?>" data-message="<?php echo htmlspecialchars($req['message']); ?>" data-status="<?php echo $req['status']; ?>" data-response="<?php echo htmlspecialchars($req['admin_response']); ?>">Respond</button></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">No requests found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Respond Modal -->
    <div class="modal fade" id="respondModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-reply"></i> Respond to Request</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="request_id" id="req_id">
                        <p><strong>Resident:</strong> <span id="resident_name"></span></p>
                        <p><strong>Type:</strong> <span id="req_type"></span></p>
                        <p><strong>Subject:</strong> <span id="req_subject"></span></p>
                        <p><strong>Message:</strong></p>
                        <div class="bg-light p-2 rounded mb-3" id="req_message"></div>
                        <div class="mb-3">
                            <label class="form-label">Update Status</label>
                            <select name="status" class="form-select" required>
                                <option value="pending">Pending</option>
                                <option value="approved">Approved</option>
                                <option value="rejected">Rejected</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Response Message</label>
                            <textarea name="response" class="form-control" rows="4"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="respond" class="btn btn-primary">Save Response</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const respondBtns = document.querySelectorAll('.respond-btn');
        const modal = new bootstrap.Modal(document.getElementById('respondModal'));
        respondBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                document.getElementById('req_id').value = this.dataset.id;
                document.getElementById('resident_name').textContent = this.dataset.resident;
                document.getElementById('req_type').textContent = this.dataset.type.replace(/_/g, ' ').toUpperCase();
                document.getElementById('req_subject').textContent = this.dataset.subject;
                document.getElementById('req_message').textContent = this.dataset.message;
                const statusSelect = document.querySelector('select[name="status"]');
                statusSelect.value = this.dataset.status;
                document.querySelector('textarea[name="response"]').value = this.dataset.response || '';
                modal.show();
            });
        });
        document.getElementById('globalSearch')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') window.location.href = 'index.php?search=' + encodeURIComponent(this.value);
        });
    </script>
</body>

</html>