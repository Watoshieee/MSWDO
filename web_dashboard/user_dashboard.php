<?php
// user_dashboard.php - Dashboard for regular users (applicants)
require_once '../database/auth.php';
requireLogin();

if (!isUser()) {
    header('Location: ../index.php');
    exit();
}

$conn = getConnection();
$current_user = getCurrentUser();
$user_id = $current_user['id'];

// Get user's applications
$applications = $conn->query("
    SELECT * FROM applications 
    WHERE user_id = $user_id 
    ORDER BY application_date DESC
");

// Get application statistics
$stats = [];
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM applications WHERE user_id = $user_id";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get program types for display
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - MSWDO</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        
        .header { 
            background: #2f3184; 
            color: white; 
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .header h1 { font-size: 24px; }
        .header h1 a { color: white; text-decoration: none; }
        
        .user-menu { display: flex; gap: 15px; align-items: center; }
        .user-menu span {
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 20px;
        }
        .user-menu a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
        }
        .dashboard-link { background: #28a745; }
        .logout-btn { background: #dc3545; }
        
        .nav {
            background: #333;
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .nav a {
            color: white;
            padding: 14px 20px;
            text-decoration: none;
            border-right: 1px solid #444;
        }
        .nav a:hover, .nav a.active {
            background: #4CAF50;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            margin-left: 5px;
        }
        .badge-warning {
            background: #ffc107;
            color: #333;
        }
        
        .container { max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        
        .welcome-banner {
            background: linear-gradient(135deg, #2f3184, #4a4db0);
            color: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .welcome-banner h2 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        .welcome-banner p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border-left: 4px solid #2f3184;
        }
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #2f3184;
        }
        .stat-card.pending { border-left-color: #ffc107; }
        .stat-card.approved { border-left-color: #28a745; }
        .stat-card.rejected { border-left-color: #dc3545; }
        
        .stat-card.pending .number { color: #ffc107; }
        .stat-card.approved .number { color: #28a745; }
        .stat-card.rejected .number { color: #dc3545; }
        
        .profile-section {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: grid;
            grid-template-columns: auto 1fr;
            gap: 30px;
            align-items: center;
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            background: #2f3184;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            font-weight: bold;
        }
        .profile-info h3 {
            color: #2f3184;
            margin-bottom: 15px;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        .info-item {
            display: flex;
            flex-direction: column;
        }
        .info-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
        }
        .info-value {
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .action-card {
            background: white;
            border-radius: 8px;
            padding: 25px;
            text-align: center;
            text-decoration: none;
            color: #333;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            background: #2f3184;
            color: white;
        }
        .action-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        .action-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .action-desc {
            font-size: 13px;
            opacity: 0.8;
        }
        
        .applications-table {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        .applications-table h2 {
            color: #2f3184;
            margin-bottom: 20px;
            border-bottom: 2px solid #2f3184;
            padding-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #2f3184;
            color: white;
            padding: 12px;
            text-align: left;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }
        tr:hover { background: #f5f5f5; }
        
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-pending { 
            background: #fff3cd; 
            color: #856404; 
        }
        .status-approved { 
            background: #d4edda; 
            color: #155724; 
        }
        .status-rejected { 
            background: #f8d7da; 
            color: #721c24; 
        }
        
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #666;
        }
        .empty-state i {
            font-size: 64px;
            margin-bottom: 15px;
            display: block;
            color: #2f3184;
            opacity: 0.5;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
        }
        .btn-primary { background: #2f3184; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-warning { background: #ffc107; color: #333; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="header">
        <h1><a href="../index.php">👤 MSWDO Applicant Dashboard</a></h1>
        <div class="user-menu">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo ucfirst($_SESSION['role']); ?>)</span>
            <a href="../index.php" class="dashboard-link">Public View</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <!-- Navigation -->
    <div class="nav">
        <a href="user_dashboard.php" class="active">My Dashboard</a>
        <a href="apply.php">Apply for Programs</a>
        <a href="my_applications.php">My Applications</a>
    </div>
    
    <div class="container">
        
        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <h2>Welcome back, <?php echo htmlspecialchars($current_user['full_name']); ?>! 👋</h2>
            <p>Manage your applications and apply for social welfare programs in Magdalena, Liliw, and Majayjay.</p>
        </div>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Applications</h3>
                <div class="number"><?php echo $stats['total'] ?? 0; ?></div>
            </div>
            <div class="stat-card pending">
                <h3>Pending</h3>
                <div class="number"><?php echo $stats['pending'] ?? 0; ?></div>
            </div>
            <div class="stat-card approved">
                <h3>Approved</h3>
                <div class="number"><?php echo $stats['approved'] ?? 0; ?></div>
            </div>
            <div class="stat-card rejected">
                <h3>Rejected</h3>
                <div class="number"><?php echo $stats['rejected'] ?? 0; ?></div>
            </div>
        </div>
        
        <!-- Profile Information -->
        <div class="profile-section">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($current_user['full_name'], 0, 1)); ?>
            </div>
            <div class="profile-info">
                <h3>Your Profile Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Full Name</span>
                        <span class="info-value"><?php echo htmlspecialchars($current_user['full_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Username</span>
                        <span class="info-value"><?php echo htmlspecialchars($current_user['username']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email</span>
                        <span class="info-value"><?php echo htmlspecialchars($current_user['email']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Account Type</span>
                        <span class="info-value">Applicant</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Member Since</span>
                        <span class="info-value"><?php echo date('F d, Y', strtotime($current_user['created_at'] ?? date('Y-m-d'))); ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <h2 style="color: #2f3184; margin-bottom: 15px;">⚡ Quick Actions</h2>
        <div class="quick-actions">
            <a href="apply.php" class="action-card">
                <div class="action-icon">📝</div>
                <div class="action-title">Apply for Programs</div>
                <div class="action-desc">Submit new application for social welfare programs</div>
            </a>
            <a href="my_applications.php" class="action-card">
                <div class="action-icon">📋</div>
                <div class="action-title">View Applications</div>
                <div class="action-desc">Check status of your submitted applications</div>
            </a>
            <a href="barangay_view.php" class="action-card">
                <div class="action-icon">📍</div>
                <div class="action-title">Barangay Demographics</div>
                <div class="action-desc">View population data by barangay</div>
            </a>
            <a href="analysis.php" class="action-card">
                <div class="action-icon">📊</div>
                <div class="action-title">Comparative Analysis</div>
                <div class="action-desc">Compare data across municipalities</div>
            </a>
        </div>
        
        <!-- Recent Applications -->
        <div class="applications-table">
            <h2>📋 Your Recent Applications</h2>
            
            <?php if ($applications && $applications->num_rows > 0): ?>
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
                        <?php 
                        $count = 0;
                        while($app = $applications->fetch_assoc()): 
                            if($count >= 5) break;
                            $count++;
                        ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($app['application_date'])); ?></td>
                            <td><?php echo $program_types[$app['program_type']] ?? $app['program_type']; ?></td>
                            <td><?php echo $app['municipality']; ?></td>
                            <td><?php echo $app['barangay']; ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $app['status']; ?>">
                                    <?php echo ucfirst($app['status']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="view_my_application.php?id=<?php echo $app['id']; ?>" class="btn btn-primary btn-sm">View</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                
                <?php if ($stats['total'] > 5): ?>
                <div style="text-align: right; margin-top: 15px;">
                    <a href="my_applications.php" class="btn btn-success">View All Applications →</a>
                </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="empty-state">
                    <i>📭</i>
                    <h3>No applications yet</h3>
                    <p>Start by applying for a social welfare program.</p>
                    <a href="apply.php" class="btn btn-primary" style="margin-top: 15px;">Apply Now</a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Help Section -->
        <div style="background: #e8f4f8; border-radius: 8px; padding: 20px; margin: 30px 0;">
            <h3 style="color: #2f3184; margin-bottom: 10px;">❓ Need Help?</h3>
            <p>If you have questions about your application or the programs offered, please contact your local MSWDO office:</p>
            <ul style="margin-left: 20px; margin-top: 10px;">
                <li><strong>Magdalena MSWDO:</strong> (049) 123-4567</li>
                <li><strong>Liliw MSWDO:</strong> (049) 234-5678</li>
                <li><strong>Majayjay MSWDO:</strong> (049) 345-6789</li>
            </ul>
        </div>
        
    </div>
    
    <script>
    // Optional: Add any interactive features here
    </script>
</body>
</html>