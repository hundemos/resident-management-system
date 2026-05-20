<?php
// resident/report-change.php - REPORT LIFE EVENTS (Marriage, Birth, Death, Address)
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
$stmt = $conn->prepare("SELECT fname, lname, phone, email FROM individual WHERE id = ?");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$resident = $stmt->get_result()->fetch_assoc();

// Handle change report
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $change_type = $_POST['change_type'];
    $details = $conn->real_escape_string($_POST['details']);

    $old_data = json_encode(['current' => 'Current resident data']);
    $new_data = json_encode(['change_type' => $change_type, 'details' => $details, 'reported_date' => date('Y-m-d H:i:s')]);

    $stmt = $conn->prepare("
        INSERT INTO workflow_requests (resident_id, request_type, old_data, new_data, status, comments) 
        VALUES (?, ?, ?, ?, 'pending', ?)
    ");
    $stmt->bind_param("issss", $resident_id, $change_type, $old_data, $new_data, $details);

    if ($stmt->execute()) {
        $message = "Your report has been submitted successfully! The administration will review and update your records.";
        $message_type = "success";
    } else {
        $message = "Error submitting report: " . $conn->error;
        $message_type = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Changes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .change-card {
            cursor: pointer;
            transition: all 0.3s;
            border: 2px solid transparent;
        }

        .change-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .change-card.selected {
            border-color: #28a745;
            background: #e8f5e9;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-info">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-exchange-alt"></i> Report Changes
            </a>
            <a href="index.php" class="btn btn-dark btn-sm">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-info text-white">
                        <h4 class="mb-0"><i class="fas fa-exchange-alt"></i> Report Life Event or Change</h4>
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
                            Use this form to report important life events such as marriage, birth of a child, death in family, or address change.
                        </div>

                        <form method="POST" id="changeForm">
                            <div class="mb-4">
                                <label class="form-label fw-bold">What change would you like to report?</label>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="change-card card text-center p-3" data-type="marriage">
                                            <i class="fas fa-heart fa-3x text-danger"></i>
                                            <h6 class="mt-2">Marriage</h6>
                                            <small>Report new marriage</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="change-card card text-center p-3" data-type="birth">
                                            <i class="fas fa-baby fa-3x text-primary"></i>
                                            <h6 class="mt-2">New Birth</h6>
                                            <small>Report new family member</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="change-card card text-center p-3" data-type="death">
                                            <i class="fas fa-dove fa-3x text-secondary"></i>
                                            <h6 class="mt-2">Death</h6>
                                            <small>Report death in family</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="change-card card text-center p-3" data-type="address">
                                            <i class="fas fa-map-marker-alt fa-3x text-success"></i>
                                            <h6 class="mt-2">Address Change</h6>
                                            <small>Update your address</small>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="change_type" id="changeType" required>
                            </div>

                            <div class="mb-3" id="detailsSection" style="display: none;">
                                <label class="form-label">Provide Details</label>
                                <textarea name="details" id="details" class="form-control" rows="4" placeholder="Please provide details about the change..."></textarea>
                            </div>

                            <button type="submit" id="submitBtn" class="btn btn-info w-100" style="display: none;">
                                <i class="fas fa-paper-plane"></i> Submit Report
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="fas fa-question-circle"></i> Why Report Changes?</h5>
                    </div>
                    <div class="card-body">
                        <ul>
                            <li>Keeps your records up to date for government services</li>
                            <li>Ensures your family members are properly registered</li>
                            <li>Helps with ID card renewal and verification</li>
                            <li>Required for legal documentation and benefits</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Change type selection
        document.querySelectorAll('.change-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('.change-card').forEach(c => c.classList.remove('selected'));
                this.classList.add('selected');

                const changeType = this.dataset.type;
                document.getElementById('changeType').value = changeType;

                // Show details section with placeholder text
                const detailsSection = document.getElementById('detailsSection');
                const detailsTextarea = document.getElementById('details');
                const submitBtn = document.getElementById('submitBtn');

                detailsSection.style.display = 'block';
                submitBtn.style.display = 'block';

                // Set placeholder based on change type
                switch (changeType) {
                    case 'marriage':
                        detailsTextarea.placeholder = 'Enter spouse name, marriage date, and any other relevant details...';
                        break;
                    case 'birth':
                        detailsTextarea.placeholder = 'Enter child name, birth date, sex, and any other details...';
                        break;
                    case 'death':
                        detailsTextarea.placeholder = 'Enter deceased name, date of death, relationship, and any other details...';
                        break;
                    case 'address':
                        detailsTextarea.placeholder = 'Enter new address: Region, Zone, City, Kebele, House Number...';
                        break;
                }
            });
        });
    </script>

</body>

</html>