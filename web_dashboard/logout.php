<?php
// logout.php - Improved version with correct path and redirect
require_once '../database/auth.php';

// Perform logout
logout();

// Redirect to index.php in the root directory
header("Location: ../index.php");
exit();
?>