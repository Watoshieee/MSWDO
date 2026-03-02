<?php
// admin_dashboard.php - UPDATED with real-time data from approved applications
require_once '../database/auth.php';
if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

$conn = getConnection();
$municipality = $_SESSION['municipality'];

// Get municipal data
$municipal_data = $conn->query("SELECT * FROM municipalities WHERE name = '$municipality'")->fetch_assoc();

// Get application counts - REAL-TIME
$pending = $conn->query("SELECT COUNT(*) as count FROM applications WHERE municipality = '$municipality' AND status='pending'")->fetch_assoc()['count'];
$approved = $conn->query("SELECT COUNT(*) as count FROM applications WHERE municipality = '$municipality' AND status='approved'")->fetch_assoc()['count'];
$rejected = $conn->query("SELECT COUNT(*) as count FROM applications WHERE municipality = '$municipality' AND status='rejected'")->fetch_assoc()['count'];
$total_apps = $pending + $approved + $rejected;

// Get total beneficiaries
$beneficiaries = $conn->query("SELECT SUM(beneficiary_count) as total FROM social_welfare_programs WHERE municipality = '$municipality'")->fetch_assoc()['total'];

// Get program breakdown from social_welfare_programs (original)
$programs = $conn->query("
    SELECT program_type, SUM(beneficiary_count) as total 
    FROM social_welfare_programs 
    WHERE municipality = '$municipality' 
    GROUP BY program_type
");

// Get program breakdown from approved applications - ILIPAT DITO
$program_sql = "SELECT 
                    program_type,
                    COUNT(*) as total_beneficiaries
                FROM applications 
                WHERE municipality = '$municipality' AND status = 'approved'
                GROUP BY program_type
                ORDER BY program_type";

$program_result = $conn->query($program_sql);

// Get barangay summary from approved applications
$barangay_sql = "SELECT 
                    b.name,
                    COUNT(a.id) as total_households,
                    SUM(CASE WHEN a.gender = 'Male' THEN 1 ELSE 0 END) as male_count,
                    SUM(CASE WHEN a.gender = 'Female' THEN 1 ELSE 0 END) as female_count,
                    SUM(CASE WHEN a.age BETWEEN 0 AND 19 THEN 1 ELSE 0 END) as age_0_19,
                    SUM(CASE WHEN a.age BETWEEN 20 AND 50 THEN 1 ELSE 0 END) as age_20_50,
                    SUM(CASE WHEN a.age BETWEEN 51 AND 100 THEN 1 ELSE 0 END) as age_51_100,
                    SUM(CASE WHEN a.program_type = 'Solo_Parent' THEN 1 ELSE 0 END) as solo_parent_count
                 FROM barangays b
                 LEFT JOIN applications a ON b.name = a.barangay 
                     AND a.municipality = b.municipality 
                     AND a.status = 'approved'
                 WHERE b.municipality = '$municipality'
                 GROUP BY b.name
                 ORDER BY b.name";

$barangay_result = $conn->query($barangay_sql);

// Get age distribution from approved applications
$age_sql = "SELECT 
                SUM(CASE WHEN age BETWEEN 0 AND 19 THEN 1 ELSE 0 END) as age_0_19,
                SUM(CASE WHEN age BETWEEN 20 AND 50 THEN 1 ELSE 0 END) as age_20_50,
                SUM(CASE WHEN age BETWEEN 51 AND 100 THEN 1 ELSE 0 END) as age_51_100,
                SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as male_count,
                SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as female_count,
                COUNT(*) as total_applicants
            FROM applications 
            WHERE municipality = '$municipality' AND status = 'approved'";

$age_result = $conn->query($age_sql);
$age_data = $age_result->fetch_assoc();

// Get total applicants for program percentage
$total_app_sql = "SELECT COUNT(*) as total FROM applications 
                  WHERE municipality = '$municipality' AND status = 'approved'";
$total_app_result = $conn->query($total_app_sql);
$total_applicants = $total_app_result->fetch_assoc()['total'] ?? 0;

// Get recent applications
$recent_applications = $conn->query("
    SELECT * FROM applications 
    WHERE municipality = '$municipality' 
    ORDER BY application_date DESC 
    LIMIT 10
");

// Process program data
$program_data = [];
$total_beneficiaries_all = 0;
while($prog = $program_result->fetch_assoc()) {
    $program_data[$prog['program_type']] = $prog['total_beneficiaries'];
    $total_beneficiaries_all += $prog['total_beneficiaries'];
}

$program_labels = [
    '4Ps' => '4Ps (Pantawid Pamilya)',
    'Senior_Citizen_Pension' => 'Senior Citizen Pension',
    'PWD_Assistance' => 'PWD Assistance',
    'AICS' => 'AICS',
    'SLP' => 'Sustainable Livelihood Program',
    'ESA' => 'Emergency Shelter Assistance',
    'Solo_Parent' => 'Solo Parent Assistance'
];

// CLOSE CONNECTION - AFTER ALL QUERIES
$conn->close();

// Calculate total population
$total_population = ($municipal_data['male_population'] ?? 0) + ($municipal_data['female_population'] ?? 0);

// Age distribution variables
$age_0_19 = $age_data['age_0_19'] ?? 0;
$age_20_50 = $age_data['age_20_50'] ?? 0;
$age_51_100 = $age_data['age_51_100'] ?? 0;
$male_count = $age_data['male_count'] ?? 0;
$female_count = $age_data['female_count'] ?? 0;
$total_age_applicants = $age_data['total_applicants'] ?? 0;

$total_age = $age_0_19 + $age_20_50 + $age_51_100;
$pct_0_19 = $total_age > 0 ? round(($age_0_19/$total_age)*100, 1) : 0;
$pct_20_50 = $total_age > 0 ? round(($age_20_50/$total_age)*100, 1) : 0;
$pct_51_100 = $total_age > 0 ? round(($age_51_100/$total_age)*100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo $municipality; ?> MSWDO</title>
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
        
        .admin-only {
            background: #e8f4f8;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 10px;
            font-size: 14px;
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
            font-size: 28px;
            font-weight: bold;
            color: #2f3184;
        }
        .stat-card.warning { border-left-color: #ffc107; }
        .stat-card.success { border-left-color: #28a745; }
        .stat-card.info { border-left-color: #17a2b8; }
        
        .section {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .section h2 {
            color: #2f3184;
            margin-bottom: 20px;
            border-bottom: 2px solid #2f3184;
            padding-bottom: 10px;
        }
        .section h3 {
            color: #2f3184;
            margin: 20px 0 10px 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th {
            background: #2f3184;
            color: white;
            padding: 10px;
            text-align: left;
        }
        td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        tr:hover { background: #f5f5f5; }
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .menu-item {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
            border: 1px solid #ddd;
        }
        .menu-item:hover {
            background: #2f3184;
            color: white;
            transform: translateY(-2px);
        }
        .menu-item i { font-size: 24px; display: block; margin-bottom: 10px; }
        
        .badge-pending { background: #ffc107; color: #333; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .badge-approved { background: #28a745; color: white; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        .badge-rejected { background: #dc3545; color: white; padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: bold; }
        
        .demographic-bar {
            display: flex;
            height: 30px;
            margin: 10px 0;
            border-radius: 5px;
            overflow: hidden;
        }
        .bar-segment {
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        .bar-0-19 { background: #4CAF50; }
        .bar-20-50 { background: #2196F3; }
        .bar-51-100 { background: #FF9800; }
        
        .btn {
            display: inline-block;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }
        .btn-primary { background: #2f3184; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-warning { background: #ffc107; color: #333; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1><a href="../index.php"><?php echo $municipality; ?> MSWDO Admin Dashboard</a></h1>
        <div class="user-menu">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo ucfirst($_SESSION['role']); ?>)</span>
            <a href="../index.php" class="dashboard-link">Public View</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="nav">
        <a href="admin_dashboard.php" class="active">Dashboard</a>
        <a href="analysis.php">Comparative Analysis</a>
        <a href="applications.php">Applications 
            <?php if($pending > 0): ?>
                <span class="badge badge-warning"><?php echo $pending; ?></span>
            <?php endif; ?>
        </a>
        <a href="barangay_view.php">Barangay View</a>
        <a href="reports.php">Reports</a>
    </div>
    
    <div class="container">
        
        <!-- Municipality Overview -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Households</h3>
                <div class="number"><?php echo number_format($municipal_data['total_households'] ?? 0); ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Population</h3>
                <div class="number"><?php echo number_format($total_population); ?></div>
                <div style="font-size: 12px; margin-top: 5px;">
                    Male: <?php echo number_format($municipal_data['male_population'] ?? 0); ?> | 
                    Female: <?php echo number_format($municipal_data['female_population'] ?? 0); ?>
                </div>
            </div>
            <div class="stat-card">
                <h3>Single Parents</h3>
                <div class="number"><?php echo number_format($municipal_data['single_parent_count'] ?? 0); ?></div>
            </div>
            <div class="stat-card warning">
                <h3>Pending Applications</h3>
                <div class="number"><?php echo $pending; ?></div>
                <a href="applications.php?status=pending" class="btn btn-warning btn-sm" style="margin-top: 5px;">Review</a>
            </div>
            <div class="stat-card success">
                <h3>Approved Applications</h3>
                <div class="number"><?php echo $approved; ?></div>
            </div>
            <div class="stat-card info">
                <h3>Total Beneficiaries</h3>
                <div class="number"><?php echo number_format($beneficiaries ?? 0); ?></div>
            </div>
        </div>
        
        <!-- Quick Actions Menu -->
        <div class="section">
            <h2>Quick Actions</h2>
            <div class="menu-grid">
                <a href="applications.php" class="menu-item">
                    <i>📋</i>
                    View Applications
                    <?php if($pending > 0): ?>
                        <span class="badge-pending" style="margin-top: 5px; display: inline-block;"><?php echo $pending; ?> pending</span>
                    <?php endif; ?>
                </a>
                <a href="barangay_view.php" class="menu-item">
                    <i>📍</i>
                    Barangay Data
                </a>
                <a href="analysis.php" class="menu-item">
                    <i>📊</i>
                    Comparative Analysis
                </a>
                <a href="reports.php" class="menu-item">
                    <i>📑</i>
                    Generate Reports
                </a>
                <a href="../add_data.php" class="menu-item">
                    <i>➕</i>
                    Add Data
                </a>
                <a href="../settings.php" class="menu-item">
                    <i>⚙️</i>
                    Settings
                </a>
            </div>
        </div>
        
        <!-- Age Distribution from Approved Applications -->
        <div class="section">
            <h2><?php echo $municipality; ?> - Age Demographic</h2>
            
            <table style="width: 70%;">
                <tr>
                    <th>Demographic</th>
                    <th>Count</th>
                    <th>Percentage</th>
                </tr>
                <tr>
                    <td>0-19 years (Youth)</td>
                    <td><?php echo number_format($age_0_19); ?></td>
                    <td><?php echo $pct_0_19; ?>%</td>
                </tr>
                <tr>
                    <td>20-50 years (Working Age)</td>
                    <td><?php echo number_format($age_20_50); ?></td>
                    <td><?php echo $pct_20_50; ?>%</td>
                </tr>
                <tr>
                    <td>51-100 years (Senior)</td>
                    <td><?php echo number_format($age_51_100); ?></td>
                    <td><?php echo $pct_51_100; ?>%</td>
                </tr>
                <tr style="background: #f0f0f0; font-weight: bold;">
                    <td>TOTAL</td>
                    <td><?php echo number_format($total_age); ?></td>
                    <td>100%</td>
                </tr>
            </table>
            
        </div>
        
        <!-- Program Breakdown - From Approved Applications -->
        <div class="section">
            <h2>Program Beneficiaries - <?php echo $municipality; ?> </h2>
            
            <table>
                <thead>
                    <tr>
                        <th>Program</th>
                        <th>Beneficiaries</th>
                        <th>Percentage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($program_labels as $key => $label): 
                        $count = $program_data[$key] ?? 0;
                        $percentage = $total_applicants > 0 ? round(($count/$total_applicants)*100, 2) : 0;
                    ?>
                    <tr>
                        <td><?php echo $label; ?></td>
                        <td><?php echo number_format($count); ?></td>
                        <td><?php echo $percentage; ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <tr style="font-weight: bold; background: #e8f4f8;">
                        <td>TOTAL BENEFICIARIES</td>
                        <td><?php echo number_format($total_beneficiaries_all); ?></td>
                        <td>100%</td>
                    </tr>
                </tbody>
            </table>
            
        </div>
        
        <!-- Recent Applications -->
        <div class="section">
            <h2>Recent Applications</h2>
            
            <?php if($recent_applications->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Applicant</th>
                        <th>Barangay</th>
                        <th>Program</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($app = $recent_applications->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($app['application_date'])); ?></td>
                        <td><?php echo htmlspecialchars($app['full_name']); ?></td>
                        <td><?php echo $app['barangay']; ?></td>
                        <td><?php echo $program_labels[$app['program_type']] ?? $app['program_type']; ?></td>
                        <td>
                            <?php if($app['status'] == 'pending'): ?>
                                <span class="badge-pending">Pending</span>
                            <?php elseif($app['status'] == 'approved'): ?>
                                <span class="badge-approved">Approved</span>
                            <?php else: ?>
                                <span class="badge-rejected">Rejected</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="../view_application.php?id=<?php echo $app['id']; ?>" class="btn btn-primary btn-sm">View</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p style="text-align: center; padding: 20px; color: #666;">No recent applications found.</p>
            <?php endif; ?>
            
            <div style="text-align: right; margin-top: 15px;">
                <a href="applications.php" class="btn btn-primary">View All Applications →</a>
            </div>
        </div>
        
        <!-- Barangay Summary - Data from Approved Applications -->
        <div class="section">
            <h2>Barangay Summary - <?php echo $municipality; ?></h2>
            
            <table>
                <thead>
                    <tr>
                        <th>Barangay</th>
                        <th>Households</th>
                        <th>Population</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>0-19</th>
                        <th>20-50</th>
                        <th>51-100</th>
                        <th>Single Parents</th>
                        <th>Approved Apps</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $barangay_result->fetch_assoc()): 
                        $total_pop = ($row['male_count'] ?? 0) + ($row['female_count'] ?? 0);
                    ?>
                    <tr>
                        <td><strong><?php echo $row['name']; ?></strong></td>
                        <td><?php echo number_format($row['total_households'] ?? 0); ?></td>
                        <td><?php echo number_format($total_pop); ?></td>
                        <td><?php echo number_format($row['male_count'] ?? 0); ?></td>
                        <td><?php echo number_format($row['female_count'] ?? 0); ?></td>
                        <td><?php echo number_format($row['age_0_19'] ?? 0); ?></td>
                        <td><?php echo number_format($row['age_20_50'] ?? 0); ?></td>
                        <td><?php echo number_format($row['age_51_100'] ?? 0); ?></td>
                        <td><?php echo number_format($row['solo_parent_count'] ?? 0); ?></td>
                        <td>
                            <span class="badge-approved" style="background: #28a745; color: white; padding: 3px 8px; border-radius: 12px;">
                                <?php echo $row['total_households'] ?? 0; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <div style="text-align: right; margin-top: 15px;">
                <a href="barangay_view.php" class="btn btn-primary">View Detailed Barangay Data →</a>
            </div>
        </div>
        
    </div>
</body>
</html>