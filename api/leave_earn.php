<?php
require_once '../config/database.php';

$conn = getDBConnection();

$currentMonth = date('Y-m');

// Get all faculty
$sql = "SELECT id FROM faculty";
$stmt = executeQuery($conn, $sql);
$facultyList = fetchResults($stmt);

foreach ($facultyList as $faculty) {
    $facultyId = $faculty['id'];

    // Check if already credited this month
    $checkSql = "SELECT * FROM leave_credits_log WHERE faculty_id = ? AND month = ?";
    $checkStmt = executeQuery($conn, $checkSql, 'is', [$facultyId, $currentMonth]);

    if (count(fetchResults($checkStmt)) > 0) {
        continue; // already credited
    }

    // Insert or update leave credits
    $creditSql = "
        INSERT INTO leave_credits (faculty_id, vacation_leave, sick_leave)
        VALUES (?, 1.25, 1.25)
        ON DUPLICATE KEY UPDATE
            vacation_leave = vacation_leave + 1.25,
            sick_leave = sick_leave + 1.25
    ";
    executeQuery($conn, $creditSql, 'i', [$facultyId]);

    // Log it
    $logSql = "INSERT INTO leave_credits_log (faculty_id, month) VALUES (?, ?)";
    executeQuery($conn, $logSql, 'is', [$facultyId, $currentMonth]);
}

echo json_encode(['success' => true, 'message' => 'Monthly leave credited']);
