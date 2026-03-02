<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$sql = "SELECT municipality, program_type, COUNT(*) as count 
        FROM applications 
        WHERE status = 'approved' 
        GROUP BY municipality, program_type
        ORDER BY municipality, program_type";
$result = $conn->query($sql);

$data = [];
while ($row = $result->fetch_assoc()) {
    if (!isset($data[$row['municipality']])) {
        $data[$row['municipality']] = [];
    }
    $data[$row['municipality']][$row['program_type']] = (int)$row['count'];
}

echo json_encode([
    'success' => true,
    'data' => $data
]);
$conn->close();
?>