<?php
// view_application.php - View single application details
require_once 'database/auth.php';
if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    header('Location: index.php');
    exit();
}

$conn = getConnection();
$municipality = $_SESSION['municipality'];
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get application details
$sql = "SELECT * FROM applications WHERE id = ? AND municipality = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $id, $municipality);
$stmt->execute();
$result = $stmt->get_result();
$app = $result->fetch_assoc();

if (!$app) {
    header('Location: applications.php');
    exit();
}

$conn->close();

$program_types = [
    '4Ps' => '4Ps (Pantawid Pamilya)',
    'Senior_Citizen_Pension' => 'Senior Citizen Pension',
    'PWD_Assistance' => 'PWD Assistance',
    'AICS' => 'AICS',
    'SLP' => 'Sustainable Livelihood Program',
    'ESA' => 'Emergency Shelter Assistance',
    'Solo_Parent' => 'Solo Parent Assistance'
];
?>
<!DOCTYPE html>
<html>
<head>
    <title>View Application - MSWDO</title>
    <style>
        body { font-family: Arial; background: #f4f4f4; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; }
        h1 { color: #2f3184; margin-bottom: 20px; }
        .detail-row { display: flex; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #eee; }
        .label { width: 150px; font-weight: bold; color: #666; }
        .value { flex: 1; }
        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            font-weight: bold;
        }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #2f3184;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Application Details #<?php echo $app['id']; ?></h1>
        
        <div class="detail-row">
            <div class="label">Application Date:</div>
            <div class="value"><?php echo date('F d, Y h:i A', strtotime($app['application_date'])); ?></div>
        </div>
        
        <div class="detail-row">
            <div class="label">Status:</div>
            <div class="value">
                <span class="status-badge status-<?php echo $app['status']; ?>">
                    <?php echo ucfirst($app['status']); ?>
                </span>
            </div>
        </div>
        
        <div class="detail-row">
            <div class="label">Full Name:</div>
            <div class="value"><?php echo htmlspecialchars($app['full_name']); ?></div>
        </div>
        
        <div class="detail-row">
            <div class="label">Age:</div>
            <div class="value"><?php echo $app['age']; ?></div>
        </div>
        
        <div class="detail-row">
            <div class="label">Gender:</div>
            <div class="value"><?php echo $app['gender']; ?></div>
        </div>
        
        <div class="detail-row">
            <div class="label">Contact Number:</div>
            <div class="value"><?php echo $app['contact_number']; ?></div>
        </div>
        
        <div class="detail-row">
            <div class="label">Municipality:</div>
            <div class="value"><?php echo $app['municipality']; ?></div>
        </div>
        
        <div class="detail-row">
            <div class="label">Barangay:</div>
            <div class="value"><?php echo $app['barangay']; ?></div>
        </div>
        
        <div class="detail-row">
            <div class="label">Program Applied:</div>
            <div class="value"><?php echo $program_types[$app['program_type']] ?? $app['program_type']; ?></div>
        </div>
        
        <a href="applications.php" class="btn">Back to Applications</a>
    </div>
</body>
</html>