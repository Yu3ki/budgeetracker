<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = (int) $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $conn->prepare("SELECT id, title, message, type, is_read, created_at FROM alerts WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $alerts = [];
    $unread_count = 0;
    while ($row = $result->fetch_assoc()) {
        if ((int) $row['is_read'] === 0) {
            $unread_count++;
        }
        $alerts[] = $row;
    }

    echo json_encode([
        'success' => true,
        'alerts' => $alerts,
        'unread_count' => $unread_count
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? 'mark_read';

    if ($action === 'mark_all_read') {
        $stmt = $conn->prepare("UPDATE alerts SET is_read = 1 WHERE user_id = ?");
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        echo json_encode(['success' => true, 'message' => 'All alerts marked as read']);
        exit();
    }

    if (!isset($input['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing alert id']);
        exit();
    }

    $id = (int) $input['id'];
    $stmt = $conn->prepare("UPDATE alerts SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param('ii', $id, $user_id);
    $stmt->execute();

    echo json_encode(['success' => true, 'message' => 'Alert marked as read']);
    exit();
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
?>
