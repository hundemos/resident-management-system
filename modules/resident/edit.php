<?php
// modules/resident/edit.php - Edit Resident (Role‑Based)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

// Permission: only super_admin, kebele_manager, registration_officer can edit
$allowed_roles = ['super_admin', 'kebele_manager', 'registration_officer'];
if (!in_array($_SESSION['user_role'], $allowed_roles)) {
    header("Location: view.php?error=unauthorized");
    exit();
}

$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    header("Location: view.php");
    exit();
}

// Fetch resident data including address
$resident = $conn->query("
    SELECT i.*, a.region, a.zone, a.city, a.kebele, a.house_no 
    FROM individual i 
    LEFT JOIN address a ON i.id = a.id 
    WHERE i.id = $id AND i.is_resident = 1
")->fetch_assoc();

if (!$resident) {
    header("Location: view.php");
    exit();
}

// Fetch families for dropdown
$families = $conn->query("SELECT id, family_name FROM family WHERE status = 'active' ORDER BY family_name");

// Get current family (if any)
$current_family = $conn->query("
    SELECT f.id, fm.relationship 
    FROM family_members fm 
    JOIN family f ON fm.family_id = f.id 
    WHERE fm.individual_id = $id 
    LIMIT 1
")->fetch_assoc();

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    // Sanitize inputs
    $fname = $conn->real_escape_string($_POST['fname']);
    $lname = $conn->real_escape_string($_POST['lname']);
    $mname = $conn->real_escape_string($_POST['mname']);
    $bdate = $_POST['bdate'];
    $sex = $_POST['sex'];
    $education = $conn->real_escape_string($_POST['education']);
    $religion = $conn->real_escape_string($_POST['religion']);
    $nationality = $conn->real_escape_string($_POST['nationality']);
    $occupation = $conn->real_escape_string($_POST['occupation']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $email = $conn->real_escape_string($_POST['email']);
    $marital_status = $conn->real_escape_string($_POST['marital_status']);

    // Photo update (optional)
    $photo = $resident['photo'];
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $allowed = ['image/jpeg', 'image/png', 'image/jpg'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['photo']['tmp_name']);
        finfo_close($finfo);
        if (in_array($mime, $allowed) && $_FILES['photo']['size'] <= 2 * 1024 * 1024) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $photo = time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], "../../uploads/" . $photo);
        }
    }

    // Update individual
    $update = $conn->prepare("
        UPDATE individual SET 
            fname=?, lname=?, mname=?, bdate=?, sex=?, 
            education_level=?, religion=?, nationality=?, occupation=?, 
            phone=?, email=?, marital_status=?, photo=?, 
            updated_at=NOW()
        WHERE id=?
    ");
    $update->bind_param(
        "sssssssssssssi",
        $fname,
        $lname,
        $mname,
        $bdate,
        $sex,
        $education,
        $religion,
        $nationality,
        $occupation,
        $phone,
        $email,
        $marital_status,
        $photo,
        $id
    );
    $update->execute();

    // Update address
    $region = $conn->real_escape_string($_POST['region']);
    $zone = $conn->real_escape_string($_POST['zone']);
    $city = $conn->real_escape_string($_POST['city']);
    $kebele = $conn->real_escape_string($_POST['kebele']);
    $house_no = $conn->real_escape_string($_POST['house_no']);

    $addr = $conn->prepare("REPLACE INTO address (id, region, zone, city, kebele, house_no, phone, email) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $addr->bind_param("isssssss", $id, $region, $zone, $city, $kebele, $house_no, $phone, $email);
    $addr->execute();

    // Family association update (remove old, add new)
    $family_id = !empty($_POST['family_id']) ? (int)$_POST['family_id'] : null;
    $relationship = $conn->real_escape_string($_POST['relationship']);
    $conn->query("DELETE FROM family_members WHERE individual_id = $id");
    if ($family_id) {
        $is_head = ($relationship == 'Head') ? 1 : 0;
        $fm = $conn->prepare("INSERT INTO family_members (family_id, individual_id, relationship, is_head) VALUES (?, ?, ?, ?)");
        $fm->bind_param("iisi", $family_id, $id, $relationship, $is_head);
        $fm->execute();
        // Update family total_members if needed (optional)
        $conn->query("UPDATE family SET total_members = (SELECT COUNT(*) FROM family_members WHERE family_id = $family_id) WHERE id = $family_id");
        if ($is_head) $conn->query("UPDATE family SET family_head_id = $id WHERE id = $family_id");
    }

    $message = "Resident updated successfully!";
    $message_type = "success";

    // Refresh resident data
    $resident = $conn->query("
        SELECT i.*, a.region, a.zone, a.city, a.kebele, a.house_no 
        FROM individual i 
        LEFT JOIN address a ON i.id = a.id 
        WHERE i.id = $id AND i.is_resident = 1
    ")->fetch_assoc();

    // Refresh current family
    $current_family = $conn->query("
        SELECT f.id, fm.relationship 
        FROM family_members fm 
        JOIN family f ON fm.family_id = f.id 
        WHERE fm.individual_id = $id 
        LIMIT 1
    ")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Resident - RMS</title>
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
            max-width: 100%;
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
                    <h2>Edit Resident</h2>
                    <p class="mb-0">Update resident information</p>
                </div>
                <a href="view.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Back</a>
            </div>

            <div class="form-card">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <!-- Personal Information -->
                    <div class="form-section">
                        <h5><i class="fas fa-user"></i> Personal Information</h5>
                        <div class="row">
                            <div class="col-md-4 mb-3"><input type="text" name="fname" class="form-control" value="<?php echo htmlspecialchars($resident['fname']); ?>" required></div>
                            <div class="col-md-4 mb-3"><input type="text" name="lname" class="form-control" value="<?php echo htmlspecialchars($resident['lname']); ?>" required></div>
                            <div class="col-md-4 mb-3"><input type="text" name="mname" class="form-control" value="<?php echo htmlspecialchars($resident['mname']); ?>"></div>
                            <div class="col-md-3 mb-3"><input type="date" name="bdate" class="form-control" value="<?php echo $resident['bdate']; ?>" required></div>
                            <div class="col-md-3 mb-3">
                                <select name="sex" class="form-select" required>
                                    <option value="Male" <?php echo ($resident['sex'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                                    <option value="Female" <?php echo ($resident['sex'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <select name="marital_status" class="form-select">
                                    <option value="Single" <?php echo ($resident['marital_status'] == 'Single') ? 'selected' : ''; ?>>Single</option>
                                    <option value="Married" <?php echo ($resident['marital_status'] == 'Married') ? 'selected' : ''; ?>>Married</option>
                                    <option value="Divorced" <?php echo ($resident['marital_status'] == 'Divorced') ? 'selected' : ''; ?>>Divorced</option>
                                    <option value="Widowed" <?php echo ($resident['marital_status'] == 'Widowed') ? 'selected' : ''; ?>>Widowed</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <?php if ($resident['photo']): ?>
                                    <img src="../../uploads/<?php echo $resident['photo']; ?>" width="50" class="rounded mb-2"><br>
                                <?php endif; ?>
                                <input type="file" name="photo" class="form-control" accept="image/*">
                                <small class="text-muted">Leave empty to keep current photo</small>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Information -->
                    <div class="form-section">
                        <h5><i class="fas fa-phone"></i> Contact Information</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3"><input type="tel" name="phone" class="form-control" value="<?php echo htmlspecialchars($resident['phone']); ?>" placeholder="Phone"></div>
                            <div class="col-md-6 mb-3"><input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($resident['email']); ?>" placeholder="Email"></div>
                        </div>
                    </div>

                    <!-- Address -->
                    <div class="form-section">
                        <h5><i class="fas fa-map-marker-alt"></i> Address</h5>
                        <div class="row">
                            <div class="col-md-3 mb-3"><input type="text" name="region" class="form-control" value="<?php echo htmlspecialchars($resident['region']); ?>" placeholder="Region"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="zone" class="form-control" value="<?php echo htmlspecialchars($resident['zone']); ?>" placeholder="Zone"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="city" class="form-control" value="<?php echo htmlspecialchars($resident['city']); ?>" placeholder="City"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="kebele" class="form-control" value="<?php echo htmlspecialchars($resident['kebele']); ?>" placeholder="Kebele"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="house_no" class="form-control" value="<?php echo htmlspecialchars($resident['house_no']); ?>" placeholder="House Number"></div>
                        </div>
                    </div>

                    <!-- Family Association -->
                    <div class="form-section">
                        <h5><i class="fas fa-users"></i> Family Association</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <select name="family_id" class="form-select" id="familySelect">
                                    <option value="">-- No family (standalone) --</option>
                                    <?php while ($fam = $families->fetch_assoc()): ?>
                                        <option value="<?php echo $fam['id']; ?>" <?php echo ($current_family && $current_family['id'] == $fam['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($fam['family_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <input type="text" name="relationship" class="form-control" id="relationshipField" value="<?php echo htmlspecialchars($current_family['relationship'] ?? ''); ?>" placeholder="Relationship (Head, Spouse, Child)">
                            </div>
                        </div>
                    </div>

                    <!-- Additional Information -->
                    <div class="form-section">
                        <h5><i class="fas fa-info-circle"></i> Additional Information</h5>
                        <div class="row">
                            <div class="col-md-3 mb-3"><input type="text" name="education" class="form-control" value="<?php echo htmlspecialchars($resident['education_level']); ?>" placeholder="Education"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="religion" class="form-control" value="<?php echo htmlspecialchars($resident['religion']); ?>" placeholder="Religion"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="nationality" class="form-control" value="<?php echo htmlspecialchars($resident['nationality']); ?>" placeholder="Nationality"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="occupation" class="form-control" value="<?php echo htmlspecialchars($resident['occupation']); ?>" placeholder="Occupation"></div>
                        </div>
                    </div>

                    <div class="text-end">
                        <button type="submit" name="update" class="btn btn-primary"><i class="fas fa-save"></i> Update Resident</button>
                        <a href="view.php" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const familySelect = document.getElementById('familySelect');
        const relationshipField = document.getElementById('relationshipField');
        if (familySelect) {
            familySelect.addEventListener('change', function() {
                if (this.value) {
                    relationshipField.disabled = false;
                    relationshipField.required = true;
                } else {
                    relationshipField.disabled = true;
                    relationshipField.required = false;
                    relationshipField.value = '';
                }
            });
            // Initialize state
            if (familySelect.value) {
                relationshipField.disabled = false;
                relationshipField.required = true;
            } else {
                relationshipField.disabled = true;
                relationshipField.required = false;
            }
        }
        document.getElementById('globalSearch')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') window.location.href = 'view.php?search=' + encodeURIComponent(this.value);
        });
    </script>
</body>

</html>