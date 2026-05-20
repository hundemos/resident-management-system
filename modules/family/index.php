<?php
// modules/family/index.php - Family Management (Modern Green)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_role = $_SESSION['user_role'];
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$where = "";
if ($search) {
    $where = "WHERE f.family_name LIKE '%$search%' OR CONCAT(i.fname,' ',i.lname) LIKE '%$search%'";
}
$total_result = $conn->query("SELECT COUNT(*) as total FROM family f LEFT JOIN individual i ON f.family_head_id = i.id $where");
$total_rows = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

$families = $conn->query("
    SELECT f.*, 
           CONCAT(IFNULL(i.fname,''), ' ', IFNULL(i.lname,'')) as head_name,
           i.kebele_id,
           h.house_number,
           (SELECT COUNT(*) FROM family_members WHERE family_id = f.id) as member_count
    FROM family f
    LEFT JOIN individual i ON f.family_head_id = i.id
    LEFT JOIN house h ON f.house_id = h.id
    $where
    ORDER BY f.id DESC
    LIMIT $limit OFFSET $offset
");

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM family WHERE id = $id");
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Family Management - RMS</title>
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
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="globalSearch" placeholder="Search families..."></div>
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
                    <h2>Family Management</h2>
                    <p class="mb-0">Manage families and members</p>
                </div>
                <a href="add.php" class="btn btn-light"><i class="fas fa-plus"></i> Add New Family</a>
            </div>

            <!-- Search Form -->
            <div class="data-table mb-4">
                <form method="GET" class="row g-3">
                    <div class="col-md-10"><input type="text" name="search" class="form-control" placeholder="Search by family name or head name..." value="<?php echo htmlspecialchars($search); ?>"></div>
                    <div class="col-md-2"><button type="submit" class="btn btn-primary w-100"><i class="fas fa-search"></i> Search</button></div>
                </form>
            </div>

            <!-- Families Table -->
            <div class="data-table">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Family Name</th>
                                <th>Head</th>
                                <th>Members</th>
                                <th>House</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($families && $families->num_rows > 0): ?>
                                <?php while ($f = $families->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $f['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($f['family_name']); ?></strong></td>
                                        <td><?php echo $f['head_name'] ?: '<span class="text-muted">Not set</span>'; ?></td>
                                        <td><span class="badge bg-info"><?php echo $f['member_count']; ?> members</span></td>
                                        <td><?php echo $f['house_number'] ?: '<span class="text-muted">None</span>'; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($f['registration_date'])); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="edit.php?id=<?php echo $f['id']; ?>" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i> Edit</a>
                                                <a href="view.php?id=<?php echo $f['id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-eye"></i> View</a>
                                                <a href="add-member.php?id=<?php echo $f['id']; ?>" class="btn btn-sm btn-success"><i class="fas fa-user-plus"></i> Add</a>
                                                <a href="?delete=<?php echo $f['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this family?')"><i class="fas fa-trash"></i> Del</a>
                                            </div>
                </div>
            </div>
    </div>
    </div>
    </div>
    </div>
    </div>
    </div>
    </div>
    </div>
    </td>
    </tr>
<?php endwhile; ?>
<?php else: ?>
    <tr>
        <td colspan="7" class="text-center">No families found</td>
    </tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</main>
</div>
</body>

</html>