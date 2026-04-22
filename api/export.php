<?php
/**
 * Export API - Generate CSV reports
 * Place this file in: api/export.php
 */

require_once '../config/database.php';

$conn = getDBConnection();

try {
    $type = $_GET['type'] ?? 'attendance';
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;
    
    if ($type === 'attendance') {
        exportAttendance($conn, $startDate, $endDate);
    } elseif ($type === 'faculty') {
        exportFaculty($conn);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid export type']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    closeConnection($conn);
}

function exportAttendance($conn, $startDate, $endDate) {
    $sql = "SELECT 
                ar.id,
                f.name as faculty_name,
                f.rfid,
                f.department,
                f.email,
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
    
    $sql .= " ORDER BY ar.date DESC, ar.time DESC";
    
    if (!empty($types)) {
        $stmt = executeQuery($conn, $sql, $types, $params);
    } else {
        $stmt = executeQuery($conn, $sql);
    }
    
    $records = fetchResults($stmt);
    
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="attendance_report_' . date('Y-m-d') . '.csv"');
    
    // Open output stream
    $output = fopen('php://output', 'w');
    
    // Add CSV headers
    fputcsv($output, ['ID', 'Faculty Name', 'RFID', 'Department', 'Email', 'Action', 'Time', 'Date', 'Auto Logout']);
    
    // Add data rows
    foreach ($records as $record) {
        fputcsv($output, [
            $record['id'],
            $record['faculty_name'],
            $record['rfid'],
            $record['department'],
            $record['email'],
            strtoupper($record['action']),
            $record['time'],
            $record['date'],
            $record['auto_logout'] ? 'Yes' : 'No'
        ]);
    }
    
    fclose($output);
    exit();
}

function exportFaculty($conn) {
    $sql = "SELECT id, name, rfid, department, email, phone, position, created_at FROM faculty ORDER BY name ASC";
    $stmt = executeQuery($conn, $sql);
    $faculty = fetchResults($stmt);
    
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="faculty_list_' . date('Y-m-d') . '.csv"');
    
    // Open output stream
    $output = fopen('php://output', 'w');
    
    // Add CSV headers
    fputcsv($output, ['ID', 'Name', 'RFID', 'Department', 'Email', 'Phone', 'Position', 'Created At']);
    
    // Add data rows
    foreach ($faculty as $member) {
        fputcsv($output, [
            $member['id'],
            $member['name'],
            $member['rfid'],
            $member['department'],
            $member['email'],
            $member['phone'],
            $member['position'],
            $member['created_at']
        ]);
    }
    
    fclose($output);
    exit();
}
?>