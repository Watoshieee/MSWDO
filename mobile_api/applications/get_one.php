<?php
// get_one.php - Get single application by ID
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $db->sendError('Method not allowed. Use GET.');
}

$id = $_GET['id'] ?? 0;

if ($id == 0) {
    $db->sendError('Application ID is required');
}

$sql = "SELECT id, user_id, program_type, municipality, barangay, full_name,
               age, gender, contact_number, status, application_date
        FROM applications WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $application = [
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
    $db->sendSuccess('Application retrieved successfully', $application);
} else {
    $db->sendError('Application not found');
}

$stmt->close();
$conn->close();
?>