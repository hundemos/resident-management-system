<?php
// change-password.php - CHANGE PASSWORD PAGE
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "resident_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];
$message = '';
$message_type = '';

// Handle password change
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Check current password
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if ($user['password'] != md5($current_password)) {
        $message = "Current password is incorrect!";
        $message_type = "danger";
    } elseif ($new_password != $confirm_password) {
        $message = "New passwords do not match!";
        $message_type = "danger";
    } elseif (strlen($new_password) < 4) {
        $message = "Password must be at least 4 characters!";
        $message_type = "danger";
    } else {
        // Update password
        $new_hashed = md5($new_password);
        $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->bind_param("si", $new_hashed, $user_id);

        if ($update->execute()) {
            $message = "Password changed successfully!";
            $message_type = "success";

            // Redirect based on role after 2 seconds
            $redirect_url = "index.php";
            if ($user_role == 'kebele_manager') {
                $redirect_url = "dashboard/manager.php";
            } elseif ($user_role == 'registration_officer') {
                $redirect_url = "dashboard/officer.php";
            } elseif ($user_role == 'data_clerk') {
                $redirect_url = "dashboard/clerk.php";
            } elseif ($user_role == 'resident') {
                $redirect_url = "resident/dashboard.php";
            }

            echo "<script>setTimeout(function(){ window.location.href = '$redirect_url'; }, 2000);</script>";
        } else {
            $message = "Error updating password: " . $conn->error;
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
    <title>Change Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: #f4f6f9;
        }

        .password-card {
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .password-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            color: white;
        }

        .password-body {
            padding: 30px;
            background: white;
        }

        .btn-change {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 12px;
            font-weight: bold;
        }

        .btn-change:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .password-requirements {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-top: 15px;
        }
    </style>
</head>

<body>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="password-card">
                    <div class="password-header text-center">
                        <i class="fas fa-key fa-3x mb-3"></i>
                        <h4 class="mb-0">Change Password</h4>
                        <p class="mb-0 mt-2 opacity-75">Update your account password</p>
                    </div>
                    <div class="password-body">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                                <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Current Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="current_password" class="form-control" placeholder="Enter current password" required autofocus>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-key"></i></span>
                                    <input type="password" name="new_password" class="form-control" placeholder="Enter new password" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Confirm New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-check-circle"></i></span>
                                    <input type="password" name="confirm_password" class="form-control" placeholder="Confirm new password" required>
                                </div>
                            </div>

                            <div class="password-requirements">
                                <small class="text-muted">
                                    <i class="fas fa-info-circle"></i> <strong>Password Requirements:</strong>
                                    <ul class="mb-0 mt-2">
                                        <li>Minimum 4 characters</li>
                                        <li>Use a combination of letters and numbers</li>
                                        <li>Keep it memorable but secure</li>
                                    </ul>
                                </small>
                            </div>

                            <button type="submit" class="btn btn-primary btn-change w-100 mt-4">
                                <i class="fas fa-save"></i> Change Password
                            </button>

                            <div class="text-center mt-3">
                                <a href="<?php
                                            $role = $_SESSION['user_role'] ?? 'viewer';
                                            if ($role == 'super_admin') echo 'index.php';
                                            elseif ($role == 'kebele_manager') echo 'dashboard/manager.php';
                                            elseif ($role == 'registration_officer') echo 'dashboard/officer.php';
                                            elseif ($role == 'data_clerk') echo 'dashboard/clerk.php';
                                            elseif ($role == 'resident') echo 'resident/dashboard.php';
                                            else echo 'index.php';
                                            ?>" class="text-decoration-none">
                                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>