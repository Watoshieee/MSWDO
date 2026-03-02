<?php
// get_by_municipality.php - Get programs by municipality
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $db->sendError('Method not allowed. Use GET.');
}

$municipality = $_GET['municipality'] ?? '';

if (empty($municipality)) {
    $db->sendError('Municipality is required');
}

$sql = "SELECT id, municipality, barangay, program_type, beneficiary_count, year
        FROM social_welfare_programs 
        WHERE municipality = ? 
        ORDER BY 
            CASE WHEN barangay IS NULL THEN 0 ELSE 1 END,
            barangay,
            program_type";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $municipality);
$stmt->execute();
$result = $stmt->get_result();

$programs = [];
while ($row = $result->fetch_assoc()) {
    $programs[] = [
        'id' => (int)$row['id'],
        'municipality' => $row['municipality'],
        'barangay' => $row['barangay'],
        'program_type' => $row['program_type'],
        'beneficiary_count' => (int)$row['beneficiary_count'],
        'year' => (int)$row['year']
    ];
}

$db->sendSuccess('Programs retrieved successfully', $programs);
$stmt->close();
$conn->close();
?>