<?php
require_once '../config/database.php';

$faculty_id = $_GET['faculty_id'];

$conn = getDBConnection();

$sql = "SELECT 
            vacation_leave,
            sick_leave,
            used_vacation,
            used_sick
        FROM leave_credits 
        WHERE faculty_id = ?";

$stmt = executeQuery($conn, $sql, 'i', [$faculty_id]);
$result = fetchResults($stmt);

echo json_encode($result);
