<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'config.php';

$id = $_GET['id'] ?? 0;

if ($id == 0) {
    echo json_encode(['success' => false, 'message' => 'Application ID required']);
    exit();
}

$conn = getConnection();
$sql = "SELECT * FROM applications WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode(['success' => true, 'data' => $row]);
} else {
    echo json_encode(['success' => false, 'message' => 'Application not found']);
}
$conn->close();
?>