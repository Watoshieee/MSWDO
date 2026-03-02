<?php
// auth.php
require_once 'config.php';

session_start();

function login($username, $password) {
    $conn = getConnection();
    $sql = "SELECT * FROM users WHERE username = ? AND status = 'active'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['full_name'] = $row['full_name'];
            $_SESSION['role'] = $row['role'];
            $_SESSION['municipality'] = $row['municipality'];
            $conn->close();
            return true;
        }
    }
    $conn->close();
    return false;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// ADD THIS NEW FUNCTION
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../login.php');
        exit();
    }
}

function isUser() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'user';
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function isSuperAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'super_admin';
}

function getRole() {
    return isset($_SESSION['role']) ? $_SESSION['role'] : null;
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    
    $conn = getConnection();
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $conn->close();
    return $user;
}

function logout() {
    session_destroy();
    header('Location: ../index.php');
    exit();
}
?>