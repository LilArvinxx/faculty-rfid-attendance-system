<?php

/**
 * Attendance API Endpoints
 * Place this file in: api/attendance.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

// Define database functions if not available
if (!function_exists('getDBConnection')) {
    function getDBConnection() {
        $host = 'localhost'; // Update with your database host
        $user = 'root'; // Update with your database username
        $pass = ''; // Update with your database password
        $db = 'faculty_attendance'; // Update with your database name
        $conn = new mysqli($host, $user, $pass, $db);
        if ($conn->connect_error) {
            throw new Exception("Connection failed: " . $conn->connect_error);
        }
        return $conn;
    }
}

if (!function_exists('executeQuery')) {
    function executeQuery($conn, $sql, $types = '', $params = []) {
        $stmt = $conn->prepare($sql);
        if ($types && $params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt;
    }
}

if (!function_exists('fetchResults')) {
    function fetchResults($stmt) {
        $result = $stmt->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }
}

if (!function_exists('closeConnection')) {
    function closeConnection($conn) {
        $conn->close();
    }
}

$method = $_SERVER['REQUEST_METHOD'];
$conn = getDBConnection();

try {
    switch ($method) {
        case 'GET':
            handleGet($conn);
            break;
        case 'POST':
            handlePost($conn);
            break;
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    closeConnection($conn);
}

function handleGet($conn) {
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;
    $facultyId = $_GET['faculty_id'] ?? null;
    
    $sql = "SELECT 
                ar.id,
                ar.faculty_id,
                f.name as faculty_name,
                f.department,
                ar.action,
                ar.time,
                ar.date,
                ar.auto_logout
            FROM attendance_records ar
            INNER JOIN faculty f ON ar.faculty_id = f.id
            WHERE 1=1";
    
    $types = '';
    $params = [];
    
    if ($startDate) {
        $sql .= " AND ar.date >= ?";
        $types .= 's';
        $params[] = $startDate;
    }
    
    if ($endDate) {
        $sql .= " AND ar.date <= ?";
        $types .= 's';
        $params[] = $endDate;
    }
    
    if ($facultyId) {
        $sql .= " AND ar.faculty_id = ?";
        $types .= 'i';
        $params[] = $facultyId;
    }
    
    $sql .= " ORDER BY ar.date DESC, ar.time DESC";
    
    if (!empty($types)) {
        $stmt = executeQuery($conn, $sql, $types, $params);
    } else {
        $stmt = executeQuery($conn, $sql);
    }
    
    $records = fetchResults($stmt);
    
    echo json_encode([
        'success' => true,
        'data' => $records
    ]);
}

function handlePost($conn) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    // RFID Scan endpoint
    if (isset($data['rfid'])) {
        handleRFIDScan($conn, $data);
        return;
    }
    
    // Manual record creation
    if (!isset($data['faculty_id']) || !isset($data['action'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    $date = $data['date'] ?? date('Y-m-d');
    $time = $data['time'] ?? date('H:i:s');
    $autoLogout = $data['auto_logout'] ?? 0;
    
    $sql = "INSERT INTO attendance_records (faculty_id, action, time, date, auto_logout) VALUES (?, ?, ?, ?, ?)";
    $stmt = executeQuery($conn, $sql, 'isssi', [
        $data['faculty_id'],
        $data['action'],
        $time,
        $date,
        $autoLogout
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Attendance recorded successfully',
        'id' => $conn->insert_id
    ]);
}

function handleRFIDScan($conn, $data) {
    $rfid = $data['rfid'];
    
    // Get faculty member by RFID
    $facultySql = "SELECT id, name, department FROM faculty WHERE rfid = ?";
    $stmt = executeQuery($conn, $facultySql, 's', [$rfid]);
    $facultyResults = fetchResults($stmt);
    
    if (empty($facultyResults)) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'RFID not registered']);
        return;
    }
    
    $faculty = $facultyResults[0];
    $date = date('Y-m-d');
    $time = date('H:i:s');
    
    // Check today's records for this faculty
    $checkSql = "SELECT action, time FROM attendance_records 
                 WHERE faculty_id = ? AND date = ? 
                 ORDER BY time DESC LIMIT 1";
    $stmt = executeQuery($conn, $checkSql, 'is', [$faculty['id'], $date]);
    $todayRecords = fetchResults($stmt);
    
    // Determine action (in or out)
    $action = 'in';
    if (!empty($todayRecords)) {
        $lastAction = $todayRecords[0]['action'];
        $action = ($lastAction === 'in') ? 'out' : 'in';
    }
    
    // Insert new record
    $insertSql = "INSERT INTO attendance_records (faculty_id, action, time, date, auto_logout) VALUES (?, ?, ?, ?, 0)";
    $stmt = executeQuery($conn, $insertSql, 'isss', [$faculty['id'], $action, $time, $date]);
    
    echo json_encode([
        'success' => true,
        'message' => "{$faculty['name']} checked {$action} at {$time}",
        'data' => [
            'id' => $conn->insert_id,
            'faculty_id' => $faculty['id'],
            'faculty_name' => $faculty['name'],
            'department' => $faculty['department'],
            'action' => $action,
            'time' => $time,
            'date' => $date
        ]
    ]);
}

?>