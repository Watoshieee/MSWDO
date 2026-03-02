<?php
// index.php - Updated to show approved applications data in real-time
require_once 'database/auth.php';

$conn = getConnection();

// Get municipal summaries from municipalities table
$municipal_data = [];
$sql = "SELECT * FROM municipalities ORDER BY name";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $municipal_data[$row['name']] = $row;
}

// Get approved applications data per municipality
$approved_data = [];
$approved_sql = "SELECT 
                    municipality,
                    COUNT(*) as total_approved_applications,
                    SUM(CASE WHEN gender = 'Male' THEN 1 ELSE 0 END) as total_male,
                    SUM(CASE WHEN gender = 'Female' THEN 1 ELSE 0 END) as total_female,
                    SUM(CASE WHEN age BETWEEN 0 AND 19 THEN 1 ELSE 0 END) as age_0_19,
                    SUM(CASE WHEN age BETWEEN 20 AND 50 THEN 1 ELSE 0 END) as age_20_50,
                    SUM(CASE WHEN age BETWEEN 51 AND 100 THEN 1 ELSE 0 END) as age_51_100,
                    SUM(CASE WHEN program_type = 'Solo_Parent' THEN 1 ELSE 0 END) as single_parents,
                    SUM(CASE WHEN program_type = '4Ps' THEN 1 ELSE 0 END) as total_4ps,
                    SUM(CASE WHEN program_type = 'Senior_Citizen_Pension' THEN 1 ELSE 0 END) as total_senior,
                    SUM(CASE WHEN program_type = 'PWD_Assistance' THEN 1 ELSE 0 END) as total_pwd,
                    SUM(CASE WHEN program_type = 'AICS' THEN 1 ELSE 0 END) as total_aics,
                    SUM(CASE WHEN program_type = 'SLP' THEN 1 ELSE 0 END) as total_slp,
                    SUM(CASE WHEN program_type = 'ESA' THEN 1 ELSE 0 END) as total_esa,
                    SUM(CASE WHEN program_type = 'Solo_Parent' THEN 1 ELSE 0 END) as total_solo_parent
                FROM applications 
                WHERE status = 'approved'
                GROUP BY municipality";

$approved_result = $conn->query($approved_sql);
while ($row = $approved_result->fetch_assoc()) {
    $approved_data[$row['municipality']] = $row;
}

// Get program summaries from social_welfare_programs (for comparison)
$program_summary = [];
$sql = "SELECT 
            municipality,
            program_type,
            SUM(beneficiary_count) as total_beneficiaries
        FROM social_welfare_programs
        GROUP BY municipality, program_type
        ORDER BY municipality, program_type";
$result = $conn->query($sql);
while ($row = $result->fetch_assoc()) {
    $program_summary[$row['municipality']][$row['program_type']] = $row['total_beneficiaries'];
}

// Get barangay data with approved applications count
$barangay_sql = "SELECT 
                    b.municipality,
                    b.name,
                    COUNT(a.id) as approved_applications,
                    COALESCE(SUM(CASE WHEN a.gender = 'Male' THEN 1 ELSE 0 END), 0) as male_count,
                    COALESCE(SUM(CASE WHEN a.gender = 'Female' THEN 1 ELSE 0 END), 0) as female_count,
                    COALESCE(SUM(CASE WHEN a.age BETWEEN 0 AND 19 THEN 1 ELSE 0 END), 0) as age_0_19,
                    COALESCE(SUM(CASE WHEN a.age BETWEEN 20 AND 50 THEN 1 ELSE 0 END), 0) as age_20_50,
                    COALESCE(SUM(CASE WHEN a.age BETWEEN 51 AND 100 THEN 1 ELSE 0 END), 0) as age_51_100,
                    COALESCE(SUM(CASE WHEN a.program_type = 'Solo_Parent' THEN 1 ELSE 0 END), 0) as single_parents
                FROM barangays b
                LEFT JOIN applications a ON b.name = a.barangay 
                    AND a.municipality = b.municipality 
                    AND a.status = 'approved'
                GROUP BY b.municipality, b.name
                ORDER BY 
                    CASE b.municipality
                        WHEN 'Magdalena' THEN 1
                        WHEN 'Liliw' THEN 2
                        WHEN 'Majayjay' THEN 3
                    END,
                    b.name";

$barangay_result = $conn->query($barangay_sql);
$barangay_data = [];
while ($row = $barangay_result->fetch_assoc()) {
    $barangay_data[] = $row;
}

$conn->close();

// Get current user info if logged in
$current_user = isLoggedIn() ? getCurrentUser() : null;

// Calculate totals
$total_approved_all = 0;
$total_male_all = 0;
$total_female_all = 0;
$total_age_0_19_all = 0;
$total_age_20_50_all = 0;
$total_age_51_100_all = 0;
$total_single_parents_all = 0;
$total_4ps_all = 0;
$total_senior_all = 0;
$total_pwd_all = 0;
$total_aics_all = 0;
$total_slp_all = 0;
$total_esa_all = 0;
$total_solo_parent_all = 0;

