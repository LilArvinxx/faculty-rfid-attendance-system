<?php
/**
 * Statistics API
 * Place this file in: api/stats.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$conn = getDBConnection();

try {
    $date = $_GET['date'] ?? date('Y-m-d');
    
    // Get total faculty count
    $totalSql = "SELECT COUNT(*) as total FROM faculty";
    $stmt = executeQuery($conn, $totalSql);
    $totalResult = fetchResults($stmt);
    $totalFaculty = $totalResult[0]['total'];
    
    // Get present count (latest action is 'in' for today)
    $presentSql = "SELECT COUNT(DISTINCT faculty_id) as present 
                   FROM (
                       SELECT faculty_id, action,
                              ROW_NUMBER() OVER (PARTITION BY faculty_id ORDER BY time DESC) as rn
                       FROM attendance_records
                       WHERE date = ?
                   ) as latest
                   WHERE rn = 1 AND action = 'in'";
    $stmt = executeQuery($conn, $presentSql, 's', [$date]);
    $presentResult = fetchResults($stmt);
    $presentCount = $presentResult[0]['present'];
    
    // Get on-time count (checked in before 9 AM)
    $onTimeSql = "SELECT COUNT(DISTINCT faculty_id) as on_time
                  FROM attendance_records
                  WHERE date = ? AND action = 'in' AND time < '09:00:00'";
    $stmt = executeQuery($conn, $onTimeSql, 's', [$date]);
    $onTimeResult = fetchResults($stmt);
    $onTimeCount = $onTimeResult[0]['on_time'];
    
    // Calculate other stats
    $absentCount = $totalFaculty - $presentCount;
    $lateCount = $presentCount - $onTimeCount;
    
    // Get department stats
    $deptSql = "SELECT 
                    f.department,
                    COUNT(f.id) as total,
                    COUNT(DISTINCT CASE 
                        WHEN latest.action = 'in' THEN latest.faculty_id 
                    END) as present
                FROM faculty f
                LEFT JOIN (
                    SELECT faculty_id, action,
                           ROW_NUMBER() OVER (PARTITION BY faculty_id ORDER BY time DESC) as rn
                    FROM attendance_records
                    WHERE date = ?
                ) as latest ON f.id = latest.faculty_id AND latest.rn = 1
                GROUP BY f.department";
    $stmt = executeQuery($conn, $deptSql, 's', [$date]);
    $deptStats = fetchResults($stmt);
    
    // Get weekly attendance data
    $weeklyData = [];
    for ($i = 6; $i >= 0; $i--) {
        $checkDate = date('Y-m-d', strtotime("-$i days"));
        $daySql = "SELECT COUNT(DISTINCT faculty_id) as present
                   FROM (
                       SELECT faculty_id, action,
                              ROW_NUMBER() OVER (PARTITION BY faculty_id ORDER BY time DESC) as rn
                       FROM attendance_records
                       WHERE date = ?
                   ) as latest
                   WHERE rn = 1 AND action = 'in'";
        $stmt = executeQuery($conn, $daySql, 's', [$checkDate]);
        $dayResult = fetchResults($stmt);
        $weeklyData[] = [
            'date' => $checkDate,
            'day' => date('D', strtotime($checkDate)),
            'present' => (int)$dayResult[0]['present'],
            'absent' => $totalFaculty - (int)$dayResult[0]['present']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'total' => (int)$totalFaculty,
            'present' => (int)$presentCount,
            'absent' => (int)$absentCount,
            'on_time' => (int)$onTimeCount,
            'late' => (int)$lateCount,
            'departments' => $deptStats,
            'weekly' => $weeklyData
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} finally {
    closeConnection($conn);
}
?>