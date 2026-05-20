<?php
// modules/workflow/birth-registration.php - BIRTH REGISTRATION WITH AUTO ID CARD
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "resident_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = '';
$message_type = '';

// Get families for dropdown
$families = [];
$result = $conn->query("SELECT id, family_name FROM family WHERE status = 'active' ORDER BY family_name");
while ($row = $result->fetch_assoc()) {
    $families[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Start transaction
    $conn->begin_transaction();

    try {
        // Get form data
        $fname = $conn->real_escape_string($_POST['fname']);
        $lname = $conn->real_escape_string($_POST['lname']);
        $mname = $conn->real_escape_string($_POST['mname']);
        $bdate = $_POST['bdate'];
        $sex = $_POST['sex'];
        $family_id = $_POST['family_id'] ?: NULL;
        $relationship = $_POST['relationship'] ?: 'Child';

        // Insert new resident
        $stmt = $conn->prepare("
            INSERT INTO individual (fname, lname, mname, bdate, sex, status, created_by) 
            VALUES (?, ?, ?, ?, ?, 'active', ?)
        ");
        $stmt->bind_param("sssssi", $fname, $lname, $mname, $bdate, $sex, $_SESSION['user_id']);
        $stmt->execute();
        $new_resident_id = $conn->insert_id;

        // Add to family if selected
        if ($family_id) {
            $stmt2 = $conn->prepare("
                INSERT INTO family_members (family_id, individual_id, relationship, is_head) 
                VALUES (?, ?, ?, 0)
            ");
            $stmt2->bind_param("iis", $family_id, $new_resident_id, $relationship);
            $stmt2->execute();

            // Update family member count
            $conn->query("UPDATE family SET total_members = total_members + 1 WHERE id = $family_id");
        }

        // AUTOMATICALLY GENERATE ID CARD
        $issue_date = date('Y-m-d');
        $expiry_date = date('Y-m-d', strtotime('+5 years'));

        $stmt3 = $conn->prepare("
            UPDATE individual 
            SET id_card_issue_date = ?, id_card_expiry_date = ? 
            WHERE id = ?
        ");
        $stmt3->bind_param("ssi", $issue_date, $expiry_date, $new_resident_id);
        $stmt3->execute();

        // Create workflow log
        $stmt4 = $conn->prepare("
            INSERT INTO workflow_requests (resident_id, request_type, new_data, status, comments) 
            VALUES (?, 'birth_registration', ?, 'completed', ?)
        ");
        $new_data = json_encode(['name' => $fname . ' ' . $lname, 'birth_date' => $bdate, 'auto_id_issued' => true]);
        $comments = "Birth registered and ID card automatically issued. ID valid until $expiry_date";
        $stmt4->bind_param("iss", $new_resident_id, $new_data, $comments);
        $stmt4->execute();

        // Commit transaction
        $conn->commit();

        $message = "Birth registered successfully! ID Card has been automatically generated. ID Number: " . str_pad($new_resident_id, 8, '0', STR_PAD_LEFT);
        $message_type = "success";
    } catch (Exception $e) {
        $conn->rollback();
        $message = "Error: " . $e->getMessage();
        $message_type = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Birth Registration - Auto ID Card</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <?php include_once '../../includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h4 class="mb-0"><i class="fas fa-baby"></i> Birth Registration with Auto ID Card</h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Automated Workflow:</strong> When you register a birth, an ID card will be automatically generated with 5-year validity.
                        </div>

                        <?php if ($message): ?>
                            <div class="alert alert-<?php echo $message_type; ?>">
                                <?php echo $message; ?>
                                <?php if ($message_type == 'success'): ?>
                                    <br><a href="../idcard/view.php?id=<?php echo $new_resident_id; ?>" class="btn btn-sm btn-primary mt-2">
                                        <i class="fas fa-id-card"></i> View ID Card
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <h5>Child Information</h5>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">First Name *</label>
                                    <input type="text" name="fname" class="form-control" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Last Name *</label>
                                    <input type="text" name="lname" class="form-control" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Mother's Name</label>
                                    <input type="text" name="mname" class="form-control">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Birth Date *</label>
                                    <input type="date" name="bdate" class="form-control" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">Sex *</label>
                                    <select name="sex" class="form-select" required>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                    </select>
                                </div>
                            </div>

                            <h5 class="mt-3">Family Information (Optional)</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Select Family</label>
                                    <select name="family_id" class="form-select">
                                        <option value="">Not assigned to family</option>
                                        <?php foreach ($families as $family): ?>
                                            <option value="<?php echo $family['id']; ?>">
                                                <?php echo $family['family_name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Relationship in Family</label>
                                    <select name="relationship" class="form-select">
                                        <option value="Child">Child</option>
                                        <option value="Son">Son</option>
                                        <option value="Daughter">Daughter</option>
                                        <option value="Grandchild">Grandchild</option>
                                    </select>
                                </div>
                            </div>

                            <div class="alert alert-success">
                                <i class="fas fa-id-card"></i>
                                <strong>Auto-Generated ID Card:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>ID Card will be created automatically</li>
                                    <li>Valid for 5 years from today</li>
                                    <li>Can be printed immediately</li>
                                </ul>
                            </div>

                            <button type="submit" class="btn btn-success w-100">
                                <i class="fas fa-save"></i> Register Birth & Generate ID Card
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>

</html>