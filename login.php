<?php
// login.php
require_once 'database/auth.php';

if (isLoggedIn()) {
    // Check current role and redirect appropriately
    $role = $_SESSION['role'];
    if ($role == 'admin') {
        header('Location: web_dashboard/admin_dashboard.php');
    } elseif ($role == 'super_admin') {
        header('Location: web_dashboard/super_admin_dashboard.php');
    } elseif ($role == 'user') {
        header('Location: web_dashboard/user_dashboard.php');
    } else {
        header('Location: index.php');
    }
    exit();
}

// ... rest of the code remains the same

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    if (login($username, $password)) {
        // After successful login, redirect based on role
        $role = $_SESSION['role'];
        if ($role == 'admin') {
            header('Location: web_dashboard/admin_dashboard.php');
        } elseif ($role == 'super_admin') {
            header('Location: web_dashboard/super_admin_dashboard.php');
        } elseif ($role == 'user') {
            header('Location: web_dashboard/user_dashboard.php');
        } else {
            header('Location: index.php');
        }
        exit();
    } else {
        $error = 'Invalid username or password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MSWDO System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #2f3184, #4a4db0);
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h2 {
            color: #2f3184;
            font-size: 28px;
            margin-bottom: 10px;
        }
        .login-header p {
            color: #666;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #333;
            font-weight: bold;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            box-sizing: border-box;
        }
        .btn-login {
            width: 100%;
            padding: 12px;
            background: #2f3184;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
        }
        .btn-login:hover {
            background: #1a1c4d;
        }
        .btn-back {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #666;
            text-decoration: none;
        }
        .btn-back:hover {
            color: #2f3184;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .signup-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }
        .signup-link a {
            color: #2f3184;
            text-decoration: none;
            font-weight: bold;
        }
        .signup-link a:hover {
            text-decoration: underline;
        }
        .test-accounts {
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <h2>MSWDO System Login</h2>
            <p>Magdalena, Liliw, Majayjay</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Enter username">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter password">
            </div>
            <button type="submit" class="btn-login">Login</button>
            <a href="index.php" class="btn-back">← Back to Dashboard</a>
        </form>
        
        <div class="signup-link">
            Don't have an account? <a href="signup.php">Sign Up</a>
        </div>
        
        <div class="test-accounts">
            <strong>Test Accounts:</strong><br>
            Super Admin: superadmin / admin123<br>
            Admin (Magdalena): admin_magdalena / admin123<br>
            Admin (Liliw): admin_liliw / admin123<br>
            Admin (Majayjay): admin_majayjay / admin123<br>
            User: user1 / admin123
        </div>
    </div>
</body>
</html>