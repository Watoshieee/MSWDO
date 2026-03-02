<?php
// submit.php - Submit new application
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $db->sendError('Method not allowed. Use POST.');
}

$user_id = $_POST['user_id'] ?? 0;
$program_type = $_POST['program_type'] ?? '';
$municipality = $_POST['municipality'] ?? '';
$barangay = $_POST['barangay'] ?? '';
$full_name = $_POST['full_name'] ?? '';
$age = $_POST['age'] ?? 0;
$gender = $_POST['gender'] ?? '';
$contact = $_POST['contact_number'] ?? '';

if (empty($user_id) || empty($program_type) || empty($municipality) || 
    empty($barangay) || empty($full_name) || empty($age) || empty($gender)) {
    $db->sendError('All fields are required');
}

$sql = "INSERT INTO applications (user_id, program_type, municipality, barangay, 
                                  full_name, age, gender, contact_number) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("issssiss", $user_id, $program_type, $municipality, $barangay, 
                              $full_name, $age, $gender, $contact);

if ($stmt->execute()) {
    $application_id = $conn->insert_id;
    $db->sendSuccess('Application submitted successfully', ['application_id' => $application_id]);
} else {
    $db->sendError('Error submitting application: ' . $conn->error);
}

$stmt->close();
$conn->close();
?>