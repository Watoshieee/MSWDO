<?php
// my_applications.php - List all user applications
require_once '../database/auth.php';  // FIXED: Changed from 'database/auth.php' to '../database/auth.php'
requireLogin();

if (!isUser()) {
    header('Location: ../index.php');  // FIXED: Changed from 'index.php' to '../index.php'
    exit();
}

$conn = getConnection();
$current_user = getCurrentUser();
$user_id = $current_user['id'];

// Get all user applications
$applications = $conn->query("
    SELECT * FROM applications 
    WHERE user_id = $user_id 
    ORDER BY application_date DESC
");

// Get statistics
$stats = [];
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM applications WHERE user_id = $user_id";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

$program_types = [
    '4Ps' => '4Ps (Pantawid Pamilya)',
    'Senior_Citizen_Pension' => 'Senior Citizen Pension',
    'PWD_Assistance' => 'PWD Assistance',
    'AICS' => 'AICS',
    'SLP' => 'Sustainable Livelihood Program',
    'ESA' => 'Emergency Shelter Assistance',
    'Solo_Parent' => 'Solo Parent Assistance'
];

$conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Applications - MSWDO</title>
    <style>
        body { font-family: Arial; background: #f4f4f4; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: #2f3184; color: white; padding: 20px; margin-bottom: 20px; border-radius: 8px; }
        .nav { background: #333; padding: 10px; margin-bottom: 20px; border-radius: 8px; }
        .nav a { color: white; text-decoration: none; padding: 10px 15px; margin-right: 5px; }
        .nav a:hover { background: #4CAF50; border-radius: 4px; }
        .nav a.active { background: #4CAF50; border-radius: 4px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 20px; }
        .stat-card { background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .stat-card h3 { color: #666; font-size: 13px; }
        .stat-card .number { font-size: 24px; font-weight: bold; color: #2f3184; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; }
        th { background: #2f3184; color: white; padding: 12px; }
        td { padding: 10px; border-bottom: 1px solid #ddd; }
        .status-badge { padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        .btn { padding: 5px 10px; background: #2f3184; color: white; text-decoration: none; border-radius: 4px; }
        .empty-state { text-align: center; padding: 50px; background: white; border-radius: 8px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📋 My Applications</h1>
        </div>
        
        <div class="nav">
            <a href="user_dashboard.php">My Dashboard</a>
            <a href="apply.php">Apply</a>
            <a href="my_applications.php" class="active">My Applications</a>
            <a href="logout.php">Logout</a>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total</h3>
                <div class="number"><?php echo $stats['total'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>Pending</h3>
                <div class="number" style="color: #ffc107;"><?php echo $stats['pending'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>Approved</h3>
                <div class="number" style="color: #28a745;"><?php echo $stats['approved'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>Rejected</h3>
                <div class="number" style="color: #dc3545;"><?php echo $stats['rejected'] ?? 0; ?></div>
            </div>
        </div>
        
        <?php if ($applications->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Program</th>
                    <th>Municipality</th>
                    <th>Barangay</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($app = $applications->fetch_assoc()): ?>
                <tr>
                    <td><?php echo date('M d, Y', strtotime($app['application_date'])); ?></td>
                    <td><?php echo $program_types[$app['program_type']] ?? $app['program_type']; ?></td>
                    <td><?php echo $app['municipality']; ?></td>
                    <td><?php echo $app['barangay']; ?></td>
                    <td><span class="status-badge status-<?php echo $app['status']; ?>"><?php echo ucfirst($app['status']); ?></span></td>
                    <td><a href="view_my_application.php?id=<?php echo $app['id']; ?>" class="btn">View</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <h3>No applications found</h3>
            <p>You haven't submitted any applications yet.</p>
            <a href="apply.php" class="btn" style="margin-top: 10px; display: inline-block;">Apply Now</a>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>