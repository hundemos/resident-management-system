<?php
// modules/house/add.php - Add House (Modern Green)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_role = $_SESSION['user_role'];
$message = '';
$message_type = '';

// Get next auto house number
$max = $conn->query("SELECT MAX(CAST(SUBSTRING(house_number, 3) AS UNSIGNED)) as max_num FROM house WHERE house_number LIKE 'H-%'")->fetch_assoc()['max_num'];
$next_num = str_pad(($max + 1), 4, '0', STR_PAD_LEFT);
$auto_house_number = "H-" . $next_num;

// Get residents for owner dropdown
$residents = $conn->query("SELECT id, fname, lname, kebele_id FROM individual WHERE is_resident=1 AND status='active' ORDER BY fname");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_house'])) {
    $house_number = $conn->real_escape_string($_POST['house_number']);
    $total_rooms = (int)$_POST['total_rooms'];
    $owner_id = !empty($_POST['owner_id']) ? (int)$_POST['owner_id'] : NULL;
    $status = $_POST['status'];
    $check = $conn->query("SELECT id FROM house WHERE house_number = '$house_number'");
    if ($check->num_rows > 0) {
        $message = "House number already exists!";
        $message_type = "danger";
    } else {
        $stmt = $conn->prepare("INSERT INTO house (house_number, total_rooms, occupied_rooms, owner_id, status) VALUES (?, ?, 0, ?, ?)");
        $stmt->bind_param("siii", $house_number, $total_rooms, $owner_id, $status);
        if ($stmt->execute()) {
            $message = "House added successfully!";
            $message_type = "success";
            echo "<script>setTimeout(function(){ window.location.href = 'index.php'; }, 1500);</script>";
        } else {
            $message = "Error: " . $conn->error;
            $message_type = "danger";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add House - RMS</title>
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
                    <h2>Add New House</h2>
                    <p class="mb-0">Register a house in the kebele</p>
                </div>
                <a href="index.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Back</a>
            </div>

            <div class="form-card">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="auto-number-box">
                        <i class="fas fa-home"></i> Next Available: <strong><?php echo $auto_house_number; ?></strong>
                    </div>
                    <input type="hidden" name="house_number" value="<?php echo $auto_house_number; ?>">
                    <div class="mb-3">
                        <label class="form-label">Total Rooms</label>
                        <input type="number" name="total_rooms" class="form-control" value="1" min="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Owner (Optional)</label>
                        <select name="owner_id" class="form-select">
                            <option value="">-- No owner --</option>
                            <?php while ($r = $residents->fetch_assoc()): ?>
                                <option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['fname'] . ' ' . $r['lname']); ?> (ID: <?php echo $r['kebele_id']; ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="vacant">Vacant</option>
                            <option value="occupied">Occupied</option>
                            <option value="under_maintenance">Under Maintenance</option>
                        </select>
                    </div>
                    <button type="submit" name="add_house" class="btn btn-primary w-100">Add House</button>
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