<?php
// modules/house/edit.php - Edit House (Modern Green)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_role = $_SESSION['user_role'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) header("Location: index.php");

$house = $conn->query("SELECT * FROM house WHERE id = $id")->fetch_assoc();
if (!$house) header("Location: index.php");

$residents = $conn->query("SELECT id, fname, lname, kebele_id FROM individual WHERE is_resident=1 AND status='active' ORDER BY fname");

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_house'])) {
    $house_number = $conn->real_escape_string($_POST['house_number']);
    $total_rooms = (int)$_POST['total_rooms'];
    $owner_id = !empty($_POST['owner_id']) ? (int)$_POST['owner_id'] : NULL;
    $status = $_POST['status'];
    $conn->query("UPDATE house SET house_number='$house_number', total_rooms=$total_rooms, owner_id=" . ($owner_id ? $owner_id : "NULL") . ", status='$status' WHERE id=$id");
    $message = "House updated!";
    $message_type = "success";
    // Refresh data
    $house = $conn->query("SELECT * FROM house WHERE id = $id")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Edit House - RMS</title>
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
            max-width: 600px;
            margin: 0 auto;
        }

        .auto-number-box {
            background: #e8f5e9;
            border: 1px solid #28a745;
            border-radius: 10px;
            padding: 10px;
            text-align: center;
            font-size: 1.2rem;
            font-weight: bold;
            color: #28a745;
            margin-bottom: 15px;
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
        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/resident_system/includes/sidebar.php'; ?>
        <main class="dashboard-content">
            <div class="top-header">...</div>
            <div class="welcome-banner">
                <div>
                    <h2>Edit House</h2>
                </div>
                <a href="index.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Back</a>
            </div>
            <div class="form-card">
                <?php if ($message): ?><div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div><?php endif; ?>
                <form method="POST">
                    <div class="mb-3"><label>House Number</label><input type="text" name="house_number" class="form-control" value="<?php echo htmlspecialchars($house['house_number']); ?>" required></div>
                    <div class="mb-3"><label>Total Rooms</label><input type="number" name="total_rooms" class="form-control" value="<?php echo $house['total_rooms']; ?>" required></div>
                    <div class="mb-3"><label>Owner</label><select name="owner_id" class="form-select">
                            <option value="">-- No owner --</option><?php while ($r = $residents->fetch_assoc()): ?><option value="<?php echo $r['id']; ?>" <?php echo ($house['owner_id'] == $r['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($r['fname'] . ' ' . $r['lname']); ?></option><?php endwhile; ?>
                        </select></div>
                    <div class="mb-3"><label>Status</label><select name="status" class="form-select">
                            <option value="vacant" <?php echo ($house['status'] == 'vacant') ? 'selected' : ''; ?>>Vacant</option>
                            <option value="occupied" <?php echo ($house['status'] == 'occupied') ? 'selected' : ''; ?>>Occupied</option>
                            <option value="under_maintenance" <?php echo ($house['status'] == 'under_maintenance') ? 'selected' : ''; ?>>Under Maintenance</option>
                        </select></div>
                    <button type="submit" name="update_house" class="btn btn-primary w-100">Update House</button>
                </form>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>