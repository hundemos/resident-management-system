<?php
// modules/family/edit.php - Edit Family (Modern Green)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$family_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$family_id) header("Location: index.php");

// Fetch family data
$family = $conn->query("SELECT * FROM family WHERE id = $family_id")->fetch_assoc();
if (!$family) header("Location: index.php");

$houses = $conn->query("SELECT id, house_number FROM house ORDER BY house_number");
$message = '';
$message_type = '';

// Update basic info
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_basic'])) {
    $family_name = $conn->real_escape_string($_POST['family_name']);
    $house_id = !empty($_POST['house_id']) ? (int)$_POST['house_id'] : null;
    $conn->query("UPDATE family SET family_name = '$family_name', house_id = " . ($house_id ? $house_id : "NULL") . " WHERE id = $family_id");
    $message = "Basic info updated!";
    $message_type = "success";
    $family = $conn->query("SELECT * FROM family WHERE id = $family_id")->fetch_assoc();
}

// Remove member
if (isset($_GET['remove_member'])) {
    $member_id = (int)$_GET['remove_member'];
    $conn->query("DELETE FROM family_members WHERE family_id = $family_id AND individual_id = $member_id");
    // Update total_members count
    $count = $conn->query("SELECT COUNT(*) as c FROM family_members WHERE family_id = $family_id")->fetch_assoc()['c'];
    $conn->query("UPDATE family SET total_members = $count WHERE id = $family_id");
    header("Location: edit.php?id=$family_id");
    exit();
}

// Make head
if (isset($_GET['make_head'])) {
    $member_id = (int)$_GET['make_head'];
    $conn->query("UPDATE family_members SET is_head = 0 WHERE family_id = $family_id");
    $conn->query("UPDATE family_members SET is_head = 1 WHERE family_id = $family_id AND individual_id = $member_id");
    $conn->query("UPDATE family SET family_head_id = $member_id WHERE id = $family_id");
    header("Location: edit.php?id=$family_id");
    exit();
}

// Add existing resident as member
if (isset($_POST['add_resident'])) {
    $resident_id = (int)$_POST['resident_id'];
    $relationship = $conn->real_escape_string($_POST['relationship']);
    $check = $conn->query("SELECT id FROM family_members WHERE family_id = $family_id AND individual_id = $resident_id");
    if ($check->num_rows == 0) {
        $conn->query("INSERT INTO family_members (family_id, individual_id, relationship, is_head) VALUES ($family_id, $resident_id, '$relationship', 0)");
        $total = $conn->query("SELECT COUNT(*) as c FROM family_members WHERE family_id = $family_id")->fetch_assoc()['c'];
        $conn->query("UPDATE family SET total_members = $total WHERE id = $family_id");
    }
    header("Location: edit.php?id=$family_id");
    exit();
}

// Get current members
$members = $conn->query("
    SELECT fm.*, i.fname, i.lname, i.sex, i.bdate, i.kebele_id 
    FROM family_members fm 
    JOIN individual i ON fm.individual_id = i.id 
    WHERE fm.family_id = $family_id 
    ORDER BY fm.is_head DESC, i.fname
");

// Available residents (not in this family)
$available = $conn->query("
    SELECT i.id, i.fname, i.lname, i.kebele_id 
    FROM individual i 
    WHERE i.is_resident = 1 
      AND i.id NOT IN (SELECT individual_id FROM family_members WHERE family_id = $family_id)
    ORDER BY i.fname
");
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
            <div class="welcome-banner">
                <div>
                    <h2>Edit Family</h2>
                </div><a href="index.php" class="btn btn-light">Back</a>
            </div>
            <?php if ($message): ?><div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div><?php endif; ?>
            <div class="row">
                <div class="col-md-6">
                    <div class="modern-card">
                        <h5>Basic Information</h5>
                        <form method="POST">
                            <div class="mb-3"><label>Family Name</label><input type="text" name="family_name" class="form-control" value="<?php echo htmlspecialchars($family['family_name']); ?>" required></div>
                            <div class="mb-3"><label>Assigned House</label><select name="house_id" class="form-select">
                                    <option value="">-- None --</option><?php while ($h = $houses->fetch_assoc()): ?><option value="<?php echo $h['id']; ?>" <?php echo ($family['house_id'] == $h['id']) ? 'selected' : ''; ?>><?php echo $h['house_number']; ?></option><?php endwhile; ?>
                                </select></div>
                            <button type="submit" name="update_basic" class="btn btn-primary">Update Basic Info</button>
                        </form>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="modern-card">
                        <h5>Add Existing Resident</h5>
                        <form method="POST">
                            <div class="mb-3"><select name="resident_id" class="form-select" required>
                                    <option value="">-- Select Resident --</option><?php while ($r = $available->fetch_assoc()): ?><option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['fname'] . ' ' . $r['lname']); ?> (ID: <?php echo $r['kebele_id']; ?>)</option><?php endwhile; ?>
                                </select></div>
                            <div class="mb-3"><input type="text" name="relationship" class="form-control" placeholder="Relationship (e.g., Spouse, Child)" required></div>
                            <button type="submit" name="add_resident" class="btn btn-success">Add to Family</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="modern-card mt-4">
                <h5>Family Members</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Name</th>
                                <th>Sex</th>
                                <th>Age</th>
                                <th>Kebele ID</th>
                                <th>Relationship</th>
                                <th>Head</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($m = $members->fetch_assoc()): $age = $m['bdate'] ? date_diff(date_create($m['bdate']), date_create('today'))->y : 'N/A'; ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($m['fname'] . ' ' . $m['lname']); ?></td>
                                    <td><?php echo $m['sex']; ?></td>
                                    <td><?php echo $age; ?></td>
                                    <td><?php echo $m['kebele_id'] ?: 'N/A'; ?></td>
                                    <td><?php echo htmlspecialchars($m['relationship']); ?></td>
                                    <td><?php echo $m['is_head'] ? '<i class="fas fa-crown text-warning"></i> Yes' : 'No'; ?></td>
                                    <td>
                                        <?php if (!$m['is_head']): ?><a href="?id=<?php echo $family_id; ?>&make_head=<?php echo $m['individual_id']; ?>" class="btn btn-sm btn-warning" onclick="return confirm('Make head?')">Make Head</a> <?php endif; ?>
                                        <a href="?id=<?php echo $family_id; ?>&remove_member=<?php echo $m['individual_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Remove from family?')">Remove</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>

</html>