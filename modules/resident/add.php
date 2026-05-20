<?php
// modules/resident/add.php - Add New OR Promote Family Member to Resident (with ID generation)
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

// ------------------------------------------------------------
// 1. PROMOTE EXISTING FAMILY MEMBER (age >=18) TO RESIDENT
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['promote'])) {
    $member_id = (int)$_POST['member_id'];
    // Fetch current data
    $current = $conn->query("SELECT * FROM individual WHERE id = $member_id")->fetch_assoc();
    if (!$current) {
        $message = "Member not found!";
        $message_type = "danger";
    } else {
        $fname = !empty($_POST['fname']) ? $conn->real_escape_string($_POST['fname']) : $current['fname'];
        $lname = !empty($_POST['lname']) ? $conn->real_escape_string($_POST['lname']) : $current['lname'];
        $mname = !empty($_POST['mname']) ? $conn->real_escape_string($_POST['mname']) : $current['mname'];
        $bdate = !empty($_POST['bdate']) ? $_POST['bdate'] : $current['bdate'];
        $sex = !empty($_POST['sex']) ? $_POST['sex'] : $current['sex'];
        $phone = $conn->real_escape_string($_POST['phone']);
        $email = $conn->real_escape_string($_POST['email']);
        $marital_status = $conn->real_escape_string($_POST['marital_status']);
        $education = $conn->real_escape_string($_POST['education']);
        $religion = $conn->real_escape_string($_POST['religion']);
        $nationality = $conn->real_escape_string($_POST['nationality']);
        $occupation = $conn->real_escape_string($_POST['occupation']);

        // Photo upload
        $photo = $current['photo'];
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

        $region = $conn->real_escape_string($_POST['region']);
        $zone = $conn->real_escape_string($_POST['zone']);
        $city = $conn->real_escape_string($_POST['city']);
        $kebele = $conn->real_escape_string($_POST['kebele']);
        $house_no = $conn->real_escape_string($_POST['house_no']);

        // --- Generate new Kebele ID (BBxxxx) ---
        $max_result = $conn->query("SELECT MAX(CAST(SUBSTRING(kebele_id, 3) AS UNSIGNED)) as max_num FROM individual WHERE kebele_id LIKE 'BB%'");
        $max_row = $max_result->fetch_assoc();
        $next_num = ($max_row['max_num'] ?? 0) + 1;
        $new_kebele_id = 'BB' . str_pad($next_num, 4, '0', STR_PAD_LEFT);
        // ----------------------------------------

        $conn->begin_transaction();
        try {
            $update = $conn->prepare("
                UPDATE individual SET 
                    fname=?, lname=?, mname=?, bdate=?, sex=?, 
                    phone=?, email=?, marital_status=?, 
                    education_level=?, religion=?, nationality=?, occupation=?, 
                    photo=?, is_resident=1, kebele_id=?, updated_at=NOW()
                WHERE id=?
            ");
            $update->bind_param(
                "ssssssssssssssi",
                $fname,
                $lname,
                $mname,
                $bdate,
                $sex,
                $phone,
                $email,
                $marital_status,
                $education,
                $religion,
                $nationality,
                $occupation,
                $photo,
                $new_kebele_id,
                $member_id
            );
            $update->execute();

            $addr = $conn->prepare("REPLACE INTO address (id, region, zone, city, kebele, house_no, phone, email) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $addr->bind_param("isssssss", $member_id, $region, $zone, $city, $kebele, $house_no, $phone, $email);
            $addr->execute();

            $conn->commit();
            $message = "Family member promoted to resident successfully! New Kebele ID: " . $new_kebele_id;
            $message_type = "success";
            echo "<script>setTimeout(function(){ window.location.href = 'view.php'; }, 2000);</script>";
        } catch (Exception $e) {
            $conn->rollback();
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// ------------------------------------------------------------
// 2. ADD BRAND NEW RESIDENT (age >=18, optional family link)
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save'])) {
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

    // Age validation
    $bdate_obj = new DateTime($bdate);
    $today = new DateTime();
    $age = $today->diff($bdate_obj)->y;
    if ($age < 18) {
        $message = "Resident must be at least 18 years old!";
        $message_type = "danger";
    } else {
        $photo = '';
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

        $family_id = !empty($_POST['family_id']) ? (int)$_POST['family_id'] : null;
        $relationship = $conn->real_escape_string($_POST['relationship']);

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("
                INSERT INTO individual (fname, lname, mname, bdate, sex, education_level, religion, nationality, occupation, phone, email, marital_status, photo, status, is_resident, created_by, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', 1, ?, NOW())
            ");
            $stmt->bind_param("sssssssssssssi", $fname, $lname, $mname, $bdate, $sex, $education, $religion, $nationality, $occupation, $phone, $email, $marital_status, $photo, $_SESSION['user_id']);
            $stmt->execute();
            $new_id = $conn->insert_id;

            $region = $conn->real_escape_string($_POST['region']);
            $zone = $conn->real_escape_string($_POST['zone']);
            $city = $conn->real_escape_string($_POST['city']);
            $kebele = $conn->real_escape_string($_POST['kebele']);
            $house_no = $conn->real_escape_string($_POST['house_no']);
            $addr = $conn->prepare("INSERT INTO address (id, region, zone, city, kebele, house_no, phone, email) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $addr->bind_param("isssssss", $new_id, $region, $zone, $city, $kebele, $house_no, $phone, $email);
            $addr->execute();

            if ($family_id) {
                $is_head = ($relationship == 'Head') ? 1 : 0;
                $fm = $conn->prepare("INSERT INTO family_members (family_id, individual_id, relationship, is_head) VALUES (?, ?, ?, ?)");
                $fm->bind_param("iisi", $family_id, $new_id, $relationship, $is_head);
                $fm->execute();
                $conn->query("UPDATE family SET total_members = total_members + 1 WHERE id = $family_id");
                if ($is_head) $conn->query("UPDATE family SET family_head_id = $new_id WHERE id = $family_id");
            }
            $conn->commit();
            $message = "Resident added successfully!";
            $message_type = "success";
            echo "<script>setTimeout(function(){ window.location.href = 'view.php'; }, 2000);</script>";
        } catch (Exception $e) {
            $conn->rollback();
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// ------------------------------------------------------------
// Fetch data for dropdowns
// ------------------------------------------------------------
$families = $conn->query("SELECT id, family_name FROM family WHERE status = 'active' ORDER BY family_name");

// For promotion: get family members who are NOT residents yet (is_resident=0) and age >=18
$promotable_members = [];
$selected_family = isset($_POST['promote_family_id']) ? (int)$_POST['promote_family_id'] : 0;
if ($selected_family) {
    $promotable = $conn->query("
        SELECT i.id, i.fname, i.lname, i.bdate, i.sex
        FROM family_members fm
        JOIN individual i ON fm.individual_id = i.id
        WHERE fm.family_id = $selected_family AND i.is_resident = 0
    ");
    while ($p = $promotable->fetch_assoc()) {
        $age = $p['bdate'] ? date_diff(date_create($p['bdate']), date_create('today'))->y : 0;
        if ($age >= 18) $promotable_members[] = $p;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add / Promote Resident - RMS</title>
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
            margin-bottom: 30px;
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
                    <h2>Resident Registration</h2>
                    <p class="mb-0">Add a new resident or promote an adult family member</p>
                </div>
                <a href="view.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Back</a>
            </div>

            <!-- ========== PROMOTE EXISTING FAMILY MEMBER ========== -->
            <div class="form-card">
                <h4><i class="fas fa-arrow-up text-success"></i> Promote Family Member to Resident</h4>
                <p class="text-muted">Select a family, then choose an adult member (≥18 years) who is not yet a resident. Fill any missing details and click Promote.</p>
                <form method="POST" id="promoteSelectForm">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label>Select Family *</label>
                            <select name="promote_family_id" class="form-select" onchange="this.form.submit()">
                                <option value="">-- Select Family --</option>
                                <?php $families->data_seek(0);
                                while ($f = $families->fetch_assoc()): ?>
                                    <option value="<?php echo $f['id']; ?>" <?php echo ($selected_family == $f['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($f['family_name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                </form>

                <?php if ($selected_family && count($promotable_members) == 0): ?>
                    <div class="alert alert-warning">No adult family members (≥18 years) found in this family. All adults are already residents.</div>
                <?php elseif ($selected_family && count($promotable_members) > 0): ?>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="promote" value="1">
                        <input type="hidden" name="promote_family_id" value="<?php echo $selected_family; ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Select Member *</label>
                                <select name="member_id" class="form-select" required id="memberSelect" onchange="loadMemberData(this)">
                                    <option value="">-- Choose Member --</option>
                                    <?php foreach ($promotable_members as $pm): ?>
                                        <option value="<?php echo $pm['id']; ?>"
                                            data-fname="<?php echo htmlspecialchars($pm['fname']); ?>"
                                            data-lname="<?php echo htmlspecialchars($pm['lname']); ?>"
                                            data-bdate="<?php echo $pm['bdate']; ?>"
                                            data-sex="<?php echo $pm['sex']; ?>">
                                            <?php echo htmlspecialchars($pm['fname'] . ' ' . $pm['lname']); ?> (DOB: <?php echo $pm['bdate']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div id="promoteFormFields" style="display:none;">
                            <div class="form-section">
                                <h5>Personal Information</h5>
                                <div class="row">
                                    <div class="col-md-4 mb-3"><input type="text" name="fname" id="p_fname" class="form-control" placeholder="First Name *" required></div>
                                    <div class="col-md-4 mb-3"><input type="text" name="lname" id="p_lname" class="form-control" placeholder="Last Name *" required></div>
                                    <div class="col-md-4 mb-3"><input type="text" name="mname" class="form-control" placeholder="Mother's Name"></div>
                                    <div class="col-md-3 mb-3"><input type="date" name="bdate" id="p_bdate" class="form-control" required></div>
                                    <div class="col-md-3 mb-3">
                                        <select name="sex" id="p_sex" class="form-select" required>
                                            <option value="">Sex</option>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <select name="marital_status" class="form-select">
                                            <option value="Single">Single</option>
                                            <option value="Married">Married</option>
                                            <option value="Divorced">Divorced</option>
                                            <option value="Widowed">Widowed</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3"><input type="file" name="photo" class="form-control" accept="image/*"></div>
                                </div>
                            </div>
                            <div class="form-section">
                                <h5>Contact & Address</h5>
                                <div class="row">
                                    <div class="col-md-6 mb-3"><input type="tel" name="phone" class="form-control" placeholder="Phone"></div>
                                    <div class="col-md-6 mb-3"><input type="email" name="email" class="form-control" placeholder="Email"></div>
                                    <div class="col-md-3 mb-3"><input type="text" name="region" class="form-control" placeholder="Region"></div>
                                    <div class="col-md-3 mb-3"><input type="text" name="zone" class="form-control" placeholder="Zone"></div>
                                    <div class="col-md-3 mb-3"><input type="text" name="city" class="form-control" placeholder="City"></div>
                                    <div class="col-md-3 mb-3"><input type="text" name="kebele" class="form-control" placeholder="Kebele"></div>
                                    <div class="col-md-3 mb-3"><input type="text" name="house_no" class="form-control" placeholder="House Number"></div>
                                </div>
                            </div>
                            <div class="form-section">
                                <h5>Additional Information</h5>
                                <div class="row">
                                    <div class="col-md-3 mb-3"><input type="text" name="education" class="form-control" placeholder="Education"></div>
                                    <div class="col-md-3 mb-3"><input type="text" name="religion" class="form-control" placeholder="Religion"></div>
                                    <div class="col-md-3 mb-3"><input type="text" name="nationality" class="form-control" placeholder="Nationality" value="Ethiopian"></div>
                                    <div class="col-md-3 mb-3"><input type="text" name="occupation" class="form-control" placeholder="Occupation"></div>
                                </div>
                            </div>
                            <button type="submit" name="promote" class="btn btn-primary w-100">Promote to Resident</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>

            <!-- ========== ADD BRAND NEW RESIDENT ========== -->
            <div class="form-card">
                <h4><i class="fas fa-user-plus text-primary"></i> Add Brand New Resident</h4>
                <p class="text-muted">Register a person who is not yet in the system (must be ≥18 years old).</p>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-section">
                        <h5>Personal Information</h5>
                        <div class="row">
                            <div class="col-md-4 mb-3"><input type="text" name="fname" class="form-control" placeholder="First Name *" required></div>
                            <div class="col-md-4 mb-3"><input type="text" name="lname" class="form-control" placeholder="Last Name *" required></div>
                            <div class="col-md-4 mb-3"><input type="text" name="mname" class="form-control" placeholder="Mother's Name"></div>
                            <div class="col-md-3 mb-3"><input type="date" name="bdate" class="form-control" required></div>
                            <div class="col-md-3 mb-3">
                                <select name="sex" class="form-select" required>
                                    <option value="">Sex</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <select name="marital_status" class="form-select">
                                    <option value="Single">Single</option>
                                    <option value="Married">Married</option>
                                    <option value="Divorced">Divorced</option>
                                    <option value="Widowed">Widowed</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3"><input type="file" name="photo" class="form-control" accept="image/*"></div>
                        </div>
                    </div>
                    <div class="form-section">
                        <h5>Contact & Address</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3"><input type="tel" name="phone" class="form-control" placeholder="Phone"></div>
                            <div class="col-md-6 mb-3"><input type="email" name="email" class="form-control" placeholder="Email"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="region" class="form-control" placeholder="Region"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="zone" class="form-control" placeholder="Zone"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="city" class="form-control" placeholder="City"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="kebele" class="form-control" placeholder="Kebele"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="house_no" class="form-control" placeholder="House Number"></div>
                        </div>
                    </div>
                    <div class="form-section">
                        <h5>Family Association (Optional)</h5>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <select name="family_id" class="form-select" id="familySelect">
                                    <option value="">-- No family --</option>
                                    <?php $families->data_seek(0);
                                    while ($f = $families->fetch_assoc()): ?>
                                        <option value="<?php echo $f['id']; ?>"><?php echo htmlspecialchars($f['family_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <input type="text" name="relationship" class="form-control" id="relationshipField" placeholder="Relationship (Head, Spouse, Child)" disabled>
                            </div>
                        </div>
                    </div>
                    <div class="form-section">
                        <h5>Additional Information</h5>
                        <div class="row">
                            <div class="col-md-3 mb-3"><input type="text" name="education" class="form-control" placeholder="Education"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="religion" class="form-control" placeholder="Religion"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="nationality" class="form-control" placeholder="Nationality" value="Ethiopian"></div>
                            <div class="col-md-3 mb-3"><input type="text" name="occupation" class="form-control" placeholder="Occupation"></div>
                        </div>
                    </div>
                    <button type="submit" name="save" class="btn btn-primary w-100">Save New Resident</button>
                </form>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function loadMemberData(select) {
            const selected = select.options[select.selectedIndex];
            if (select.value) {
                document.getElementById('p_fname').value = selected.dataset.fname || '';
                document.getElementById('p_lname').value = selected.dataset.lname || '';
                document.getElementById('p_bdate').value = selected.dataset.bdate || '';
                const sexVal = selected.dataset.sex || '';
                const sexSelect = document.getElementById('p_sex');
                for (let i = 0; i < sexSelect.options.length; i++) {
                    if (sexSelect.options[i].value === sexVal) {
                        sexSelect.selectedIndex = i;
                        break;
                    }
                }
                document.getElementById('promoteFormFields').style.display = 'block';
            } else {
                document.getElementById('promoteFormFields').style.display = 'none';
            }
        }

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
        }

        document.getElementById('globalSearch')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') window.location.href = '../resident/search.php?quick=' + encodeURIComponent(this.value);
        });
    </script>
</body>

</html>