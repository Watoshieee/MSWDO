<?php
// Turn on maximum error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h1>🔍 EMERGENCY DEBUG</h1>";

// Check PHP version
echo "<h2>PHP Version: " . phpversion() . "</h2>";

// Check if config file exists
echo "<h2>Checking Files:</h2>";
$configFile = __DIR__ . '/config/database.php';
if (file_exists($configFile)) {
    echo "✅ config/database.php exists<br>";
} else {
    echo "❌ config/database.php MISSING!<br>";
}

// Try to include config
echo "<h2>Loading Config:</h2>";
try {
    require_once $configFile;
    echo "✅ Config loaded successfully<br>";
} catch (Exception $e) {
    echo "❌ Error loading config: " . $e->getMessage() . "<br>";
}

// Test database connection
echo "<h2>Database Connection:</h2>";
try {
    $testConn = new mysqli("localhost", "root", "", "mswdo_analysis");
    if ($testConn->connect_error) {
        echo "❌ Connection failed: " . $testConn->connect_error . "<br>";
    } else {
        echo "✅ Connected to database<br>";
        
        // Check users table
        $result = $testConn->query("SHOW TABLES LIKE 'users'");
        if ($result->num_rows > 0) {
            echo "✅ Users table exists<br>";
            
            // Count users
            $count = $testConn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];
            echo "✅ Total users: " . $count . "<br>";
        } else {
            echo "❌ Users table NOT FOUND!<br>";
        }
        $testConn->close();
    }
} catch (Exception $e) {
    echo "❌ Exception: " . $e->getMessage() . "<br>";
}

// Check login.php file
echo "<h2>Login.php Check:</h2>";
$loginFile = __DIR__ . '/auth/login.php';
if (file_exists($loginFile)) {
    echo "✅ login.php exists<br>";
    
    // Get first few lines
    $lines = file($loginFile);
    echo "First 10 lines of login.php:<br>";
    echo "<pre>";
    for ($i = 0; $i < min(10, count($lines)); $i++) {
        echo htmlspecialchars($lines[$i]);
    }
    echo "</pre>";
} else {
    echo "❌ login.php MISSING!<br>";
}

// Simple PHP info
echo "<h2>PHP Info:</h2>";
echo "display_errors: " . ini_get('display_errors') . "<br>";
echo "error_reporting: " . ini_get('error_reporting') . "<br>";
echo "memory_limit: " . ini_get('memory_limit') . "<br>";
echo "max_execution_time: " . ini_get('max_execution_time') . "<br>";

echo "<h2>✅ Debug Complete</h2>";
?>