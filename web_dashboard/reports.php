<?php
// reports.php - Generate MSWDO Reports
require_once '../database/auth.php';  // FIXED: Changed from 'database/auth.php' to '../database/auth.php'

$conn = getConnection();

// Get filter parameters
$report_type = isset($_GET['report_type']) ? $_GET['report_type'] : 'demographic';
$municipality_filter = isset($_GET['municipality']) ? $_GET['municipality'] : 'all';
$year_filter = isset($_GET['year']) ? $_GET['year'] : date('Y');
$format = isset($_GET['format']) ? $_GET['format'] : 'html';

// FOR ADMIN: If admin is logged in, force filter to their municipality
if (isLoggedIn() && $_SESSION['role'] == 'admin') {
    $municipality_filter = $_SESSION['municipality'];
}

// Get municipalities for filter
$municipalities = $conn->query("SELECT * FROM municipalities ORDER BY name");

// Get available years from programs
$years = $conn->query("SELECT DISTINCT year FROM social_welfare_programs ORDER BY year DESC");

// Get pending applications count for admin
$pending_count = 0;
if (isLoggedIn() && $_SESSION['role'] == 'admin') {
    $municipality = $_SESSION['municipality'];
    $result = $conn->query("SELECT COUNT(*) as count FROM applications WHERE municipality = '$municipality' AND status='pending'");
    $pending_count = $result->fetch_assoc()['count'];
}

// Get current user for navigation
$current_user = isLoggedIn() ? getCurrentUser() : null;

