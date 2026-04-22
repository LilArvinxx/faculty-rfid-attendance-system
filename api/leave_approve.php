<?php
require_once '../config/database.php';

$data = json_decode(file_get_contents("php://input"), true);

$conn = getDBConnection();
$conn->begin_transaction();

try {

    $appId = $data['application_id'];
    $action = $data['action']; // approve / disapprove
    $remarks = $data['remarks'] ?? '';
    $approvedDays = (float)($data['approved_days'] ?? 0);

    // CREDIT CONVERSION (1 day = 1.25 credits)
    $creditPerDay = 1.25;
    $credits = $approvedDays * $creditPerDay;

    // LOCK APPLICATION
    $sql = "SELECT * FROM leave_applications WHERE id = ? FOR UPDATE";
    $stmt = executeQuery($conn, $sql, 'i', [$appId]);
    $res = fetchResults($stmt);

    if (!$res) {
        throw new Exception("Application not found");
    }

    $app = $res[0];

    if ($app['status'] !== 'pending') {
        throw new Exception("Already processed");
    }

    $status = 'disapproved';

    // ================= APPROVE =================
    if ($action === 'approve') {

        if ($app['leave_type'] === 'vacation') {
            $update = "UPDATE leave_credits 
                       SET used_vacation = used_vacation + ? 
                       WHERE faculty_id = ?";
        } else {
            $update = "UPDATE leave_credits 
                       SET used_sick = used_sick + ? 
                       WHERE faculty_id = ?";
        }

        executeQuery($conn, $update, 'di', [
            $credits,
            $app['faculty_id']
        ]);

        $status = 'approved';
    }

    // ================= UPDATE APPLICATION =================
    $sql2 = "UPDATE leave_applications 
             SET status = ?, 
                 remarks = ?, 
                 approved_days = ?
             WHERE id = ?";

    executeQuery($conn, $sql2, 'ssii', [
        $status,
        $remarks,
        $approvedDays,
        $appId
    ]);

    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => "Leave " . $status
    ]);

} catch (Exception $e) {

    $conn->rollback();

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}