<?php
// add_user.php
require_once 'database/auth.php';
if (!isLoggedIn() || $_SESSION['role'] != 'super_admin') {
    header('Location: index.php');
    exit();
}

$conn = getConnection();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $email = $_POST['email'];
    $full_name = $_POST['full_name'];
    $role = $_POST['role'];
    $municipality = $_POST['municipality'] ?: null;
    
    $sql = "INSERT INTO users (username, password, email, full_name, role, municipality) 
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssss", $username, $password, $email, $full_name, $role, $municipality);
    
    if ($stmt->execute()) {
        $message = "User added successfully!";
    } else {
        $error = "Error adding user: " . $conn->error;
    }
}

$municipalities = $conn->query("SELECT name FROM municipalities ORDER BY name");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add User</title>
    <style>
        body { font-family: Arial; background: #f4f4f4; }
        .container { max-width: 600px; margin: 50px auto; background: white; padding: 30px; border-radius: 8px; }
        h2 { color: #2f3184; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .btn { background: #2f3184; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .message { background: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Add New User</h2>
        
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" required>
            </div>
            <div class="form-group">
                <label>Role</label>
                <select name="role" required>
                    <option value="super_admin">Super Admin</option>
                    <option value="admin">Admin (MSWDO Head)</option>
                    <option value="user">User (Applicant)</option>
                </select>
            </div>
            <div class="form-group">
                <label>Municipality (for Admin only)</label>
                <select name="municipality">
                    <option value="">-- None --</option>
                    <?php while($mun = $municipalities->fetch_assoc()): ?>
                        <option value="<?php echo $mun['name']; ?>"><?php echo $mun['name']; ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn">Add User</button>
            <a href="super_admin_dashboard.php" style="margin-left: 10px;">Cancel</a>
        </form>
    </div>
</body>
</html>
<?php $conn->close(); ?>