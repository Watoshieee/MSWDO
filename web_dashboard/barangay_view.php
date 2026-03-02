<?php
// barangay_view.php - View barangay demographics from approved applications
require_once '../database/auth.php';

$conn = getConnection();

// Get filter parameters
$filter_municipality = isset($_GET['municipality']) ? $_GET['municipality'] : 'all';

// FOR ADMIN: If admin is logged in, force filter to their municipality
if (isLoggedIn() && $_SESSION['role'] == 'admin') {
    $filter_municipality = $_SESSION['municipality'];
}

$filter_barangay = isset($_GET['barangay']) ? $_GET['barangay'] : 'all';

// Get counts per municipality (for display only)
$magdalena_count = $conn->query("SELECT COUNT(*) as count FROM barangays WHERE municipality = 'Magdalena'")->fetch_assoc()['count'];
$liliw_count = $conn->query("SELECT COUNT(*) as count FROM barangays WHERE municipality = 'Liliw'")->fetch_assoc()['count'];
$majayjay_count = $conn->query("SELECT COUNT(*) as count FROM barangays WHERE municipality = 'Majayjay'")->fetch_assoc()['count'];
$total_barangays = $magdalena_count + $liliw_count + $majayjay_count;

// Get pending applications count for admin
$pending_count = 0;
if (isLoggedIn() && $_SESSION['role'] == 'admin') {
    $municipality = $_SESSION['municipality'];
    $result = $conn->query("SELECT COUNT(*) as count FROM applications WHERE municipality = '$municipality' AND status='pending'");
    $pending_count = $result->fetch_assoc()['count'];
}

// Build query for barangay data from approved applications
$query = "SELECT 
            b.municipality,
            b.name,
            COUNT(a.id) as total_households,
            COALESCE(SUM(CASE WHEN a.gender = 'Male' THEN 1 ELSE 0 END), 0) as male_population,
            COALESCE(SUM(CASE WHEN a.gender = 'Female' THEN 1 ELSE 0 END), 0) as female_population,
            COALESCE(SUM(CASE WHEN a.age BETWEEN 0 AND 19 THEN 1 ELSE 0 END), 0) as population_0_19,
            COALESCE(SUM(CASE WHEN a.age BETWEEN 20 AND 50 THEN 1 ELSE 0 END), 0) as population_20_50,
            COALESCE(SUM(CASE WHEN a.age BETWEEN 51 AND 100 THEN 1 ELSE 0 END), 0) as population_51_100,
            COALESCE(SUM(CASE WHEN a.program_type = 'Solo_Parent' THEN 1 ELSE 0 END), 0) as single_parent_count
          FROM barangays b
          LEFT JOIN applications a ON b.name = a.barangay 
              AND a.municipality = b.municipality 
              AND a.status = 'approved'";

if ($filter_municipality != 'all') {
    $query .= " WHERE b.municipality = '$filter_municipality'";
}

$query .= " GROUP BY b.municipality, b.name
            ORDER BY 
                CASE b.municipality
                    WHEN 'Magdalena' THEN 1
                    WHEN 'Liliw' THEN 2
                    WHEN 'Majayjay' THEN 3
                END,
                b.name";

$barangays = $conn->query($query);

// Get statistics from the query results
$stats = [];
$total_male = 0;
$total_female = 0;
$total_0_19 = 0;
$total_20_50 = 0;
$total_51_100 = 0;
$total_single = 0;
$barangay_count = 0;

// Store results in array for later use
$barangay_data = [];
if ($barangays) {
    while($row = $barangays->fetch_assoc()) {
        $barangay_data[] = $row;
        $total_male += $row['male_population'] ?? 0;
        $total_female += $row['female_population'] ?? 0;
        $total_0_19 += $row['population_0_19'] ?? 0;
        $total_20_50 += $row['population_20_50'] ?? 0;
        $total_51_100 += $row['population_51_100'] ?? 0;
        $total_single += $row['single_parent_count'] ?? 0;
        $barangay_count++;
    }
    
    // Reset the data set for later use
    $barangays = $barangay_data;
    $barangays_count = count($barangays);
} else {
    $barangays = [];
    $barangays_count = 0;
}

$stats = [
    'total_barangays' => $barangay_count,
    'total_male' => $total_male,
    'total_female' => $total_female,
    'total_0_19' => $total_0_19,
    'total_20_50' => $total_20_50,
    'total_51_100' => $total_51_100,
    'total_single_parents' => $total_single
];

