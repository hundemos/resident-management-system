<?php
// resident/book-appointment.php - Book Appointment (Role‑Based Types)
session_start();
if (!isset($_SESSION['resident_login']) || $_SESSION['resident_login'] !== true) {
    header("Location: ../resident-login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$resident_id = $_SESSION['resident_id'];
$message = '';
$message_type = '';

// Get staff (exclude super_admin)
$staff = $conn->query("
    SELECT id, full_name, role 
    FROM users 
    WHERE role != 'super_admin' AND status = 'active'
    ORDER BY role, full_name
");

$selected_staff = isset($_POST['staff_id']) ? (int)$_POST['staff_id'] : 0;
$selected_date = isset($_POST['appointment_date']) ? $_POST['appointment_date'] : '';
$available_slots = [];

if ($selected_staff && $selected_date) {
    $day_of_week = date('N', strtotime($selected_date));
    $avail = $conn->prepare("
        SELECT start_time, end_time, slot_duration 
        FROM staff_availability 
        WHERE staff_id = ? AND day_of_week = ? AND is_available = 1
    ");
    $avail->bind_param("ii", $selected_staff, $day_of_week);
    $avail->execute();
    $availability = $avail->get_result()->fetch_assoc();
    if (!$availability) {
        $availability = ['start_time' => '09:00:00', 'end_time' => '17:00:00', 'slot_duration' => 30];
    }
    $start = strtotime($availability['start_time']);
    $end = strtotime($availability['end_time']);
    $slot_duration = $availability['slot_duration'] * 60;
    $booked = $conn->prepare("
        SELECT appointment_time FROM appointments 
        WHERE staff_id = ? AND appointment_date = ? 
        AND status NOT IN ('cancelled','no_show')
    ");
    $booked->bind_param("is", $selected_staff, $selected_date);
    $booked->execute();
    $booked_times = [];
    $booked_res = $booked->get_result();
    while ($b = $booked_res->fetch_assoc()) $booked_times[] = $b['appointment_time'];
    for ($time = $start; $time < $end; $time += $slot_duration) {
        $slot_time = date('H:i:s', $time);
        if (!in_array($slot_time, $booked_times)) {
            $available_slots[] = date('h:i A', $time);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    $staff_id = (int)$_POST['staff_id'];
    $appointment_type = $_POST['appointment_type'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $purpose = $conn->real_escape_string($_POST['purpose']);
    // Double‑check booking
    $check = $conn->prepare("
        SELECT id FROM appointments 
        WHERE staff_id = ? AND appointment_date = ? AND appointment_time = ? 
        AND status NOT IN ('cancelled','no_show')
    ");
    $check->bind_param("iss", $staff_id, $appointment_date, $appointment_time);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $message = "This time slot is already booked.";
        $message_type = "danger";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO appointments (resident_id, staff_id, appointment_type, appointment_date, appointment_time, purpose, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->bind_param("iissss", $resident_id, $staff_id, $appointment_type, $appointment_date, $appointment_time, $purpose);
        if ($stmt->execute()) {
            $message = "Appointment booked successfully!";
            $message_type = "success";
            echo "<script>setTimeout(function(){ window.location.href = 'my-appointments.php'; }, 2000);</script>";
        } else {
            $message = "Error: " . $conn->error;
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
    <title>Book Appointment - Resident Portal</title>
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
            max-width: 700px;
            margin: 0 auto;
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
        <aside class="modern-sidebar">
            <div>
                <div class="sidebar-logo"><i class="fas fa-bolt"></i> Resident Portal</div>
                <nav class="sidebar-menu">
                    <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    <a href="new-request.php"><i class="fas fa-paper-plane"></i> Submit Request</a>
                    <a href="my-requests.php"><i class="fas fa-list"></i> My Requests</a>
                    <a href="book-appointment.php" class="active"><i class="fas fa-calendar-plus"></i> Book Appointment</a>
                    <a href="my-appointments.php"><i class="fas fa-calendar-check"></i> My Appointments</a>
                    <a href="../profile.php"><i class="fas fa-user-edit"></i> My Profile</a>
                    <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </nav>
            </div>
            <div class="logout-box"><a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></div>
        </aside>

        <main class="dashboard-content">
            <div class="top-header">
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="globalSearch" placeholder="Search..."></div>
                <div class="header-right">
                    <div class="notification-bell" onclick="window.location.href='my-appointments.php'"><i class="fas fa-bell"></i><span>0</span></div>
                    <div class="profile-box" onclick="window.location.href='../profile.php'">
                        <div class="profile-avatar"><?php echo strtoupper(substr($_SESSION['resident_name'], 0, 1)); ?></div>
                        <div>
                            <h6 class="mb-0"><?php echo $_SESSION['resident_name']; ?></h6>
                        </div>
                    </div>
                </div>
            </div>
            <div class="welcome-banner">
                <div>
                    <h2>Book an Appointment</h2>
                    <p class="mb-0">Schedule a meeting with kebele staff</p>
                </div>
                <a href="dashboard.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Back</a>
            </div>

            <div class="form-card">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                <form method="POST" id="appointmentForm">
                    <div class="mb-3">
                        <label class="form-label">Select Staff *</label>
                        <select name="staff_id" id="staffSelect" class="form-select" required onchange="this.form.submit()">
                            <option value="">-- Choose staff --</option>
                            <?php
                            $staff->data_seek(0);
                            while ($s = $staff->fetch_assoc()):
                            ?>
                                <option value="<?php echo $s['id']; ?>" data-role="<?php echo $s['role']; ?>" <?php echo ($selected_staff == $s['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($s['full_name']); ?> (<?php echo ucfirst(str_replace('_', ' ', $s['role'])); ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Appointment Type *</label>
                        <select name="appointment_type" id="typeSelect" class="form-select" required>
                            <option value="">-- Select type --</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Select Date *</label>
                        <input type="date" name="appointment_date" class="form-control"
                            min="<?php echo date('Y-m-d'); ?>"
                            max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>"
                            value="<?php echo $selected_date; ?>"
                            onchange="this.form.submit()" required>
                    </div>
                    <?php if ($selected_staff && $selected_date): ?>
                        <div class="mb-3">
                            <label class="form-label">Select Time *</label>
                            <div class="row">
                                <?php if (count($available_slots) > 0): ?>
                                    <?php foreach ($available_slots as $slot): ?>
                                        <div class="col-md-3 col-4">
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="appointment_time" value="<?php echo date('H:i:s', strtotime($slot)); ?>" required>
                                                <label class="form-check-label"><?php echo $slot; ?></label>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="alert alert-warning">No available slots for this date. Please select another date.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Purpose / Details</label>
                        <textarea name="purpose" class="form-control" rows="3"></textarea>
                    </div>
                    <button type="submit" name="book_appointment" class="btn btn-primary w-100" <?php echo empty($available_slots) ? 'disabled' : ''; ?>>Book Appointment</button>
                </form>
            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mapping of roles to allowed appointment types (as per kebele functions)
        const roleTypes = {
            'kebele_manager': ['support_request', 'complaint', 'general_inquiry'],
            'registration_officer': ['id_card', 'id_renewal', 'address_change', 'birth_registration', 'death_registration', 'marriage_registration', 'general_inquiry'],
            'data_clerk': ['support_request', 'general_inquiry']
        };
        const typeNames = {
            'id_card': 'ID Card Issuance',
            'id_renewal': 'ID Renewal',
            'address_change': 'Address Change',
            'birth_registration': 'Birth Registration',
            'death_registration': 'Death Registration',
            'marriage_registration': 'Marriage Registration',
            'support_request': 'Support Request',
            'complaint': 'Complaint',
            'general_inquiry': 'General Inquiry'
        };

        function updateAppointmentTypes() {
            const staffSelect = document.getElementById('staffSelect');
            const selectedOption = staffSelect.options[staffSelect.selectedIndex];
            const role = selectedOption ? selectedOption.getAttribute('data-role') : null;
            const allowed = roleTypes[role] || [];
            const typeSelect = document.getElementById('typeSelect');
            typeSelect.innerHTML = '<option value="">-- Select type --</option>';
            if (allowed.length === 0) {
                typeSelect.disabled = true;
                return;
            }
            typeSelect.disabled = false;
            allowed.forEach(type => {
                const option = document.createElement('option');
                option.value = type;
                option.textContent = typeNames[type] || type.replace(/_/g, ' ');
                typeSelect.appendChild(option);
            });
            // If there's already a selected type and it's still allowed, keep it; otherwise reset.
            const currentType = typeSelect.value;
            if (currentType && allowed.includes(currentType)) {
                typeSelect.value = currentType;
            } else {
                typeSelect.value = '';
            }
        }

        // Initial update when page loads (if a staff is preselected)
        window.addEventListener('DOMContentLoaded', function() {
            updateAppointmentTypes();
        });
        // Also update when staff changes (but the form submits on change, so this is mostly for immediate UI)
        document.getElementById('staffSelect')?.addEventListener('change', updateAppointmentTypes);
    </script>
</body>

</html>