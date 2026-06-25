<?php
session_start();
include 'config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Admin access required']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';

    switch ($action) {
        case 'stats':
            // Get platform statistics
            $stats_sql = "SELECT 
                         (SELECT COUNT(*) FROM users) as total_users,
                         (SELECT COUNT(*) FROM transactions) as total_transactions,
                         (SELECT SUM(amount) FROM transactions WHERE type = 'income') as total_income,
                         (SELECT SUM(amount) FROM transactions WHERE type = 'expense') as total_expense,
                         (SELECT COUNT(*) FROM transactions WHERE type = 'income') as income_count,
                         (SELECT COUNT(*) FROM transactions WHERE type = 'expense') as expense_count";
            
            $result = $conn->query($stats_sql)->fetch_assoc();
            
            echo json_encode([
                'success' => true,
                'stats' => [
                    'total_users' => (int)$result['total_users'],
                    'total_transactions' => (int)$result['total_transactions'],
                    'total_income' => (float)$result['total_income'] ?: 0,
                    'total_expense' => (float)$result['total_expense'] ?: 0,
                    'income_count' => (int)$result['income_count'],
                    'expense_count' => (int)$result['expense_count']
                ]
            ]);
            break;

        case 'users':
            // Get all users
            $users_sql = "SELECT id, fullname, username, email, created_at FROM users ORDER BY created_at DESC";
            $result = $conn->query($users_sql);
            
            $users = [];
            while ($row = $result->fetch_assoc()) {
                $users[] = $row;
            }
            
            echo json_encode([
                'success' => true,
                'users' => $users
            ]);
            break;

        case 'transactions':
            // Get all transactions with user info
            $trans_sql = "SELECT t.id, u.username, t.description, t.category, t.amount, t.type, t.date 
                         FROM transactions t 
                         JOIN users u ON t.user_id = u.id 
                         ORDER BY t.date DESC LIMIT 100";
            $result = $conn->query($trans_sql);
            
            $transactions = [];
            while ($row = $result->fetch_assoc()) {
                $transactions[] = $row;
            }
            
            echo json_encode([
                'success' => true,
                'transactions' => $transactions
            ]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
