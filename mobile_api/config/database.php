<?php
// database.php - Database connection for mobile API
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

class Database {
    private $host = "localhost";
    private $username = "root";
    private $password = "";
    private $database = "mswdo_analysis"; // YOUR DATABASE NAME
    private $connection;

    public function getConnection() {
        $this->connection = new mysqli($this->host, $this->username, $this->password, $this->database);

        if ($this->connection->connect_error) {
            $this->sendError("Connection failed: " . $this->connection->connect_error);
            die();
        }

        $this->connection->set_charset("utf8");
        return $this->connection;
    }

    public function sendResponse($success, $message, $data = null) {
        $response = [
            'success' => $success,
            'message' => $message
        ];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        echo json_encode($response);
        exit();
    }

    public function sendError($message) {
        $this->sendResponse(false, $message, null);
    }

    public function sendSuccess($message, $data = null) {
        $this->sendResponse(true, $message, $data);
    }
}
?>