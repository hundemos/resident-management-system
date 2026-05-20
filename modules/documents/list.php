<?php
// modules/documents/upload.php - Upload Document (Modern Green)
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

// Get residents for dropdown
$residents = $conn->query("SELECT id, fname, lname, kebele_id FROM individual WHERE is_resident=1 AND status='active' ORDER BY fname");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload'])) {
    $resident_id = (int)$_POST['resident_id'];
    $document_type = $_POST['document_type'];
    $document_name = !empty($_POST['document_name']) ? $conn->real_escape_string($_POST['document_name']) : null;

    if (isset($_FILES['document']) && $_FILES['document']['error'] == 0) {
        $allowed = ['application/pdf', 'image/jpeg', 'image/png', 'image/jpg', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $max_size = 5 * 1024 * 1024; // 5MB
        $file = $_FILES['document'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowed)) {
            $message = "Invalid file type. Allowed: PDF, JPEG, PNG, DOC.";
            $message_type = "danger";
        } elseif ($file['size'] > $max_size) {
            $message = "File too large (max 5MB).";
            $message_type = "danger";
        } else {
            $upload_dir = "../../uploads/documents/";
            if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = time() . '_' . $resident_id . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
                $stmt = $conn->prepare("INSERT INTO documents (resident_id, document_type, document_name, file_path, file_size, mime_type, uploaded_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("isssisi", $resident_id, $document_type, $document_name, $filename, $file['size'], $mime, $_SESSION['user_id']);
                if ($stmt->execute()) {
                    $message = "Document uploaded successfully!";
                    $message_type = "success";
                    echo "<script>setTimeout(function(){ window.location.href = 'list.php'; }, 1500);</script>";
                } else {
                    $message = "Database error: " . $conn->error;
                    $message_type = "danger";
                }
            } else {
                $message = "Failed to save file.";
                $message_type = "danger";
            }
        }
    } else {
        $message = "Please select a file.";
        $message_type = "danger";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Document - RMS</title>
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

        .upload-area {
            border: 2px dashed #ccc;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: 0.2s;
        }

        .upload-area:hover {
            border-color: #1f7a63;
            background: #f8fafc;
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
                    <h2>Upload Document</h2>
                    <p class="mb-0">Attach files to resident records</p>
                </div>
                <a href="list.php" class="btn btn-light"><i class="fas fa-list"></i> View All Documents</a>
            </div>

            <div class="form-card">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Select Resident *</label>
                        <select name="resident_id" class="form-select" required>
                            <option value="">-- Choose resident --</option>
                            <?php while ($r = $residents->fetch_assoc()): ?>
                                <option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['fname'] . ' ' . $r['lname']); ?> (ID: <?php echo $r['kebele_id']; ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Document Type *</label>
                        <select name="document_type" class="form-select" required>
                            <option value="">-- Select type --</option>
                            <option value="birth_certificate">Birth Certificate</option>
                            <option value="marriage_certificate">Marriage Certificate</option>
                            <option value="death_certificate">Death Certificate</option>
                            <option value="id_card">ID Card Copy</option>
                            <option value="education_certificate">Education Certificate</option>
                            <option value="land_title">Land Title</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Document Name (optional)</label>
                        <input type="text" name="document_name" class="form-control" placeholder="e.g., Birth Certificate - John Doe">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Choose File *</label>
                        <div class="upload-area" id="uploadArea">
                            <i class="fas fa-cloud-upload-alt fa-2x mb-2"></i>
                            <p>Click or drag file here</p>
                            <small class="text-muted">PDF, JPG, PNG, DOC (Max 5MB)</small>
                            <input type="file" name="document" id="documentFile" class="d-none" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        </div>
                        <div id="selectedFile" class="mt-2 small text-success d-none">
                            <i class="fas fa-check-circle"></i> <span id="fileName"></span>
                        </div>
                    </div>
                    <button type="submit" name="upload" class="btn btn-primary w-100">Upload Document</button>
                </form>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('documentFile');
        uploadArea.addEventListener('click', () => fileInput.click());
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#1f7a63';
        });
        uploadArea.addEventListener('dragleave', () => uploadArea.style.borderColor = '#ccc');
        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.style.borderColor = '#ccc';
            const files = e.dataTransfer.files;
            if (files.length) {
                fileInput.files = files;
                updateSelectedFile(files[0]);
            }
        });
        fileInput.addEventListener('change', function() {
            if (this.files.length) updateSelectedFile(this.files[0]);
        });

        function updateSelectedFile(file) {
            document.getElementById('selectedFile').classList.remove('d-none');
            document.getElementById('fileName').textContent = file.name;
        }
        document.getElementById('globalSearch')?.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') window.location.href = '../resident/search.php?quick=' + encodeURIComponent(this.value);
        });
    </script>
</body>

</html>