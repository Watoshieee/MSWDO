<?php
// get_summary.php - Get program summary by municipality
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $db->sendError('Method not allowed. Use GET.');
}

$municipality = $_GET['municipality'] ?? '';

$sql = "SELECT municipality, program_type, SUM(beneficiary_count) as total
        FROM social_welfare_programs";

if (!empty($municipality)) {
    $sql .= " WHERE municipality = '" . $conn->real_escape_string($municipality) . "'";
}

$sql .= " GROUP BY municipality, program_type ORDER BY municipality, program_type";

$result = $conn->query($sql);

$programs = [];
while ($row = $result->fetch_assoc()) {
    if (!isset($programs[$row['municipality']])) {
        $programs[$row['municipality']] = [];
    }
    $programs[$row['municipality']][$row['program_type']] = (int)$row['total'];
}

$db->sendSuccess('Program summary retrieved successfully', $programs);
$conn->close();
?>