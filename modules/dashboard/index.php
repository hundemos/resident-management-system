<?php
// modules/dashboard/index.php - DASHBOARD WITH ANALYTICS (MySQLi Version)
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "resident_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get dashboard statistics
$stats = [];

// Total residents
$result = $conn->query("SELECT COUNT(*) as total FROM individual WHERE status = 'active'");
$stats['total_residents'] = $result->fetch_assoc()['total'];

// Total houses
$result = $conn->query("SELECT COUNT(*) as total FROM house");
$stats['total_houses'] = $result->fetch_assoc()['total'];

// Total families
$result = $conn->query("SELECT COUNT(*) as total FROM family WHERE status = 'active'");
$stats['total_families'] = $result->fetch_assoc()['total'];

// Gender distribution
$stats['gender_distribution'] = [];
$result = $conn->query("SELECT sex, COUNT(*) as count FROM individual WHERE sex IS NOT NULL GROUP BY sex");
while ($row = $result->fetch_assoc()) {
    $stats['gender_distribution'][] = $row;
}

// Age distribution
$stats['age_distribution'] = [];
$result = $conn->query("
    SELECT 
        CASE 
            WHEN TIMESTAMPDIFF(YEAR, bdate, CURDATE()) < 18 THEN '0-17'
            WHEN TIMESTAMPDIFF(YEAR, bdate, CURDATE()) BETWEEN 18 AND 30 THEN '18-30'
            WHEN TIMESTAMPDIFF(YEAR, bdate, CURDATE()) BETWEEN 31 AND 50 THEN '31-50'
            WHEN TIMESTAMPDIFF(YEAR, bdate, CURDATE()) BETWEEN 51 AND 70 THEN '51-70'
            ELSE '70+'
        END as age_group,
        COUNT(*) as count
    FROM individual
    WHERE bdate IS NOT NULL
    GROUP BY age_group
");
while ($row = $result->fetch_assoc()) {
    $stats['age_distribution'][] = $row;
}

// ID cards expiring soon (next 30 days)
$result = $conn->query("
    SELECT COUNT(*) as count 
    FROM individual 
    WHERE id_card_expiry_date IS NOT NULL 
    AND id_card_expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
    AND status = 'active'
");
$stats['expiring_30_days'] = $result->fetch_assoc()['count'];

// Expiring in 60 days
$result = $conn->query("
    SELECT COUNT(*) as count 
    FROM individual 
    WHERE id_card_expiry_date IS NOT NULL 
    AND id_card_expiry_date BETWEEN DATE_ADD(CURDATE(), INTERVAL 31 DAY) AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
    AND status = 'active'
");
$stats['expiring_60_days'] = $result->fetch_assoc()['count'];

// House occupancy rate
$result = $conn->query("
    SELECT 
        COUNT(*) as total_houses,
        SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) as occupied
    FROM house
");
$house_data = $result->fetch_assoc();
$stats['occupancy_rate'] = ($house_data['total_houses'] > 0)
    ? round(($house_data['occupied'] / $house_data['total_houses']) * 100, 1)
    : 0;

// Recent activities (if activity_logs table exists)
$stats['recent_activities'] = [];
$result = $conn->query("SHOW TABLES LIKE 'activity_logs'");
if ($result->num_rows > 0) {
    $result2 = $conn->query("
        SELECT al.*, u.full_name as user_name
        FROM activity_logs al
        LEFT JOIN users u ON al.user_id = u.id
        ORDER BY al.created_at DESC
        LIMIT 10
    ");
    while ($row = $result2->fetch_assoc()) {
        $stats['recent_activities'][] = $row;
    }
}

// Religion distribution
$stats['religion_distribution'] = [];
$result = $conn->query("
    SELECT religion, COUNT(*) as count 
    FROM individual 
    WHERE religion IS NOT NULL AND religion != ''
    GROUP BY religion
    ORDER BY count DESC
    LIMIT 5
");
while ($row = $result->fetch_assoc()) {
    $stats['religion_distribution'][] = $row;
}

// Occupation distribution
$stats['occupation_distribution'] = [];
$result = $conn->query("
    SELECT occupation, COUNT(*) as count 
    FROM individual 
    WHERE occupation IS NOT NULL AND occupation != ''
    GROUP BY occupation
    ORDER BY count DESC
    LIMIT 5
");
while ($row = $result->fetch_assoc()) {
    $stats['occupation_distribution'][] = $row;
}

// Family size distribution
$family_sizes = [];
$result = $conn->query("
    SELECT 
        CASE 
            WHEN total_members = 1 THEN '1'
            WHEN total_members = 2 THEN '2'
            WHEN total_members = 3 THEN '3'
            WHEN total_members = 4 THEN '4'
            WHEN total_members >= 5 THEN '5+'
        END as family_size,
        COUNT(*) as count
    FROM family
    GROUP BY family_size
    ORDER BY family_size
");
while ($row = $result->fetch_assoc()) {
    $family_sizes[] = $row;
}

include_once "../../includes/navbar.php";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Dashboard - Resident Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stat-card {
            border-radius: 15px;
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.7;
        }

        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }

        .activity-timeline {
            max-height: 400px;
            overflow-y: auto;
        }

        .timeline-item {
            border-left: 3px solid #0d6efd;
            padding-left: 15px;
            margin-bottom: 15px;
            position: relative;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -7px;
            top: 0;
            width: 11px;
            height: 11px;
            border-radius: 50%;
            background: #0d6efd;
        }

        @media (max-width: 768px) {
            .stat-card {
                margin-bottom: 15px;
            }

            .chart-container {
                height: 250px;
            }
        }
    </style>
</head>

<body>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-2 d-none d-md-block">
                <?php include_once "../../includes/sidebar.php"; ?>
            </div>

            <div class="col-md-10">
                <!-- Welcome Section -->
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
                    <div>
                        <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_fullname'] ?? $_SESSION['username']); ?>!</h2>
                        <p class="text-muted"><?php echo date('l, F j, Y'); ?></p>
                    </div>
                    <div class="mt-2 mt-md-0">
                        <button class="btn btn-outline-primary me-2" onclick="window.print()">
                            <i class="fas fa-print"></i> Print
                        </button>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-0">Total Residents</h6>
                                        <h2 class="mt-2 mb-0"><?php echo number_format($stats['total_residents']); ?></h2>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-0">Total Houses</h6>
                                        <h2 class="mt-2 mb-0"><?php echo number_format($stats['total_houses']); ?></h2>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-home"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-0">Total Families</h6>
                                        <h2 class="mt-2 mb-0"><?php echo number_format($stats['total_families']); ?></h2>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title mb-0">ID Cards Expiring</h6>
                                        <h2 class="mt-2 mb-0">
                                            <?php echo number_format($stats['expiring_30_days']); ?>
                                            <small class="fs-6">(30d)</small>
                                        </h2>
                                    </div>
                                    <div class="stat-icon">
                                        <i class="fas fa-id-card"></i>
                                    </div>
                                </div>
                                <?php if ($stats['expiring_30_days'] > 0): ?>
                                    <div class="mt-2 small">
                                        <i class="fas fa-exclamation-triangle"></i>
                                        <?php echo $stats['expiring_30_days']; ?> expiring soon
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Population Demographics</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="genderChart"></canvas>
                                </div>
                                <hr>
                                <div class="chart-container mt-3">
                                    <canvas id="ageChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">House Occupancy Rate</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="occupancyChart"></canvas>
                                </div>
                                <div class="text-center mt-3">
                                    <div class="progress" style="height: 30px;">
                                        <div class="progress-bar bg-success" role="progressbar"
                                            style="width: <?php echo $stats['occupancy_rate']; ?>%">
                                            <?php echo $stats['occupancy_rate']; ?>% Occupied
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card shadow-sm mt-3">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Family Size Distribution</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="familyChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Second Row -->
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Religion Distribution</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container" style="height: 250px;">
                                    <canvas id="religionChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Top Occupations</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container" style="height: 250px;">
                                    <canvas id="occupationChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap">
                        <h5 class="mb-0">Recent Activities</h5>
                    </div>
                    <div class="card-body activity-timeline">
                        <?php if (count($stats['recent_activities']) > 0): ?>
                            <?php foreach ($stats['recent_activities'] as $activity): ?>
                                <div class="timeline-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong><?php echo htmlspecialchars($activity['user_name'] ?? 'System'); ?></strong>
                                            <span class="text-muted ms-2"><?php echo htmlspecialchars($activity['action']); ?></span>
                                        </div>
                                        <small class="text-muted">
                                            <?php echo date('M d, H:i', strtotime($activity['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted text-center">No recent activities</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card shadow-sm">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-2">
                                    <div class="col-md-3 col-6">
                                        <a href="../resident/add.php" class="btn btn-primary w-100 py-3">
                                            <i class="fas fa-user-plus"></i><br>
                                            Add Resident
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <a href="../idcard/issue.php" class="btn btn-success w-100 py-3">
                                            <i class="fas fa-id-card"></i><br>
                                            Issue ID Card
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <a href="../documents/upload.php" class="btn btn-info w-100 py-3">
                                            <i class="fas fa-upload"></i><br>
                                            Upload Document
                                        </a>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <a href="../appointments/manage.php" class="btn btn-warning w-100 py-3">
                                            <i class="fas fa-calendar-check"></i><br>
                                            Appointments
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Gender Distribution Chart
        const genderCtx = document.getElementById('genderChart').getContext('2d');
        new Chart(genderCtx, {
            type: 'doughnut',
            data: {
                labels: ['Male', 'Female'],
                datasets: [{
                    data: [
                        <?php
                        $male = 0;
                        $female = 0;
                        foreach ($stats['gender_distribution'] as $g) {
                            if ($g['sex'] == 'Male') $male = $g['count'];
                            if ($g['sex'] == 'Female') $female = $g['count'];
                        }
                        echo $male . ',' . $female;
                        ?>
                    ],
                    backgroundColor: ['#0d6efd', '#dc3545'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Age Distribution Chart
        const ageCtx = document.getElementById('ageChart').getContext('2d');
        new Chart(ageCtx, {
            type: 'bar',
            data: {
                labels: [<?php
                            $age_labels = [];
                            $age_data = [];
                            foreach ($stats['age_distribution'] as $age) {
                                $age_labels[] = "'" . $age['age_group'] . "'";
                                $age_data[] = $age['count'];
                            }
                            echo implode(',', $age_labels);
                            ?>],
                datasets: [{
                    label: 'Number of Residents',
                    data: [<?php echo implode(',', $age_data); ?>],
                    backgroundColor: '#0d6efd',
                    borderRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Occupancy Chart
        const occCtx = document.getElementById('occupancyChart').getContext('2d');
        new Chart(occCtx, {
            type: 'pie',
            data: {
                labels: ['Occupied', 'Vacant'],
                datasets: [{
                    data: [<?php echo $house_data['occupied']; ?>, <?php echo $house_data['total_houses'] - $house_data['occupied']; ?>],
                    backgroundColor: ['#198754', '#ffc107']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        // Family Size Distribution
        const familyCtx = document.getElementById('familyChart').getContext('2d');
        new Chart(familyCtx, {
            type: 'bar',
            data: {
                labels: [<?php
                            $family_labels = [];
                            $family_counts = [];
                            foreach ($family_sizes as $fs) {
                                $family_labels[] = "'" . $fs['family_size'] . "'";
                                $family_counts[] = $fs['count'];
                            }
                            echo implode(',', $family_labels);
                            ?>],
                datasets: [{
                    label: 'Number of Families',
                    data: [<?php echo implode(',', $family_counts); ?>],
                    backgroundColor: '#0dcaf0'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        // Religion Chart
        const religionCtx = document.getElementById('religionChart').getContext('2d');
        new Chart(religionCtx, {
            type: 'pie',
            data: {
                labels: [<?php
                            $rel_labels = [];
                            $rel_counts = [];
                            foreach ($stats['religion_distribution'] as $rel) {
                                $rel_labels[] = "'" . addslashes($rel['religion']) . "'";
                                $rel_counts[] = $rel['count'];
                            }
                            echo implode(',', $rel_labels);
                            ?>],
                datasets: [{
                    data: [<?php echo implode(',', $rel_counts); ?>],
                    backgroundColor: ['#0d6efd', '#198754', '#ffc107', '#dc3545', '#6f42c1']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        // Occupation Chart
        const occJobCtx = document.getElementById('occupationChart').getContext('2d');
        new Chart(occJobCtx, {
            type: 'bar',
            data: {
                labels: [<?php
                            $occ_labels = [];
                            $occ_counts = [];
                            foreach ($stats['occupation_distribution'] as $occ) {
                                $occ_labels[] = "'" . addslashes($occ['occupation']) . "'";
                                $occ_counts[] = $occ['count'];
                            }
                            echo implode(',', $occ_labels);
                            ?>],
                datasets: [{
                    label: 'Number of Residents',
                    data: [<?php echo implode(',', $occ_counts); ?>],
                    backgroundColor: '#198754'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y'
            }
        });
    </script>

</body>

</html>