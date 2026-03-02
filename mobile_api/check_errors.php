<?php
echo "<h2>PHP Error Log</h2>";
$logFile = 'C:\xampp\htdocs\MSWDO\mobile_api\php_errors.log';

if (file_exists($logFile)) {
    echo "<pre>" . file_get_contents($logFile) . "</pre>";
} else {
    echo "No error log file found.";
}

echo "<h2>PHP Info</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Loaded Extensions: " . implode(', ', get_loaded_extensions()) . "<br>";

// Test database connection
try {
    $conn = new mysqli("localhost", "root", "", "mswdo_analysis");
    if ($conn->connect_error) {
        echo "<p style='color:red'>Database connection failed: " . $conn->connect_error . "</p>";
    } else {
        echo "<p style='color:green'>Database connection successful!</p>";
        $conn->close();
    }
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>