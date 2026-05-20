<?php
// modules/idcard/view.php - View/Print ID Card (Modern Green)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$row = $conn->query("SELECT i.*, a.city, a.kebele FROM individual i LEFT JOIN address a ON i.id=a.id WHERE i.id=$id AND i.is_resident=1")->fetch_assoc();
if (!$row) header("Location: ../resident/view.php");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ID Card - <?php echo $row['fname'] . ' ' . $row['lname']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        @media print {
            .no-print {
                display: none;
            }

            .id-card {
                margin: 0;
                padding: 0;
            }
        }

        body {
            background: #d9ebe4;
            font-family: 'Poppins', sans-serif;
            padding: 20px;
        }

        .id-card {
            max-width: 400px;
            margin: 0 auto;
            background: linear-gradient(135deg, #1f7a63, #0d6efd);
            border-radius: 20px;
            padding: 20px;
            color: white;
        }

        .id-card-inner {
            background: white;
            border-radius: 15px;
            padding: 20px;
            color: #333;
        }

        .photo {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid #1f7a63;
            margin: 0 auto 15px;
            display: block;
        }

        .id-number {
            background: #f0f0f0;
            padding: 10px;
            text-align: center;
            border-radius: 8px;
            font-weight: bold;
            font-family: monospace;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px solid #eee;
        }

        .info-row:last-child {
            border-bottom: none;
        }
    </style>
</head>

<body>
    <div class="container mt-4 no-print text-center">
        <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Print ID Card</button>
        <a href="../resident/view.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
    <div class="id-card">
        <div class="id-card-inner">
            <h3 class="text-center">KEBELE ID CARD</h3>
            <?php if (!empty($row['photo']) && file_exists("../../uploads/" . $row['photo'])): ?>
                <img src="../../uploads/<?php echo $row['photo']; ?>" class="photo" alt="Photo">
            <?php else: ?>
                <div class="photo bg-secondary d-flex align-items-center justify-content-center" style="background:#6c757d !important;"><i class="fas fa-user fa-3x text-white"></i></div>
            <?php endif; ?>
            <div class="id-number mb-3">📌 Kebele ID: <?php echo $row['kebele_id']; ?></div>
            <div class="info-row"><span class="fw-bold">Full Name:</span><span><?php echo $row['fname'] . ' ' . $row['lname']; ?></span></div>
            <div class="info-row"><span class="fw-bold">Mother's Name:</span><span><?php echo $row['mname'] ?: 'N/A'; ?></span></div>
            <div class="info-row"><span class="fw-bold">Sex:</span><span><?php echo $row['sex']; ?></span></div>
            <div class="info-row"><span class="fw-bold">Birth Date:</span><span><?php echo $row['bdate'] ? date('M d, Y', strtotime($row['bdate'])) : 'N/A'; ?></span></div>
            <div class="info-row"><span class="fw-bold">Phone:</span><span><?php echo $row['phone'] ?: 'N/A'; ?></span></div>
            <div class="info-row"><span class="fw-bold">Address:</span><span><?php echo $row['city'] ?: 'N/A'; ?>, <?php echo $row['kebele'] ?: ''; ?></span></div>
            <?php if ($row['id_card_issue_date']): ?>
                <div class="info-row"><span class="fw-bold">Issue Date:</span><span><?php echo date('M d, Y', strtotime($row['id_card_issue_date'])); ?></span></div>
            <?php endif; ?>
            <?php if ($row['id_card_expiry_date']): ?>
                <div class="info-row"><span class="fw-bold">Expiry Date:</span><span><?php echo date('M d, Y', strtotime($row['id_card_expiry_date'])); ?></span></div>
            <?php endif; ?>
            <div class="text-center mt-3"><small class="text-muted">Kebele Administration</small></div>
        </div>
    </div>
</body>

</html>