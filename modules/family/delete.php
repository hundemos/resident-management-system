<?php
session_start();
if (!isset($_SESSION['user_id'])) header("Location: ../../login.php");
$conn = new mysqli("localhost", "root", "", "resident_db");
$id = (int)$_GET['id'];
$conn->query("DELETE FROM family WHERE id = $id");
header("Location: index.php");
