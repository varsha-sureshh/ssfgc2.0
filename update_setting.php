<?php
session_start();
require_once "dbconfig.php";

// (Optional) Admin authentication – uncomment if needed
// if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
//     header('Content-Type: application/json');
//     echo json_encode(['success' => false, 'error' => 'Unauthorized']);
//     exit;
// }

$key = $_POST['key'] ?? '';
$value = $_POST['value'] ?? '';

// Allowed settings keys
$allowedKeys = ['enable_12th_section', 'is_12th_result_out'];

if (!in_array($key, $allowedKeys)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Invalid key']);
    exit;
}

// Convert to 0/1
$value = ($value == 1) ? '1' : '0';

$stmt = $conn->prepare("UPDATE settings SET value = ? WHERE `key` = ?");
$stmt->bind_param("ss", $value, $key);
$success = $stmt->execute();
$stmt->close();

header('Content-Type: application/json');
echo json_encode(['success' => $success]);
$conn->close();
?>