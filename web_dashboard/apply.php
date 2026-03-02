<?php
// apply.php - User application form
require_once '../database/auth.php';  // FIXED: Changed from 'database/auth.php' to '../database/auth.php'
requireLogin();

if (!isUser()) {
    header('Location: ../index.php');  // FIXED: Changed from 'index.php/web_dashboard' to '../index.php'
    exit();
}

$current_user = getCurrentUser();
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getConnection();
    
    $program_type = $_POST['program_type'];
    $municipality = $_POST['municipality'];
    $barangay = $_POST['barangay'];
    $full_name = $_POST['full_name'];
    $age = $_POST['age'];
    $gender = $_POST['gender'];
    $contact = $_POST['contact_number'];
    
    $sql = "INSERT INTO applications (user_id, program_type, municipality, barangay, full_name, age, gender, contact_number) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("issssiss", $current_user['id'], $program_type, $municipality, $barangay, $full_name, $age, $gender, $contact);
    
    if ($stmt->execute()) {
        $success = "Application submitted successfully!";
    } else {
        $error = "Error submitting application. Please try again.";
    }
    
    $conn->close();
}

// Barangay lists
$magdalena_barangays = [
    'Alipit', 'Malaking Ambling', 'Munting Ambling', 'Baanan', 'Balanac', 'Bucal',
    'Buenavista', 'Bungkol', 'Buo', 'Burlungan', 'Cigaras', 'Ibabang Atingay',
    'Ibabang Butnong', 'Ilayang Atingay', 'Ilayang Butnong', 'Ilog', 'Malinao',
    'Maravilla', 'Poblacion', 'Sabang', 'Salasad', 'Tanawan', 'Tipunan', 'Halayhayin'
];

$majayjay_barangays = [
    'Amonoy', 'Bakia', 'Balanac', 'Balayong', 'Banilad', 'Banti', 'Bitaoy',
    'Botocan', 'Bukal', 'Burgos', 'Burol', 'Coralao', 'Gagalot', 'Ibabang Banga',
    'Ibabang Bayucain', 'Ilayang Banga', 'Ilayang Bayucain', 'Isabang', 'Malinao',
    'May-It', 'Munting Kawayan', 'Olla', 'Oobi', 'Origuel (Poblacion)', 'Panalaban',
    'Pangil', 'Panglan', 'Piit', 'Pook', 'Rizal', 'San Francisco (Poblacion)',
    'San Isidro', 'San Miguel (Poblacion)', 'San Roque', 'Santa Catalina (Poblacion)',
    'Suba', 'Talortor', 'Tanawan', 'Taytay', 'Villa Nogales'
];

$liliw_barangays = ['Poblacion', 'Bongkol', 'Cigaras', 'Danao', 'Dela Paz', 'Kitakod', 'Malibay', 'Rizal', 'San Roque'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Programs - MSWDO</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f4f4f4; }
        .container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .header { background: #2f3184; color: white; padding: 20px; text-align: center; margin-bottom: 30px; }
        .nav { background: #333; overflow: hidden; margin-bottom: 20px; }
        .nav a { float: left; color: white; text-align: center; padding: 14px 16px; text-decoration: none; }
        .nav a:hover { background: #4CAF50; }
        .nav a.active { background: #4CAF50; }
        .card { background: white; border-radius: 5px; padding: 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .card h2 { color: #2f3184; margin-bottom: 20px; border-bottom: 2px solid #2f3184; padding-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #333; }
        input[type="text"], input[type="number"], select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        .btn-submit {
            background: #2f3184;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
        }
        .btn-submit:hover { background: #1a1c4d; }
        .success { background: #d4edda; color: #155724; padding: 10px; margin-bottom: 20px; border-radius: 5px; }
        .error { background: #f8d7da; color: #721c24; padding: 10px; margin-bottom: 20px; border-radius: 5px; }
        .program-info { background: #e8f4f8; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
    </style>
    <script>
    const barangays = {
        'Magdalena': <?php echo json_encode($magdalena_barangays); ?>,
        'Liliw': <?php echo json_encode($liliw_barangays); ?>,
        'Majayjay': <?php echo json_encode($majayjay_barangays); ?>
    };
    
    function updateBarangayList() {
        const mun = document.getElementById('municipality').value;
        const select = document.getElementById('barangay');
        select.innerHTML = '<option value="">Select Barangay</option>';
        
        if (mun && barangays[mun]) {
            barangays[mun].forEach(barangay => {
                const option = document.createElement('option');
                option.value = barangay;
                option.textContent = barangay;
                select.appendChild(option);
            });
        }
    }
    </script>
</head>
<body>
    <div class="header">
        <h1>Apply for MSWDO Programs</h1>
    </div>
    
    <div class="nav">
        <a href="user_dashboard.php">My Dashboard</a>
        <a href="apply.php" class="active">Apply</a>
        <a href="my_applications.php">My Applications</a>
        <a href="logout.php">Logout</a>
    </div>
    
    <div class="container">
        <div class="card">
            <h2>Application Form</h2>
            
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST">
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
                    <label>Municipality</label>
                    <select name="municipality" id="municipality" required onchange="updateBarangayList()">
                        <option value="">Select Municipality</option>
                        <option value="Magdalena">Magdalena</option>
                        <option value="Liliw">Liliw</option>
                        <option value="Majayjay">Majayjay</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Barangay</label>
                    <select name="barangay" id="barangay" required>
                        <option value="">Select Barangay</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" required>
                </div>
                
                <div class="form-group">
                    <label>Age</label>
                    <input type="number" name="age" required min="0" max="120">
                </div>
                
                <div class="form-group">
                    <label>Gender</label>
                    <select name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Contact Number</label>
                    <input type="text" name="contact_number" placeholder="09XXXXXXXXX" required>
                </div>
                
                <button type="submit" class="btn-submit">Submit Application</button>
            </form>
        </div>
    </div>
</body>
</html>