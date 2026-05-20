<?php
// modules/help/about.php - ABOUT THE SYSTEM
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

include_once "../../includes/navbar.php";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About - Resident Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-2 d-none d-md-block">
                <?php include_once "../../includes/sidebar.php"; ?>
            </div>

            <div class="col-md-10">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-info-circle text-primary"></i> About This System</h2>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Help
                    </a>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body">
                        <h3>Resident Management System</h3>
                        <p class="text-muted">Version 2.0 | Kebele Administration</p>
                        <hr>

                        <h4><i class="fas fa-star text-warning"></i> System Overview</h4>
                        <p>This Resident Management System is designed to help Kebele administration efficiently manage resident information, community activities, and social support services.</p>

                        <h4><i class="fas fa-check-circle text-success"></i> Key Features</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <ul>
                                    <li>Resident Registration & Management</li>
                                    <li>ID Card Issuance & Renewal</li>
                                    <li>Community Announcements</li>
                                    <li>Event Management & Attendance</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul>
                                    <li>Social Support Tracking</li>
                                    <li>Resident Request System</li>
                                    <li>Reports & Analytics</li>
                                    <li>Multi-User Role Management</li>
                                </ul>
                            </div>
                        </div>

                        <h4><i class="fas fa-users"></i> User Roles</h4>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Role</th>
                                        <th>Responsibilities</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>Super Admin</td>
                                        <td>Full system control, user management</td>
                                    </tr>
                                    <tr>
                                        <td>Kebele Manager</td>
                                        <td>Approve requests, generate reports, manage community</td>
                                    </tr>
                                    <tr>
                                        <td>Registration Officer</td>
                                        <td>Add/edit residents, issue ID cards</td>
                                    </tr>
                                    <tr>
                                        <td>Data Clerk</td>
                                        <td>Add residents, manage social support</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <h4><i class="fas fa-id-card"></i> Kebele ID Format</h4>
                        <p>Each resident receives a unique Kebele ID in format: <strong>KEB-YYYY-XXXX</strong></p>
                        <ul>
                            <li><strong>KEB</strong> - Kebele prefix</li>
                            <li><strong>YYYY</strong> - Year of registration</li>
                            <li><strong>XXXX</strong> - Sequential number (0001, 0002, etc.)</li>
                        </ul>

                        <hr>
                        <div class="text-center text-muted">
                            <small>&copy; <?php echo date('Y'); ?> Resident Management System | Kebele Administration</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>