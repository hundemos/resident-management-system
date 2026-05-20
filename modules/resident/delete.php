<?php
// modules/resident/delete.php - Delete Resident (role check)
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$allowed_roles = ['super_admin', 'kebele_manager'];
if (!in_array($_SESSION['user_role'], $allowed_roles)) {
    header("Location: view.php?error=unauthorized");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$conn->query("DELETE FROM individual WHERE id = $id");
header("Location: view.php");
