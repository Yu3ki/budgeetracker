<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = (int) $_SESSION['user_id'];

function ensure_alerts_table($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS alerts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type VARCHAR(50) NOT NULL,
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_read (user_id, is_read)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function ensure_transactions_note_column($conn) {
    $result = $conn->query("SHOW COLUMNS FROM transactions LIKE 'note'");
    if ($result && $result->num_rows === 0) {
        $conn->query("ALTER TABLE transactions ADD COLUMN note TEXT NULL AFTER date");
    }
    $shared = $conn->query("SHOW COLUMNS FROM transactions LIKE 'is_couple_shared'");
    if ($shared && $shared->num_rows === 0) {
        $conn->query("ALTER TABLE transactions ADD COLUMN is_couple_shared TINYINT(1) NOT NULL DEFAULT 0 AFTER note");
    }
    $couple = $conn->query("SHOW COLUMNS FROM transactions LIKE 'couple_id'");
    if ($couple && $couple->num_rows === 0) {
        $conn->query("ALTER TABLE transactions ADD COLUMN couple_id INT NULL AFTER is_couple_shared");
        $conn->query("CREATE INDEX idx_couple_shared ON transactions (couple_id, is_couple_shared, type)");
    }
}

function get_linked_partner_id($conn, $user_id) {
    $stmt = $conn->prepare("SELECT user1_id, user2_id FROM couples WHERE status = 'accepted' AND (user1_id = ? OR user2_id = ?) LIMIT 1");
    $stmt->bind_param('ii', $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return ((int)$row['user1_id'] === $user_id) ? (int)$row['user2_id'] : (int)$row['user1_id'];
    }
    return null;
}

function create_alert($conn, $target_user_id, $title, $message, $type = 'info') {
    $stmt = $conn->prepare("INSERT INTO alerts (user_id, title, message, type, is_read) VALUES (?, ?, ?, ?, 0)");
    $stmt->bind_param('isss', $target_user_id, $title, $message, $type);
    $stmt->execute();
}

ensure_transactions_note_column($conn);
ensure_alerts_table($conn);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $conn->prepare("SELECT id, description, category, amount, type, date, COALESCE(note, '') AS note, created_at FROM transactions WHERE user_id = ? ORDER BY date DESC, created_at DESC");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $transactions = [];
    while ($row = $result->fetch_assoc()) {
        $transactions[] = $row;
    }

    $totals_stmt = $conn->prepare("SELECT 
        COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
        FROM transactions WHERE user_id = ?");
    $totals_stmt->bind_param('i', $user_id);
    $totals_stmt->execute();
    $totals = $totals_stmt->get_result()->fetch_assoc();

    $total_income = (float) $totals['total_income'];
    $total_expense = (float) $totals['total_expense'];

    echo json_encode([
        'success' => true,
        'transactions' => $transactions,
        'totals' => [
            'income' => $total_income,
            'expense' => $total_expense,
            'balance' => $total_income - $total_expense
        ]
    ]);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON body']);
        exit();
    }

    $required = ['description', 'category', 'amount', 'type'];
    foreach ($required as $field) {
        if (!isset($input[$field]) || $input[$field] === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
            exit();
        }
    }

    $description = trim($input['description']);
    $category = trim($input['category']);
    $amount = (float) $input['amount'];
    $type = trim($input['type']);
    $date = isset($input['date']) && $input['date'] !== '' ? trim($input['date']) : date('Y-m-d');
    $note = isset($input['note']) ? trim($input['note']) : '';

    if (!in_array($type, ['income', 'expense'], true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Type must be income or expense']);
        exit();
    }

    if ($amount <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Amount must be greater than 0']);
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO transactions (user_id, description, category, amount, type, date, note) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('issdsss', $user_id, $description, $category, $amount, $type, $date, $note);

    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => ucfirst($type) . ' added successfully',
            'id' => $conn->insert_id
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error adding transaction']);
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!isset($input['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing transaction id']);
        exit();
    }

    $id = (int) $input['id'];
    $stmt = $conn->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
    $stmt->bind_param('ii', $id, $user_id);
    $stmt->execute();

    echo json_encode(['success' => true, 'message' => 'Transaction deleted successfully']);
    exit();
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
?>
