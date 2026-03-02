<?php
// super_admin_dashboard.php - COMPLETE with ADD functions
require_once '../database/auth.php';
if (!isLoggedIn() || $_SESSION['role'] != 'super_admin') {
    header('Location: ../index.php');
    exit();
}
// ... rest of the code remains the same

$conn = getConnection();
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // ===== ADD NEW MUNICIPAL DATA =====
    if (isset($_POST['add_municipal'])) {
        $municipality = $_POST['municipality'];
        $total_households = $_POST['total_households'];
        $male = $_POST['male'];
        $female = $_POST['female'];
        $age_0_19 = $_POST['age_0_19'];
        $age_20_50 = $_POST['age_20_50'];
        $age_51_100 = $_POST['age_51_100'];
        $single_parent = $_POST['single_parent'];
        
        // Check if municipality already exists
        $check = $conn->query("SELECT id FROM municipalities WHERE name = '$municipality'");
        if ($check->num_rows > 0) {
            // Update existing
            $sql = "UPDATE municipalities SET 
                    total_households = ?, male_population = ?, female_population = ?,
                    population_0_19 = ?, population_20_50 = ?, population_51_100 = ?,
                    single_parent_count = ?
                    WHERE name = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiiiiiis", $total_households, $male, $female, $age_0_19, 
                             $age_20_50, $age_51_100, $single_parent, $municipality);
        } else {
            // Insert new
            $sql = "INSERT INTO municipalities (name, total_households, male_population, female_population,
                    population_0_19, population_20_50, population_51_100, single_parent_count)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("siiiiiii", $municipality, $total_households, $male, $female, 
                             $age_0_19, $age_20_50, $age_51_100, $single_parent);
        }
        
        if ($stmt->execute()) {
            $message = "Municipal data saved successfully!";
        } else {
            $error = "Error saving municipal data: " . $conn->error;
        }
    }
    
    // ===== ADD NEW BARANGAY DATA =====
    if (isset($_POST['add_barangay'])) {
        $municipality = $_POST['municipality'];
        $barangay_name = $_POST['barangay_name'];
        $male = $_POST['male'];
        $female = $_POST['female'];
        $age_0_19 = $_POST['age_0_19'];
        $age_20_50 = $_POST['age_20_50'];
        $age_51_100 = $_POST['age_51_100'];
        $single_parent = $_POST['single_parent'];
        
        // Check if barangay already exists
        $check = $conn->query("SELECT id FROM barangays WHERE municipality = '$municipality' AND name = '$barangay_name'");
        if ($check->num_rows > 0) {
            // Update existing
            $sql = "UPDATE barangays SET 
                    male_population = ?, female_population = ?,
                    population_0_19 = ?, population_20_50 = ?, population_51_100 = ?,
                    single_parent_count = ?
                    WHERE municipality = ? AND name = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iiiiiiiss", $male, $female, $age_0_19, $age_20_50, 
                             $age_51_100, $single_parent, $municipality, $barangay_name);
        } else {
            // Insert new
            $sql = "INSERT INTO barangays (municipality, name, male_population, female_population,
                    population_0_19, population_20_50, population_51_100, single_parent_count)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssiiiiii", $municipality, $barangay_name, $male, $female, 
                             $age_0_19, $age_20_50, $age_51_100, $single_parent);
        }
        
        if ($stmt->execute()) {
            $message = "Barangay data saved successfully!";
        } else {
            $error = "Error saving barangay data: " . $conn->error;
        }
    }
    
    // Update Municipal Data
    if (isset($_POST['update_municipal'])) {
        $municipality_id = $_POST['municipality_id'];
        $total_households = $_POST['total_households'];
        $male = $_POST['male'];
        $female = $_POST['female'];
        $age_0_19 = $_POST['age_0_19'];
        $age_20_50 = $_POST['age_20_50'];
        $age_51_100 = $_POST['age_51_100'];
        $single_parent = $_POST['single_parent'];
        
        $sql = "UPDATE municipalities SET 
                total_households = ?, male_population = ?, female_population = ?,
                population_0_19 = ?, population_20_50 = ?, population_51_100 = ?,
                single_parent_count = ?
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiiiiiii", $total_households, $male, $female, $age_0_19, 
                         $age_20_50, $age_51_100, $single_parent, $municipality_id);
        if ($stmt->execute()) {
            $message = "Municipal data updated successfully!";
        } else {
            $error = "Error updating municipal data: " . $conn->error;
        }
    }
    
    // Update Barangay Data
    if (isset($_POST['update_barangay'])) {
        $barangay_id = $_POST['barangay_id'];
        $male = $_POST['male'];
        $female = $_POST['female'];
        $age_0_19 = $_POST['age_0_19'];
        $age_20_50 = $_POST['age_20_50'];
        $age_51_100 = $_POST['age_51_100'];
        $single_parent = $_POST['single_parent'];
        
        $sql = "UPDATE barangays SET 
                male_population = ?, female_population = ?,
                population_0_19 = ?, population_20_50 = ?, population_51_100 = ?,
                single_parent_count = ?
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiiiiii", $male, $female, $age_0_19, $age_20_50, 
                         $age_51_100, $single_parent, $barangay_id);
        if ($stmt->execute()) {
            $message = "Barangay data updated successfully!";
        } else {
            $error = "Error updating barangay data: " . $conn->error;
        }
    }
    
    // Update Program Data
    if (isset($_POST['update_program'])) {
        $program_id = $_POST['program_id'];
        $beneficiary_count = $_POST['beneficiary_count'];
        
        $sql = "UPDATE social_welfare_programs SET beneficiary_count = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $beneficiary_count, $program_id);
        if ($stmt->execute()) {
            $message = "Program data updated successfully!";
        } else {
            $error = "Error updating program data: " . $conn->error;
        }
    }
    
    // Add New Program Data
    if (isset($_POST['add_program'])) {
        $municipality = $_POST['municipality'];
        $barangay = $_POST['barangay'] ?: null;
        $program_type = $_POST['program_type'];
        $beneficiary_count = $_POST['beneficiary_count'];
        $year = $_POST['year'];
        
        $sql = "INSERT INTO social_welfare_programs (municipality, barangay, program_type, beneficiary_count, year)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssii", $municipality, $barangay, $program_type, $beneficiary_count, $year);
        if ($stmt->execute()) {
            $message = "Program data added successfully!";
        } else {
            $error = "Error adding program data: " . $conn->error;
        }
    }
}

