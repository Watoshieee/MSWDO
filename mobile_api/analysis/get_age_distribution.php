<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$sql = "SELECT municipality, 
               SUM(CASE WHEN age BETWEEN 0 AND 19 THEN 1 ELSE 0 END) as age_0_19,
               SUM(CASE WHEN age BETWEEN 20 AND 50 THEN 1 ELSE 0 END) as age_20_50,
               SUM(CASE WHEN age BETWEEN 51 AND 100 THEN 1 ELSE 0 END) as age_51_100
        FROM applications 
        WHERE status = 'approved' 
        GROUP BY municipality";
$result = $conn->query($sql);

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = [
        'municipality' => $row['municipality'],
        '0_19' => (int)$row['age_0_19'],
        '20_50' => (int)$row['age_20_50'],
        '51_100' => (int)$row['age_51_100']
    ];
}

echo json_encode([
    'success' => true,
    'data' => $data
]);
$conn->close();
?>