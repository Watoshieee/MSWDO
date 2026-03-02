<?php
// applications.php - Manage program applications
require_once '../database/auth.php';  // FIXED: Changed from 'database/auth.php' to '../database/auth.php'
if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    header('Location: ../index.php');  // FIXED: Changed from 'index.php' to '../index.php'
    exit();
}

$conn = getConnection();
$municipality = $_SESSION['municipality'];
$message = '';
$error = '';

// Handle application status update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_status'])) {
        $application_id = $_POST['application_id'];
        $new_status = $_POST['status'];
        
        // Get old status first
        $check_sql = "SELECT status, program_type, municipality, barangay FROM applications WHERE id = ? AND municipality = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("is", $application_id, $municipality);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $app_data = $result->fetch_assoc();
        $old_status = $app_data['status'];
        
        // Update status
        $sql = "UPDATE applications SET status = ? WHERE id = ? AND municipality = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sis", $new_status, $application_id, $municipality);
        
        if ($stmt->execute()) {
            $message = "Application status updated to " . ucfirst($new_status) . "!";
        } else {
            $error = "Error updating application: " . $conn->error;
        }
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$program_filter = isset($_GET['program']) ? $_GET['program'] : 'all';
$barangay_filter = isset($_GET['barangay']) ? $_GET['barangay'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query based on filters
$query = "SELECT * FROM applications WHERE municipality = '$municipality'";

if ($status_filter != 'all') {
    $query .= " AND status = '$status_filter'";
}

if ($program_filter != 'all') {
    $query .= " AND program_type = '$program_filter'";
}

if ($barangay_filter != 'all') {
    $query .= " AND barangay = '$barangay_filter'";
}

if (!empty($search)) {
    $query .= " AND (full_name LIKE '%$search%' OR contact_number LIKE '%$search%')";
}

$query .= " ORDER BY 
    CASE status
        WHEN 'pending' THEN 1
        WHEN 'approved' THEN 2
        WHEN 'rejected' THEN 3
    END,
    application_date DESC";

$applications = $conn->query($query);

// Get statistics
$stats = [];
$stats_query = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected
    FROM applications WHERE municipality = '$municipality'";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Get distinct barangays for filter
$barangays = $conn->query("SELECT DISTINCT barangay FROM applications WHERE municipality = '$municipality' ORDER BY barangay");

// Get program types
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
    <title>Applications Management - <?php echo $municipality; ?> MSWDO</title>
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
        
        .container { max-width: 1400px; margin: 0 auto; padding: 0 20px; }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-card.total { border-left: 4px solid #2f3184; }
        .stat-card.pending { border-left: 4px solid #ffc107; }
        .stat-card.approved { border-left: 4px solid #28a745; }
        .stat-card.rejected { border-left: 4px solid #dc3545; }
        
        .stat-card h3 { color: #666; font-size: 14px; margin-bottom: 5px; }
        .stat-card .number { font-size: 32px; font-weight: bold; }
        .stat-card.total .number { color: #2f3184; }
        .stat-card.pending .number { color: #ffc107; }
        .stat-card.approved .number { color: #28a745; }
        .stat-card.rejected .number { color: #dc3545; }
        
        .filters {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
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
        .filter-buttons {
            display: flex;
            gap: 10px;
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
        
        .applications-table {
            background: white;
            border-radius: 8px;
            padding: 20px;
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
        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 8px;
            max-width: 500px;
            width: 90%;
        }
        .modal h3 { margin-bottom: 20px; color: #2f3184; }
        .modal-buttons { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #666;
        }
        .empty-state i { font-size: 48px; margin-bottom: 10px; display: block; }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="header">
        <h1><a href="../index.php"><?php echo $municipality; ?> MSWDO Program Application</a></h1>
        <div class="user-menu">
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?> (<?php echo ucfirst($_SESSION['role']); ?>)</span>
            <a href="../index.php" class="dashboard-link">Public View</a>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>

    <!-- Navigation -->
    <div class="nav">
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="analysis.php">Comparative Analysis</a>
        <a href="applications.php" class="active">Applications</a>
        <a href="barangay_view.php">Barangay View</a>
        <a href="reports.php">Reports</a>
    </div>
    
    <div class="container">
        
        <!-- Status Messages -->
        <?php if ($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card total">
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
        
        <!-- Filters -->
        <div class="filters">
            <form method="GET" style="display: contents;">
                <div class="filter-group">
                    <label>Status Filter</label>
                    <select name="status">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $status_filter == 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Program Type</label>
                    <select name="program">
                        <option value="all" <?php echo $program_filter == 'all' ? 'selected' : ''; ?>>All Programs</option>
                        <?php foreach ($program_types as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $program_filter == $key ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Barangay</label>
                    <select name="barangay">
                        <option value="all" <?php echo $barangay_filter == 'all' ? 'selected' : ''; ?>>All Barangays</option>
                        <?php 
                        // Reset pointer for barangays
                        $barangays->data_seek(0);
                        while($b = $barangays->fetch_assoc()): ?>
                            <option value="<?php echo $b['barangay']; ?>" <?php echo $barangay_filter == $b['barangay'] ? 'selected' : ''; ?>>
                                <?php echo $b['barangay']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Search</label>
                    <input type="text" name="search" placeholder="Name or Contact #" value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="filter-buttons">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="applications.php" class="btn btn-warning">Clear</a>
                </div>
            </form>
        </div>
        
        <!-- Applications Table -->
        <div class="applications-table">
            <h2 style="margin-bottom: 20px; color: #2f3184;">📋 Applications List</h2>
            
            <?php if ($applications->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Date</th>
                            <th>Applicant Name</th>
                            <th>Barangay</th>
                            <th>Program</th>
                            <th>Age</th>
                            <th>Gender</th>
                            <th>Contact</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($app = $applications->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $app['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($app['application_date'])); ?></td>
                            <td><strong><?php echo htmlspecialchars($app['full_name']); ?></strong></td>
                            <td><?php echo $app['barangay']; ?></td>
                            <td><?php echo $program_types[$app['program_type']] ?? $app['program_type']; ?></td>
                            <td><?php echo $app['age']; ?></td>
                            <td><?php echo $app['gender']; ?></td>
                            <td><?php echo $app['contact_number']; ?></td>
                            <td>
                                <span class="status-badge status-<?php echo $app['status']; ?>">
                                    <?php echo ucfirst($app['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button onclick="viewApplication(<?php echo $app['id']; ?>)" class="btn btn-primary btn-sm">View</button>
                                    <button onclick="showStatusModal(<?php echo $app['id']; ?>, '<?php echo $app['status']; ?>')" class="btn btn-warning btn-sm">Update</button>
                                    <button onclick="confirmDelete(<?php echo $app['id']; ?>)" class="btn btn-danger btn-sm">Delete</button>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i>📭</i>
                    <h3>No applications found</h3>
                    <p>Try adjusting your filters or wait for new applications.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Status Update Modal -->
    <div id="statusModal" class="modal">
        <div class="modal-content">
            <h3>Update Application Status</h3>
            <form method="POST" id="statusForm">
                <input type="hidden" name="application_id" id="modal_app_id">
                <div class="filter-group">
                    <label>Select Status</label>
                    <select name="status" id="modal_status" required>
                        <option value="pending">Pending</option>
                        <option value="approved">Approve</option>
                        <option value="rejected">Reject</option>
                    </select>
                </div>
                <div class="modal-buttons">
                    <button type="submit" name="update_status" class="btn btn-success">Update</button>
                    <button type="button" onclick="closeModal()" class="btn btn-warning">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3>Confirm Delete</h3>
            <p>Are you sure you want to delete this application? This action cannot be undone.</p>
            <form method="POST" id="deleteForm">
                <input type="hidden" name="application_id" id="delete_app_id">
                <div class="modal-buttons">
                    <button type="submit" name="delete_application" class="btn btn-danger">Delete</button>
                    <button type="button" onclick="closeDeleteModal()" class="btn btn-warning">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Application Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <h3>Application Details</h3>
            <div id="applicationDetails" style="margin: 20px 0;">
                <!-- Details will be loaded here via AJAX -->
                Loading...
            </div>
            <div class="modal-buttons">
                <button type="button" onclick="closeViewModal()" class="btn btn-primary">Close</button>
            </div>
        </div>
    </div>
    
    <script>
        // Status Modal Functions
        function showStatusModal(id, currentStatus) {
            document.getElementById('modal_app_id').value = id;
            document.getElementById('modal_status').value = currentStatus;
            document.getElementById('statusModal').style.display = 'flex';
        }
        
        function closeModal() {
            document.getElementById('statusModal').style.display = 'none';
        }
        
        // Delete Modal Functions
        function confirmDelete(id) {
            document.getElementById('delete_app_id').value = id;
            document.getElementById('deleteModal').style.display = 'flex';
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // View Modal Functions
        function viewApplication(id) {
            document.getElementById('viewModal').style.display = 'flex';
            document.getElementById('applicationDetails').innerHTML = 'Loading...';
            
            // Simulate loading (in real implementation, you'd make an AJAX call)
            setTimeout(function() {
                // For now, just redirect to a details page
                window.location.href = 'view_application.php?id=' + id;
            }, 500);
        }
        
        function closeViewModal() {
            document.getElementById('viewModal').style.display = 'none';
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>