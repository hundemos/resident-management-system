<?php
// modules/appointments/availability.php - Staff Availability Settings (Modern Green)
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

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_availability'])) {
    // Delete old availability for this staff
    $conn->query("DELETE FROM staff_availability WHERE staff_id = $staff_id");

    // Insert new availability for each day
    $days = [1, 2, 3, 4, 5, 6, 7];
    foreach ($days as $day) {
        $enabled = isset($_POST["day_$day"]) ? 1 : 0;
        if ($enabled) {
            $start = $_POST["start_$day"];
            $end = $_POST["end_$day"];
            $duration = (int)$_POST["duration_$day"];
            $stmt = $conn->prepare("INSERT INTO staff_availability (staff_id, day_of_week, start_time, end_time, slot_duration, is_available) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->bind_param("iissi", $staff_id, $day, $start, $end, $duration);
            $stmt->execute();
        }
    }
    $message = "Availability updated successfully!";
    $message_type = "success";
}

// Load current availability
$availability = [];
$result = $conn->query("SELECT * FROM staff_availability WHERE staff_id = $staff_id");
while ($row = $result->fetch_assoc()) {
    $availability[$row['day_of_week']] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Availability - RMS</title>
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
            overflow-x: auto;
        }

        .form-table {
            width: 100%;
        }

        .form-table td,
        .form-table th {
            padding: 12px;
            vertical-align: middle;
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
            <div class="top-header">
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="globalSearch" placeholder="Search..."></div>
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
                    <h2>Set Your Availability</h2>
                    <p class="mb-0">Define your working hours for appointments</p>
                </div>
                <a href="manage.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Back</a>
            </div>

            <div class="data-card">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="table-responsive">
                        <table class="table table-bordered form-table">
                            <thead class="table-light">
                                <tr>
                                    <th>Day</th>
                                    <th>Available</th>
                                    <th>Start Time</th>
                                    <th>End Time</th>
                                    <th>Slot Duration (min)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $days = [
                                    1 => 'Monday',
                                    2 => 'Tuesday',
                                    3 => 'Wednesday',
                                    4 => 'Thursday',
                                    5 => 'Friday',
                                    6 => 'Saturday',
                                    7 => 'Sunday'
                                ];
                                foreach ($days as $num => $name):
                                    $avail = isset($availability[$num]);
                                    $start = $avail ? $availability[$num]['start_time'] : '09:00:00';
                                    $end = $avail ? $availability[$num]['end_time'] : '17:00:00';
                                    $duration = $avail ? $availability[$num]['slot_duration'] : 30;
                                ?>
                                    <tr>
                                        <td><strong><?php echo $name; ?></strong></td>
                                        <td><input type="checkbox" name="day_<?php echo $num; ?>" value="1" <?php echo $avail ? 'checked' : ''; ?>></td>
                                        <td><input type="time" name="start_<?php echo $num; ?>" class="form-control" value="<?php echo substr($start, 0, 5); ?>" style="width: 110px;"></td>
                                        <td><input type="time" name="end_<?php echo $num; ?>" class="form-control" value="<?php echo substr($end, 0, 5); ?>" style="width: 110px;"></td>
                                        <td>
                                            <select name="duration_<?php echo $num; ?>" class="form-select" style="width: 100px;">
                                                <option value="15" <?php echo ($duration == 15) ? 'selected' : ''; ?>>15 min</option>
                                                <option value="30" <?php echo ($duration == 30) ? 'selected' : ''; ?>>30 min</option>
                                                <option value="45" <?php echo ($duration == 45) ? 'selected' : ''; ?>>45 min</option>
                                                <option value="60" <?php echo ($duration == 60) ? 'selected' : ''; ?>>60 min</option>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3 text-center">
                        <button type="submit" name="save_availability" class="btn btn-primary px-5">Save Availability</button>
                    </div>
                </form>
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