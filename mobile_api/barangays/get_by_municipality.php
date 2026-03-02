<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    $municipality = isset($_GET['municipality']) ? $_GET['municipality'] : '';
    
    if (empty($municipality)) {
        echo json_encode([
            'success' => false,
            'message' => 'Municipality parameter is required'
        ]);
        exit();
    }
    
    $sql = "SELECT id, municipality, name, male_population, female_population,
                   population_0_19, population_20_50, population_51_100, single_parent_count
            FROM barangays 
            WHERE municipality = ?
            ORDER BY name";
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $municipality);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $barangays = [];
    while ($row = $result->fetch_assoc()) {
        $barangays[] = [
            'id' => (int)$row['id'],
            'municipality' => $row['municipality'],
            'name' => $row['name'],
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
        'message' => 'Barangays retrieved successfully',
        'data' => $barangays
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

$conn->close();
?>