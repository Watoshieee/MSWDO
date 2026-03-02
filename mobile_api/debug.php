<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>MSWDO API Debug</h2>";

// Check database connection
try {
    $conn = new mysqli("localhost", "root", "", "mswdo_analysis");
    if ($conn->connect_error) {
        echo "<p style='color:red'>❌ Database connection failed: " . $conn->connect_error . "</p>";
    } else {
        echo "<p style='color:green'>✅ Database connected successfully</p>";
        
        // Check users table
        $result = $conn->query("SHOW TABLES LIKE 'users'");
        if ($result->num_rows > 0) {
            echo "<p style='color:green'>✅ Users table exists</p>";
            
            // Check users
            $users = $conn->query("SELECT id, username, email, role FROM users");
            echo "<p>Found " . $users->num_rows . " users:</p>";
            echo "<ul>";
            while ($row = $users->fetch_assoc()) {
                echo "<li>" . $row['username'] . " (" . $row['role'] . ")</li>";
            }
            echo "</ul>";
        } else {
            echo "<p style='color:red'>❌ Users table does not exist</p>";
        }
        
        $conn->close();
    }
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Error: " . $e->getMessage() . "</p>";
}
?>