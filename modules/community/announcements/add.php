<?php
// modules/community/announcements/add.php - Add Announcement (Modern Green)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $title = $conn->real_escape_string($_POST['title']);
    $message_text = $conn->real_escape_string($_POST['message']);
    $announcement_type = $_POST['announcement_type'];
    $priority = $_POST['priority'];
    $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;

    $stmt = $conn->prepare("INSERT INTO announcements (title, message, announcement_type, priority, expiry_date, created_by, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
    $stmt->bind_param("sssssi", $title, $message_text, $announcement_type, $priority, $expiry_date, $_SESSION['user_id']);
    if ($stmt->execute()) {
        $message = "Announcement published!";
        $message_type = "success";
        echo "<script>setTimeout(function(){ window.location.href = 'index.php'; }, 1500);</script>";
    } else {
        $message = "Error: " . $conn->error;
        $message_type = "danger";
    }
}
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
                    <h2>New Announcement</h2>
                </div><a href="index.php" class="btn btn-light">Back</a>
            </div>
            <div class="data-card" style="max-width: 700px; margin: 0 auto;">
                <?php if ($message): ?><div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div><?php endif; ?>
                <form method="POST">
                    <div class="mb-3"><label>Title *</label><input type="text" name="title" class="form-control" required></div>
                    <div class="mb-3"><label>Message *</label><textarea name="message" class="form-control" rows="5" required></textarea></div>
                    <div class="row">
                        <div class="col-md-4 mb-3"><label>Type</label><select name="announcement_type" class="form-select">
                                <option value="general">General</option>
                                <option value="meeting">Meeting</option>
                                <option value="security">Security</option>
                                <option value="support">Support</option>
                                <option value="emergency">Emergency</option>
                            </select></div>
                        <div class="col-md-4 mb-3"><label>Priority</label><select name="priority" class="form-select">
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select></div>
                        <div class="col-md-4 mb-3"><label>Expiry Date</label><input type="date" name="expiry_date" class="form-control"></div>
                    </div>
                    <button type="submit" name="add" class="btn btn-primary w-100">Publish</button>
                </form>
            </div>
        </main>
    </div>
</body>

</html>