<?php
// resident/get-available-slots.php - GET AVAILABLE TIME SLOTS
session_start();

if (!isset($_SESSION['resident_login']) || $_SESSION['resident_login'] !== true) {
    exit();
}

$conn = new mysqli("localhost", "root", "", "resident_db");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$staff_id = isset($_GET['staff_id']) ? (int)$_GET['staff_id'] : 0;
$appointment_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$available_slots = [];

if ($staff_id > 0) {
    $day_of_week = date('N', strtotime($appointment_date));
    $availability = $conn->query("
        SELECT start_time, end_time, slot_duration 
        FROM staff_availability 
        WHERE staff_id = $staff_id AND day_of_week = $day_of_week AND is_available = 1
    ");

    if ($availability && $availability->num_rows > 0) {
        $avail = $availability->fetch_assoc();
        $start = strtotime($avail['start_time']);
        $end = strtotime($avail['end_time']);
        $slot_duration = $avail['slot_duration'] * 60;

        // Get already booked slots
        $booked = [];
        $booked_result = $conn->query("
            SELECT appointment_time FROM appointments 
            WHERE staff_id = $staff_id 
            AND appointment_date = '$appointment_date'
            AND status NOT IN ('cancelled', 'completed')
        ");
        while ($row = $booked_result->fetch_assoc()) {
            $booked[] = $row['appointment_time'];
        }

        // Generate available slots
        for ($time = $start; $time < $end; $time += $slot_duration) {
            $time_slot = date('H:i:s', $time);
            if (!in_array($time_slot, $booked)) {
                $available_slots[] = date('h:i A', $time);
            }
        }
    }
}
?>

<div class="col-12">
    <div class="row">
        <?php if (count($available_slots) > 0): ?>
            <?php foreach ($available_slots as $slot): ?>
                <div class="col-md-3 col-4 mb-2">
                    <div class="time-slot btn btn-outline-primary w-100" onclick="selectTimeSlot(this, '<?php echo date('H:i:s', strtotime($slot)); ?>')">
                        <?php echo $slot; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="alert alert-warning">No available slots for this date. Please select another date.</div>
        <?php endif; ?>
    </div>
</div>