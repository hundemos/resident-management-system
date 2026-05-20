<?php
// modules/community/support/view.php - View Case (Modern Green)
session_start();
if (!isset($_SESSION['user_id'])) header("Location: ../../../login.php");
$conn = new mysqli("localhost", "root", "", "resident_db");
$id = (int)$_GET['id'];
$case = $conn->query("SELECT vr.*, i.fname, i.lname, i.phone, i.kebele_id FROM vulnerable_residents vr JOIN individual i ON vr.resident_id=i.id WHERE vr.id=$id")->fetch_assoc();
if (!$case) header("Location: index.php");
$assistance = $conn->query("SELECT * FROM support_assistance_log WHERE case_id=$id ORDER BY provided_date DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - RMS</title>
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
            <div class="welcome-banner">
                <div>
                    <h2>Case Details</h2>
                    <p><?php echo $case['fname'] . ' ' . $case['lname']; ?></p>
                </div><a href="index.php" class="btn btn-light">Back</a>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="data-card">
                        <h5>Personal Info</h5>
                        <p>Name: <?php echo $case['fname'] . ' ' . $case['lname']; ?><br>Kebele ID: <?php echo $case['kebele_id']; ?><br>Phone: <?php echo $case['phone']; ?></p>
                        <h5>Case Info</h5>
                        <p>Category: <?php echo ucfirst(str_replace('_', ' ', $case['category'])); ?><br>Severity: <span class="badge bg-<?php echo $case['severity'] == 'critical' ? 'danger' : ($case['severity'] == 'high' ? 'warning' : 'info'); ?>"><?php echo ucfirst($case['severity']); ?></span><br>Needs: <?php echo nl2br(htmlspecialchars($case['needs'])); ?><br>Last Assistance: <?php echo $case['last_assistance_date'] ?: 'None'; ?></p>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="data-card">
                        <h5>Assistance History</h5>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Type</th>
                                        <th>Amount/Quantity</th>
                                        <th>Description</th>
                                    </tr>
                                </thead>
                                <tbody><?php while ($a = $assistance->fetch_assoc()): ?><tr>
                                            <td><?php echo $a['provided_date']; ?></td>
                                            <td><?php echo ucfirst($a['assistance_type']); ?></td>
                                            <td><?php echo $a['amount'] ? $a['amount'] . ' ETB' : ($a['quantity'] ? $a['quantity'] . ' items' : '-'); ?></td>
                                            <td><?php echo substr($a['description'], 0, 50); ?></td>
                                        </tr><?php endwhile; ?></tbody>
                            </table>
                        </div><a href="add-assistance.php?id=<?php echo $id; ?>" class="btn btn-primary w-100 mt-2">Record Assistance</a>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>

</html>