// Get current user for navigation
$current_user = isLoggedIn() ? getCurrentUser() : null;

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay View - MSWDO</title>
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
        .stat-card h3 { color: #666; font-size: 14px; margin-bottom: 5px; }
        .stat-card .number { font-size: 28px; font-weight: bold; color: #2f3184; }
        .stat-card .small { font-size: 14px; color: #666; }
        
        .filters {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
            font-size: 13px;
        }
        .filter-group select, .filter-group input {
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
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        
        .barangay-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .barangay-card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transition: transform 0.2s;
        }
        .barangay-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }
        .barangay-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #2f3184;
        }
        .barangay-header h3 {
            color: #2f3184;
            font-size: 18px;
        }
        .municipality-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            color: white;
        }
        .badge-magdalena { background: #4CAF50; }
        .badge-liliw { background: #2196F3; }
        .badge-majayjay { background: #FF9800; }
        
        .demographic-bar {
            display: flex;
            height: 25px;
            margin: 15px 0;
            border-radius: 5px;
            overflow: hidden;
        }
        .bar-segment {
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 11px;
            font-weight: bold;
        }
        .bar-0-19 { background: #4CAF50; }
        .bar-20-50 { background: #2196F3; }
        .bar-51-100 { background: #FF9800; }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 15px;
        }
        .info-item {
            padding: 8px;
            background: #f8f9fa;
            border-radius: 4px;
        }
        .info-label {
            font-size: 11px;
            color: #666;
            text-transform: uppercase;
        }
        .info-value {
            font-size: 16px;
            font-weight: bold;
            color: #2f3184;
        }
        .info-value small {
            font-size: 11px;
            color: #666;
            font-weight: normal;
        }
        
        .single-parent-highlight {
            grid-column: span 2;
            background: #fff3cd;
            border: 1px solid #ffeeba;
            padding: 10px;
            border-radius: 4px;
            text-align: center;
        }
        
        .summary-table {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            overflow-x: auto;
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
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        tr:hover { background: #f5f5f5; }
        
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #666;
            background: white;
            border-radius: 8px;
        }
        .empty-state i { font-size: 48px; margin-bottom: 10px; display: block; }
        
        .admin-only {
            background: #e8f4f8;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 10px;
            font-size: 14px;
        }
    </style>
</head>
<body>

    <!-- Header with Login Button -->
    <div class="header">
        <h1><a href="../index.php">MSWDO Barangay Demographic</a></h1>
        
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
        <a href="../index.php">Dashboard</a>
        <a href="analysis.php">Comparative Analysis</a>
        
        <?php if (isLoggedIn()): ?>
            <?php if ($_SESSION['role'] == 'super_admin'): ?>
                <a href="super_admin_dashboard.php">Data Management</a>
                <a href="user_management.php">User Management</a>
                <a href="barangay_view.php" class="active">Barangay View</a>
                
            <?php elseif ($_SESSION['role'] == 'admin'): ?>
                <a href="applications.php">Applications 
                    <?php if ($pending_count > 0): ?>
                        <span class="badge badge-warning"><?php echo $pending_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="barangay_view.php" class="active">Barangay View</a>
                <a href="reports.php">Reports</a>

            <?php elseif ($_SESSION['role'] == 'user'): ?>
                <a href="user_dashboard.php">My Dashboard</a>
                <a href="apply.php">Apply for Programs</a>
                <a href="my_applications.php">My Applications</a>
                <a href="barangay_view.php" class="active">Barangay View</a>
            <?php endif; ?>
        <?php else: ?>
            <a href="barangay_view.php" class="active">Barangay View</a>
        <?php endif; ?>
    </div>
    
    <div class="container">
        
        <!-- Statistics Overview -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>
                    <?php if ($filter_municipality != 'all'): ?>
                        <?php echo $filter_municipality; ?> Barangays
                    <?php else: ?>
                        Total Barangays
                    <?php endif; ?>
                </h3>
                <div class="number"><?php echo number_format($stats['total_barangays'] ?? 0); ?></div>
                <?php if ($filter_municipality == 'all'): ?>
                <div class="small">
                    <span style="color: #4CAF50;">Mag: <?php echo $magdalena_count; ?></span> | 
                    <span style="color: #2196F3;">Lil: <?php echo $liliw_count; ?></span> | 
                    <span style="color: #FF9800;">Maj: <?php echo $majayjay_count; ?></span>
                </div>
                <?php endif; ?>
            </div>
            <div class="stat-card">
                <h3>Total Population</h3>
                <div class="number"><?php echo number_format(($stats['total_male'] ?? 0) + ($stats['total_female'] ?? 0)); ?></div>
                <div class="small">Male: <?php echo number_format($stats['total_male'] ?? 0); ?> | Female: <?php echo number_format($stats['total_female'] ?? 0); ?></div>
            </div>
            <div class="stat-card">
                <h3>Youth (0-19)</h3>
                <div class="number"><?php echo number_format($stats['total_0_19'] ?? 0); ?></div>
                <?php 
                $total_all = ($stats['total_0_19'] ?? 0) + ($stats['total_20_50'] ?? 0) + ($stats['total_51_100'] ?? 0);
                $pct = $total_all > 0 ? round(($stats['total_0_19'] ?? 0) / $total_all * 100, 1) : 0;
                ?>
                <div class="small"><?php echo $pct; ?>% of population</div>
            </div>
            <div class="stat-card">
                <h3>Single Parents</h3>
                <div class="number"><?php echo number_format($stats['total_single_parents'] ?? 0); ?></div>
            </div>
        </div>
        
        <!-- Filters -->
        <?php if (!isLoggedIn() || $_SESSION['role'] != 'admin'): ?>
        <div class="filters">
            <form method="GET" style="display: contents; width: 100%;">
                <div class="filter-group">
                    <label>Filter by Municipality</label>
                    <select name="municipality" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter_municipality == 'all' ? 'selected' : ''; ?>>All Municipalities</option>
                        <option value="Magdalena" <?php echo $filter_municipality == 'Magdalena' ? 'selected' : ''; ?>>Magdalena (<?php echo $magdalena_count; ?>)</option>
                        <option value="Liliw" <?php echo $filter_municipality == 'Liliw' ? 'selected' : ''; ?>>Liliw (<?php echo $liliw_count; ?>)</option>
                        <option value="Majayjay" <?php echo $filter_municipality == 'Majayjay' ? 'selected' : ''; ?>>Majayjay (<?php echo $majayjay_count; ?>)</option>
                    </select>
                </div>
                
                <?php if ($filter_municipality != 'all'): ?>
                <div class="filter-group">
                    <label>Quick Search Barangay</label>
                    <input type="text" id="barangaySearch" placeholder="Type to filter..." style="padding: 8px;">
                </div>
                <?php endif; ?>
                
                <div style="display: flex; gap: 10px;">
                    <a href="barangay_view.php" class="btn btn-warning">Clear Filter</a>
                    <?php if (isLoggedIn() && $_SESSION['role'] == 'super_admin'): ?>
                        <a href="super_admin_dashboard.php#barangay" class="btn btn-success">Edit Barangay Data</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <?php else: ?>
            <div class="filters">
                <div class="filter-group" style="flex: 2;">
                    <label>Search Barangay in <?php echo $_SESSION['municipality']; ?></label>
                    <input type="text" id="barangaySearch" placeholder="Type barangay name..." style="padding: 8px; width: 100%;">
                </div>
                <div style="display: flex; gap: 10px;">
                    <a href="barangay_view.php" class="btn btn-warning">Reset</a>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Summary Table -->
        <div class="summary-table">
            <h2 style="margin-bottom: 20px; color: #2f3184;">📋 Barangay Summary Table</h2>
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
                    foreach($barangays as $b): 
                        $total_pop = ($b['male_population'] ?? 0) + ($b['female_population'] ?? 0);
                        
                        $badge_class = '';
                        if ($b['municipality'] == 'Magdalena') {
                            $badge_class = 'badge-magdalena';
                        } elseif ($b['municipality'] == 'Liliw') {
                            $badge_class = 'badge-liliw';
                        } else {
                            $badge_class = 'badge-majayjay';
                        }
                    ?>
                    <tr>
                        <td>
                            <span class="municipality-badge <?php echo $badge_class; ?>">
                                <?php echo $b['municipality']; ?>
                            </span>
                        </td>
                        <td><strong><?php echo $b['name']; ?></strong></td>
                        <td><?php echo number_format($total_pop); ?></td>
                        <td><?php echo number_format($b['male_population'] ?? 0); ?></td>
                        <td><?php echo number_format($b['female_population'] ?? 0); ?></td>
                        <td><?php echo number_format($b['population_0_19'] ?? 0); ?></td>
                        <td><?php echo number_format($b['population_20_50'] ?? 0); ?></td>
                        <td><?php echo number_format($b['population_51_100'] ?? 0); ?></td>
                        <td><strong><?php echo number_format($b['single_parent_count'] ?? 0); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Barangay Cards Grid -->
        <h2 style="color: #2f3184; margin: 30px 0 20px 0;">🏘️ Barangay Demographics</h2>
        
        <div class="barangay-grid" id="barangayGrid">
            <?php 
            foreach($barangays as $barangay): 
                $total_pop = ($barangay['male_population'] ?? 0) + ($barangay['female_population'] ?? 0);
                $total_age = ($barangay['population_0_19'] ?? 0) + ($barangay['population_20_50'] ?? 0) + ($barangay['population_51_100'] ?? 0);
                
                $pct_0_19 = $total_age > 0 ? round(($barangay['population_0_19']/$total_age)*100, 1) : 0;
                $pct_20_50 = $total_age > 0 ? round(($barangay['population_20_50']/$total_age)*100, 1) : 0;
                $pct_51_100 = $total_age > 0 ? round(($barangay['population_51_100']/$total_age)*100, 1) : 0;
                
                $municipality_class = $barangay['municipality'] == 'Magdalena' ? 'badge-magdalena' : 
                                    ($barangay['municipality'] == 'Liliw' ? 'badge-liliw' : 'badge-majayjay');
            ?>
            <div class="barangay-card" data-municipality="<?php echo $barangay['municipality']; ?>" data-name="<?php echo strtolower($barangay['name']); ?>">
                <div class="barangay-header">
                    <h3><?php echo $barangay['name']; ?></h3>
                    <span class="municipality-badge <?php echo $municipality_class; ?>">
                        <?php echo $barangay['municipality']; ?>
                    </span>
                </div>
                
                <div class="demographic-bar">
                    <div class="bar-segment bar-0-19" style="width: <?php echo $pct_0_19; ?>%;"><?php echo $pct_0_19; ?>%</div>
                    <div class="bar-segment bar-20-50" style="width: <?php echo $pct_20_50; ?>%;"><?php echo $pct_20_50; ?>%</div>
                    <div class="bar-segment bar-51-100" style="width: <?php echo $pct_51_100; ?>%;"><?php echo $pct_51_100; ?>%</div>
                </div>
                
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Total Population</div>
                        <div class="info-value"><?php echo number_format($total_pop); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Est. Households</div>
                        <div class="info-value"><?php echo number_format(round($total_pop/4)); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Male</div>
                        <div class="info-value"><?php echo number_format($barangay['male_population'] ?? 0); ?> <small>(<?php echo $total_pop > 0 ? round(($barangay['male_population']/$total_pop)*100, 1) : 0; ?>%)</small></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Female</div>
                        <div class="info-value"><?php echo number_format($barangay['female_population'] ?? 0); ?> <small>(<?php echo $total_pop > 0 ? round(($barangay['female_population']/$total_pop)*100, 1) : 0; ?>%)</small></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">0-19 Years</div>
                        <div class="info-value"><?php echo number_format($barangay['population_0_19'] ?? 0); ?> <small>(<?php echo $pct_0_19; ?>%)</small></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">20-50 Years</div>
                        <div class="info-value"><?php echo number_format($barangay['population_20_50'] ?? 0); ?> <small>(<?php echo $pct_20_50; ?>%)</small></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">51-100 Years</div>
                        <div class="info-value"><?php echo number_format($barangay['population_51_100'] ?? 0); ?> <small>(<?php echo $pct_51_100; ?>%)</small></div>
                    </div>
                    <div class="single-parent-highlight">
                        <div class="info-label">Single Parents</div>
                        <div class="info-value" style="color: #dc3545;"><?php echo number_format($barangay['single_parent_count'] ?? 0); ?></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (empty($barangays)): ?>
        <div class="empty-state">
            <i>📭</i>
            <h3>No barangays found</h3>
            <p>Try adjusting your filters.</p>
        </div>
        <?php endif; ?>
        
    </div>
    
    <script>
    const searchInput = document.getElementById('barangaySearch');
    if (searchInput) {
        searchInput.addEventListener('keyup', function() {
            const searchTerm = this.value.toLowerCase();
            const cards = document.querySelectorAll('.barangay-card');
            
            cards.forEach(card => {
                const name = card.getAttribute('data-name');
                if (name.includes(searchTerm)) {
                    card.style.display = '';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }
    </script>
</body>
</html>