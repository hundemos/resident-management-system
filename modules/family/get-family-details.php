<?php
// modules/family/get-family-details.php - GET FAMILY DETAILS FOR MODAL
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$conn = new mysqli("localhost", "root", "", "resident_db");

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit();
}

$family_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($family_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid family ID']);
    exit();
}

// Get family basic info
$stmt = $conn->prepare("
    SELECT f.*, h.house_number,
           CONCAT(i.fname, ' ', i.lname) as head_name, i.kebele_id as head_kebele_id, i.phone as head_phone
    FROM family f
    LEFT JOIN house h ON f.house_id = h.id
    LEFT JOIN individual i ON f.family_head_id = i.id
    WHERE f.id = ?
");
$stmt->bind_param("i", $family_id);
$stmt->execute();
$family = $stmt->get_result()->fetch_assoc();

if (!$family) {
    echo json_encode(['success' => false, 'message' => 'Family not found']);
    exit();
}

// Get family members
$stmt = $conn->prepare("
    SELECT fm.*, i.fname, i.lname, i.sex, i.bdate, i.kebele_id
    FROM family_members fm
    JOIN individual i ON fm.individual_id = i.id
    WHERE fm.family_id = ?
    ORDER BY fm.is_head DESC, i.fname
");
$stmt->bind_param("i", $family_id);
$stmt->execute();
$members = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calculate ages for members
foreach ($members as &$member) {
    if ($member['bdate']) {
        $member['age'] = date_diff(date_create($member['bdate']), date_create('today'))->y;
    } else {
        $member['age'] = 'N/A';
    }
}

$response = [
    'success' => true,
    'family' => [
        'id' => $family['id'],
        'family_name' => $family['family_name'],
        'total_members' => $family['total_members'],
        'registration_date' => date('M d, Y', strtotime($family['registration_date'])),
        'house_number' => $family['house_number']
    ],
    'head' => $family['head_name'] ? [
        'fname' => explode(' ', $family['head_name'])[0],
        'lname' => explode(' ', $family['head_name'])[1] ?? '',
        'kebele_id' => $family['head_kebele_id'],
        'phone' => $family['head_phone']
    ] : null,
    'members' => $members
];

echo json_encode($response);
