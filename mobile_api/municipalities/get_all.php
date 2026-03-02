<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

$sql = "SELECT id, name, total_households, male_population, female_population,
               population_0_19, population_20_50, population_51_100, single_parent_count
        FROM municipalities ORDER BY name";
$result = $conn->query($sql);

$municipalities = [];
while ($row = $result->fetch_assoc()) {
    $municipalities[] = [
        'id' => (int)$row['id'],
        'name' => $row['name'],
        'total_households' => (int)$row['total_households'],
        'male_population' => (int)$row['male_population'],
        'female_population' => (int)$row['female_population'],
        'population_0_19' => (int)$row['population_0_19'],
        'population_20_50' => (int)$row['population_20_50'],
        'population_51_100' => (int)$row['population_51_100'],
        'single_parent_count' => (int)$row['single_parent_count']
    ];
}

echo json_encode([
    'success' => true,
    'data' => $municipalities
]);
$conn->close();
?>