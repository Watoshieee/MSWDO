<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$sql = "SELECT name, male_population, female_population, 
               (male_population + female_population) as total_population
        FROM municipalities ORDER BY name";
$result = $conn->query($sql);

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = [
        'municipality' => $row['name'],
        'male' => (int)$row['male_population'],
        'female' => (int)$row['female_population'],
        'total' => (int)$row['total_population']
    ];
}

echo json_encode([
    'success' => true,
    'data' => $data
]);
$conn->close();
?>