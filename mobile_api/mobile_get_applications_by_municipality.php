<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once 'database/config.php';

$municipality = $_GET['municipality'] ?? '';

if (empty($municipality)) {
    echo json_encode(['success' => false, 'message' => 'Municipality required']);
    exit();
}

$conn = getConnection();
$sql = "SELECT * FROM applications WHERE municipality = ? ORDER BY application_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $municipality);
$stmt->execute();
$result = $stmt->get_result();

$applications = [];
while ($row = $result->fetch_assoc()) {
    $applications[] = $row;
}

echo json_encode(['success' => true, 'data' => $applications]);
$conn->close();
?>