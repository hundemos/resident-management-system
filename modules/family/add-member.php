<?php
// modules/family/add-member.php - Add Member to Family (Modern Green)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$family_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$family_id) header("Location: index.php");

$family = $conn->query("SELECT family_name FROM family WHERE id = $family_id")->fetch_assoc();
if (!$family) header("Location: index.php");

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_member'])) {
    $fname = $conn->real_escape_string($_POST['fname']);
    $lname = $conn->real_escape_string($_POST['lname']);
    $sex = $_POST['sex'];
    $bdate = !empty($_POST['bdate']) ? $_POST['bdate'] : null;
    $relationship = $conn->real_escape_string($_POST['relationship']);
    $is_head = isset($_POST['is_head']) ? 1 : 0;

    // Insert as family member (is_resident = 0)
    $ind = $conn->prepare("INSERT INTO individual (fname, lname, bdate, sex, status, is_resident, created_by) VALUES (?, ?, ?, ?, 'active', 0, ?)");
    $ind->bind_param("ssssi", $fname, $lname, $bdate, $sex, $_SESSION['user_id']);
    $ind->execute();
    $ind_id = $conn->insert_id;

    // Link to family
    $fm = $conn->prepare("INSERT INTO family_members (family_id, individual_id, relationship, is_head) VALUES (?, ?, ?, ?)");
    $fm->bind_param("iisi", $family_id, $ind_id, $relationship, $is_head);
    $fm->execute();

    // Update family total members
    $total = $conn->query("SELECT COUNT(*) as c FROM family_members WHERE family_id = $family_id")->fetch_assoc()['c'];
    $conn->query("UPDATE family SET total_members = $total WHERE id = $family_id");

    if ($is_head) {
        $conn->query("UPDATE family SET family_head_id = $ind_id WHERE id = $family_id");
    }

    $message = "Member added successfully!";
    $message_type = "success";
    echo "<script>setTimeout(function(){ window.location.href = 'view.php?id=$family_id'; }, 1500);</script>";
}

$user_role = $_SESSION['user_role'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Add Member - RMS</title>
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
                    <h2>Add Member to Family</h2>
                    <p><?php echo htmlspecialchars($family['family_name']); ?></p>
                </div>
                <a href="view.php?id=<?php echo $family_id; ?>" class="btn btn-light"><i class="fas fa-arrow-left"></i> Back</a>
            </div>

            <div class="data-card" style="max-width: 600px; margin: 0 auto;">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3"><label>First Name *</label><input type="text" name="fname" class="form-control" required></div>
                    <div class="mb-3"><label>Last Name *</label><input type="text" name="lname" class="form-control" required></div>
                    <div class="mb-3"><label>Sex *</label><select name="sex" class="form-select" required>
                            <option value="">-- Select --</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select></div>
                    <div class="mb-3"><label>Birth Date</label><input type="date" name="bdate" class="form-control"></div>
                    <div class="mb-3"><label>Relationship *</label><input type="text" name="relationship" class="form-control" placeholder="e.g., Spouse, Child, Parent" required></div>
                    <div class="mb-3 form-check"><input type="checkbox" name="is_head" class="form-check-input" value="1"> <label class="form-check-label">Make Head of Family</label></div>
                    <button type="submit" name="add_member" class="btn btn-primary w-100">Add Member</button>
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