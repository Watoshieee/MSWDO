<?php
// migrate_approved_apps.php - Run this once to populate barangay data from existing approved applications
require_once 'database/auth.php';

$conn = getConnection();

echo "<h2>Migrating Existing Approved Applications to Barangay Data</h2>";

// Reset counters first (optional - comment out if you want to keep existing data)
// $conn->query("UPDATE barangays SET 
//               total_households = 0,
//               male_population = 0,
//               female_population = 0,
//               population_0_19 = 0,
//               population_20_50 = 0,
//               population_51_100 = 0,
//               single_parent_count = 0,
//               total_approved_applications = 0");

// Get all approved applications
$sql = "SELECT * FROM applications WHERE status = 'approved'";
$result = $conn->query($sql);

$count = 0;
$errors = 0;

while ($app = $result->fetch_assoc()) {
    // Determine age group
    $age = $app['age'];
    $age_group = '';
    if ($age >= 0 && $age <= 19) {
        $age_group = 'population_0_19';
    } elseif ($age >= 20 && $age <= 50) {
        $age_group = 'population_20_50';
    } elseif ($age >= 51 && $age <= 100) {
        $age_group = 'population_51_100';
    }
    
    // Build update query
    $update_fields = [];
    
    // Update gender
    if ($app['gender'] == 'Male') {
        $update_fields[] = "male_population = male_population + 1";
    } else {
        $update_fields[] = "female_population = female_population + 1";
    }
    
    // Update age group
    if (!empty($age_group)) {
        $update_fields[] = "$age_group = $age_group + 1";
    }
    
    // Update single parent if applicable
    if ($app['program_type'] == 'Solo_Parent') {
        $update_fields[] = "single_parent_count = single_parent_count + 1";
    }
    
    // Update households and approved apps
    $update_fields[] = "total_households = total_households + 1";
    $update_fields[] = "total_approved_applications = total_approved_applications + 1";
    
    if (!empty($update_fields)) {
        $update_sql = "UPDATE barangays SET " . implode(", ", $update_fields) . 
                      " WHERE municipality = '{$app['municipality']}' AND name = '{$app['barangay']}'";
        
        if ($conn->query($update_sql)) {
            $count++;
            echo "✅ Updated: {$app['municipality']} - {$app['barangay']} (Age: {$app['age']}, Gender: {$app['gender']})<br>";
        } else {
            $errors++;
            echo "❌ Error updating: {$app['municipality']} - {$app['barangay']} - " . $conn->error . "<br>";
        }
    }
}

echo "<h3>Migration Complete!</h3>";
echo "<p>✅ Successfully migrated: $count applications</p>";
echo "<p>❌ Errors: $errors</p>";

echo "<p><a href='web_dashboard/admin_dashboard.php'>Go to Admin Dashboard</a></p>";

$conn->close();
?>