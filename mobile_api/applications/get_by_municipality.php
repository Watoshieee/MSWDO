<?php
// get_by_municipality.php - Get applications by municipality (for admin)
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

$sql = "SELECT id, user_id, program_type, municipality, barangay, full_name,
               age, gender, contact_number, status, application_date
        FROM applications WHERE municipality = ? ORDER BY application_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $municipality);
$stmt->execute();
$result = $stmt->get_result();

$applications = [];
while ($row = $result->fetch_assoc()) {
    $applications[] = [
        'id' => (int)$row['id'],
        'user_id' => (int)$row['user_id'],
        'program_type' => $row['program_type'],
        'municipality' => $row['municipality'],
        'barangay' => $row['barangay'],
        'full_name' => $row['full_name'],
        'age' => (int)$row['age'],
        'gender' => $row['gender'],
        'contact_number' => $row['contact_number'],
        'status' => $row['status'],
        'application_date' => $row['application_date']
    ];
}

$db->sendSuccess('Applications retrieved successfully', $applications);
$stmt->close();
$conn->close();

?>

