<?php
// modules/resident/search.php - Advanced Search (Fixed)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$user_role = $_SESSION['user_role'];

// Get filter options
$religions = $conn->query("SELECT DISTINCT religion FROM individual WHERE religion IS NOT NULL AND religion != '' ORDER BY religion")->fetch_all(MYSQLI_ASSOC);
$educations = $conn->query("SELECT DISTINCT education_level FROM individual WHERE education_level IS NOT NULL AND education_level != '' ORDER BY education_level")->fetch_all(MYSQLI_ASSOC);
$occupations = $conn->query("SELECT DISTINCT occupation FROM individual WHERE occupation IS NOT NULL AND occupation != '' ORDER BY occupation LIMIT 20")->fetch_all(MYSQLI_ASSOC);
$cities = $conn->query("SELECT DISTINCT city FROM address WHERE city IS NOT NULL AND city != '' ORDER BY city")->fetch_all(MYSQLI_ASSOC);

// Quick search
$quick = isset($_GET['quick']) ? trim($_GET['quick']) : '';
$use_advanced = isset($_GET['adv']) && $_GET['adv'] == 1;

// Build conditions
$conditions = [];
$params = [];
$types = "";

if (!empty($quick)) {
    $conditions[] = "(i.kebele_id LIKE ? OR i.fname LIKE ? OR i.lname LIKE ? OR i.phone LIKE ? OR a.city LIKE ? OR a.kebele LIKE ?)";
    $search_term = "%$quick%";
    $params = array_fill(0, 6, $search_term);
    $types = "ssssss";
} elseif ($use_advanced) {
    if (isset($_GET['name']) && !empty($_GET['name'])) {
        $conditions[] = "(i.fname LIKE ? OR i.lname LIKE ? OR i.mname LIKE ?)";
        $term = "%" . $_GET['name'] . "%";
        $params = array_merge($params, [$term, $term, $term]);
        $types .= "sss";
    }
    if (isset($_GET['age_min']) && is_numeric($_GET['age_min'])) {
        $conditions[] = "TIMESTAMPDIFF(YEAR, i.bdate, CURDATE()) >= ?";
        $params[] = (int)$_GET['age_min'];
        $types .= "i";
    }
    if (isset($_GET['age_max']) && is_numeric($_GET['age_max'])) {
        $conditions[] = "TIMESTAMPDIFF(YEAR, i.bdate, CURDATE()) <= ?";
        $params[] = (int)$_GET['age_max'];
        $types .= "i";
    }
    if (isset($_GET['sex']) && in_array($_GET['sex'], ['Male', 'Female'])) {
        $conditions[] = "i.sex = ?";
        $params[] = $_GET['sex'];
        $types .= "s";
    }
    if (isset($_GET['religion']) && !empty($_GET['religion'])) {
        $conditions[] = "i.religion = ?";
        $params[] = $_GET['religion'];
        $types .= "s";
    }
    if (isset($_GET['education']) && !empty($_GET['education'])) {
        $conditions[] = "i.education_level = ?";
        $params[] = $_GET['education'];
        $types .= "s";
    }
    if (isset($_GET['occupation']) && !empty($_GET['occupation'])) {
        $conditions[] = "i.occupation = ?";
        $params[] = $_GET['occupation'];
        $types .= "s";
    }
    if (isset($_GET['marital_status']) && !empty($_GET['marital_status'])) {
        $conditions[] = "i.marital_status = ?";
        $params[] = $_GET['marital_status'];
        $types .= "s";
    }
    if (isset($_GET['city']) && !empty($_GET['city'])) {
        $conditions[] = "a.city LIKE ?";
        $params[] = "%" . $_GET['city'] . "%";
        $types .= "s";
    }
    if (isset($_GET['kebele']) && !empty($_GET['kebele'])) {
        $conditions[] = "a.kebele LIKE ?";
        $params[] = "%" . $_GET['kebele'] . "%";
        $types .= "s";
    }
    if (isset($_GET['expiry_status']) && !empty($_GET['expiry_status'])) {
        switch ($_GET['expiry_status']) {
            case 'expiring_soon':
                $conditions[] = "i.id_card_expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
                break;
            case 'expired':
                $conditions[] = "i.id_card_expiry_date < CURDATE()";
                break;
            case 'valid':
                $conditions[] = "i.id_card_expiry_date > CURDATE()";
                break;
        }
    }
    if (isset($_GET['birth_from']) && !empty($_GET['birth_from'])) {
        $conditions[] = "i.bdate >= ?";
        $params[] = $_GET['birth_from'];
        $types .= "s";
    }
    if (isset($_GET['birth_to']) && !empty($_GET['birth_to'])) {
        $conditions[] = "i.bdate <= ?";
        $params[] = $_GET['birth_to'];
        $types .= "s";
    }
}

