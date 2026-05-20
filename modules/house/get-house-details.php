<?php
// modules/house/get-house-details.php
session_start();
if (!isset($_SESSION['user_id'])) exit;
$conn = new mysqli("localhost", "root", "", "resident_db");
$id = (int)$_GET['id'];
$res = $conn->query("SELECT h.*, CONCAT(i.fname,' ',i.lname) as owner_name, i.kebele_id as owner_kebele, i.phone as owner_phone FROM house h LEFT JOIN individual i ON h.owner_id=i.id WHERE h.id=$id");
$data = $res->fetch_assoc();
header('Content-Type: application/json');
echo json_encode($data);
