<?php
// modules/settings/index.php - System Settings (Modern Green)
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'super_admin') {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = '';
$message_type = '';

// Get current settings
$settings = [];
$result = $conn->query("SELECT setting_key, setting_value FROM system_settings");
while ($row = $result->fetch_assoc()) $settings[$row['setting_key']] = $row['setting_value'];

$system_name = $settings['system_name'] ?? 'Resident Management System';
$system_email = $settings['system_email'] ?? 'admin@kebele.gov.et';
$system_phone = $settings['system_phone'] ?? '+251-911-000000';
$id_card_validity = $settings['id_card_validity_years'] ?? 1;
$default_language = $settings['default_language'] ?? 'en';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $system_name = $conn->real_escape_string($_POST['system_name']);
    $system_email = $conn->real_escape_string($_POST['system_email']);
    $system_phone = $conn->real_escape_string($_POST['system_phone']);
    $id_card_validity = (int)$_POST['id_card_validity'];
    $default_language = $_POST['default_language'];
    $settings_arr = [
        'system_name' => $system_name,
        'system_email' => $system_email,
        'system_phone' => $system_phone,
        'id_card_validity_years' => $id_card_validity,
        'default_language' => $default_language
    ];
    foreach ($settings_arr as $key => $val) {
        $check = $conn->query("SELECT id FROM system_settings WHERE setting_key = '$key'");
        if ($check->num_rows > 0) $conn->query("UPDATE system_settings SET setting_value = '$val' WHERE setting_key = '$key'");
        else $conn->query("INSERT INTO system_settings (setting_key, setting_value) VALUES ('$key', '$val')");
    }
    $message = "Settings saved successfully!";
    $message_type = "success";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>My Profile - RMS</title>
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
                    <h2>System Settings</h2>
                </div>
            </div>
            <?php if ($message): ?><div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div><?php endif; ?>
            <div class="form-card">
                <form method="POST">
                    <div class="mb-3"><label>System Name</label><input type="text" name="system_name" class="form-control" value="<?php echo htmlspecialchars($system_name); ?>"></div>
                    <div class="mb-3"><label>System Email</label><input type="email" name="system_email" class="form-control" value="<?php echo htmlspecialchars($system_email); ?>"></div>
                    <div class="mb-3"><label>System Phone</label><input type="text" name="system_phone" class="form-control" value="<?php echo htmlspecialchars($system_phone); ?>"></div>
                    <div class="mb-3"><label>ID Card Validity (years)</label><input type="number" name="id_card_validity" class="form-control" value="<?php echo $id_card_validity; ?>" min="1" max="10"></div>
                    <div class="mb-3"><label>Default Language</label><select name="default_language" class="form-select">
                            <option value="en" <?php echo ($default_language == 'en') ? 'selected' : ''; ?>>English</option>
                            <option value="am" <?php echo ($default_language == 'am') ? 'selected' : ''; ?>>አማርኛ</option>
                            <option value="om" <?php echo ($default_language == 'om') ? 'selected' : ''; ?>>Oromiffa</option>
                        </select></div>
                    <button type="submit" class="btn btn-primary">Save Settings</button>
                </form>
            </div>
        </main>
    </div>
</body>

</html>