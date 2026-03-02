<?php
// get_user_apps.php - Get applications by user ID
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $db->sendError('Method not allowed. Use GET.');
}

$user_id = $_GET['user_id'] ?? 0;

if ($user_id == 0) {
    $db->sendError('User ID is required');
}

$sql = "SELECT id, user_id, program_type, municipality, barangay, full_name,
               age, gender, contact_number, status, application_date
        FROM applications WHERE user_id = ? ORDER BY application_date DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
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