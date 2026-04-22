<?php

/**
 * Faculty API Endpoints
 * Place this file in: api/faculty.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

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
        case 'PUT':
            handlePut($conn);
            break;
        case 'DELETE':
            handleDelete($conn);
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

function handleGet($conn)
{

    // ✅ PRIORITY: check RFID first
    if (isset($_GET['rfid'])) {
        $rfid = $_GET['rfid'];

        $sql = "SELECT id, name, rfid FROM faculty WHERE rfid = ?";
        $stmt = executeQuery($conn, $sql, 's', [$rfid]);
        $faculty = fetchResults($stmt);

        echo json_encode([
            'success' => true,
            'data' => $faculty
        ]);
        return; // ⛔ STOP here
    }

    // ✅ DEFAULT: return all faculty
    $sql = "SELECT id, name, rfid, department, email, phone, position, created_at FROM faculty ORDER BY name ASC";
    $stmt = executeQuery($conn, $sql);
    $faculty = fetchResults($stmt);

    echo json_encode([
        'success' => true,
        'data' => $faculty
    ]);
}

function handlePost($conn)
{
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['name']) || !isset($data['rfid']) || !isset($data['department']) || !isset($data['email'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }

    // Check if RFID already exists
    $checkSql = "SELECT id FROM faculty WHERE rfid = ?";
    $stmt = executeQuery($conn, $checkSql, 's', [$data['rfid']]);
    if (count(fetchResults($stmt)) > 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'RFID already exists']);
        return;
    }

    $sql = "INSERT INTO faculty (name, rfid, department, email, phone, position) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = executeQuery($conn, $sql, 'ssssss', [
        $data['name'],
        $data['rfid'],
        $data['department'],
        $data['email'],
        $data['phone'] ?? null,
        $data['position'] ?? null
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Faculty added successfully',
        'id' => $conn->insert_id
    ]);
}

function handlePut($conn)
{
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['id']) || !isset($data['name']) || !isset($data['department']) || !isset($data['email'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }

    $sql = "UPDATE faculty SET name = ?, department = ?, email = ?, phone = ?, position = ? WHERE id = ?";
    $stmt = executeQuery($conn, $sql, 'sssssi', [
        $data['name'],
        $data['department'],
        $data['email'],
        $data['phone'] ?? null,
        $data['position'] ?? null,
        $data['id']
    ]);

    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Faculty updated successfully']);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Faculty not found']);
    }
}

function handleDelete($conn)
{
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing faculty ID']);
        return;
    }

    $sql = "DELETE FROM faculty WHERE id = ?";
    $stmt = executeQuery($conn, $sql, 'i', [$data['id']]);

    if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Faculty deleted successfully']);
    } else {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Faculty not found']);
    }
}
