<?php
// signup.php - User registration endpoint
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $db->sendError('Method not allowed. Use POST.');
}

$full_name = $_POST['full_name'] ?? '';
$username = $_POST['username'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$contact = $_POST['contact'] ?? '';
$municipality = $_POST['municipality'] ?? '';

// Validate required fields
if (empty($full_name) || empty($username) || empty($email) || empty($password)) {
    $db->sendError('All fields are required');
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $db->sendError('Invalid email format');
}

// Validate username length
if (strlen($username) < 4) {
    $db->sendError('Username must be at least 4 characters');
}

// Validate password length
if (strlen($password) < 6) {
    $db->sendError('Password must be at least 6 characters');
}

// Check if username already exists
$check_username = $conn->prepare("SELECT id FROM users WHERE username = ?");
$check_username->bind_param("s", $username);
$check_username->execute();
$username_result = $check_username->get_result();

if ($username_result->num_rows > 0) {
    $db->sendError('Username already taken');
}

// Check if email already exists
$check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check_email->bind_param("s", $email);
$check_email->execute();
$email_result = $check_email->get_result();

if ($email_result->num_rows > 0) {
    $db->sendError('Email already registered');
}

// Hash the password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert new user
$role = 'user';
$status = 'active';
$sql = "INSERT INTO users (full_name, username, email, password, contact_number, municipality, role, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssssssss", $full_name, $username, $email, $hashed_password, $contact, $municipality, $role, $status);

if ($stmt->execute()) {
    $user_id = $conn->insert_id;
    $db->sendSuccess('Account created successfully', ['user_id' => $user_id]);
} else {
    $db->sendError('Registration failed: ' . $conn->error);
}

$stmt->close();
$conn->close();
?>