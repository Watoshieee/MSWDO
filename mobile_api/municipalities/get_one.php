<?php
// get_one.php - Get specific municipality by name
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $db->sendError('Method not allowed. Use GET.');
}

$name = $_GET['name'] ?? '';

if (empty($name)) {
    $db->sendError('Municipality name is required');
}

$sql = "SELECT id, name, total_households, male_population, female_population,
               population_0_19, population_20_50, population_51_100, single_parent_count
        FROM municipalities WHERE name = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $name);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $municipality = [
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
    $db->sendSuccess('Municipality retrieved successfully', $municipality);
} else {
    $db->sendError('Municipality not found');
}

$stmt->close();
$conn->close();
?>