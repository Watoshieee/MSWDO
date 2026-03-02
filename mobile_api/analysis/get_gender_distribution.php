<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$sql = "SELECT municipality, 
               SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as male,
               SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as female
        FROM applications 
        WHERE status = 'approved' 
        GROUP BY municipality";
$result = $conn->query($sql);

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = [
        'municipality' => $row['municipality'],
        'male' => (int)$row['male'],
        'female' => (int)$row['female']
    ];
}

echo json_encode([
    'success' => true,
    'data' => $data
]);
$conn->close();
?>