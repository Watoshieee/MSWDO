<?php
// update_status.php - Update application status
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $db->sendError('Method not allowed. Use POST.');
}

$id = $_POST['id'] ?? 0;
$status = $_POST['status'] ?? '';

if ($id == 0 || empty($status)) {
    $db->sendError('ID and status are required');
}

$sql = "UPDATE applications SET status = ? WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("si", $status, $id);

if ($stmt->execute()) {
    $db->sendSuccess('Application status updated successfully');
} else {
    $db->sendError('Error updating status: ' . $conn->error);
}

$stmt->close();
$conn->close();
?>