$sql = "SELECT i.*, a.city, a.kebele, a.zone, a.region, a.phone as address_phone 
        FROM individual i 
        LEFT JOIN address a ON i.id = a.id 
        WHERE i.is_resident = 1 AND i.status = 'active'";
if (count($conditions) > 0) {
    $sql .= " AND " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY i.id DESC";

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Count total – FIXED: safe extraction
$count_sql = preg_replace('/SELECT i\.\*.*?FROM/', 'SELECT COUNT(*) as total FROM', $sql);
$count_sql = preg_replace('/ORDER BY.*$/', '', $count_sql);
$stmt = $conn->prepare($count_sql);
if ($types && count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$count_res = $stmt->get_result();
$total_results = 0;
if ($count_res && $count_res->num_rows > 0) {
    $row = $count_res->fetch_assoc();
    $total_results = isset($row['total']) ? (int)$row['total'] : 0;
}
$total_pages = ($limit > 0 && $total_results > 0) ? ceil($total_results / $limit) : 1;

$sql .= " LIMIT $limit OFFSET $offset";
$stmt = $conn->prepare($sql);
if ($types && count($params) > 0) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$search_results = $stmt->get_result();

$search_params = $_GET;
unset($search_params['page']);

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Residents - RMS</title>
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

        .form-card,
        .data-table {
            background: white;
            border-radius: 25px;
            padding: 25px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
            margin-bottom: 25px;
        }

        .form-section {
            background: #f8fafc;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .btn-primary {
            background: #1f7a63;
            border: none;
        }

        .btn-primary:hover {
            background: #166b57;
        }

        .profile-card {
            max-width: 600px;
            margin: 0 auto;
        }

        .table th,
        .table td {
            vertical-align: middle;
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
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="globalSearch" placeholder="Quick search by name, Kebele ID..."></div>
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
                    <h2>Advanced Search</h2>
                    <p class="mb-0">Find residents by any criteria</p>
                </div>
            </div>

            <!-- Quick Search Form -->
            <div class="form-card">
                <form method="GET">
                    <div class="input-group mb-3">
                        <input type="text" name="quick" class="form-control" placeholder="Search by Kebele ID, name, phone, city, kebele..." value="<?php echo htmlspecialchars($quick); ?>">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Quick Search</button>
                    </div>
                    <div class="text-center">
                        <a href="#" data-bs-toggle="collapse" data-bs-target="#advancedCollapse">Advanced Search <i class="fas fa-chevron-down"></i></a>
                    </div>
                </form>
            </div>

            <!-- Advanced Search (collapsible) -->
            <div class="collapse <?php echo $use_advanced ? 'show' : ''; ?>" id="advancedCollapse">
                <div class="form-card">
                    <form method="GET">
                        <input type="hidden" name="adv" value="1">
                        <div class="row g-3">
                            <div class="col-md-3"><label>Name</label><input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($_GET['name'] ?? ''); ?>"></div>
                            <div class="col-md-2"><label>Age Min</label><input type="number" name="age_min" class="form-control" value="<?php echo htmlspecialchars($_GET['age_min'] ?? ''); ?>"></div>
                            <div class="col-md-2"><label>Age Max</label><input type="number" name="age_max" class="form-control" value="<?php echo htmlspecialchars($_GET['age_max'] ?? ''); ?>"></div>
                            <div class="col-md-2"><label>Sex</label><select name="sex" class="form-select">
                                    <option value="">All</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select></div>
                            <div class="col-md-3"><label>Religion</label><select name="religion" class="form-select">
                                    <option value="">All</option><?php foreach ($religions as $r) echo "<option value='{$r['religion']}'>{$r['religion']}</option>"; ?>
                                </select></div>
                            <div class="col-md-3"><label>Education</label><select name="education" class="form-select">
                                    <option value="">All</option><?php foreach ($educations as $e) echo "<option value='{$e['education_level']}'>{$e['education_level']}</option>"; ?>
                                </select></div>
                            <div class="col-md-3"><label>Occupation</label><select name="occupation" class="form-select">
                                    <option value="">All</option><?php foreach ($occupations as $o) echo "<option value='{$o['occupation']}'>{$o['occupation']}</option>"; ?>
                                </select></div>
                            <div class="col-md-3"><label>Marital Status</label><select name="marital_status" class="form-select">
                                    <option value="">All</option>
                                    <option value="Single">Single</option>
                                    <option value="Married">Married</option>
                                    <option value="Divorced">Divorced</option>
                                    <option value="Widowed">Widowed</option>
                                </select></div>
                            <div class="col-md-3"><label>City</label><select name="city" class="form-select">
                                    <option value="">All</option><?php foreach ($cities as $c) echo "<option value='{$c['city']}'>{$c['city']}</option>"; ?>
                                </select></div>
                            <div class="col-md-3"><label>Kebele</label><input type="text" name="kebele" class="form-control" value="<?php echo htmlspecialchars($_GET['kebele'] ?? ''); ?>"></div>
                            <div class="col-md-3"><label>ID Status</label><select name="expiry_status" class="form-select">
                                    <option value="">All</option>
                                    <option value="valid">Valid</option>
                                    <option value="expiring_soon">Expiring Soon</option>
                                    <option value="expired">Expired</option>
                                </select></div>
                            <div class="col-md-12 text-center">
                                <button type="submit" class="btn btn-primary">Advanced Search</button>
                                <button type="button" class="btn btn-secondary" onclick="window.location.href='search.php'">Reset</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Results -->
            <?php if (!empty($quick) || $use_advanced): ?>
                <div class="data-table">
                    <h5>Search Results (<?php echo $total_results; ?> found)</h5>
                    <?php if ($search_results && $search_results->num_rows > 0): ?>
                        <?php while ($row = $search_results->fetch_assoc()): ?>
                            <div class="card mb-3">
                                <div class="card-header bg-white d-flex justify-content-between">
                                    <strong><?php echo htmlspecialchars($row['fname'] . ' ' . $row['lname']); ?></strong>
                                    <span>Kebele ID: <?php echo $row['kebele_id']; ?></span>
                                    <button class="btn btn-sm btn-primary" type="button" data-bs-toggle="collapse" data-bs-target="#profile-<?php echo $row['id']; ?>">Full Profile</button>
                                </div>
                                <div class="collapse" id="profile-<?php echo $row['id']; ?>">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p><strong>Name:</strong> <?php echo $row['fname'] . ' ' . $row['lname']; ?></p>
                                                <p><strong>Mother:</strong> <?php echo $row['mname'] ?: 'N/A'; ?></p>
                                                <p><strong>Birth:</strong> <?php echo $row['bdate'] ? date('M d, Y', strtotime($row['bdate'])) : 'N/A'; ?></p>
                                                <p><strong>Sex:</strong> <?php echo $row['sex']; ?></p>
                                                <p><strong>Phone:</strong> <?php echo $row['phone'] ?: 'N/A'; ?></p>
                                                <p><strong>Email:</strong> <?php echo $row['email'] ?: 'N/A'; ?></p>
                                                <p><strong>Address:</strong> <?php echo $row['city'] ?: ''; ?> <?php echo $row['kebele'] ?: ''; ?></p>
                                            </div>
                                            <div class="col-md-6">
                                                <p><strong>ID Card Expiry:</strong> <?php echo $row['id_card_expiry_date'] ? date('M d, Y', strtotime($row['id_card_expiry_date'])) : 'Not issued'; ?></p>
                                                <?php
                                                // Family
                                                $fam = $conn->query("SELECT f.family_name FROM family_members fm JOIN family f ON fm.family_id = f.id WHERE fm.individual_id = {$row['id']} LIMIT 1")->fetch_assoc();
                                                if ($fam) echo "<p><strong>Family:</strong> {$fam['family_name']}</p>";
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                        <!-- Pagination -->
                        <nav>
                            <ul class="pagination"><?php for ($i = 1; $i <= $total_pages; $i++) echo '<li class="page-item ' . ($i == $page ? 'active' : '') . '"><a class="page-link" href="?' . http_build_query(array_merge($search_params, ['page' => $i])) . '">' . $i . '</a></li>'; ?></ul>
                        </nav>
                    <?php else: ?>
                        <div class="alert alert-warning">No residents found.</div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('globalSearch')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') window.location.href = 'search.php?quick=' + encodeURIComponent(this.value);
        });
    </script>
</body>

</html>