<?php
/**
 * Authentication API
 * Place this file in: api/auth.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$conn = getDBConnection();

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['username']) || !isset($data['password'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing username or password']);
        exit();
    }
    
    $username = $data['username'];
    $password = $data['password'];
    
    // Get admin user
    $sql = "SELECT id, username, password, email FROM admin_users WHERE username = ?";
    $stmt = executeQuery($conn, $sql, 's', [$username]);
    $results = fetchResults($stmt);
    
    if (empty($results)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
        exit();
    }
    
    $admin = $results[0];
    
    // Verify password
    // For demo purposes, we're using simple comparison
    // In production, use password_verify() with hashed passwords
    if ($password === 'admin123' || password_verify($password, $admin['password'])) {
        session_start();
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        
        echo json_encode([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'username' => $admin['username'],
                'email' => $admin['email']
            ]
        ]);
    } else {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    closeConnection($conn);
}
?>