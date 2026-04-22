<?php
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$conn = getDBConnection();

$faculty_id = $data['faculty_id'];
$type = $data['leave_type'];
$days = (int)$data['days'];
$start = $data['start_date'];
$end = $data['end_date'];

if (!$faculty_id || !$type || !$days || !$start || !$end) {
    echo json_encode(['success' => false, 'message' => 'Missing fields']);
    exit;
}

if (strtotime($end) < strtotime($start)) {
    echo json_encode(['success' => false, 'message' => 'Invalid dates']);
    exit;
}

// INSERT AS PENDING
$sql = "INSERT INTO leave_applications 
        (faculty_id, leave_type, days, start_date, end_date, status)
        VALUES (?, ?, ?, ?, ?, 'pending')";

executeQuery($conn, $sql, 'isiss', [
    $faculty_id,
    $type,
    $days,
    $start,
    $end
]);

echo json_encode([
    'success' => true,
    'message' => 'Leave submitted and pending approval'
]);
