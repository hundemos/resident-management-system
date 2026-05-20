<?php
// modules/documents/download.php - Download Document
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: ../../login.php");
    exit();
}
$conn = new mysqli("localhost", "root", "", "resident_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$result = $conn->query("SELECT file_path, mime_type, document_name FROM documents WHERE id = $id");
if ($result && $row = $result->fetch_assoc()) {
    $filepath = "../../uploads/documents/" . $row['file_path'];
    if (file_exists($filepath)) {
        header('Content-Type: ' . $row['mime_type']);
        header('Content-Disposition: attachment; filename="' . ($row['document_name'] ?: 'document') . '"');
        header('Content-Length: ' . filesize($filepath));
        readfile($filepath);
        exit();
    } else {
        echo "File not found.";
    }
} else {
    echo "Invalid document.";
}
