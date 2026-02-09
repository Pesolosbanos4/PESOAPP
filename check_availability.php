<?php
// check_availability.php - AJAX endpoint for checking username/email availability
include('db.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type = $_POST['type']; // 'username' or 'email'
    $value = $_POST['value'];
    $user_type = isset($_POST['user_type']) ? $_POST['user_type'] : null; // 'workers', 'clients', 'admins'
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : null;
    
    $available = true;
    $tables = ['workers', 'clients', 'admins'];
    
    foreach ($tables as $table) {
        if ($type == 'username') {
            $sql = "SELECT id FROM $table WHERE username = ?";
        } else if ($type == 'email') {
            $sql = "SELECT id FROM $table WHERE email = ?";
        } else {
            echo json_encode(['error' => 'Invalid type']);
            exit();
        }
        
        // Exclude current user if updating
        if ($user_id && $user_type && $table === $user_type) {
            $sql .= " AND id != ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $value, $user_id);
        } else {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $value);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $available = false;
            break;
        }
    }
    
    echo json_encode(['available' => $available]);
} else {
    echo json_encode(['error' => 'Invalid request method']);
}
?>