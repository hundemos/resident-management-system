<?php
// resident/index.php - RESIDENT PORTAL DASHBOARD (FIXED)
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

// Get resident_id from session or from users table
if (isset($_SESSION['resident_id'])) {
    $resident_id = $_SESSION['resident_id'];
} else {
    // Get resident_id from users table
    $stmt = $conn->prepare("SELECT resident_id FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    $resident_id = $user_data['resident_id'];
    $_SESSION['resident_id'] = $resident_id;
}

// Debug - check if resident_id exists
if (!$resident_id) {
    die("Error: No resident linked to this account. Please contact administrator.");
}

// Get resident's data
$stmt = $conn->prepare("
    SELECT i.*, a.city, a.kebele, a.region, a.zone, a.phone as address_phone, a.email as address_email
    FROM individual i
    LEFT JOIN address a ON i.id = a.id
    WHERE i.id = ?
");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$result = $stmt->get_result();
$resident = $result->fetch_assoc();

// Check if resident exists
if (!$resident) {
    die("Error: Resident not found with ID: " . $resident_id);
}

// Get family information
$family = null;
$stmt = $conn->prepare("
    SELECT f.*, fm.relationship 
    FROM family f
    JOIN family_members fm ON f.id = fm.family_id
    WHERE fm.individual_id = ?
");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$family_result = $stmt->get_result();
$family = $family_result->fetch_assoc();

// Get family members
$family_members = [];
if ($family) {
    $stmt = $conn->prepare("
        SELECT i.fname, i.lname, i.sex, i.bdate, fm.relationship
        FROM family_members fm
        JOIN individual i ON fm.individual_id = i.id
        WHERE fm.family_id = ?
        ORDER BY fm.is_head DESC, i.fname
    ");
    $stmt->bind_param("i", $family['id']);
    $stmt->execute();
    $family_members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Get documents
$documents = [];
$stmt = $conn->prepare("
    SELECT * FROM documents 
    WHERE resident_id = ? 
    ORDER BY uploaded_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$documents = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Get ID card renewal requests
$renewal_requests = [];
$stmt = $conn->prepare("
    SELECT * FROM workflow_requests 
    WHERE resident_id = ? AND request_type = 'id_renewal'
    ORDER BY created_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$renewal_requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .profile-photo {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #0d6efd;
        }

        .info-card {
            border-radius: 15px;
            transition: transform 0.2s;
            margin-bottom: 20px;
        }

        .info-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }

        @media (max-width: 768px) {
            .profile-photo {
                width: 100px;
                height: 100px;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-user-circle"></i> Resident Portal
            </a>
            <div class="ms-auto">
                <span class="text-white me-3">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($resident['fname'] . ' ' . $resident['lname']); ?>
                </span>
                <a href="../logout.php" class="btn btn-danger btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Welcome Section -->
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> Welcome to your Resident Portal! Here you can view your information, request ID card renewal, and track your applications.
        </div>

        <div class="row">
            <!-- Profile Section -->
            <div class="col-md-4">
                <div class="card info-card">
                    <div class="card-body text-center">
                        <?php if (!empty($resident['photo']) && file_exists("../uploads/" . $resident['photo'])): ?>
                            <img src="../uploads/<?php echo $resident['photo']; ?>" class="profile-photo mb-3">
                        <?php else: ?>
                            <div class="profile-photo bg-secondary d-flex align-items-center justify-content-center mx-auto mb-3">
                                <i class="fas fa-user fa-4x text-white"></i>
                            </div>
                        <?php endif; ?>

                        <h4><?php echo htmlspecialchars($resident['fname'] . ' ' . ($resident['lname'] ?? '')); ?></h4>
                        <p class="text-muted">
                            <i class="fas fa-id-card"></i> ID: <?php echo str_pad($resident['id'], 8, '0', STR_PAD_LEFT); ?>
                        </p>

                        <?php if (!empty($resident['id_card_expiry_date'])): ?>
                            <?php
                            $expiry = new DateTime($resident['id_card_expiry_date']);
                            $today = new DateTime();
                            $days_left = $today->diff($expiry)->days;
                            $is_expiring = $days_left <= 30;
                            ?>
                            <div class="mb-3">
                                <?php if ($is_expiring && $days_left > 0): ?>
                                    <span class="badge bg-warning">Expires in <?php echo $days_left; ?> days</span>
                                <?php elseif ($days_left <= 0): ?>
                                    <span class="badge bg-danger">EXPIRED</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Valid until <?php echo date('M d, Y', strtotime($resident['id_card_expiry_date'])); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <hr>

                        <div class="text-start">
                            <p><i class="fas fa-venus-mars"></i> <strong>Sex:</strong> <?php echo $resident['sex'] ?? 'N/A'; ?></p>
                            <p><i class="fas fa-calendar"></i> <strong>Birth Date:</strong> <?php echo $resident['bdate'] ? date('M d, Y', strtotime($resident['bdate'])) : 'N/A'; ?></p>
                            <p><i class="fas fa-phone"></i> <strong>Phone:</strong> <?php echo $resident['phone'] ?? 'N/A'; ?></p>
                            <p><i class="fas fa-envelope"></i> <strong>Email:</strong> <?php echo $resident['email'] ?? 'N/A'; ?></p>
                            <p><i class="fas fa-map-marker-alt"></i> <strong>Address:</strong> <?php echo ($resident['city'] ?? 'N/A') . ', ' . ($resident['kebele'] ?? ''); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-8">
                <!-- Quick Actions -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <a href="request-renewal.php" class="text-decoration-none">
                            <div class="card info-card bg-warning text-dark">
                                <div class="card-body text-center">
                                    <i class="fas fa-id-card fa-3x mb-2"></i>
                                    <h5>Request ID Renewal</h5>
                                    <small>Apply for ID card renewal online</small>
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="report-change.php" class="text-decoration-none">
                            <div class="card info-card bg-info text-white">
                                <div class="card-body text-center">
                                    <i class="fas fa-exchange-alt fa-3x mb-2"></i>
                                    <h5>Report Changes</h5>
                                    <small>Update marriage, birth, death, address</small>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Family Information -->
                <div class="card info-card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-users"></i> Family Information</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($family): ?>
                            <p><strong>Family Name:</strong> <?php echo htmlspecialchars($family['family_name']); ?></p>
                            <p><strong>Your Role:</strong> <?php echo htmlspecialchars($family['relationship']); ?></p>

                            <h6 class="mt-3">Family Members:</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Relationship</th>
                                            <th>Sex</th>
                                            <th>Age</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($family_members as $member): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($member['fname'] . ' ' . $member['lname']); ?></td>
                                                <td><?php echo htmlspecialchars($member['relationship']); ?></td>
                                                <td><?php echo $member['sex']; ?></td>
                                                <td>
                                                    <?php
                                                    if ($member['bdate']) {
                                                        echo date_diff(date_create($member['bdate']), date_create('today'))->y . ' yrs';
                                                    } else {
                                                        echo 'N/A';
                                                    }
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">You are not registered in any family yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ID Renewal Requests -->
                <?php if (count($renewal_requests) > 0): ?>
                    <div class="card info-card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="fas fa-history"></i> ID Renewal Requests</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Request Date</th>
                                            <th>Status</th>
                                            <th>Comments</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($renewal_requests as $request): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($request['created_at'])); ?></td>
                                                <td>
                                                    <?php
                                                    $status_class = [
                                                        'pending' => 'warning',
                                                        'approved' => 'success',
                                                        'rejected' => 'danger',
                                                        'completed' => 'info'
                                                    ];
                                                    ?>
                                                    <span class="badge bg-<?php echo $status_class[$request['status']]; ?>">
                                                        <?php echo strtoupper($request['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $request['comments'] ?: '-'; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Documents -->
                <?php if (count($documents) > 0): ?>
                    <div class="card info-card">
                        <div class="card-header bg-secondary text-white">
                            <h5 class="mb-0"><i class="fas fa-file-alt"></i> My Documents</h5>
                        </div>
                        <div class="card-body">
                            <div class="list-group">
                                <?php foreach ($documents as $doc): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <i class="fas fa-file-pdf text-danger"></i>
                                                <strong><?php echo ucfirst(str_replace('_', ' ', $doc['document_type'])); ?></strong>
                                                <br>
                                                <small class="text-muted">Uploaded: <?php echo date('M d, Y', strtotime($doc['uploaded_at'])); ?></small>
                                            </div>
                                            <a href="../modules/documents/download.php?id=<?php echo $doc['id']; ?>" class="btn btn-sm btn-primary">
                                                <i class="fas fa-download"></i> Download
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>