// CLOSE CONNECTION - will reopen for each report section as needed
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - MSWDO</title>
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
        .login-btn {
            background: white;
            color: #2f3184;
            padding: 10px 25px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
        }
        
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
        
        .report-controls {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }
        .control-group {
            flex: 1;
            min-width: 150px;
        }
        .control-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
            font-size: 13px;
        }
        .control-group select, .control-group input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary { background: #2f3184; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-warning { background: #ffc107; color: #333; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        
        .report-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .report-card h2 {
            color: #2f3184;
            margin-bottom: 20px;
            border-bottom: 2px solid #2f3184;
            padding-bottom: 10px;
        }
        .report-card h3 {
            color: #2f3184;
            margin: 20px 0 10px 0;
        }
        
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .report-date {
            color: #666;
            font-size: 14px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th {
            background: #2f3184;
            color: white;
            padding: 12px;
            text-align: left;
        }
        td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        tr:hover { background: #f5f5f5; }
        
        .summary-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        .stat-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        .stat-label {
            font-size: 13px;
            color: #666;
            text-transform: uppercase;
        }
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #2f3184;
        }
        
        .print-only { display: none; }
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            justify-content: flex-end;
        }
        
        @media print {
            .no-print { display: none; }
            .print-only { display: block; }
            body { background: white; }
            .report-card { box-shadow: none; border: 1px solid #ddd; }
        }
        
        .chart-container {
            height: 300px;
            margin: 20px 0;
            position: relative;
        }
        .bar-chart {
            display: flex;
            align-items: flex-end;
            height: 250px;
            gap: 20px;
            justify-content: center;
        }
        .chart-bar {
            width: 60px;
            background: #2f3184;
            text-align: center;
            color: white;
            padding-top: 5px;
            border-radius: 4px 4px 0 0;
        }
        .chart-label {
            text-align: center;
            margin-top: 5px;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <!-- Header with Login Button -->
    <div class="header">
        <h1><a href="../index.php">MSWDO Reports Generator</a></h1>
        
        <?php if (isLoggedIn()): ?>
            <div class="user-menu">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo ucfirst($_SESSION['role']); ?>)</span>
                <?php if ($_SESSION['role'] == 'super_admin'): ?>
                    <a href="super_admin_dashboard.php" class="dashboard-link">Super Admin Dashboard</a>
                <?php elseif ($_SESSION['role'] == 'admin'): ?>
                    <a href="admin_dashboard.php" class="dashboard-link">Admin Dashboard</a>
                <?php elseif ($_SESSION['role'] == 'user'): ?>
                    <a href="user_dashboard.php" class="dashboard-link">My Dashboard</a>
                <?php endif; ?>
                <a href="../logout.php" class="logout-btn">Logout</a>
            </div>
        <?php else: ?>
            <a href="../login.php" class="login-btn">Login</a>
        <?php endif; ?>
    </div>

    <!-- Navigation -->
    <div class="nav">
        <a href="../index.php">Dashboard</a>
        <a href="analysis.php">Comparative Analysis</a>
        
        <?php if (isLoggedIn()): ?>
            <?php if ($_SESSION['role'] == 'super_admin'): ?>
                <a href="super_admin_dashboard.php">Data Management</a>
                <a href="user_management.php">User Management</a>
                <a href="reports.php" class="active">Reports</a>
                
            <?php elseif ($_SESSION['role'] == 'admin'): ?>
                <a href="applications.php">Applications 
                    <?php if ($pending_count > 0): ?>
                        <span class="badge badge-warning"><?php echo $pending_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="barangay_view.php">Barangay View</a>
                <a href="reports.php" class="active">Reports</a>

            <?php elseif ($_SESSION['role'] == 'user'): ?>
                <a href="user_dashboard.php">My Dashboard</a>
                <a href="apply.php">Apply for Programs</a>
                <a href="my_applications.php">My Applications</a>
                <a href="barangay_view.php">Barangay View</a>
            <?php endif; ?>
        <?php else: ?>
            <a href="../login.php">Login to Access Reports</a>
        <?php endif; ?>
    </div>
    
    <div class="container">
        
        <!-- Report Controls -->
        <div class="report-controls no-print">
            <form method="GET" style="display: contents; width: 100%;">
                <div class="control-group">
                    <label>Report Type</label>
                    <select name="report_type" onchange="this.form.submit()">
                        <option value="demographic" <?php echo $report_type == 'demographic' ? 'selected' : ''; ?>>Demographic Report</option>
                        <option value="program" <?php echo $report_type == 'program' ? 'selected' : ''; ?>>Program Beneficiaries Report</option>
                        <option value="applications" <?php echo $report_type == 'applications' ? 'selected' : ''; ?>>Applications Status Report</option>
                        <option value="summary" <?php echo $report_type == 'summary' ? 'selected' : ''; ?>>Executive Summary</option>
                    </select>
                </div>
                
                <?php if (!isLoggedIn() || $_SESSION['role'] != 'admin'): ?>
                <div class="control-group">
                    <label>Municipality</label>
                    <select name="municipality">
                        <option value="all" <?php echo $municipality_filter == 'all' ? 'selected' : ''; ?>>All Municipalities</option>
                        <?php 
                        $conn2 = getConnection();
                        $muns = $conn2->query("SELECT name FROM municipalities ORDER BY name");
                        while($mun = $muns->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $mun['name']; ?>" <?php echo $municipality_filter == $mun['name'] ? 'selected' : ''; ?>>
                            <?php echo $mun['name']; ?>
                        </option>
                        <?php endwhile; 
                        $conn2->close();
                        ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <div class="control-group">
                    <label>Year</label>
                    <select name="year">
                        <option value="all" <?php echo $year_filter == 'all' ? 'selected' : ''; ?>>All Years</option>
                        <?php 
                        $conn2 = getConnection();
                        $years = $conn2->query("SELECT DISTINCT year FROM social_welfare_programs ORDER BY year DESC");
                        while($year = $years->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $year['year']; ?>" <?php echo $year_filter == $year['year'] ? 'selected' : ''; ?>>
                            <?php echo $year['year']; ?>
                        </option>
                        <?php endwhile; 
                        $conn2->close();
                        ?>
                    </select>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">Generate Report</button>
                    <button type="button" onclick="window.print()" class="btn btn-success">🖨️ Print</button>
                    <a href="reports.php?report_type=<?php echo $report_type; ?>&municipality=<?php echo $municipality_filter; ?>&year=<?php echo $year_filter; ?>&format=csv" class="btn btn-warning">📥 Export CSV</a>
                </div>
            </form>
        </div>
        
        <!-- Report Content -->
        <div class="report-card">
            <div class="report-header">
                <h2>
                    <?php 
                    if ($report_type == 'demographic') echo "📊 Demographic Report";
                    elseif ($report_type == 'program') echo "📋 Program Beneficiaries Report";
                    elseif ($report_type == 'applications') echo "✅ Applications Status Report";
                    elseif ($report_type == 'summary') echo "📑 Executive Summary";
                    ?>
                </h2>
                <div class="report-date">
                    Generated on: <?php echo date('F d, Y h:i A'); ?>
                </div>
            </div>
            
            <?php
            // Reopen connection for report data
            $conn = getConnection();
            
            // DEMOGRAPHIC REPORT
            if ($report_type == 'demographic'):
                
                $query = "SELECT * FROM municipalities";
                if ($municipality_filter != 'all') {
                    $query .= " WHERE name = '$municipality_filter'";
                }
                $query .= " ORDER BY name";
                $mun_data = $conn->query($query);
                
                // Get barangay data
                $bgy_query = "SELECT * FROM barangays";
                if ($municipality_filter != 'all') {
                    $bgy_query .= " WHERE municipality = '$municipality_filter'";
                }
                $bgy_query .= " ORDER BY municipality, name";
                $bgy_data = $conn->query($bgy_query);
            ?>
            
            <!-- Demographic Report Content -->
            <div class="summary-stats">
                <?php 
                $total_pop = 0;
                $total_households = 0;
                $total_single = 0;
                $mun_data->data_seek(0);
                while($m = $mun_data->fetch_assoc()):
                    $pop = $m['male_population'] + $m['female_population'];
                    $total_pop += $pop;
                    $total_households += $m['total_households'];
                    $total_single += $m['single_parent_count'];
                ?>
                <div class="stat-item">
                    <div class="stat-label"><?php echo $m['name']; ?> Population</div>
                    <div class="stat-value"><?php echo number_format($pop); ?></div>
                </div>
                <?php endwhile; ?>
                
                <div class="stat-item">
                    <div class="stat-label">Total Population</div>
                    <div class="stat-value"><?php echo number_format($total_pop); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Total Households</div>
                    <div class="stat-value"><?php echo number_format($total_households); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Single Parents</div>
                    <div class="stat-value"><?php echo number_format($total_single); ?></div>
                </div>
            </div>
            
            <h3>Population by Age Group</h3>
            <table>
                <thead>
                    <tr>
                        <th>Municipality</th>
                        <th>0-19 Years</th>
                        <th>20-50 Years</th>
                        <th>51-100 Years</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $mun_data->data_seek(0);
                    $grand_0_19 = 0; $grand_20_50 = 0; $grand_51_100 = 0;
                    while($m = $mun_data->fetch_assoc()):
                        $grand_0_19 += $m['population_0_19'];
                        $grand_20_50 += $m['population_20_50'];
                        $grand_51_100 += $m['population_51_100'];
                    ?>
                    <tr>
                        <td><strong><?php echo $m['name']; ?></strong></td>
                        <td><?php echo number_format($m['population_0_19']); ?></td>
                        <td><?php echo number_format($m['population_20_50']); ?></td>
                        <td><?php echo number_format($m['population_51_100']); ?></td>
                        <td><?php echo number_format($m['population_0_19'] + $m['population_20_50'] + $m['population_51_100']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <tr style="font-weight: bold; background: #e8f4f8;">
                        <td>TOTAL</td>
                        <td><?php echo number_format($grand_0_19); ?></td>
                        <td><?php echo number_format($grand_20_50); ?></td>
                        <td><?php echo number_format($grand_51_100); ?></td>
                        <td><?php echo number_format($grand_0_19 + $grand_20_50 + $grand_51_100); ?></td>
                    </tr>
                </tbody>
            </table>
            
            <h3 style="margin-top: 30px;">Barangay Demographics</h3>
            <table>
                <thead>
                    <tr>
                        <th>Municipality</th>
                        <th>Barangay</th>
                        <th>Population</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>0-19</th>
                        <th>20-50</th>
                        <th>51-100</th>
                        <th>Single Parents</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $bgy_data->data_seek(0);
                    while($b = $bgy_data->fetch_assoc()):
                        $total_bgy = $b['male_population'] + $b['female_population'];
                    ?>
                    <tr>
                        <td><?php echo $b['municipality']; ?></td>
                        <td><strong><?php echo $b['name']; ?></strong></td>
                        <td><?php echo number_format($total_bgy); ?></td>
                        <td><?php echo number_format($b['male_population']); ?></td>
                        <td><?php echo number_format($b['female_population']); ?></td>
                        <td><?php echo number_format($b['population_0_19']); ?></td>
                        <td><?php echo number_format($b['population_20_50']); ?></td>
                        <td><?php echo number_format($b['population_51_100']); ?></td>
                        <td><?php echo number_format($b['single_parent_count']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <?php
            // PROGRAM REPORT
            elseif ($report_type == 'program'):
                
                $prog_query = "SELECT municipality, program_type, SUM(beneficiary_count) as total, year 
                               FROM social_welfare_programs";
                $where = [];
                if ($municipality_filter != 'all') {
                    $where[] = "municipality = '$municipality_filter'";
                }
                if ($year_filter != 'all') {
                    $where[] = "year = '$year_filter'";
                }
                if (!empty($where)) {
                    $prog_query .= " WHERE " . implode(" AND ", $where);
                }
                $prog_query .= " GROUP BY municipality, program_type, year ORDER BY municipality, program_type";
                $prog_data = $conn->query($prog_query);
                
                // Get total population for percentage
                $pop_query = "SELECT SUM(male_population + female_population) as total FROM municipalities";
                if ($municipality_filter != 'all') {
                    $pop_query .= " WHERE name = '$municipality_filter'";
                }
                $total_pop_result = $conn->query($pop_query);
                $total_pop_all = $total_pop_result->fetch_assoc()['total'];
            ?>
            
            <!-- Program Report Content -->
            <div class="summary-stats">
                <div class="stat-item">
                    <div class="stat-label">Total Beneficiaries</div>
                    <div class="stat-value">
                        <?php 
                        $total_beneficiaries = 0;
                        $prog_data->data_seek(0);
                        while($p = $prog_data->fetch_assoc()) {
                            $total_beneficiaries += $p['total'];
                        }
                        echo number_format($total_beneficiaries);
                        ?>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Coverage Rate</div>
                    <div class="stat-value">
                        <?php echo $total_pop_all > 0 ? round(($total_beneficiaries/$total_pop_all)*100, 1) : 0; ?>%
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Year</div>
                    <div class="stat-value"><?php echo $year_filter != 'all' ? $year_filter : 'All Years'; ?></div>
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Municipality</th>
                        <th>Program</th>
                        <th>Beneficiaries</th>
                        <th>Year</th>
                        <th>% of Population</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $program_labels = [
                        '4Ps' => '4Ps (Pantawid Pamilya)',
                        'Senior_Citizen_Pension' => 'Senior Citizen Pension',
                        'PWD_Assistance' => 'PWD Assistance',
                        'AICS' => 'AICS',
                        'SLP' => 'Sustainable Livelihood Program',
                        'ESA' => 'Emergency Shelter Assistance',
                        'Solo_Parent' => 'Solo Parent Assistance'
                    ];
                    
                    $prog_data->data_seek(0);
                    $municipal_totals = [];
                    while($p = $prog_data->fetch_assoc()):
                        $municipal_totals[$p['municipality']] = ($municipal_totals[$p['municipality']] ?? 0) + $p['total'];
                        
                        // Get municipal population for percentage
                        $pop_mun = $conn->query("SELECT SUM(male_population + female_population) as pop FROM municipalities WHERE name = '{$p['municipality']}'")->fetch_assoc()['pop'];
                        $pct = $pop_mun > 0 ? round(($p['total']/$pop_mun)*100, 2) : 0;
                    ?>
                    <tr>
                        <td><?php echo $p['municipality']; ?></td>
                        <td><?php echo $program_labels[$p['program_type']] ?? $p['program_type']; ?></td>
                        <td><?php echo number_format($p['total']); ?></td>
                        <td><?php echo $p['year']; ?></td>
                        <td><?php echo $pct; ?>%</td>
                    </tr>
                    <?php endwhile; ?>
                    
                    <?php if ($municipality_filter == 'all'): ?>
                    <tr style="font-weight: bold; background: #e8f4f8;">
                        <td colspan="5" style="text-align: center;">Municipal Totals</td>
                    </tr>
                    <?php foreach($municipal_totals as $mun => $total): 
                        $pop_mun = $conn->query("SELECT SUM(male_population + female_population) as pop FROM municipalities WHERE name = '$mun'")->fetch_assoc()['pop'];
                        $pct = $pop_mun > 0 ? round(($total/$pop_mun)*100, 2) : 0;
                    ?>
                    <tr>
                        <td><strong><?php echo $mun; ?></strong></td>
                        <td>ALL PROGRAMS</td>
                        <td><strong><?php echo number_format($total); ?></strong></td>
                        <td><?php echo $year_filter != 'all' ? $year_filter : 'All'; ?></td>
                        <td><?php echo $pct; ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <?php
            // APPLICATIONS REPORT
            elseif ($report_type == 'applications'):
                
                $app_query = "SELECT * FROM applications";
                $where = [];
                if ($municipality_filter != 'all') {
                    $where[] = "municipality = '$municipality_filter'";
                }
                if (!empty($where)) {
                    $app_query .= " WHERE " . implode(" AND ", $where);
                }
                $app_query .= " ORDER BY application_date DESC";
                $app_data = $conn->query($app_query);
                
                // Get statistics
                $stats_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
                    FROM applications";
                if ($municipality_filter != 'all') {
                    $stats_query .= " WHERE municipality = '$municipality_filter'";
                }
                $stats = $conn->query($stats_query)->fetch_assoc();
            ?>
            
            <!-- Applications Report Content -->
            <div class="summary-stats">
                <div class="stat-item">
                    <div class="stat-label">Total Applications</div>
                    <div class="stat-value"><?php echo number_format($stats['total'] ?? 0); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Pending</div>
                    <div class="stat-value" style="color: #ffc107;"><?php echo number_format($stats['pending'] ?? 0); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Approved</div>
                    <div class="stat-value" style="color: #28a745;"><?php echo number_format($stats['approved'] ?? 0); ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Rejected</div>
                    <div class="stat-value" style="color: #dc3545;"><?php echo number_format($stats['rejected'] ?? 0); ?></div>
                </div>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Applicant</th>
                        <th>Municipality</th>
                        <th>Barangay</th>
                        <th>Program</th>
                        <th>Age</th>
                        <th>Gender</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($app_data->num_rows > 0): ?>
                        <?php while($app = $app_data->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($app['application_date'])); ?></td>
                            <td><?php echo htmlspecialchars($app['full_name']); ?></td>
                            <td><?php echo $app['municipality']; ?></td>
                            <td><?php echo $app['barangay']; ?></td>
                            <td><?php echo $program_labels[$app['program_type']] ?? $app['program_type']; ?></td>
                            <td><?php echo $app['age']; ?></td>
                            <td><?php echo $app['gender']; ?></td>
                            <td>
                                <span style="padding: 3px 8px; border-radius: 12px; background: 
                                    <?php echo $app['status'] == 'pending' ? '#ffc107' : ($app['status'] == 'approved' ? '#28a745' : '#dc3545'); ?>; 
                                    color: <?php echo $app['status'] == 'pending' ? '#333' : 'white'; ?>;">
                                    <?php echo ucfirst($app['status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 30px;">No applications found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <?php
            // EXECUTIVE SUMMARY
            elseif ($report_type == 'summary'):
                
                // Get municipal data
                $mun_summary = $conn->query("SELECT * FROM municipalities ORDER BY name");
                
                // Get program totals
                $prog_totals = $conn->query("SELECT program_type, SUM(beneficiary_count) as total FROM social_welfare_programs GROUP BY program_type");
                
                // Get application stats
                $app_stats = $conn->query("SELECT 
                    COUNT(*) as total_apps,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_apps
                    FROM applications")->fetch_assoc();
            ?>
            
            <!-- Executive Summary Content -->
            <div class="summary-stats">
                <div class="stat-item">
                    <div class="stat-label">Total Municipalities</div>
                    <div class="stat-value">3</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Total Barangays</div>
                    <div class="stat-value"><?php 
                        $total_bgy = $conn->query("SELECT COUNT(*) as count FROM barangays")->fetch_assoc()['count'];
                        echo $total_bgy;
                    ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Total Population</div>
                    <div class="stat-value"><?php 
                        $total_pop = $conn->query("SELECT SUM(male_population + female_population) as pop FROM municipalities")->fetch_assoc()['pop'];
                        echo number_format($total_pop);
                    ?></div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Total Beneficiaries</div>
                    <div class="stat-value"><?php 
                        $total_ben = $conn->query("SELECT SUM(beneficiary_count) as total FROM social_welfare_programs")->fetch_assoc()['total'];
                        echo number_format($total_ben);
                    ?></div>
                </div>
            </div>
            
            <h3>Municipal Overview</h3>
            <table>
                <thead>
                    <tr>
                        <th>Municipality</th>
                        <th>Population</th>
                        <th>Households</th>
                        <th>Barangays</th>
                        <th>Single Parents</th>
                        <th>Beneficiaries</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($m = $mun_summary->fetch_assoc()): 
                        $pop = $m['male_population'] + $m['female_population'];
                        $bgy_count = $conn->query("SELECT COUNT(*) as count FROM barangays WHERE municipality = '{$m['name']}'")->fetch_assoc()['count'];
                        $ben_count = $conn->query("SELECT SUM(beneficiary_count) as total FROM social_welfare_programs WHERE municipality = '{$m['name']}'")->fetch_assoc()['total'];
                    ?>
                    <tr>
                        <td><strong><?php echo $m['name']; ?></strong></td>
                        <td><?php echo number_format($pop); ?></td>
                        <td><?php echo number_format($m['total_households']); ?></td>
                        <td><?php echo $bgy_count; ?></td>
                        <td><?php echo number_format($m['single_parent_count']); ?></td>
                        <td><?php echo number_format($ben_count ?? 0); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            
            <h3>Program Summary</h3>
            <table>
                <thead>
                    <tr>
                        <th>Program</th>
                        <th>Total Beneficiaries</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $program_labels = [
                        '4Ps' => '4Ps (Pantawid Pamilya)',
                        'Senior_Citizen_Pension' => 'Senior Citizen Pension',
                        'PWD_Assistance' => 'PWD Assistance',
                        'AICS' => 'AICS',
                        'SLP' => 'Sustainable Livelihood Program',
                        'ESA' => 'Emergency Shelter Assistance',
                        'Solo_Parent' => 'Solo Parent Assistance'
                    ];
                    $prog_totals->data_seek(0);
                    $grand_total_prog = 0;
                    while($p = $prog_totals->fetch_assoc()): 
                        $grand_total_prog += $p['total'];
                    ?>
                    <tr>
                        <td><?php echo $program_labels[$p['program_type']] ?? $p['program_type']; ?></td>
                        <td><?php echo number_format($p['total']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                    <tr style="font-weight: bold; background: #e8f4f8;">
                        <td>TOTAL</td>
                        <td><?php echo number_format($grand_total_prog); ?></td>
                    </tr>
                </tbody>
            </table>
            
            <h3>Applications Summary</h3>
            <div style="display: flex; gap: 20px; margin: 20px 0;">
                <div style="flex: 1; background: #f8f9fa; padding: 15px; border-radius: 8px;">
                    <div style="font-size: 13px; color: #666;">Total Applications</div>
                    <div style="font-size: 32px; font-weight: bold; color: #2f3184;"><?php echo number_format($app_stats['total_apps'] ?? 0); ?></div>
                </div>
                <div style="flex: 1; background: #fff3cd; padding: 15px; border-radius: 8px;">
                    <div style="font-size: 13px; color: #666;">Pending Review</div>
                    <div style="font-size: 32px; font-weight: bold; color: #856404;"><?php echo number_format($app_stats['pending_apps'] ?? 0); ?></div>
                </div>
            </div>
            
            <?php endif; 
            $conn->close();
            ?>
            
            <!-- Report Footer -->
            <div class="print-only" style="margin-top: 30px; text-align: center; font-size: 12px; color: #666;">
                <hr>
                <p>Generated by MSWDO Information System on <?php echo date('F d, Y'); ?></p>
                <p>This is a system-generated report.</p>
            </div>
            
            <!-- Action Buttons -->
            <div class="action-buttons no-print">
                <button onclick="window.print()" class="btn btn-primary">🖨️ Print Report</button>
                <button onclick="window.location.href='reports.php?report_type=<?php echo $report_type; ?>&municipality=<?php echo $municipality_filter; ?>&year=<?php echo $year_filter; ?>&format=csv'" class="btn btn-success">📥 Download CSV</button>
            </div>
        </div>
        
    </div>
    
    <script>
    // Auto-submit on filter change
    document.querySelectorAll('.control-group select').forEach(select => {
        select.addEventListener('change', function() {
            this.form.submit();
        });
    });
    </script>
</body>
</html>