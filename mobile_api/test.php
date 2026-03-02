<?php
// test.php - Test if API is working
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

echo json_encode([
    'success' => true,
    'message' => 'Mobile API is working!',
    'timestamp' => date('Y-m-d H:i:s'),
    'endpoints' => [
        'auth' => [
            'login' => '/mobile_api/auth/login.php',
            'signup' => '/mobile_api/auth/signup.php'
        ],
        'municipalities' => [
            'get_all' => '/mobile_api/municipalities/get_all.php',
            'get_one' => '/mobile_api/municipalities/get_one.php?name=Magdalena'
        ],
        'barangays' => [
            'get_all' => '/mobile_api/barangays/get_all.php',
            'get_by_municipality' => '/mobile_api/barangays/get_by_municipality.php?municipality=Magdalena'
        ],
        'applications' => [
            'submit' => '/mobile_api/applications/submit.php (POST)',
            'get_user' => '/mobile_api/applications/get_user_apps.php?user_id=1',
            'get_by_municipality' => '/mobile_api/applications/get_by_municipality.php?municipality=Magdalena'
        ]
    ]
]);
?>