foreach ($approved_data as $data) {
    $total_approved_all += $data['total_approved_applications'] ?? 0;
    $total_male_all += $data['total_male'] ?? 0;
    $total_female_all += $data['total_female'] ?? 0;
    $total_age_0_19_all += $data['age_0_19'] ?? 0;
    $total_age_20_50_all += $data['age_20_50'] ?? 0;
    $total_age_51_100_all += $data['age_51_100'] ?? 0;
    $total_single_parents_all += $data['single_parents'] ?? 0;
    $total_4ps_all += $data['total_4ps'] ?? 0;
    $total_senior_all += $data['total_senior'] ?? 0;
    $total_pwd_all += $data['total_pwd'] ?? 0;
    $total_aics_all += $data['total_aics'] ?? 0;
    $total_slp_all += $data['total_slp'] ?? 0;
    $total_esa_all += $data['total_esa'] ?? 0;
    $total_solo_parent_all += $data['total_solo_parent'] ?? 0;
}
?>
<!DOCTYPE html>
<html dir="ltr" lang="en-US" prefix="og: https://ogp.me/ns#" class="no-js">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link rel="profile" href="http://gmpg.org/xfn/11">
    <link rel="icon" href="https://pantawid.dswd.gov.ph/wp-content/themes/gwt-wordpress-25.3.3/favicon.ico">
    
    <title>MSWDO Analysis - Magdalena, Liliw, Majayjay</title>
    
    <style>
        /* Original styles */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        
        /* Header with login button */
        .header { 
            background: #2f3184; 
            color: white; 
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .header h1 { 
            font-size: 28px; 
            margin: 0;
        }
        .header h1 a {
            color: white;
            text-decoration: none;
        }
        .login-btn {
            background: white;
            color: #2f3184;
            padding: 10px 25px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }
        .login-btn:hover {
            background: #ffc107;
            transform: scale(1.05);
        }
        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .user-menu span {
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 20px;
        }
        .logout-btn {
            background: #dc3545;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
        }
        .dashboard-link {
            background: #28a745;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            margin-right: 10px;
        }
        
        /* Cards and tables */
        .card { 
            background: white; 
            border-radius: 5px; 
            padding: 20px; 
            margin-bottom: 20px; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); 
        }
        .card h2 { 
            color: #2f3184; 
            margin-bottom: 15px; 
            border-bottom: 2px solid #2f3184; 
            padding-bottom: 10px; 
        }
        .card h3 {
            color: #2f3184;
            margin: 15px 0 10px 0;
        }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #2f3184; color: white; padding: 10px; text-align: left; }
        td { padding: 10px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f5f5f5; }
        
        .stat-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
            gap: 15px; 
            margin-bottom: 20px; 
        }
        .stat-box { 
            background: white; 
            padding: 20px; 
            border-radius: 5px; 
            text-align: center; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            border-left: 4px solid #2f3184; 
        }
        .stat-box h3 { font-size: 14px; color: #666; margin-bottom: 5px; }
        .stat-box .number { font-size: 28px; font-weight: bold; color: #2f3184; }
        .stat-box .percentage { font-size: 16px; color: #28a745; }
        .stat-box .approved-badge {
            background: #28a745;
            color: white;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            display: inline-block;
            margin-top: 5px;
        }
        
        .row { display: flex; flex-wrap: wrap; margin: 0 -10px; }
        .col { flex: 1; padding: 0 10px; min-width: 300px; }
        
        .role-nav {
            background: #333;
            overflow: hidden;
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
        }
        .role-nav a {
            color: white;
            padding: 14px 20px;
            text-decoration: none;
            border-right: 1px solid #444;
        }
        .role-nav a:hover, .role-nav a.active {
            background: #4CAF50;
        }
        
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
        
        .badge {
            display: inline-block;
            padding: 3px 7px;
            border-radius: 10px;
            font-size: 12px;
            margin-left: 5px;
        }
        .badge-warning { background: #ffc107; color: #333; }
        .badge-approved { background: #28a745; color: white; }
        
        .barangay-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .barangay-card {
            background: #f9f9f9;
            border-radius: 5px;
            padding: 15px;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }
        .barangay-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .barangay-card h4 {
            color: #2f3184;
            margin-bottom: 10px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 5px;
        }
        .municipality-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
            color: white;
        }
        .badge-magdalena { background: #4CAF50; }
        .badge-liliw { background: #2196F3; }
        .badge-majayjay { background: #FF9800; }
        
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .filter-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        .filter-btn.active {
            border: 2px solid #333;
        }
        
        .stats-mini {
            display: flex;
            gap: 10px;
            margin-top: 10px;
            font-size: 12px;
            color: #666;
        }
        .stats-mini span {
            flex: 1;
            text-align: center;
        }
    </style>
</head>
<body>

    <!-- Header with Login Button -->
    <div class="header">
        <h1><a href="index.php">MSWDO Socio-Economic Analysis System</a></h1>
        
        <?php if (isLoggedIn()): ?>
            <div class="user-menu">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo ucfirst($_SESSION['role']); ?>)</span>
                <?php if ($_SESSION['role'] == 'super_admin'): ?>
                    <a href="web_dashboard/super_admin_dashboard.php" class="dashboard-link">Super Admin Dashboard</a>
                <?php elseif ($_SESSION['role'] == 'admin'): ?>
                    <a href="web_dashboard/admin_dashboard.php" class="dashboard-link">Admin Dashboard</a>
                <?php elseif ($_SESSION['role'] == 'user'): ?>
                    <a href="web_dashboard/user_dashboard.php" class="dashboard-link">My Dashboard</a>
                <?php endif; ?>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        <?php else: ?>
            <a href="/MSWDO/login.php" class="login-btn">Login</a>
        <?php endif; ?>
    </div>

    <!-- Role-based Navigation -->
    <?php if (isLoggedIn()): ?>
    <div class="role-nav">
        <a href="index.php" class="active">Public Dashboard</a>
        
        <?php if ($_SESSION['role'] == 'super_admin'): ?>
            <a href="web_dashboard/super_admin_dashboard.php">Data Management</a>
            <a href="web_dashboard/user_management.php">User Management</a>
            <a href="web_dashboard/reports.php">Reports</a>
            
        <?php elseif ($_SESSION['role'] == 'admin'): ?>
            <a href="web_dashboard/admin_dashboard.php">Dashboard</a>
            <a href="web_dashboard/analysis.php">Comparative Analysis</a>
            <a href="web_dashboard/applications.php">Applications</a>
            <a href="web_dashboard/barangay_view.php">Barangay View</a>
            
        <?php elseif ($_SESSION['role'] == 'user'): ?>
            <a href="web_dashboard/user_dashboard.php">My Dashboard</a>
            <a href="web_dashboard/apply.php">Apply for Programs</a>
            <a href="web_dashboard/my_applications.php">My Applications</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Main Content -->
    <div class="container">
        
        <!-- Municipal Summary Cards with Approved Applications Data -->
        <div class="stat-grid">
            <?php 
            $total_population_all = 0;
            foreach ($municipal_data as $name => $data): 
                $total_pop = $data['male_population'] + $data['female_population'];
                $total_population_all += $total_pop;
                $approved = $approved_data[$name] ?? [];
                $approved_count = $approved['total_approved_applications'] ?? 0;
                $approved_male = $approved['total_male'] ?? 0;
                $approved_female = $approved['total_female'] ?? 0;
            ?>
            <div class="stat-box">
                <h3><?php echo $name; ?></h3>
                <div class="number"><?php echo number_format($data['total_households']); ?></div>
                <div>Total Households</div>
                <hr>
                <div class="number"><?php echo number_format($total_pop); ?></div>
                <div>Total Population</div>
                <div style="margin-top: 5px; font-size: 13px;">
                    <span style="color: #4CAF50;">M: <?php echo number_format($data['male_population']); ?> (<?php echo $total_pop > 0 ? round(($data['male_population']/$total_pop)*100, 1) : 0; ?>%)</span> | 
                    <span style="color: #FF9800;">F: <?php echo number_format($data['female_population']); ?> (<?php echo $total_pop > 0 ? round(($data['female_population']/$total_pop)*100, 1) : 0; ?>%)</span>
                </div>
                
                
            </div>
            <?php endforeach; ?>
            
            <!-- Total Summary with Approved Applications -->
            <div class="stat-box" style="border-left-color: #28a745;">
                <h3>TOTAL ALL MUNICIPALITIES</h3>
                <div class="number"><?php echo number_format($total_population_all); ?></div>
                <div>Combined Population</div>
                <?php
                $total_single = 0;
                foreach ($municipal_data as $data) $total_single += $data['single_parent_count'];
                ?>
                <hr>
                <div><strong>Single Parents:</strong> <?php echo number_format($total_single); ?></div>
                
            </div>
        </div>
        
        <!-- Age Distribution from Approved Applications -->
        <div class="row">
            <?php foreach ($municipal_data as $name => $data): 
                $approved = $approved_data[$name] ?? [];
                $age_0_19 = $approved['age_0_19'] ?? 0;
                $age_20_50 = $approved['age_20_50'] ?? 0;
                $age_51_100 = $approved['age_51_100'] ?? 0;
                $total_age = $age_0_19 + $age_20_50 + $age_51_100;
                
                $pct_0_19 = $total_age > 0 ? round(($age_0_19/$total_age)*100, 1) : 0;
                $pct_20_50 = $total_age > 0 ? round(($age_20_50/$total_age)*100, 1) : 0;
                $pct_51_100 = $total_age > 0 ? round(($age_51_100/$total_age)*100, 1) : 0;
            ?>
            <div class="col">
                <div class="card">
                    <h2><?php echo $name; ?> - Applicant Demographics</h2>
                    
                    <!-- Visual Age Distribution Bar -->
                    <?php if ($total_age > 0): ?>
<!-- Single demographic circle with all age groups -->
<div style="display: flex; flex-direction: column; align-items: center; margin: 20px 0;">
    <!-- Main circle with three segments -->
    <div style="position: relative; width: 150px; height: 150px;">
        <svg viewBox="0 0 36 36" style="width: 150px; height: 150px; transform: rotate(-90deg);">
            <!-- Background circle -->
            <circle cx="18" cy="18" r="15.9155" fill="white" stroke="#e0e0e0" stroke-width="1.5"/>
            
            <!-- 0-19 years segment (Green) - Starting from top (25% offset) -->
            <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#4CAF50" stroke-width="3.5"
                stroke-dasharray="<?php echo $pct_0_19; ?> 100"
                stroke-dashoffset="25"
                stroke-linecap="butt"/>
            
            <!-- 20-50 years segment (Blue) -->
            <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#2196F3" stroke-width="3.5"
                stroke-dasharray="<?php echo $pct_20_50; ?> 100"
                stroke-dashoffset="<?php echo 25 - $pct_0_19; ?>"
                stroke-linecap="butt"/>
            
            <!-- 51-100 years segment (Orange) -->
            <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#FF9800" stroke-width="3.5"
                stroke-dasharray="<?php echo $pct_51_100; ?> 100"
                stroke-dashoffset="<?php echo 25 - $pct_0_19 - $pct_20_50; ?>"
                stroke-linecap="butt"/>
        </svg>
        
        <!-- Center text showing total count -->
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
            <div style="font-size: 24px; font-weight: bold; color: #2f3184;">
                <?php echo number_format($total_age); ?>
            </div>
            <div style="font-size: 11px; color: #666;">total applicants</div>
        </div>
    </div>
    
    <!-- Legend and percentages -->
    <div style="display: flex; gap: 20px; margin-top: 20px; flex-wrap: wrap; justify-content: center;">
        <div style="display: flex; align-items: center; gap: 8px;">
            <div style="width: 15px; height: 15px; background: #4CAF50; border-radius: 3px;"></div>
            <span style="font-size: 13px;">0-19 years: <strong><?php echo $pct_0_19; ?>%</strong> (<?php echo number_format($age_0_19); ?>)</span>
        </div>
        <div style="display: flex; align-items: center; gap: 8px;">
            <div style="width: 15px; height: 15px; background: #2196F3; border-radius: 3px;"></div>
            <span style="font-size: 13px;">20-50 years: <strong><?php echo $pct_20_50; ?>%</strong> (<?php echo number_format($age_20_50); ?>)</span>
        </div>
        <div style="display: flex; align-items: center; gap: 8px;">
            <div style="width: 15px; height: 15px; background: #FF9800; border-radius: 3px;"></div>
            <span style="font-size: 13px;">51-100 years: <strong><?php echo $pct_51_100; ?>%</strong> (<?php echo number_format($age_51_100); ?>)</span>
        </div>
    </div>
</div>
<?php else: ?>
    <div style="text-align: center; padding: 20px; color: #999; font-style: italic;">
        No demographic data available
    </div>
<?php endif; ?>
                    
                    <table>
                        <tr>
                            <th>Age Group</th>
                            <th>Applicants</th>
                            <th>Percentage</th>
                        </tr>
                        <tr>
                            <td>0-19 years (Youth)</td>
                            <td><?php echo number_format($age_0_19); ?></td>
                            <td><strong><?php echo $pct_0_19; ?>%</strong></td>
                        </tr>
                        <tr>
                            <td>20-50 years (Working Age)</td>
                            <td><?php echo number_format($age_20_50); ?></td>
                            <td><strong><?php echo $pct_20_50; ?>%</strong></td>
                        </tr>
                        <tr>
                            <td>51-100 years (Senior)</td>
                            <td><?php echo number_format($age_51_100); ?></td>
                            <td><strong><?php echo $pct_51_100; ?>%</strong></td>
                        </tr>
        
                    </table>
                    
                    <div style="margin-top: 15px; padding: 10px; background: #e8f4f8; border-radius: 5px;">
                        <strong>Single Parents:</strong> <?php echo number_format($approved['single_parents'] ?? 0); ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Program Summary from Approved Applications -->
<div class="card">
    <h2>📊 Program Beneficiaries by Municipality</h2>
    
    <?php
    // Get all program data
    $programs = [
        '4Ps' => '4Ps',
        'senior' => 'Senior',
        'pwd' => 'PWD',
        'aics' => 'AICS',
        'slp' => 'SLP',
        'esa' => 'ESA',
        'solo' => 'Solo Parent'
    ];
    
    $program_fields = [
        '4Ps' => 'total_4ps',
        'senior' => 'total_senior',
        'pwd' => 'total_pwd',
        'aics' => 'total_aics',
        'slp' => 'total_slp',
        'esa' => 'total_esa',
        'solo' => 'total_solo_parent'
    ];
    
    // Collect data for each municipality per program
    $magdalena_data = [];
    $liliw_data = [];
    $majayjay_data = [];
    
    foreach ($program_fields as $key => $field) {
        $magdalena_data[$key] = $approved_data['Magdalena'][$field] ?? 0;
        $liliw_data[$key] = $approved_data['Liliw'][$field] ?? 0;
        $majayjay_data[$key] = $approved_data['Majayjay'][$field] ?? 0;
    }
    
    // Find the maximum value across all programs for scaling
    $all_values = array_merge($magdalena_data, $liliw_data, $majayjay_data);
    $max_value = max($all_values) ?: 1; // Prevent division by zero
    $chart_height = 200; // pixels
    $bar_width = 40; // pixels per bar
    $group_width = 180; // pixels per program group
    ?>

    <!-- Vertical Grouped Bar Graph -->
    <div style="margin: 40px 0; padding: 20px; background: white; border-radius: 8px; overflow-x: auto;">
        
        <!-- Chart Container -->
        <div style="display: flex; justify-content: space-around; align-items: flex-end; min-width: 800px; height: 300px; border-bottom: 2px solid #333; padding-bottom: 10px;">
            
            <?php foreach ($programs as $key => $program_name): 
                $mag_val = $magdalena_data[$key];
                $liliw_val = $liliw_data[$key];
                $maj_val = $majayjay_data[$key];
                $total = $mag_val + $liliw_val + $maj_val;
            ?>
            <!-- Program Group -->
            <div style="display: flex; flex-direction: column; align-items: center; width: <?php echo $group_width; ?>px;">
                
                <!-- Program Label -->
                <div style="font-weight: bold; color: #2f3184; margin-bottom: 10px; text-align: center;">
                    <?php echo $program_name; ?>
                    <div style="font-size: 11px; color: #666;">Total: <?php echo number_format($total); ?></div>
                </div>
                
                <!-- Bars Container -->
                <div style="display: flex; justify-content: space-around; width: 100%; align-items: flex-end; height: <?php echo $chart_height + 30; ?>px;">
                    
                    <!-- Magdalena Bar -->
                    <div style="display: flex; flex-direction: column; align-items: center;">
                        <div style="font-size: 11px; font-weight: bold; color: #4CAF50; margin-bottom: 3px;"><?php echo number_format($mag_val); ?></div>
                        <div style="width: <?php echo $bar_width; ?>px; height: <?php echo ($mag_val / $max_value) * $chart_height; ?>px; background: #4CAF50; border-radius: 5px 5px 0 0; transition: height 0.3s;"></div>
                    </div>
                    
                    <!-- Liliw Bar -->
                    <div style="display: flex; flex-direction: column; align-items: center;">
                        <div style="font-size: 11px; font-weight: bold; color: #2196F3; margin-bottom: 3px;"><?php echo number_format($liliw_val); ?></div>
                        <div style="width: <?php echo $bar_width; ?>px; height: <?php echo ($liliw_val / $max_value) * $chart_height; ?>px; background: #2196F3; border-radius: 5px 5px 0 0; transition: height 0.3s;"></div>
                    </div>
                    
                    <!-- Majayjay Bar -->
                    <div style="display: flex; flex-direction: column; align-items: center;">
                        <div style="font-size: 11px; font-weight: bold; color: #FF9800; margin-bottom: 3px;"><?php echo number_format($maj_val); ?></div>
                        <div style="width: <?php echo $bar_width; ?>px; height: <?php echo ($maj_val / $max_value) * $chart_height; ?>px; background: #FF9800; border-radius: 5px 5px 0 0; transition: height 0.3s;"></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
        </div>
        
        <!-- Legend and Summary -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 30px; flex-wrap: wrap;">
            
            <!-- Municipality Legend -->
            <div style="display: flex; gap: 20px;">
                <div style="display: flex; align-items: center; gap: 5px;">
                    <div style="width: 20px; height: 20px; background: #4CAF50; border-radius: 3px;"></div>
                    <span>Magdalena</span>
                </div>
                <div style="display: flex; align-items: center; gap: 5px;">
                    <div style="width: 20px; height: 20px; background: #2196F3; border-radius: 3px;"></div>
                    <span>Liliw</span>
                </div>
                <div style="display: flex; align-items: center; gap: 5px;">
                    <div style="width: 20px; height: 20px; background: #FF9800; border-radius: 3px;"></div>
                    <span>Majayjay</span>
                </div>
            </div>
            
            <!-- Total Summary -->
            <div style="font-weight: bold; color: #2f3184; background: #f0f0f0; padding: 8px 15px; border-radius: 20px;">
                TOTAL BENEFICIARIES: 
                <?php 
                $total_all = array_sum($magdalena_data) + array_sum($liliw_data) + array_sum($majayjay_data);
                echo number_format($total_all);
                ?>
            </div>
        </div>
    </div>
    
    <!-- Program Breakdown Table -->
    <details style="margin-top: 20px;">
        <summary style="cursor: pointer; color: #2f3184; font-weight: bold; padding: 10px; background: #f0f0f0; border-radius: 5px;">View Detailed Program Breakdown</summary>
        <div style="margin-top: 15px; overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Program</th>
                        <th>Magdalena</th>
                        <th>Liliw</th>
                        <th>Majayjay</th>
                        <th>TOTAL</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $program_full_names = [
                        '4Ps' => '4Ps (Pantawid Pamilya)',
                        'senior' => 'Senior Citizen Pension',
                        'pwd' => 'PWD Assistance',
                        'aics' => 'AICS',
                        'slp' => 'Sustainable Livelihood Program',
                        'esa' => 'Emergency Shelter Assistance',
                        'solo' => 'Solo Parent Assistance'
                    ];
                    
                    $grand_total = 0;
                    $municipal_totals = ['Magdalena' => 0, 'Liliw' => 0, 'Majayjay' => 0];
                    
                    foreach ($program_fields as $key => $field):
                        $mag = $approved_data['Magdalena'][$field] ?? 0;
                        $liliw = $approved_data['Liliw'][$field] ?? 0;
                        $maj = $approved_data['Majayjay'][$field] ?? 0;
                        $total = $mag + $liliw + $maj;
                        
                        $municipal_totals['Magdalena'] += $mag;
                        $municipal_totals['Liliw'] += $liliw;
                        $municipal_totals['Majayjay'] += $maj;
                        $grand_total += $total;
                    ?>
                    <tr>
                        <td><strong><?php echo $program_full_names[$key]; ?></strong></td>
                        <td><?php echo number_format($mag); ?></td>
                        <td><?php echo number_format($liliw); ?></td>
                        <td><?php echo number_format($maj); ?></td>
                        <td><strong><?php echo number_format($total); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <tr style="font-weight: bold; background: #e8f4f8;">
                        <td>TOTAL BENEFICIARIES</td>
                        <td><?php echo number_format($municipal_totals['Magdalena']); ?></td>
                        <td><?php echo number_format($municipal_totals['Liliw']); ?></td>
                        <td><?php echo number_format($municipal_totals['Majayjay']); ?></td>
                        <td><?php echo number_format($grand_total); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </details>
</div>
        
       <!-- ALL BARANGAYS SECTION with Approved Applications Data -->
<div class="card">
    <h2>📍 Barangay Demographics</h2>
    
    <?php
    // Calculate municipality totals for comparison circles
    $municipality_age_totals = ['Magdalena' => 0, 'Liliw' => 0, 'Majayjay' => 0];
    $municipality_age_0_19 = ['Magdalena' => 0, 'Liliw' => 0, 'Majayjay' => 0];
    $municipality_age_20_50 = ['Magdalena' => 0, 'Liliw' => 0, 'Majayjay' => 0];
    $municipality_age_51_100 = ['Magdalena' => 0, 'Liliw' => 0, 'Majayjay' => 0];
    $municipality_barangay_count = ['Magdalena' => 0, 'Liliw' => 0, 'Majayjay' => 0];
    
    foreach ($barangay_data as $barangay) {
        $mun = $barangay['municipality'];
        $municipality_age_0_19[$mun] += $barangay['age_0_19'] ?? 0;
        $municipality_age_20_50[$mun] += $barangay['age_20_50'] ?? 0;
        $municipality_age_51_100[$mun] += $barangay['age_51_100'] ?? 0;
        $municipality_barangay_count[$mun]++;
    }
    
    foreach (['Magdalena', 'Liliw', 'Majayjay'] as $mun) {
        $municipality_age_totals[$mun] = $municipality_age_0_19[$mun] + $municipality_age_20_50[$mun] + $municipality_age_51_100[$mun];
    }
    ?>
    
    <!-- Municipality Comparison Circles -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; padding: 20px; background: #f5f5f5; border-radius: 10px;">
        
        <!-- Magdalena Circle -->
        <div style="text-align: center;">
            <h3 style="color: #4CAF50; margin-bottom: 15px;">Magdalena</h3>
            <?php 
            $mag_total = $municipality_age_totals['Magdalena'];
            $mag_0_19 = $municipality_age_0_19['Magdalena'];
            $mag_20_50 = $municipality_age_20_50['Magdalena'];
            $mag_51_100 = $municipality_age_51_100['Magdalena'];
            
            $mag_pct_0_19 = $mag_total > 0 ? round(($mag_0_19 / $mag_total) * 100, 1) : 0;
            $mag_pct_20_50 = $mag_total > 0 ? round(($mag_20_50 / $mag_total) * 100, 1) : 0;
            $mag_pct_51_100 = $mag_total > 0 ? round(($mag_51_100 / $mag_total) * 100, 1) : 0;
            ?>
            
            <div style="display: flex; flex-direction: column; align-items: center;">
                <!-- Main circle with three segments -->
                <div style="position: relative; width: 150px; height: 150px; margin: 0 auto;">
                    <svg viewBox="0 0 36 36" style="width: 150px; height: 150px; transform: rotate(-90deg);">
                        <circle cx="18" cy="18" r="15.9155" fill="white" stroke="#e0e0e0" stroke-width="1.5"/>
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#4CAF50" stroke-width="3.5"
                            stroke-dasharray="<?php echo $mag_pct_0_19; ?> 100"
                            stroke-dashoffset="25"
                            stroke-linecap="butt"/>
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#2196F3" stroke-width="3.5"
                            stroke-dasharray="<?php echo $mag_pct_20_50; ?> 100"
                            stroke-dashoffset="<?php echo 25 - $mag_pct_0_19; ?>"
                            stroke-linecap="butt"/>
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#FF9800" stroke-width="3.5"
                            stroke-dasharray="<?php echo $mag_pct_51_100; ?> 100"
                            stroke-dashoffset="<?php echo 25 - $mag_pct_0_19 - $mag_pct_20_50; ?>"
                            stroke-linecap="butt"/>
                    </svg>
                    
                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
                        <div style="font-size: 20px; font-weight: bold; color: #2f3184;"><?php echo number_format($mag_total); ?></div>
                        <div style="font-size: 10px; color: #666;">applicants</div>
                    </div>
                </div>
                
                <!-- Barangay Count -->
                <div style="margin-top: 10px; font-size: 13px; color: #666;">
                    <?php echo $municipality_barangay_count['Magdalena']; ?> barangays
                </div>
                
                <!-- Mini legend -->
                <div style="display: flex; gap: 10px; margin-top: 10px; font-size: 11px;">
                    <span><span style="color: #4CAF50;">●</span> 0-19: <?php echo $mag_pct_0_19; ?>%</span>
                    <span><span style="color: #2196F3;">●</span> 20-50: <?php echo $mag_pct_20_50; ?>%</span>
                    <span><span style="color: #FF9800;">●</span> 51-100: <?php echo $mag_pct_51_100; ?>%</span>
                </div>
            </div>
        </div>
        
        <!-- Liliw Circle -->
        <div style="text-align: center;">
            <h3 style="color: #2196F3; margin-bottom: 15px;">Liliw</h3>
            <?php 
            $liliw_total = $municipality_age_totals['Liliw'];
            $liliw_0_19 = $municipality_age_0_19['Liliw'];
            $liliw_20_50 = $municipality_age_20_50['Liliw'];
            $liliw_51_100 = $municipality_age_51_100['Liliw'];
            
            $liliw_pct_0_19 = $liliw_total > 0 ? round(($liliw_0_19 / $liliw_total) * 100, 1) : 0;
            $liliw_pct_20_50 = $liliw_total > 0 ? round(($liliw_20_50 / $liliw_total) * 100, 1) : 0;
            $liliw_pct_51_100 = $liliw_total > 0 ? round(($liliw_51_100 / $liliw_total) * 100, 1) : 0;
            ?>
            
            <div style="display: flex; flex-direction: column; align-items: center;">
                <div style="position: relative; width: 150px; height: 150px; margin: 0 auto;">
                    <svg viewBox="0 0 36 36" style="width: 150px; height: 150px; transform: rotate(-90deg);">
                        <circle cx="18" cy="18" r="15.9155" fill="white" stroke="#e0e0e0" stroke-width="1.5"/>
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#4CAF50" stroke-width="3.5"
                            stroke-dasharray="<?php echo $liliw_pct_0_19; ?> 100"
                            stroke-dashoffset="25"
                            stroke-linecap="butt"/>
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#2196F3" stroke-width="3.5"
                            stroke-dasharray="<?php echo $liliw_pct_20_50; ?> 100"
                            stroke-dashoffset="<?php echo 25 - $liliw_pct_0_19; ?>"
                            stroke-linecap="butt"/>
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#FF9800" stroke-width="3.5"
                            stroke-dasharray="<?php echo $liliw_pct_51_100; ?> 100"
                            stroke-dashoffset="<?php echo 25 - $liliw_pct_0_19 - $liliw_pct_20_50; ?>"
                            stroke-linecap="butt"/>
                    </svg>
                    
                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
                        <div style="font-size: 20px; font-weight: bold; color: #2f3184;"><?php echo number_format($liliw_total); ?></div>
                        <div style="font-size: 10px; color: #666;">applicants</div>
                    </div>
                </div>
                
                <div style="margin-top: 10px; font-size: 13px; color: #666;">
                    <?php echo $municipality_barangay_count['Liliw']; ?> barangays
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 10px; font-size: 11px;">
                    <span><span style="color: #4CAF50;">●</span> 0-19: <?php echo $liliw_pct_0_19; ?>%</span>
                    <span><span style="color: #2196F3;">●</span> 20-50: <?php echo $liliw_pct_20_50; ?>%</span>
                    <span><span style="color: #FF9800;">●</span> 51-100: <?php echo $liliw_pct_51_100; ?>%</span>
                </div>
            </div>
        </div>
        
        <!-- Majayjay Circle -->
        <div style="text-align: center;">
            <h3 style="color: #FF9800; margin-bottom: 15px;">Majayjay</h3>
            <?php 
            $maj_total = $municipality_age_totals['Majayjay'];
            $maj_0_19 = $municipality_age_0_19['Majayjay'];
            $maj_20_50 = $municipality_age_20_50['Majayjay'];
            $maj_51_100 = $municipality_age_51_100['Majayjay'];
            
            $maj_pct_0_19 = $maj_total > 0 ? round(($maj_0_19 / $maj_total) * 100, 1) : 0;
            $maj_pct_20_50 = $maj_total > 0 ? round(($maj_20_50 / $maj_total) * 100, 1) : 0;
            $maj_pct_51_100 = $maj_total > 0 ? round(($maj_51_100 / $maj_total) * 100, 1) : 0;
            ?>
            
            <div style="display: flex; flex-direction: column; align-items: center;">
                <div style="position: relative; width: 150px; height: 150px; margin: 0 auto;">
                    <svg viewBox="0 0 36 36" style="width: 150px; height: 150px; transform: rotate(-90deg);">
                        <circle cx="18" cy="18" r="15.9155" fill="white" stroke="#e0e0e0" stroke-width="1.5"/>
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#4CAF50" stroke-width="3.5"
                            stroke-dasharray="<?php echo $maj_pct_0_19; ?> 100"
                            stroke-dashoffset="25"
                            stroke-linecap="butt"/>
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#2196F3" stroke-width="3.5"
                            stroke-dasharray="<?php echo $maj_pct_20_50; ?> 100"
                            stroke-dashoffset="<?php echo 25 - $maj_pct_0_19; ?>"
                            stroke-linecap="butt"/>
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#FF9800" stroke-width="3.5"
                            stroke-dasharray="<?php echo $maj_pct_51_100; ?> 100"
                            stroke-dashoffset="<?php echo 25 - $maj_pct_0_19 - $maj_pct_20_50; ?>"
                            stroke-linecap="butt"/>
                    </svg>
                    
                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
                        <div style="font-size: 20px; font-weight: bold; color: #2f3184;"><?php echo number_format($maj_total); ?></div>
                        <div style="font-size: 10px; color: #666;">applicants</div>
                    </div>
                </div>
                
                <div style="margin-top: 10px; font-size: 13px; color: #666;">
                    <?php echo $municipality_barangay_count['Majayjay']; ?> barangays
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 10px; font-size: 11px;">
                    <span><span style="color: #4CAF50;">●</span> 0-19: <?php echo $maj_pct_0_19; ?>%</span>
                    <span><span style="color: #2196F3;">●</span> 20-50: <?php echo $maj_pct_20_50; ?>%</span>
                    <span><span style="color: #FF9800;">●</span> 51-100: <?php echo $maj_pct_51_100; ?>%</span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filter Buttons -->
    <div class="filter-buttons">
        <button onclick="filterBarangay('all')" class="filter-btn" style="background: #2f3184; color: white;" id="btn-all">All Barangays</button>
        <button onclick="filterBarangay('Magdalena')" class="filter-btn" style="background: #4CAF50; color: white;" id="btn-mag">Magdalena</button>
        <button onclick="filterBarangay('Liliw')" class="filter-btn" style="background: #2196F3; color: white;" id="btn-lil">Liliw</button>
        <button onclick="filterBarangay('Majayjay')" class="filter-btn" style="background: #FF9800; color: white;" id="btn-maj">Majayjay</button>
    </div>
    
    <!-- Barangay Grid -->
    <div class="barangay-grid" id="barangayGrid">
        <?php foreach ($barangay_data as $barangay): 
            $total_pop = ($barangay['male_count'] ?? 0) + ($barangay['female_count'] ?? 0);
            $total_age = ($barangay['age_0_19'] ?? 0) + ($barangay['age_20_50'] ?? 0) + ($barangay['age_51_100'] ?? 0);
            
            $pct_0_19 = $total_age > 0 ? round(($barangay['age_0_19']/$total_age)*100, 1) : 0;
            $pct_20_50 = $total_age > 0 ? round(($barangay['age_20_50']/$total_age)*100, 1) : 0;
            $pct_51_100 = $total_age > 0 ? round(($barangay['age_51_100']/$total_age)*100, 1) : 0;
            
            $municipality_class = '';
            if ($barangay['municipality'] == 'Magdalena') $municipality_class = 'badge-magdalena';
            else if ($barangay['municipality'] == 'Liliw') $municipality_class = 'badge-liliw';
            else if ($barangay['municipality'] == 'Majayjay') $municipality_class = 'badge-majayjay';
        ?>
        <div class="barangay-card" data-municipality="<?php echo $barangay['municipality']; ?>" data-name="<?php echo strtolower($barangay['name']); ?>">
            <h4>
                <?php echo $barangay['name']; ?>
                <span class="municipality-badge <?php echo $municipality_class; ?>" style="float: right;">
                    <?php echo $barangay['municipality']; ?>
                </span>
            </h4>
            
            <!-- Single demographic circle with all age groups -->
            <div style="display: flex; flex-direction: column; align-items: center; margin: 15px 0;">
                <!-- Main circle with three segments -->
                <div style="position: relative; width: 100px; height: 100px;">
                    <svg viewBox="0 0 36 36" style="width: 100px; height: 100px; transform: rotate(-90deg);">
                        <!-- Background circle -->
                        <circle cx="18" cy="18" r="15.9155" fill="white" stroke="#e0e0e0" stroke-width="1"/>
                        
                        <!-- 0-19 years segment (Green) -->
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#4CAF50" stroke-width="3"
                            stroke-dasharray="<?php echo $pct_0_19; ?> 100"
                            stroke-dashoffset="25"
                            stroke-linecap="butt"/>
                        
                        <!-- 20-50 years segment (Blue) -->
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#2196F3" stroke-width="3"
                            stroke-dasharray="<?php echo $pct_20_50; ?> 100"
                            stroke-dashoffset="<?php echo 25 - $pct_0_19; ?>"
                            stroke-linecap="butt"/>
                        
                        <!-- 51-100 years segment (Orange) -->
                        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#FF9800" stroke-width="3"
                            stroke-dasharray="<?php echo $pct_51_100; ?> 100"
                            stroke-dashoffset="<?php echo 25 - $pct_0_19 - $pct_20_50; ?>"
                            stroke-linecap="butt"/>
                    </svg>
                    
                    <!-- Center text showing total count -->
                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center;">
                        <div style="font-size: 16px; font-weight: bold; color: #2f3184;">
                            <?php echo number_format($total_age); ?>
                        </div>
                        <div style="font-size: 9px; color: #666;">total</div>
                    </div>
                </div>
                
                <!-- Legend and percentages -->
                <div style="display: flex; gap: 15px; margin-top: 15px; flex-wrap: wrap; justify-content: center;">
                    <div style="display: flex; align-items: center; gap: 5px;">
                        <div style="width: 12px; height: 12px; background: #4CAF50; border-radius: 3px;"></div>
                        <span style="font-size: 11px;">0-19: <strong><?php echo $pct_0_19; ?>%</strong> (<?php echo number_format($barangay['age_0_19'] ?? 0); ?>)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 5px;">
                        <div style="width: 12px; height: 12px; background: #2196F3; border-radius: 3px;"></div>
                        <span style="font-size: 11px;">20-50: <strong><?php echo $pct_20_50; ?>%</strong> (<?php echo number_format($barangay['age_20_50'] ?? 0); ?>)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 5px;">
                        <div style="width: 12px; height: 12px; background: #FF9800; border-radius: 3px;"></div>
                        <span style="font-size: 11px;">51-100: <strong><?php echo $pct_51_100; ?>%</strong> (<?php echo number_format($barangay['age_51_100'] ?? 0); ?>)</span>
                    </div>
                </div>
            </div>
            
            <table style="font-size: 12px; margin-top: 10px; width: 100%;">
                <tr>
                    <td>Male / Female:</td>
                    <td><?php echo number_format($barangay['male_count'] ?? 0); ?> / <?php echo number_format($barangay['female_count'] ?? 0); ?></td>
                </tr>
                <tr>
                    <td>0-19 years:</td>
                    <td><?php echo number_format($barangay['age_0_19'] ?? 0); ?> (<?php echo $pct_0_19; ?>%)</td>
                </tr>
                <tr>
                    <td>20-50 years:</td>
                    <td><?php echo number_format($barangay['age_20_50'] ?? 0); ?> (<?php echo $pct_20_50; ?>%)</td>
                </tr>
                <tr>
                    <td>51-100 years:</td>
                    <td><?php echo number_format($barangay['age_51_100'] ?? 0); ?> (<?php echo $pct_51_100; ?>%)</td>
                </tr>
                <tr style="background: #fff3cd;">
                    <td>Single Parents:</td>
                    <td><strong><?php echo number_format($barangay['single_parents'] ?? 0); ?></strong></td>
                </tr>
            </table>
        </div>
        <?php endforeach; ?>
    </div>
</div>
        
        <!-- Note for users -->
        <div class="card" style="text-align: center; background: #e8f4f8;">
            <p style="font-size: 18px;">
                <?php if (!isLoggedIn()): ?>
                    <a href="/MSWDO/login.php" style="color: #2f3184; font-weight: bold;">Login</a> to access MSWDO services and apply for programs.
                <?php else: ?>
                    Welcome back! Use the navigation menu above to access your dashboard.
                <?php endif; ?>
            </p>
        </div>
    </div>

    <!-- Footer -->
    <div id="gwt-standard-footer"></div>
    
    <!-- Scripts -->
    <script type="text/javascript">
    (function(d, s, id) {
      var js, gjs = d.getElementById('gwt-standard-footer');
      js = d.createElement(s); js.id = id;
      js.src = "//gwhs.i.gov.ph/gwt-footer/footer.js";
      gjs.parentNode.insertBefore(js, gjs);
    }(document, 'script', 'gwt-footer-jsdk'));
    </script>
    
    <!-- Barangay filter function -->
    <script>
    function filterBarangay(municipality) {
        var cards = document.querySelectorAll('.barangay-card');
        
        cards.forEach(card => {
            if (municipality === 'all' || card.dataset.municipality === municipality) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
        
        // Update button active states
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.style.opacity = '0.7';
            btn.style.border = 'none';
        });
        
        if (municipality === 'all') {
            document.getElementById('btn-all').style.opacity = '1';
            document.getElementById('btn-all').style.border = '2px solid white';
        } else if (municipality === 'Magdalena') {
            document.getElementById('btn-mag').style.opacity = '1';
            document.getElementById('btn-mag').style.border = '2px solid white';
        } else if (municipality === 'Liliw') {
            document.getElementById('btn-lil').style.opacity = '1';
            document.getElementById('btn-lil').style.border = '2px solid white';
        } else if (municipality === 'Majayjay') {
            document.getElementById('btn-maj').style.opacity = '1';
            document.getElementById('btn-maj').style.border = '2px solid white';
        }
    }
    
    // Show all by default
    filterBarangay('all');
    </script>

</body>
</html>