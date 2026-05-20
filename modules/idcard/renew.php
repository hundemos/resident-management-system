<?php
// modules/idcard/renew.php - Renew ID Card (add 1 year)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = '';
$message_type = '';

// Residents with ID expiring within next 90 days (or already expired)
$residents = $conn->query("
    SELECT id, fname, lname, id_card_expiry_date, phone 
    FROM individual 
    WHERE is_resident = 1 
      AND id_card_expiry_date IS NOT NULL 
      AND id_card_expiry_date <= DATE_ADD(CURDATE(), INTERVAL 90 DAY)
    ORDER BY id_card_expiry_date ASC
");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['renew'])) {
    $resident_id = (int)$_POST['resident_id'];

    // Get current expiry date
    $current = $conn->query("SELECT id_card_expiry_date FROM individual WHERE id = $resident_id")->fetch_assoc();
    $current_expiry = $current['id_card_expiry_date'];

    // Calculate new expiry: +1 year from current expiry, or from today if already expired
    if ($current_expiry && strtotime($current_expiry) < time()) {
        $new_expiry = date('Y-m-d', strtotime('+1 year'));
    } else {
        $new_expiry = date('Y-m-d', strtotime($current_expiry . ' +1 year'));
    }
    $new_issue_date = date('Y-m-d');

    $stmt = $conn->prepare("UPDATE individual SET id_card_issue_date = ?, id_card_expiry_date = ? WHERE id = ?");
    $stmt->bind_param("ssi", $new_issue_date, $new_expiry, $resident_id);

    if ($stmt->execute()) {
        $message = "ID Card renewed successfully! New expiry: " . date('M d, Y', strtotime($new_expiry));
        $message_type = "success";
        echo "<script>setTimeout(function(){ window.location.href = 'renew.php'; }, 1500);</script>";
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
    <title>Renew ID Card - RMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* Same styles as issue.php – include full style block */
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
            <div class="welcome-banner">
                <div>
                    <h2>Renew ID Card</h2>
                    <p class="mb-0">Extend validity by 1 year</p>
                </div>
                <a href="../../index.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Back</a>
            </div>

            <div class="form-card">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                <?php if ($residents->num_rows == 0): ?>
                    <div class="alert alert-info">No residents need renewal at this time.</div>
                <?php else: ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Select Resident *</label>
                            <select name="resident_id" class="form-select" required>
                                <option value="">-- Choose resident --</option>
                                <?php while ($r = $residents->fetch_assoc()): ?>
                                    <option value="<?php echo $r['id']; ?>">
                                        <?php echo htmlspecialchars($r['fname'] . ' ' . $r['lname']); ?>
                                        (expires: <?php echo date('M d, Y', strtotime($r['id_card_expiry_date'])); ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> Renewing will add <strong>1 year</strong> to the current expiry date.
                        </div>
                        <button type="submit" name="renew" class="btn btn-primary w-100">Renew ID Card</button>
                    </form>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>