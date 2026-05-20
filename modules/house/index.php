<?php
// modules/house/index.php - House List (Role-Based)

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "resident_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_role = $_SESSION['user_role'];

$can_edit_delete = in_array($user_role, [
    'super_admin',
    'kebele_manager'
]);

$can_add = in_array($user_role, [
    'super_admin',
    'kebele_manager',
    'registration_officer',
    'data_clerk'
]);

// Search
$search = isset($_GET['search'])
    ? $conn->real_escape_string($_GET['search'])
    : '';

$sql = "SELECT h.*, i.fname, i.lname, i.kebele_id
        FROM house h
        LEFT JOIN individual i ON h.owner_id = i.id";

if ($search) {
    $sql .= " WHERE h.house_number LIKE '%$search%'
              OR i.fname LIKE '%$search%'
              OR i.lname LIKE '%$search%'";
}

$sql .= " ORDER BY h.id DESC";

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Houses - RMS</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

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
        }
    </style>
</head>

<body>

    <div class="main-layout">

        <?php include_once $_SERVER['DOCUMENT_ROOT'] . '/resident_system/includes/sidebar.php'; ?>

        <main class="dashboard-content">

            <div class="top-header">

                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="globalSearch" placeholder="Search houses...">
                </div>

                <div class="header-right">

                    <div class="notification-bell"
                        onclick="window.location.href='../appointments/manage.php'">

                        <i class="fas fa-bell"></i>
                        <span>0</span>

                    </div>

                    <div class="profile-box"
                        onclick="window.location.href='../../profile.php'">

                        <div class="profile-avatar">
                            <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                        </div>

                        <div>
                            <h6 class="mb-0">
                                <?php echo $_SESSION['username']; ?>
                            </h6>
                        </div>

                    </div>

                </div>

            </div>

            <div class="welcome-banner">

                <div>
                    <h2>Houses Management</h2>
                    <p class="mb-0">
                        View, add, edit, or delete houses
                    </p>
                </div>

                <?php if ($can_add): ?>

                    <a href="add.php" class="btn btn-light">
                        <i class="fas fa-plus"></i> Add New House
                    </a>

                <?php endif; ?>

            </div>

            <div class="data-table">

                <form method="GET" class="mb-3">

                    <div class="row g-2">

                        <div class="col-md-10">

                            <input type="text"
                                name="search"
                                class="form-control"
                                placeholder="Search by house number or owner name..."
                                value="<?php echo htmlspecialchars($search); ?>">

                        </div>

                        <div class="col-md-2">

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search"></i> Search
                            </button>

                        </div>

                    </div>

                </form>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th>ID</th>
                                <th>House Number</th>
                                <th>Owner</th>
                                <th>Total Rooms</th>
                                <th>Occupied Rooms</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if ($result && $result->num_rows > 0): ?>

                                <?php while ($h = $result->fetch_assoc()): ?>

                                    <tr>

                                        <td><?php echo $h['id']; ?></td>

                                        <td>
                                            <strong>
                                                <?php echo htmlspecialchars($h['house_number']); ?>
                                            </strong>
                                        </td>

                                        <td>

                                            <?php if ($h['owner_id']): ?>

                                                <?php
                                                echo htmlspecialchars(
                                                    $h['fname'] . ' ' . $h['lname']
                                                );
                                                ?>

                                                <br>

                                                <small class="text-muted">
                                                    ID: <?php echo $h['kebele_id']; ?>
                                                </small>

                                            <?php else: ?>

                                                <span class="text-muted">
                                                    No owner
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>
                                            <?php echo $h['total_rooms']; ?>
                                        </td>

                                        <td>
                                            <?php echo $h['occupied_rooms']; ?>
                                        </td>

                                        <td>

                                            <?php if ($h['occupied_rooms'] >= $h['total_rooms']): ?>

                                                <span class="badge bg-danger">
                                                    Full
                                                </span>

                                            <?php else: ?>

                                                <span class="badge bg-success">
                                                    Available
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        <td>

                                            <div class="d-flex gap-2">

                                                <a href="view.php?id=<?php echo $h['id']; ?>"
                                                    class="btn btn-info btn-sm">

                                                    <i class="fas fa-eye"></i>

                                                </a>

                                                <?php if ($can_edit_delete): ?>

                                                    <a href="edit.php?id=<?php echo $h['id']; ?>"
                                                        class="btn btn-warning btn-sm">

                                                        <i class="fas fa-edit"></i>

                                                    </a>

                                                    <a href="delete.php?id=<?php echo $h['id']; ?>"
                                                        class="btn btn-danger btn-sm"
                                                        onclick="return confirm('Are you sure you want to delete this house?')">

                                                        <i class="fas fa-trash"></i>

                                                    </a>

                                                <?php endif; ?>

                                            </div>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="7" class="text-center text-muted">
                                        No houses found
                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </main>

    </div>

    <script>
        document.getElementById("globalSearch").addEventListener("keyup", function() {

            let value = this.value.toLowerCase();

            let rows = document.querySelectorAll("tbody tr");

            rows.forEach(row => {

                row.style.display =
                    row.innerText.toLowerCase().includes(value) ?
                    "" :
                    "none";

            });

        });
    </script>

</body>

</html>