// Get all municipalities
$municipalities = $conn->query("SELECT * FROM municipalities ORDER BY name");

// Get all barangays
$barangays = $conn->query("
    SELECT * FROM barangays 
    ORDER BY 
        CASE municipality
            WHEN 'Magdalena' THEN 1
            WHEN 'Liliw' THEN 2
            WHEN 'Majayjay' THEN 3
        END,
        name
");

// Get all program data
$programs = $conn->query("
    SELECT * FROM social_welfare_programs 
    ORDER BY municipality, 
        CASE WHEN barangay IS NULL THEN 0 ELSE 1 END,
        barangay,
        program_type
");

// Get statistics
$total_households = $conn->query("SELECT SUM(total_households) as total FROM municipalities")->fetch_assoc()['total'];
$total_population = $conn->query("SELECT SUM(male_population + female_population) as total FROM municipalities")->fetch_assoc()['total'];
$total_single_parents = $conn->query("SELECT SUM(single_parent_count) as total FROM municipalities")->fetch_assoc()['total'];

// Get counts per municipality
$magdalena_count = $conn->query("SELECT COUNT(*) as total FROM barangays WHERE municipality = 'Magdalena'")->fetch_assoc()['total'];
$liliw_count = $conn->query("SELECT COUNT(*) as total FROM barangays WHERE municipality = 'Liliw'")->fetch_assoc()['total'];
$majayjay_count = $conn->query("SELECT COUNT(*) as total FROM barangays WHERE municipality = 'Majayjay'")->fetch_assoc()['total'];
$total_barangays = $magdalena_count + $liliw_count + $majayjay_count;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Super Admin Dashboard - MSWDO</title>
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
        }
        .container { max-width: 1400px; margin: 20px auto; padding: 0 20px; }
        .user-menu { display: flex; gap: 15px; align-items: center; }
        .user-menu a {
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
        }
        .dashboard-link { background: #28a745; }
        .logout-btn { background: #dc3545; }
        
        .nav-tabs {
            background: #333;
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .nav-tabs a {
            color: white;
            padding: 14px 20px;
            text-decoration: none;
            border-right: 1px solid #444;
        }
        .nav-tabs a:hover, .nav-tabs a.active {
            background: #4CAF50;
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
        .stat-card h3 { color: #666; font-size: 14px; margin-bottom: 5px; }
        .stat-card .number { font-size: 28px; font-weight: bold; color: #2f3184; }
        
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
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        .form-group {
            margin-bottom: 10px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }
        input, select {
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
        }
        .btn-primary {
            background: #2f3184;
            color: white;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }
        .message {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 20px;
        }
        .edit-form {
            display: none;
            background: #f9f9f9;
            padding: 15px;
            margin-top: 10px;
            border-radius: 4px;
            border: 1px solid #ddd;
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
        
        .add-form {
            background: #e8f4f8;
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 8px;
            border: 2px solid #2f3184;
        }
        .add-form h3 {
            color: #2f3184;
            margin-bottom: 15px;
        }
    </style>
    <script>
    function toggleEditForm(id) {
        var form = document.getElementById('edit-form-' + id);
        if (form.style.display === 'none' || form.style.display === '') {
            form.style.display = 'block';
        } else {
            form.style.display = 'none';
        }
    }
    
    function filterBarangay() {
        var mun = document.getElementById('filter_municipality').value;
        var rows = document.querySelectorAll('.barangay-row');
        rows.forEach(row => {
            if (mun === 'all' || row.dataset.municipality === mun) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    </script>
</head>
<body>
    <div class="header">
        <h1>Super Admin Dashboard</h1>
        <div class="user-menu">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <a href="../index.php" class="dashboard-link">Public View</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="nav-tabs">
        <a href="#municipal" class="active">🏛️ Municipal Data</a>
        <a href="#barangay">📍 Barangay Data (<?php echo $total_barangays; ?>)</a>
        <a href="#programs">📊 Programs Data</a>
        <a href="#users">👥 User Management</a>
    </div>
    
    <div class="container">
        
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Statistics Overview -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Households</h3>
                <div class="number"><?php echo number_format($total_households ?: 0); ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Population</h3>
                <div class="number"><?php echo number_format($total_population ?: 0); ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Single Parents</h3>
                <div class="number"><?php echo number_format($total_single_parents ?: 0); ?></div>
            </div>
            <div class="stat-card">
                <h3>Total Barangays</h3>
                <div class="number"><?php echo number_format($total_barangays); ?></div>
                <div style="font-size: 12px; margin-top: 5px;">
                    <span class="municipality-badge badge-magdalena">Mag: <?php echo $magdalena_count; ?></span>
                    <span class="municipality-badge badge-liliw">Lil: <?php echo $liliw_count; ?></span>
                    <span class="municipality-badge badge-majayjay">Maj: <?php echo $majayjay_count; ?></span>
                </div>
            </div>
        </div>
        
        <!-- ========== MUNICIPAL DATA SECTION ========== -->
        <div class="section" id="municipal">
            <h2>🏛️ Municipal Data Management</h2>
            
            <!-- ADD NEW MUNICIPAL FORM -->
            <div class="add-form">
                <h3>➕ Add New Municipal Data</h3>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Municipality *</label>
                            <select name="municipality" required>
                                <option value="">Select Municipality</option>
                                <option value="Magdalena">Magdalena</option>
                                <option value="Liliw">Liliw</option>
                                <option value="Majayjay">Majayjay</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Total Households *</label>
                            <input type="number" name="total_households" required>
                        </div>
                        <div class="form-group">
                            <label>Male Population *</label>
                            <input type="number" name="male" required>
                        </div>
                        <div class="form-group">
                            <label>Female Population *</label>
                            <input type="number" name="female" required>
                        </div>
                        <div class="form-group">
                            <label>Age 0-19 *</label>
                            <input type="number" name="age_0_19" required>
                        </div>
                        <div class="form-group">
                            <label>Age 20-50 *</label>
                            <input type="number" name="age_20_50" required>
                        </div>
                        <div class="form-group">
                            <label>Age 51-100 *</label>
                            <input type="number" name="age_51_100" required>
                        </div>
                        <div class="form-group">
                            <label>Single Parents *</label>
                            <input type="number" name="single_parent" required>
                        </div>
                    </div>
                    <button type="submit" name="add_municipal" class="btn btn-success" style="font-size: 16px; padding: 12px 30px;">💾 Save Municipal Data</button>
                </form>
            </div>
            
            <p><em>Or update existing municipal data below:</em></p>
            
            <table>
                <thead>
                    <tr>
                        <th>Municipality</th>
                        <th>Households</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>0-19</th>
                        <th>20-50</th>
                        <th>51-100</th>
                        <th>Single Parents</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $municipalities->data_seek(0);
                    while($mun = $municipalities->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><strong><?php echo $mun['name']; ?></strong></td>
                        <td><?php echo number_format($mun['total_households']); ?></td>
                        <td><?php echo number_format($mun['male_population']); ?></td>
                        <td><?php echo number_format($mun['female_population']); ?></td>
                        <td><?php echo number_format($mun['population_0_19']); ?></td>
                        <td><?php echo number_format($mun['population_20_50']); ?></td>
                        <td><?php echo number_format($mun['population_51_100']); ?></td>
                        <td><?php echo number_format($mun['single_parent_count']); ?></td>
                        <td>
                            <button onclick="toggleEditForm('mun-<?php echo $mun['id']; ?>')" class="btn btn-warning btn-sm">✏️ Edit</button>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="9">
                            <div id="edit-form-mun-<?php echo $mun['id']; ?>" class="edit-form">
                                <h4>Edit <?php echo $mun['name']; ?> Data</h4>
                                <form method="POST">
                                    <input type="hidden" name="municipality_id" value="<?php echo $mun['id']; ?>">
                                    <div class="form-grid">
                                        <div class="form-group">
                                            <label>Total Households</label>
                                            <input type="number" name="total_households" value="<?php echo $mun['total_households']; ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Male Population</label>
                                            <input type="number" name="male" value="<?php echo $mun['male_population']; ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Female Population</label>
                                            <input type="number" name="female" value="<?php echo $mun['female_population']; ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Age 0-19</label>
                                            <input type="number" name="age_0_19" value="<?php echo $mun['population_0_19']; ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Age 20-50</label>
                                            <input type="number" name="age_20_50" value="<?php echo $mun['population_20_50']; ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Age 51-100</label>
                                            <input type="number" name="age_51_100" value="<?php echo $mun['population_51_100']; ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Single Parents</label>
                                            <input type="number" name="single_parent" value="<?php echo $mun['single_parent_count']; ?>" required>
                                        </div>
                                    </div>
                                    <button type="submit" name="update_municipal" class="btn btn-success">💾 Update Data</button>
                                    <button type="button" onclick="toggleEditForm('mun-<?php echo $mun['id']; ?>')" class="btn btn-warning">❌ Cancel</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- ========== BARANGAY DATA SECTION ========== -->
        <div class="section" id="barangay">
            <h2>📍 Barangay Data Management (<?php echo $total_barangays; ?> Barangays)</h2>
            
            <!-- ADD NEW BARANGAY FORM -->
            <div class="add-form">
                <h3>➕ Add New Barangay Data</h3>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Municipality *</label>
                            <select name="municipality" required>
                                <option value="">Select Municipality</option>
                                <option value="Magdalena">Magdalena</option>
                                <option value="Liliw">Liliw</option>
                                <option value="Majayjay">Majayjay</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Barangay Name *</label>
                            <input type="text" name="barangay_name" placeholder="e.g., Poblacion" required>
                        </div>
                        <div class="form-group">
                            <label>Male Population *</label>
                            <input type="number" name="male" required>
                        </div>
                        <div class="form-group">
                            <label>Female Population *</label>
                            <input type="number" name="female" required>
                        </div>
                        <div class="form-group">
                            <label>Age 0-19 *</label>
                            <input type="number" name="age_0_19" required>
                        </div>
                        <div class="form-group">
                            <label>Age 20-50 *</label>
                            <input type="number" name="age_20_50" required>
                        </div>
                        <div class="form-group">
                            <label>Age 51-100 *</label>
                            <input type="number" name="age_51_100" required>
                        </div>
                        <div class="form-group">
                            <label>Single Parents *</label>
                            <input type="number" name="single_parent" required>
                        </div>
                    </div>
                    <button type="submit" name="add_barangay" class="btn btn-success" style="font-size: 16px; padding: 12px 30px;">💾 Save Barangay Data</button>
                </form>
            </div>
            
            <!-- Filter by Municipality -->
            <div style="margin-bottom: 15px; display: flex; gap: 10px; align-items: center;">
                <label>Filter by Municipality:</label>
                <select id="filter_municipality" onchange="filterBarangay()" style="width: 200px; padding: 5px;">
                    <option value="all">All Barangays (<?php echo $total_barangays; ?>)</option>
                    <option value="Magdalena">Magdalena (<?php echo $magdalena_count; ?>)</option>
                    <option value="Liliw">Liliw (<?php echo $liliw_count; ?>)</option>
                    <option value="Majayjay">Majayjay (<?php echo $majayjay_count; ?>)</option>
                </select>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>Municipality</th>
                        <th>Barangay</th>
                        <th>Male</th>
                        <th>Female</th>
                        <th>0-19</th>
                        <th>20-50</th>
                        <th>51-100</th>
                        <th>Single Parents</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $barangays->data_seek(0);
                    while($bgy = $barangays->fetch_assoc()): 
                        $municipality_class = '';
                        if ($bgy['municipality'] == 'Magdalena') $municipality_class = 'badge-magdalena';
                        else if ($bgy['municipality'] == 'Liliw') $municipality_class = 'badge-liliw';
                        else if ($bgy['municipality'] == 'Majayjay') $municipality_class = 'badge-majayjay';
                    ?>
                    <tr class="barangay-row" data-municipality="<?php echo $bgy['municipality']; ?>">
                        <td>
                            <span class="municipality-badge <?php echo $municipality_class; ?>">
                                <?php echo $bgy['municipality']; ?>
                            </span>
                        </td>
                        <td><strong><?php echo $bgy['name']; ?></strong></td>
                        <td><?php echo number_format($bgy['male_population']); ?></td>
                        <td><?php echo number_format($bgy['female_population']); ?></td>
                        <td><?php echo number_format($bgy['population_0_19']); ?></td>
                        <td><?php echo number_format($bgy['population_20_50']); ?></td>
                        <td><?php echo number_format($bgy['population_51_100']); ?></td>
                        <td><?php echo number_format($bgy['single_parent_count']); ?></td>
                        <td>
                            <button onclick="toggleEditForm('bgy-<?php echo $bgy['id']; ?>')" class="btn btn-warning btn-sm">✏️ Edit</button>
                        </td>
                    </tr>
                    <tr class="barangay-row" data-municipality="<?php echo $bgy['municipality']; ?>">
                        <td colspan="9">
                            <div id="edit-form-bgy-<?php echo $bgy['id']; ?>" class="edit-form">
                                <h4>Edit <?php echo $bgy['municipality']; ?> - <?php echo $bgy['name']; ?></h4>
                                <form method="POST">
                                    <input type="hidden" name="barangay_id" value="<?php echo $bgy['id']; ?>">
                                    <div class="form-grid">
                                        <div class="form-group">
                                            <label>Male Population</label>
                                            <input type="number" name="male" value="<?php echo $bgy['male_population']; ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Female Population</label>
                                            <input type="number" name="female" value="<?php echo $bgy['female_population']; ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Age 0-19</label>
                                            <input type="number" name="age_0_19" value="<?php echo $bgy['population_0_19']; ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Age 20-50</label>
                                            <input type="number" name="age_20_50" value="<?php echo $bgy['population_20_50']; ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Age 51-100</label>
                                            <input type="number" name="age_51_100" value="<?php echo $bgy['population_51_100']; ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Single Parents</label>
                                            <input type="number" name="single_parent" value="<?php echo $bgy['single_parent_count']; ?>" required>
                                        </div>
                                    </div>
                                    <button type="submit" name="update_barangay" class="btn btn-success">💾 Update Data</button>
                                    <button type="button" onclick="toggleEditForm('bgy-<?php echo $bgy['id']; ?>')" class="btn btn-warning">❌ Cancel</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- PROGRAMS DATA SECTION -->
        <div class="section" id="programs">
            <h2>📊 Social Welfare Programs Data</h2>
            
            <!-- Add New Program Form -->
            <div style="background: #f0f0f0; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
                <h3>➕ Add New Program Data</h3>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Municipality</label>
                            <select name="municipality" required>
                                <option value="">Select Municipality</option>
                                <option value="Magdalena">Magdalena</option>
                                <option value="Liliw">Liliw</option>
                                <option value="Majayjay">Majayjay</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Barangay (Optional)</label>
                            <select name="barangay">
                                <option value="">-- Entire Municipality --</option>
                                <?php 
                                // Get all barangays for dropdown
                                $all_barangays = $conn->query("SELECT * FROM barangays ORDER BY municipality, name");
                                while($b = $all_barangays->fetch_assoc()):
                                ?>
                                <option value="<?php echo $b['name']; ?>"><?php echo $b['municipality']; ?> - <?php echo $b['name']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Program Type</label>
                            <select name="program_type" required>
                                <option value="">Select Program</option>
                                <option value="4Ps">4Ps (Pantawid Pamilya)</option>
                                <option value="Senior_Citizen_Pension">Senior Citizen Pension</option>
                                <option value="PWD_Assistance">PWD Assistance</option>
                                <option value="AICS">AICS</option>
                                <option value="SLP">Sustainable Livelihood Program</option>
                                <option value="ESA">Emergency Shelter Assistance</option>
                                <option value="Solo_Parent">Solo Parent Assistance</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Beneficiaries Count</label>
                            <input type="number" name="beneficiary_count" required>
                        </div>
                        <div class="form-group">
                            <label>Year</label>
                            <input type="number" name="year" value="2024" required>
                        </div>
                    </div>
                    <button type="submit" name="add_program" class="btn btn-primary">➕ Add Program Data</button>
                </form>
            </div>
            
            <!-- Existing Programs Table -->
            <table>
                <thead>
                    <tr>
                        <th>Municipality</th>
                        <th>Barangay</th>
                        <th>Program</th>
                        <th>Beneficiaries</th>
                        <th>Year</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $programs->data_seek(0);
                    while($prog = $programs->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $prog['municipality']; ?></td>
                        <td><?php echo $prog['barangay'] ?: '🏛️ All Barangays'; ?></td>
                        <td>
                            <?php
                            $program_labels = [
                                '4Ps' => '4Ps',
                                'Senior_Citizen_Pension' => 'Senior Pension',
                                'PWD_Assistance' => 'PWD',
                                'AICS' => 'AICS',
                                'SLP' => 'SLP',
                                'ESA' => 'ESA',
                                'Solo_Parent' => 'Solo Parent'
                            ];
                            echo $program_labels[$prog['program_type']];
                            ?>
                        </td>
                        <td><?php echo number_format($prog['beneficiary_count']); ?></td>
                        <td><?php echo $prog['year']; ?></td>
                        <td>
                            <button onclick="toggleEditForm('prog-<?php echo $prog['id']; ?>')" class="btn btn-warning btn-sm">✏️ Edit</button>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="6">
                            <div id="edit-form-prog-<?php echo $prog['id']; ?>" class="edit-form">
                                <h4>Edit Program Data</h4>
                                <form method="POST">
                                    <input type="hidden" name="program_id" value="<?php echo $prog['id']; ?>">
                                    <div class="form-grid">
                                        <div class="form-group">
                                            <label>Beneficiaries Count</label>
                                            <input type="number" name="beneficiary_count" value="<?php echo $prog['beneficiary_count']; ?>" required>
                                        </div>
                                    </div>
                                    <button type="submit" name="update_program" class="btn btn-success">💾 Update</button>
                                    <button type="button" onclick="toggleEditForm('prog-<?php echo $prog['id']; ?>')" class="btn btn-warning">❌ Cancel</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- USER MANAGEMENT SECTION -->
        <div class="section" id="users">
            <h2>👥 User Management</h2>
            <a href="../add_user.php" class="btn btn-success" style="margin-bottom: 15px; display: inline-block;">➕ Add New User</a>
            
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Municipality</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $users = $conn->query("SELECT * FROM users ORDER BY role, created_at DESC");
                    while($user = $users->fetch_assoc()):
                    ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <?php if($user['role'] == 'super_admin'): ?>👑 Super Admin
                            <?php elseif($user['role'] == 'admin'): ?>👤 Admin
                            <?php else: ?>👥 User
                            <?php endif; ?>
                        </td>
                        <td><?php echo $user['municipality'] ?: '—'; ?></td>
                        <td><?php echo ucfirst($user['status']); ?></td>
                        <td>
                            <a href="../edit_user.php?id=<?php echo $user['id']; ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                            <?php if($user['role'] != 'super_admin'): ?>
                            <a href="../delete_user.php?id=<?php echo $user['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">🗑️ Delete</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
    // Smooth scroll for tabs
    document.querySelectorAll('.nav-tabs a').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('href');
            document.querySelector(targetId).scrollIntoView({
                behavior: 'smooth'
            });
            
            document.querySelectorAll('.nav-tabs a').forEach(l => l.classList.remove('active'));
            this.classList.add('active');
        });
    });
    
    // Initialize filter
    filterBarangay();
    </script>
</body>
</html>
<?php $conn->close(); ?>