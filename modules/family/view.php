<?php
// modules/family/view.php - View Family Details (Modern Green)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$family_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$family_id) header("Location: index.php");

// Get family info
$family = $conn->query("
    SELECT f.*, h.house_number, CONCAT(i.fname,' ',i.lname) as head_name, i.kebele_id as head_kebele
    FROM family f
    LEFT JOIN house h ON f.house_id = h.id
    LEFT JOIN individual i ON f.family_head_id = i.id
    WHERE f.id = $family_id
")->fetch_assoc();

if (!$family) header("Location: index.php");

// Get all members
$members = $conn->query("
    SELECT fm.*, i.fname, i.lname, i.sex, i.bdate, i.kebele_id
    FROM family_members fm
    JOIN individual i ON fm.individual_id = i.id
    WHERE fm.family_id = $family_id
    ORDER BY fm.is_head DESC, i.fname
");

$user_role = $_SESSION['user_role'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Family - RMS</title>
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
            padding: 25px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 15px;
            border-left: 4px solid #1f7a63;
            padding-left: 12px;
        }

        .detail-row {
            display: flex;
            margin-bottom: 10px;
        }

        .detail-label {
            width: 150px;
            font-weight: 500;
            color: #555;
        }

        .detail-value {
            color: #333;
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
                    <h2>Family Details</h2>
                    <p><?php echo htmlspecialchars($family['family_name']); ?></p>
                </div>
                <div>
                    <a href="edit.php?id=<?php echo $family_id; ?>" class="btn btn-light"><i class="fas fa-edit"></i> Edit Family</a>
                    <a href="index.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Back</a>
                </div>
            </div>

            <div class="data-card">
                <div class="section-title">Basic Information</div>
                <div class="detail-row">
                    <div class="detail-label">Family Name:</div>
                    <div class="detail-value"><strong><?php echo htmlspecialchars($family['family_name']); ?></strong></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Head of Family:</div>
                    <div class="detail-value"><?php echo $family['head_name'] ?: '<span class="text-muted">Not assigned</span>'; ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Head Kebele ID:</div>
                    <div class="detail-value"><?php echo $family['head_kebele'] ?: 'N/A'; ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Assigned House:</div>
                    <div class="detail-value"><?php echo $family['house_number'] ?: '<span class="text-muted">None</span>'; ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Total Members:</div>
                    <div class="detail-value"><?php echo $family['total_members']; ?></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Registration Date:</div>
                    <div class="detail-value"><?php echo date('F d, Y', strtotime($family['registration_date'])); ?></div>
                </div>
            </div>

            <div class="data-card">
                <div class="section-title">Family Members</div>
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
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($m = $members->fetch_assoc()):
                                $age = $m['bdate'] ? date_diff(date_create($m['bdate']), date_create('today'))->y : 'N/A';
                            ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($m['fname'] . ' ' . $m['lname']); ?></td>
                                    <td><?php echo $m['sex']; ?></td>
                                    <td><?php echo $age; ?></td>
                                    <td><?php echo $m['kebele_id'] ?: 'N/A'; ?></td>
                                    <td><?php echo htmlspecialchars($m['relationship']); ?></td>
                                    <td><?php echo $m['is_head'] ? '<i class="fas fa-crown text-warning"></i> Yes' : 'No'; ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 text-center">
                    <a href="add-member.php?id=<?php echo $family_id; ?>" class="btn btn-primary"><i class="fas fa-user-plus"></i> Add New Member</a>
                </div>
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