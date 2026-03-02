<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/database.php';

$response = ['success' => false, 'message' => '', 'data' => []];

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    if (!$conn) {
        throw new Exception("Database connection failed");
    }
    
    // Get all municipalities
    $mun_query = "SELECT * FROM municipalities ORDER BY name";
    $mun_result = $conn->query($mun_query);
    
    if (!$mun_result) {
        throw new Exception("Error querying municipalities: " . $conn->error);
    }
    
    $municipalities = [];
    while ($row = $mun_result->fetch_assoc()) {
        $municipality = $row['name'];
        
        // Get population data
        $total_pop = (int)($row['male_population'] ?? 0) + (int)($row['female_population'] ?? 0);
        
        // Get barangay count
        $bgy_query = "SELECT COUNT(*) as count FROM barangays WHERE municipality = ?";
        $bgy_stmt = $conn->prepare($bgy_query);
        $bgy_stmt->bind_param("s", $municipality);
        $bgy_stmt->execute();
        $bgy_result = $bgy_stmt->get_result();
        $bgy_count = $bgy_result->fetch_assoc()['count'] ?? 0;
        $bgy_stmt->close();
        
        // Get application counts
        $app_query = "SELECT 
                        COUNT(*) as total_apps,
                        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                      FROM applications WHERE municipality = ?";
        $app_stmt = $conn->prepare($app_query);
        $app_stmt->bind_param("s", $municipality);
        $app_stmt->execute();
        $app_result = $app_stmt->get_result();
        $app_data = $app_result->fetch_assoc();
        $app_stmt->close();
        
        // Get program distribution
        $prog_query = "SELECT program_type, COUNT(*) as count 
                       FROM applications 
                       WHERE municipality = ? AND status = 'approved'
                       GROUP BY program_type";
        $prog_stmt = $conn->prepare($prog_query);
        $prog_stmt->bind_param("s", $municipality);
        $prog_stmt->execute();
        $prog_result = $prog_stmt->get_result();
        
        $programs = [];
        while ($prog = $prog_result->fetch_assoc()) {
            $programs[$prog['program_type']] = (int)$prog['count'];
        }
        $prog_stmt->close();
        
        // Get age distribution
        $age_query = "SELECT 
                        SUM(CASE WHEN age BETWEEN 0 AND 19 THEN 1 ELSE 0 END) as age_0_19,
                        SUM(CASE WHEN age BETWEEN 20 AND 50 THEN 1 ELSE 0 END) as age_20_50,
                        SUM(CASE WHEN age BETWEEN 51 AND 100 THEN 1 ELSE 0 END) as age_51_100
                      FROM applications 
                      WHERE municipality = ? AND status = 'approved'";
        $age_stmt = $conn->prepare($age_query);
        $age_stmt->bind_param("s", $municipality);
        $age_stmt->execute();
        $age_result = $age_stmt->get_result();
        $age_data = $age_result->fetch_assoc();
        $age_stmt->close();
        
        $municipalities[] = [
            'name' => $municipality,
            'total_population' => (int)$total_pop,
            'total_households' => (int)($row['total_households'] ?? 0),
            'male_population' => (int)($row['male_population'] ?? 0),
            'female_population' => (int)($row['female_population'] ?? 0),
            'population_0_19' => (int)($row['population_0_19'] ?? 0),
            'population_20_50' => (int)($row['population_20_50'] ?? 0),
            'population_51_100' => (int)($row['population_51_100'] ?? 0),
            'single_parent_count' => (int)($row['single_parent_count'] ?? 0),
            'barangay_count' => (int)$bgy_count,
            'applications' => [
                'total' => (int)($app_data['total_apps'] ?? 0),
                'pending' => (int)($app_data['pending'] ?? 0),
                'approved' => (int)($app_data['approved'] ?? 0),
                'rejected' => (int)($app_data['rejected'] ?? 0)
            ],
            'programs' => $programs,
            'age_distribution' => [
                '0_19' => (int)($age_data['age_0_19'] ?? 0),
                '20_50' => (int)($age_data['age_20_50'] ?? 0),
                '51_100' => (int)($age_data['age_51_100'] ?? 0)
            ]
        ];
    }
    
    $response['success'] = true;
    $response['data'] = $municipalities;
    $response['message'] = 'Data retrieved successfully';
    
} catch (Exception $e) {
    $response['message'] = 'Error: ' . $e->getMessage();
    http_response_code(500);
} finally {
    if (isset($conn)) {
        $conn->close();
    }
}

echo json_encode($response);
exit();
?>