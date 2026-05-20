<?php
// resident/request-renewal.php - REQUEST ID CARD RENEWAL
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/db.php';
$conn = new mysqli("localhost", "root", "", "resident_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if resident is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'resident') {
    header("Location: ../login.php");
    exit();
}

// Get resident_id
if (isset($_SESSION['resident_id'])) {
    $resident_id = $_SESSION['resident_id'];
} else {
    $stmt = $conn->prepare("SELECT resident_id FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    $resident_id = $user_data['resident_id'];
    $_SESSION['resident_id'] = $resident_id;
}

$message = '';
$message_type = '';

// Get resident info
$stmt = $conn->prepare("SELECT fname, lname, id_card_expiry_date FROM individual WHERE id = ?");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$resident = $stmt->get_result()->fetch_assoc();

// Handle renewal request
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $reason = $conn->real_escape_string($_POST['reason']);
    $comments = $conn->real_escape_string($_POST['comments'] ?? '');

    // Check if already has pending request
    $check = $conn->prepare("SELECT id FROM workflow_requests WHERE resident_id = ? AND request_type = 'id_renewal' AND status = 'pending'");
    $check->bind_param("i", $resident_id);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $message = "You already have a pending renewal request!";
        $message_type = "warning";
    } else {
        $old_data = json_encode(['expiry_date' => $resident['id_card_expiry_date']]);
        $new_data = json_encode(['request_date' => date('Y-m-d'), 'reason' => $reason]);

        $stmt = $conn->prepare("
            INSERT INTO workflow_requests (resident_id, request_type, old_data, new_data, status, comments) 
            VALUES (?, 'id_renewal', ?, ?, 'pending', ?)
        ");
        $stmt->bind_param("isss", $resident_id, $old_data, $new_data, $comments);

        if ($stmt->execute()) {
            $message = "Renewal request submitted successfully! You will be notified when processed.";
            $message_type = "success";
        } else {
            $message = "Error submitting request: " . $conn->error;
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
    <title>Request ID Renewal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-warning">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-id-card"></i> ID Renewal Request
            </a>
            <a href="index.php" class="btn btn-dark btn-sm">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-warning">
                        <h4 class="mb-0"><i class="fas fa-id-card"></i> Request ID Card Renewal</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                                <?php echo $message; ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Current ID Expiry:</strong>
                            <?php echo $resident['id_card_expiry_date'] ? date('M d, Y', strtotime($resident['id_card_expiry_date'])) : 'Not issued'; ?>
                        </div>

                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Reason for Renewal *</label>
                                <select name="reason" class="form-select" required>
                                    <option value="">Select reason...</option>
                                    <option value="expired">ID Card Expired</option>
                                    <option value="expiring_soon">Expiring Soon (within 30 days)</option>
                                    <option value="damaged">Damaged Card</option>
                                    <option value="lost">Lost Card</option>
                                    <option value="stolen">Stolen Card</option>
                                    <option value="information_update">Information Update</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Additional Comments</label>
                                <textarea name="comments" class="form-control" rows="3" placeholder="Any additional information..."></textarea>
                            </div>

                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                <strong>Renewal Fee:</strong> 50 Birb (Payment required after approval)
                            </div>

                            <button type="submit" class="btn btn-warning w-100">
                                <i class="fas fa-paper-plane"></i> Submit Renewal Request
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>