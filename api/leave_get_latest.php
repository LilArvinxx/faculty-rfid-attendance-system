<?php
require_once '../config/database.php';

header('Content-Type: application/json');

$faculty_id = $_GET['faculty_id'] ?? null;

if (!$faculty_id) {
    echo json_encode([
        'success' => false,
        'message' => 'Missing faculty_id'
    ]);
    exit;
}

$conn = getDBConnection();

$sql = "SELECT * FROM leave_applications 
        WHERE faculty_id=? 
        ORDER BY id DESC LIMIT 1";

$stmt = executeQuery($conn, $sql, 'i', [$faculty_id]);
$result = fetchResults($stmt);

// IMPORTANT FIX
if (!$result || count($result) === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'No application found'
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'data' => $result[0]
]);
