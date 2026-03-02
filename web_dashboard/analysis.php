<?php
// analysis.php - Comparative Analysis with real-time approved applications data
require_once '../database/auth.php';

$conn = getConnection();

// Get municipal data from municipalities table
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

// Get barangay counts per municipality
$barangay_counts = [];
$counts = $conn->query("SELECT municipality, COUNT(*) as count FROM barangays GROUP BY municipality");
while ($row = $counts->fetch_assoc()) {
    $barangay_counts[$row['municipality']] = $row['count'];
}

// Get pending applications count for admin
$pending_count = 0;
if (isLoggedIn() && isset($_SESSION['role']) && $_SESSION['role'] == 'admin' && isset($_SESSION['municipality'])) {
    $municipality = $_SESSION['municipality'];
    $result = $conn->query("SELECT COUNT(*) as count FROM applications WHERE municipality = '$municipality' AND status='pending'");
    if ($result) {
        $pending_count = $result->fetch_assoc()['count'];
    }
}

$conn->close();

// Get current user for navigation
$current_user = isLoggedIn() ? getCurrentUser() : null;

// Calculate totals for approved applications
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
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comparative Analysis - MSWDO</title>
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
        .nav a:hover {
            background: #4CAF50;
        }
        .nav a.active {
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
            margin: 20px 0 10px 0;
        }
        
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 10px; 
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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
        .stat-card h3 { color: #666; font-size: 14px; margin-bottom: 5px; }
        .stat-card .number { font-size: 28px; font-weight: bold; color: #2f3184; }
        
        .comparison-highlight { 
            background: #e8f4f8; 
            font-weight: bold; 
        }
        .positive { color: #28a745; }
        .negative { color: #dc3545; }
        
        .insight-box { 
            background: #fff3cd; 
            border-left: 4px solid #ffc107; 
            padding: 15px; 
            margin: 20px 0; 
        }
        
        .row { display: flex; flex-wrap: wrap; margin: 0 -10px; }
        .col { flex: 1; padding: 0 10px; min-width: 300px; }
        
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
        
        /* Circle styles */
        .demographic-circle-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin: 20px 0;
        }
        .circle-chart {
            position: relative;
            width: 150px;
            height: 150px;
        }
        .circle-center {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
        }
        .circle-center .number {
            font-size: 24px;
            font-weight: bold;
            color: #2f3184;
        }
        .circle-center .label {
            font-size: 11px;
            color: #666;
        }
        .circle-legend {
            display: flex;
            gap: 20px;
            margin-top: 20px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .legend-color {
            width: 15px;
            height: 15px;
            border-radius: 3px;
        }
        .legend-text {
            font-size: 13px;
        }
        
        .badge-magdalena { background: #4CAF50; }
        .badge-liliw { background: #2196F3; }
        .badge-majayjay { background: #FF9800; }
    </style>
</head>
<body>

    <!-- Header with Login Button -->
    <div class="header">
        <h1><a href="../index.php">MSWDO Socio-Economic Analysis System</a></h1>
        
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
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        <?php else: ?>
            <a href="../login.php" class="login-btn">Login</a>
        <?php endif; ?>
    </div>

    <!-- Navigation -->
    <div class="nav">
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="analysis.php" class="active">Comparative Analysis</a>
        
        <?php if (isLoggedIn()): ?>
            <?php if ($_SESSION['role'] == 'super_admin'): ?>
                <a href="super_admin_dashboard.php">Data Management</a>
                <a href="user_management.php">User Management</a>
                
            <?php elseif ($_SESSION['role'] == 'admin'): ?>
                <a href="applications.php">Applications 
                    <?php if ($pending_count > 0): ?>
                        <span class="badge badge-warning"><?php echo $pending_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="barangay_view.php">Barangay View</a>
                <a href="reports.php">Reports</a>
                
            <?php elseif ($_SESSION['role'] == 'user'): ?>
                <a href="user_dashboard.php">My Dashboard</a>
                <a href="apply.php">Apply for Programs</a>
                <a href="my_applications.php">My Applications</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <div class="container">
        
        <!-- Key Statistics with Approved Applications -->
        <div class="stats-grid">
            <?php 
            $total_pop_all = 0;
            $total_approved_all_municipalities = 0;
            
            foreach ($municipal_data as $name => $data): 
                $male_pop = isset($data['male_population']) ? $data['male_population'] : 0;
                $female_pop = isset($data['female_population']) ? $data['female_population'] : 0;
                $total_pop = $male_pop + $female_pop;
                $total_pop_all += $total_pop;
                
                $approved = isset($approved_data[$name]) ? $approved_data[$name] : [];
                $approved_count = isset($approved['total_approved_applications']) ? $approved['total_approved_applications'] : 0;
                $total_approved_all_municipalities += $approved_count;
                
                $coverage_rate = $total_pop > 0 ? round(($approved_count / $total_pop) * 100, 1) : 0;
                $barangay_count = isset($barangay_counts[$name]) ? $barangay_counts[$name] : 0;
                $total_households = isset($data['total_households']) ? $data['total_households'] : 0;
            ?>
            <div class="stat-card">
                <h3><?php echo htmlspecialchars($name); ?></h3>
                <div class="number"><?php echo number_format($total_pop); ?></div>
                <div>Total Population</div>
                
                <div style="font-size: 12px; margin-top: 5px; color: #666;">
                    <span style="color: #4CAF50;">♂ Male: <?php echo number_format($male_pop); ?></span> | 
                    <span style="color: #FF9800;">♀ Female: <?php echo number_format($female_pop); ?></span>
                </div>
                
                <hr>
                
                <div style="text-align: left;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
                        <span>🏠 Households:</span>
                        <span style="font-weight: bold;"><?php echo number_format($total_households); ?></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 3px;">
                        <span>📍 Barangays:</span>
                        <span style="font-weight: bold;"><?php echo number_format($barangay_count); ?></span>
                    </div>
                
                </div>
            </div>
            <?php endforeach; ?>
            
            <!-- Total Summary Card -->
            <div class="stat-card" style="border-left-color: #28a745; background: #f0f7f0;">
                <h3>TOTAL ALL MUNICIPALITIES</h3>
                <div class="number"><?php echo number_format($total_pop_all); ?></div>
                <div>Combined Population</div>
                
                <?php
                $total_male_all_pop = 0;
                $total_female_all_pop = 0;
                foreach ($municipal_data as $data) {
                    $total_male_all_pop += isset($data['male_population']) ? $data['male_population'] : 0;
                    $total_female_all_pop += isset($data['female_population']) ? $data['female_population'] : 0;
                }
                ?>
                <div style="font-size: 12px; margin-top: 5px; color: #666;">
                    <span style="color: #4CAF50;">♂ Total Male: <?php echo number_format($total_male_all_pop); ?></span> | 
                    <span style="color: #FF9800;">♀ Total Female: <?php echo number_format($total_female_all_pop); ?></span>
                </div>
                
                <hr>
                
                <div style="text-align: left;">
                
                    
                    <?php
                    $total_households_all = 0;
                    foreach ($municipal_data as $data) {
                        $total_households_all += isset($data['total_households']) ? $data['total_households'] : 0;
                    }
                    ?>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                        <span>🏠 Total Households:</span>
                        <span style="font-weight: bold;"><?php echo number_format($total_households_all); ?></span>
                    </div>
                    
                    <?php
                    $total_barangays_all = array_sum($barangay_counts);
                    ?>
                    <div style="display: flex; justify-content: space-between;">
                        <span>📍 Total Barangays:</span>
                        <span style="font-weight: bold;"><?php echo number_format($total_barangays_all); ?></span>
                    </div>
                </div>
                
                <?php
                $overall_coverage = $total_pop_all > 0 ? round(($total_approved_all_municipalities / $total_pop_all) * 100, 1) : 0;
                ?>
                
            </div>
        </div>
        
        <!-- Municipal Comparison Table with Approved Applications -->
        <div class="card">
            <h2>📊 Municipal Comparison Summary</h2>
            
            <table>
                <thead>
                    <tr>
                        <th>Indicator</th>
                        <th>Magdalena</th>
                        <th>Liliw</th>
                        <th>Majayjay</th>
                        <th>Total/Average</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Total Population (Census) -->
                    <tr class="comparison-highlight">
                        <td><strong>Total Population (Census)</strong></td>
                        <?php 
                        $total_pop_census = 0;
                        foreach(['Magdalena', 'Liliw', 'Majayjay'] as $mun): 
                            $male_pop = isset($municipal_data[$mun]['male_population']) ? $municipal_data[$mun]['male_population'] : 0;
                            $female_pop = isset($municipal_data[$mun]['female_population']) ? $municipal_data[$mun]['female_population'] : 0;
                            $pop = $male_pop + $female_pop;
                            $total_pop_census += $pop;
                        ?>
                        <td><?php echo number_format($pop); ?></td>
                        <?php endforeach; ?>
                        <td><strong><?php echo number_format($total_pop_census); ?></strong></td>
                    </tr>
                    
                
                    
                    <!-- Approved Male Applicants -->
                    <tr>
                        <td>👨 Male Applicants</td>
                        <?php 
                        $total_male_apps = 0;
                        foreach(['Magdalena', 'Liliw', 'Majayjay'] as $mun): 
                            $male_apps = isset($approved_data[$mun]['total_male']) ? $approved_data[$mun]['total_male'] : 0;
                            $total_male_apps += $male_apps;
                        ?>
                        <td><?php echo number_format($male_apps); ?></td>
                        <?php endforeach; ?>
                        <td><?php echo number_format($total_male_apps); ?></td>
                    </tr>
                    
                    <!-- Approved Female Applicants -->
                    <tr>
                        <td>👩 Female Applicants</td>
                        <?php 
                        $total_female_apps = 0;
                        foreach(['Magdalena', 'Liliw', 'Majayjay'] as $mun): 
                            $female_apps = isset($approved_data[$mun]['total_female']) ? $approved_data[$mun]['total_female'] : 0;
                            $total_female_apps += $female_apps;
                        ?>
                        <td><?php echo number_format($female_apps); ?></td>
                        <?php endforeach; ?>
                        <td><?php echo number_format($total_female_apps); ?></td>
                    </tr>
                    
                    <!-- Total Households -->
                    <tr>
                        <td><strong>🏠 Total Households</strong></td>
                        <?php 
                        $total_households = 0;
                        foreach(['Magdalena', 'Liliw', 'Majayjay'] as $mun): 
                            $households = isset($municipal_data[$mun]['total_households']) ? $municipal_data[$mun]['total_households'] : 0;
                            $total_households += $households;
                        ?>
                        <td><?php echo number_format($households); ?></td>
                        <?php endforeach; ?>
                        <td><strong><?php echo number_format($total_households); ?></strong></td>
                    </tr>
                    
                    
                    
                    <!-- Single Parents from Approved -->
                    <tr style="background: #fff3cd;">
                        <td><strong>👪 Single Parents</strong></td>
                        <?php 
                        $total_single_parents = 0;
                        foreach(['Magdalena', 'Liliw', 'Majayjay'] as $mun): 
                            $single = isset($approved_data[$mun]['single_parents']) ? $approved_data[$mun]['single_parents'] : 0;
                            $total_single_parents += $single;
                        ?>
                        <td><strong><?php echo number_format($single); ?></strong></td>
                        <?php endforeach; ?>
                        <td><strong><?php echo number_format($total_single_parents); ?></strong></td>
                    </tr>
                    
                    <!-- Age Demographics Header -->
                    <tr>
                        <td colspan="5" style="background: #e0e0e0; font-weight: bold; text-align: center;">Age Demographics</td>
                    </tr>
                    
                    <!-- Age 0-19 -->
                    <tr>
                        <td>🧒 Age 0-19 (Youth)</td>
                        <?php 
                        $total_age_0_19 = 0;
                        foreach(['Magdalena', 'Liliw', 'Majayjay'] as $mun): 
                            $age_0_19 = isset($approved_data[$mun]['age_0_19']) ? $approved_data[$mun]['age_0_19'] : 0;
                            $total_age_0_19 += $age_0_19;
                        ?>
                        <td><?php echo number_format($age_0_19); ?></td>
                        <?php endforeach; ?>
                        <td><?php echo number_format($total_age_0_19); ?></td>
                    </tr>
                    
                    <!-- Age 20-50 -->
                    <tr>
                        <td>👨 Age 20-50 (Working Age)</td>
                        <?php 
                        $total_age_20_50 = 0;
                        foreach(['Magdalena', 'Liliw', 'Majayjay'] as $mun): 
                            $age_20_50 = isset($approved_data[$mun]['age_20_50']) ? $approved_data[$mun]['age_20_50'] : 0;
                            $total_age_20_50 += $age_20_50;
                        ?>
                        <td><?php echo number_format($age_20_50); ?></td>
                        <?php endforeach; ?>
                        <td><?php echo number_format($total_age_20_50); ?></td>
                    </tr>
                    
                    <!-- Age 51-100 -->
                    <tr>
                        <td>👵 Age 51-100 (Senior)</td>
                        <?php 
                        $total_age_51_100 = 0;
                        foreach(['Magdalena', 'Liliw', 'Majayjay'] as $mun): 
                            $age_51_100 = isset($approved_data[$mun]['age_51_100']) ? $approved_data[$mun]['age_51_100'] : 0;
                            $total_age_51_100 += $age_51_100;
                        ?>
                        <td><?php echo number_format($age_51_100); ?></td>
                        <?php endforeach; ?>
                        <td><?php echo number_format($total_age_51_100); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Social Welfare Programs Comparison from Approved Applications -->
        <div class="card">
            <h2>📋 Program Beneficiaries </h2>
            
            <?php
            // Program data
            $program_fields = [
                'total_4ps' => '4Ps (Pantawid Pamilya)',
                'total_senior' => 'Senior Citizen Pension',
                'total_pwd' => 'PWD Assistance',
                'total_aics' => 'AICS',
                'total_slp' => 'Sustainable Livelihood Program',
                'total_esa' => 'Emergency Shelter Assistance',
                'total_solo_parent' => 'Solo Parent Assistance'
            ];
            
            $grand_total = 0;
            $municipal_totals = ['Magdalena' => 0, 'Liliw' => 0, 'Majayjay' => 0];
            $program_data = [];
            
            foreach ($program_fields as $field => $label):
                $mag = isset($approved_data['Magdalena'][$field]) ? $approved_data['Magdalena'][$field] : 0;
                $liliw = isset($approved_data['Liliw'][$field]) ? $approved_data['Liliw'][$field] : 0;
                $maj = isset($approved_data['Majayjay'][$field]) ? $approved_data['Majayjay'][$field] : 0;
                $total = $mag + $liliw + $maj;
                
                $municipal_totals['Magdalena'] += $mag;
                $municipal_totals['Liliw'] += $liliw;
                $municipal_totals['Majayjay'] += $maj;
                $grand_total += $total;
                
                $program_data[] = [
                    'label' => $label,
                    'mag' => $mag,
                    'liliw' => $liliw,
                    'maj' => $maj,
                    'total' => $total
                ];
            endforeach;
            ?>
            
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
                    <?php foreach ($program_data as $program): ?>
                    <tr>
                        <td><strong><?php echo $program['label']; ?></strong></td>
                        <td><?php echo number_format($program['mag']); ?></td>
                        <td><?php echo number_format($program['liliw']); ?></td>
                        <td><?php echo number_format($program['maj']); ?></td>
                        <td><strong><?php echo number_format($program['total']); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    
                    <!-- Summary Row -->
                    <tr style="font-weight: bold; background: #e8f4f8;">
                        <td>TOTAL BENEFICIARIES</td>
                        <td><?php echo number_format($municipal_totals['Magdalena']); ?></td>
                        <td><?php echo number_format($municipal_totals['Liliw']); ?></td>
                        <td><?php echo number_format($municipal_totals['Majayjay']); ?></td>
                        <td><?php echo number_format($grand_total); ?></td>
                    </tr>
                    
                    <!-- Percentage of Total Population -->
                    <tr style="background: #f0f0f0; font-size: 12px;">
                        <td><strong>% of Municipal Population</strong></td>
                        <?php 
                        foreach(['Magdalena', 'Liliw', 'Majayjay'] as $mun):
                            $male_pop = isset($municipal_data[$mun]['male_population']) ? $municipal_data[$mun]['male_population'] : 0;
                            $female_pop = isset($municipal_data[$mun]['female_population']) ? $municipal_data[$mun]['female_population'] : 0;
                            $total_pop_mun = $male_pop + $female_pop;
                            
                            $mun_total = $municipal_totals[$mun];
                            $percentage = $total_pop_mun > 0 ? round(($mun_total / $total_pop_mun) * 100, 1) : 0;
                        ?>
                        <td><?php echo $percentage; ?>%</td>
                        <?php endforeach; ?>
                        <td><?php echo $total_pop_census > 0 ? round(($grand_total / $total_pop_census) * 100, 1) : 0; ?>%</td>
                    </tr>
                </tbody>
            </table>
            
            <!-- Summary Cards -->
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-top: 20px;">
                <div style="background: #e8f4f8; padding: 10px; border-radius: 5px; text-align: center;">
                    <div style="font-size: 12px; color: #666;">Magdalena</div>
                    <div style="font-size: 20px; font-weight: bold; color: #4CAF50;"><?php echo number_format($municipal_totals['Magdalena']); ?></div>
                    <div style="font-size: 11px;">beneficiaries</div>
                </div>
                <div style="background: #e8f4f8; padding: 10px; border-radius: 5px; text-align: center;">
                    <div style="font-size: 12px; color: #666;">Liliw</div>
                    <div style="font-size: 20px; font-weight: bold; color: #2196F3;"><?php echo number_format($municipal_totals['Liliw']); ?></div>
                    <div style="font-size: 11px;">beneficiaries</div>
                </div>
                <div style="background: #e8f4f8; padding: 10px; border-radius: 5px; text-align: center;">
                    <div style="font-size: 12px; color: #666;">Majayjay</div>
                    <div style="font-size: 20px; font-weight: bold; color: #FF9800;"><?php echo number_format($municipal_totals['Majayjay']); ?></div>
                    <div style="font-size: 11px;">beneficiaries</div>
                </div>
                <div style="background: #2f3184; padding: 10px; border-radius: 5px; text-align: center; color: white;">
                    <div style="font-size: 12px;">TOTAL</div>
                    <div style="font-size: 20px; font-weight: bold;"><?php echo number_format($grand_total); ?></div>
                    <div style="font-size: 11px;">beneficiaries</div>
                </div>
            </div>
        </div>
        
        <!-- Age Distribution from Approved Applications with Circle Charts -->
        <div class="card">
            <h2>📊 Applicant Age Distribution </h2>
            
            <div class="row">
                <?php foreach (['Magdalena', 'Liliw', 'Majayjay'] as $municipality): 
                    $approved = $approved_data[$municipality] ?? [];
                    $age_0_19 = $approved['age_0_19'] ?? 0;
                    $age_20_50 = $approved['age_20_50'] ?? 0;
                    $age_51_100 = $approved['age_51_100'] ?? 0;
                    $total_age = $age_0_19 + $age_20_50 + $age_51_100;
                    
                    $pct_0_19 = $total_age > 0 ? round(($age_0_19/$total_age)*100, 1) : 0;
                    $pct_20_50 = $total_age > 0 ? round(($age_20_50/$total_age)*100, 1) : 0;
                    $pct_51_100 = $total_age > 0 ? round(($age_51_100/$total_age)*100, 1) : 0;
                ?>
                <div class="col">
                    <h3><?php echo $municipality; ?></h3>
                    
                    <?php if ($total_age > 0): ?>
                    <!-- Single demographic circle with all age groups -->
                    <div class="demographic-circle-container">
                        <!-- Main circle with three segments -->
                        <div class="circle-chart">
                            <svg viewBox="0 0 36 36" style="width: 150px; height: 150px; transform: rotate(-90deg);">
                                <!-- Background circle -->
                                <circle cx="18" cy="18" r="15.9155" fill="white" stroke="#e0e0e0" stroke-width="1.5"/>
                                
                                <!-- 0-19 years segment (Green) -->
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
                            <div class="circle-center">
                                <div class="number"><?php echo number_format($total_age); ?></div>
                                <div class="label">applicants</div>
                            </div>
                        </div>
                        
                        <!-- Legend and percentages -->
                        <div class="circle-legend">
                            <div class="legend-item">
                                <div class="legend-color" style="background: #4CAF50;"></div>
                                <span class="legend-text">0-19: <strong><?php echo $pct_0_19; ?>%</strong> (<?php echo number_format($age_0_19); ?>)</span>
                            </div>
                            <div class="legend-item">
                                <div class="legend-color" style="background: #2196F3;"></div>
                                <span class="legend-text">20-50: <strong><?php echo $pct_20_50; ?>%</strong> (<?php echo number_format($age_20_50); ?>)</span>
                            </div>
                            <div class="legend-item">
                                <div class="legend-color" style="background: #FF9800;"></div>
                                <span class="legend-text">51-100: <strong><?php echo $pct_51_100; ?>%</strong> (<?php echo number_format($age_51_100); ?>)</span>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 20px; color: #999; font-style: italic;">
                            No approved applications yet
                        </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Insights and Analysis based on Approved Applications -->
        <div class="card">
            <h2>💡 Key Insights from Approved Applications</h2>
            
            <?php
            // Find municipality with most approved applications
            $most_approved = '';
            $most_approved_count = 0;
            foreach($approved_data as $mun => $data) {
                $count = $data['total_approved_applications'] ?? 0;
                if ($count > $most_approved_count) {
                    $most_approved_count = $count;
                    $most_approved = $mun;
                }
            }
            
            // Find municipality with most 4Ps beneficiaries
            $most_4ps = '';
            $most_4ps_count = 0;
            foreach($approved_data as $mun => $data) {
                $count = $data['total_4ps'] ?? 0;
                if ($count > $most_4ps_count) {
                    $most_4ps_count = $count;
                    $most_4ps = $mun;
                }
            }
            
            // Find municipality with most single parents
            $most_single = '';
            $most_single_count = 0;
            foreach($approved_data as $mun => $data) {
                $count = $data['single_parents'] ?? 0;
                if ($count > $most_single_count) {
                    $most_single_count = $count;
                    $most_single = $mun;
                }
            }
            ?>
            
            <div class="insight-box">
                <p><strong>🏛️ Most Approved Applications:</strong> <?php echo $most_approved ?: 'N/A'; ?> with <?php echo number_format($most_approved_count); ?> approved applicants</p>
                <p><strong>👪 Most Single Parents:</strong> <?php echo $most_single ?: 'N/A'; ?> with <?php echo number_format($most_single_count); ?> single parents approved</p>
                <p><strong>👨‍👩‍👧 Most 4Ps Beneficiaries:</strong> <?php echo $most_4ps ?: 'N/A'; ?> with <?php echo number_format($most_4ps_count); ?> approved 4Ps beneficiaries</p>
                <p><strong>📊 Total Beneficiaries:</strong> <?php echo number_format($grand_total); ?> across all programs</p>
                <p><strong>📈 Program Coverage Rate:</strong> <?php echo $total_pop_all > 0 ? round(($total_approved_all_municipalities / $total_pop_all) * 100, 2) : 0; ?>% of total population</p>
            </div>
            
            <h3>Recommendations based on Approved Applications:</h3>
            <ul style="margin-left: 20px;">
                <li>Focus on youth programs in areas with high 0-19 applicant population</li>
                <li>Strengthen senior citizen support in municipalities with aging applicants</li>
                <li>Allocate more resources to <?php echo $most_single ?: 'municipalities'; ?> for single parent assistance programs</li>
                <li>Consider expanding 4Ps coverage in municipalities with lower beneficiary rates</li>
                <li>Fast-track processing in municipalities with lower approval rates</li>
            </ul>
        </div>
        
    </div>
</body>
</html>