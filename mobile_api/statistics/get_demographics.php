<?php
// get_demographics.php - Get demographic statistics
require_once '../config/database.php';

$db = new Database();
$conn = $db->getConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    $db->sendError('Method not allowed. Use GET.');
}

$municipality = $_GET['municipality'] ?? '';

// Base queries
$total_households_query = "SELECT SUM(total_households) as total FROM municipalities";
$total_population_query = "SELECT SUM(male_population + female_population) as total FROM municipalities";
$total_single_parents_query = "SELECT SUM(single_parent_count) as total FROM municipalities";

if (!empty($municipality)) {
    $total_households_query .= " WHERE name = '$municipality'";
    $total_population_query .= " WHERE name = '$municipality'";
    $total_single_parents_query .= " WHERE name = '$municipality'";
}

$total_households = $conn->query($total_households_query)->fetch_assoc()['total'];
$total_population = $conn->query($total_population_query)->fetch_assoc()['total'];
$total_single_parents = $conn->query($total_single_parents_query)->fetch_assoc()['total'];

// Get age distribution
$age_query = "SELECT 
                SUM(population_0_19) as age_0_19,
                SUM(population_20_50) as age_20_50,
                SUM(population_51_100) as age_51_100
              FROM municipalities";

if (!empty($municipality)) {
    $age_query .= " WHERE name = '$municipality'";
}

$age_result = $conn->query($age_query);
$age_data = $age_result->fetch_assoc();

$statistics = [
    'total_households' => (int)$total_households,
    'total_population' => (int)$total_population,
    'total_single_parents' => (int)$total_single_parents,
    'age_distribution' => [
        '0_19' => (int)$age_data['age_0_19'],
        '20_50' => (int)$age_data['age_20_50'],
        '51_100' => (int)$age_data['age_51_100']
    ]
];

$db->sendSuccess('Statistics retrieved successfully', $statistics);
$conn->close();
?>