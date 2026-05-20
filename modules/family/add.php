<?php
// modules/family/add.php - Add Family (Modern Green)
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

// Get houses for dropdown
$houses = $conn->query("SELECT id, house_number FROM house WHERE status != 'under_maintenance' ORDER BY house_number");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_family'])) {
    $family_name = $conn->real_escape_string($_POST['family_name']);
    $house_id = !empty($_POST['house_id']) ? (int)$_POST['house_id'] : null;
    $total_members = (int)$_POST['total_members'];
    $member_fname = $_POST['member_fname'];
    $member_lname = $_POST['member_lname'];
    $member_sex = $_POST['member_sex'];
    $member_bdate = $_POST['member_bdate'];
    $member_relationship = $_POST['member_relationship'];
    $is_head = $_POST['is_head'] ?? [];

    if ($total_members != count($member_fname)) {
        $message = "Total members mismatch.";
        $message_type = "danger";
    } else {
        $conn->begin_transaction();
        try {
            // Insert family
            $stmt = $conn->prepare("INSERT INTO family (family_name, house_id, total_members, registration_date, status) VALUES (?, ?, ?, CURDATE(), 'active')");
            $stmt->bind_param("sii", $family_name, $house_id, $total_members);
            $stmt->execute();
            $family_id = $conn->insert_id;

            $head_id = null;
            for ($i = 0; $i < $total_members; $i++) {
                $fname = $conn->real_escape_string($member_fname[$i]);
                $lname = $conn->real_escape_string($member_lname[$i]);
                $sex = $conn->real_escape_string($member_sex[$i]);
                $bdate = !empty($member_bdate[$i]) ? $member_bdate[$i] : null;
                $relationship = $conn->real_escape_string($member_relationship[$i]);
                $head_flag = isset($is_head[$i]) ? 1 : 0;

                // Insert individual (is_resident = 0)
                $ind = $conn->prepare("INSERT INTO individual (fname, lname, bdate, sex, status, is_resident, created_by) VALUES (?, ?, ?, ?, 'active', 0, ?)");
                $ind->bind_param("ssssi", $fname, $lname, $bdate, $sex, $_SESSION['user_id']);
                $ind->execute();
                $ind_id = $conn->insert_id;

                // Link to family
                $fm = $conn->prepare("INSERT INTO family_members (family_id, individual_id, relationship, is_head) VALUES (?, ?, ?, ?)");
                $fm->bind_param("iisi", $family_id, $ind_id, $relationship, $head_flag);
                $fm->execute();

                if ($head_flag) $head_id = $ind_id;
            }
            if ($head_id) $conn->query("UPDATE family SET family_head_id = $head_id WHERE id = $family_id");
            if ($house_id) $conn->query("UPDATE house SET occupied_rooms = occupied_rooms + 1, status = 'occupied' WHERE id = $house_id");
            $conn->commit();
            $message = "Family added successfully!";
            $message_type = "success";
            echo "<script>setTimeout(function(){ window.location.href = 'index.php'; }, 1500);</script>";
        } catch (Exception $e) {
            $conn->rollback();
            $message = "Error: " . $e->getMessage();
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
    <title>Add Family - RMS</title>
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
        }

        .member-entry {
            background: #f8fafc;
            border-radius: 15px;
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
                    <h2>Add New Family</h2>
                    <p class="mb-0">Register a family and its members</p>
                </div>
                <a href="index.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Back</a>
            </div>

            <div class="form-card">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Family Name *</label>
                        <input type="text" name="family_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Assigned House</label>
                        <select name="house_id" class="form-select">
                            <option value="">-- None --</option>
                            <?php while ($h = $houses->fetch_assoc()): ?>
                                <option value="<?php echo $h['id']; ?>"><?php echo htmlspecialchars($h['house_number']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Total Members *</label>
                        <input type="number" name="total_members" id="totalMembers" class="form-control" min="1" value="1" required>
                    </div>
                    <div id="membersContainer">
                        <!-- Initial member (head) will be added by JavaScript -->
                    </div>
                    <button type="submit" name="add_family" class="btn btn-primary w-100">Save Family</button>
                </form>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function generateMemberForms(count) {
            let container = document.getElementById('membersContainer');
            container.innerHTML = '';
            for (let i = 1; i <= count; i++) {
                let div = document.createElement('div');
                div.className = 'member-entry p-3';
                div.innerHTML = `
                <h6>Member ${i}</h6>
                <div class="row">
                    <div class="col-md-3 mb-2"><input type="text" name="member_fname[]" class="form-control" placeholder="First Name *" required></div>
                    <div class="col-md-3 mb-2"><input type="text" name="member_lname[]" class="form-control" placeholder="Last Name *" required></div>
                    <div class="col-md-2 mb-2">
                        <select name="member_sex[]" class="form-select" required>
                            <option value="">Sex</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    <div class="col-md-2 mb-2"><input type="date" name="member_bdate[]" class="form-control"></div>
                    <div class="col-md-2 mb-2"><input type="text" name="member_relationship[]" class="form-control" placeholder="Relationship" required></div>
                    <div class="col-md-12 mt-2">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_head[]" value="1" ${i === 1 ? 'checked' : ''}>
                            <label class="form-check-label">Head of Family</label>
                        </div>
                    </div>
                </div>
            `;
                container.appendChild(div);
            }
        }
        document.getElementById('totalMembers').addEventListener('change', function() {
            generateMemberForms(parseInt(this.value));
        });
        // Initial load with 1 member
        generateMemberForms(1);
    </script>
    <script>
        document.getElementById('globalSearch')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') window.location.href = '../resident/search.php?quick=' + encodeURIComponent(this.value);
        });
    </script>
</body>

</html>