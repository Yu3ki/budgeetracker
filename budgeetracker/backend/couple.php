<?php
session_start();
include 'config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';

function ensure_couple_schema($conn) {
    $conn->query("CREATE TABLE IF NOT EXISTS couples (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user1_id INT NOT NULL,
        user2_id INT NOT NULL,
        status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user1_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (user2_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_couple (user1_id, user2_id),
        INDEX idx_couple_status (status),
        INDEX idx_user1_status (user1_id, status),
        INDEX idx_user2_status (user2_id, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $updated_check = $conn->query("SHOW COLUMNS FROM couples LIKE 'updated_at'");
    if ($updated_check && $updated_check->num_rows === 0) {
        $conn->query("ALTER TABLE couples ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
    }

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

    $note_check = $conn->query("SHOW COLUMNS FROM transactions LIKE 'note'");
    if ($note_check && $note_check->num_rows === 0) {
        $conn->query("ALTER TABLE transactions ADD COLUMN note TEXT NULL AFTER date");
    }

    $shared_check = $conn->query("SHOW COLUMNS FROM transactions LIKE 'is_couple_shared'");
    if ($shared_check && $shared_check->num_rows === 0) {
        $conn->query("ALTER TABLE transactions ADD COLUMN is_couple_shared TINYINT(1) NOT NULL DEFAULT 0 AFTER note");
    }

    $couple_id_check = $conn->query("SHOW COLUMNS FROM transactions LIKE 'couple_id'");
    if ($couple_id_check && $couple_id_check->num_rows === 0) {
        $conn->query("ALTER TABLE transactions ADD COLUMN couple_id INT NULL AFTER is_couple_shared");
        $conn->query("CREATE INDEX idx_couple_shared ON transactions (couple_id, is_couple_shared, type)");
    }

    $conn->query("CREATE TABLE IF NOT EXISTS couple_budgets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        couple_id INT NOT NULL,
        month CHAR(7) NOT NULL,
        budget_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (couple_id) REFERENCES couples(id) ON DELETE CASCADE,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_couple_month (couple_id, month),
        INDEX idx_budget_month (month)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

function create_alert($conn, $target_user_id, $title, $message, $type = 'info') {
    $stmt = $conn->prepare("INSERT INTO alerts (user_id, title, message, type, is_read) VALUES (?, ?, ?, ?, 0)");
    $stmt->bind_param('isss', $target_user_id, $title, $message, $type);
    $stmt->execute();
}

function get_user_public($conn, $id) {
    $stmt = $conn->prepare("SELECT id, username, email, fullname FROM users WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function get_accepted_couple($conn, $target_user_id) {
    $stmt = $conn->prepare("SELECT id, user1_id, user2_id, status, created_at FROM couples WHERE status = 'accepted' AND (user1_id = ? OR user2_id = ?) LIMIT 1");
    $stmt->bind_param('ii', $target_user_id, $target_user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function get_shared_total($conn, $target_user_id, $couple_id, $month = null) {
    if ($month) {
        $start = $month . '-01';
        $end = date('Y-m-d', strtotime($start . ' +1 month'));
        $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) AS total FROM transactions WHERE user_id = ? AND couple_id = ? AND is_couple_shared = 1 AND type = 'expense' AND date >= ? AND date < ?");
        $stmt->bind_param('iiss', $target_user_id, $couple_id, $start, $end);
    } else {
        $stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) AS total FROM transactions WHERE user_id = ? AND couple_id = ? AND is_couple_shared = 1 AND type = 'expense'");
        $stmt->bind_param('ii', $target_user_id, $couple_id);
    }
    $stmt->execute();
    return (float) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
}

function get_shared_transactions($conn, $user_id, $partner_id, $couple_id) {
    $stmt = $conn->prepare("SELECT t.id, t.user_id, u.username, u.fullname, t.description, t.category, t.amount, t.type, t.date, COALESCE(t.note, '') AS note, t.created_at
                            FROM transactions t
                            JOIN users u ON u.id = t.user_id
                            WHERE t.type = 'expense'
                              AND t.is_couple_shared = 1
                              AND t.couple_id = ?
                              AND t.user_id IN (?, ?)
                            ORDER BY t.date DESC, t.created_at DESC");
    $stmt->bind_param('iii', $couple_id, $user_id, $partner_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $row['owner'] = ((int)$row['user_id'] === $user_id) ? 'me' : 'partner';
        $rows[] = $row;
    }
    return $rows;
}

function get_budget($conn, $couple_id, $month) {
    $stmt = $conn->prepare("SELECT id, couple_id, month, budget_amount, created_by, updated_at FROM couple_budgets WHERE couple_id = ? AND month = ? LIMIT 1");
    $stmt->bind_param('is', $couple_id, $month);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        return ['month' => $month, 'budget_amount' => 0, 'spent' => 0, 'remaining' => 0, 'progress' => 0, 'is_set' => false];
    }
    return $row;
}

function output_state($conn, $user_id) {
    $current_user = get_user_public($conn, $user_id);
    $accepted = get_accepted_couple($conn, $user_id);
    $partner = null;
    $shared_transactions = [];
    $current_month = date('Y-m');
    $totals = [
        'my_shared_expenses' => 0,
        'partner_shared_expenses' => 0,
        'combined_shared_expenses' => 0,
        'month_my_shared_expenses' => 0,
        'month_partner_shared_expenses' => 0,
        'month_combined_shared_expenses' => 0
    ];
    $budget = ['month' => $current_month, 'budget_amount' => 0, 'spent' => 0, 'remaining' => 0, 'progress' => 0, 'is_set' => false];

    if ($accepted) {
        $couple_id = (int)$accepted['id'];
        $partner_id = ((int)$accepted['user1_id'] === $user_id) ? (int)$accepted['user2_id'] : (int)$accepted['user1_id'];
        $partner = get_user_public($conn, $partner_id);
        $shared_transactions = get_shared_transactions($conn, $user_id, $partner_id, $couple_id);
        $totals['my_shared_expenses'] = get_shared_total($conn, $user_id, $couple_id);
        $totals['partner_shared_expenses'] = get_shared_total($conn, $partner_id, $couple_id);
        $totals['combined_shared_expenses'] = $totals['my_shared_expenses'] + $totals['partner_shared_expenses'];
        $totals['month_my_shared_expenses'] = get_shared_total($conn, $user_id, $couple_id, $current_month);
        $totals['month_partner_shared_expenses'] = get_shared_total($conn, $partner_id, $couple_id, $current_month);
        $totals['month_combined_shared_expenses'] = $totals['month_my_shared_expenses'] + $totals['month_partner_shared_expenses'];
        $budget_row = get_budget($conn, $couple_id, $current_month);
        $budget_amount = (float)($budget_row['budget_amount'] ?? 0);
        $spent = $totals['month_combined_shared_expenses'];
        $remaining = $budget_amount - $spent;
        $budget = [
            'month' => $current_month,
            'budget_amount' => $budget_amount,
            'spent' => $spent,
            'remaining' => $remaining,
            'progress' => $budget_amount > 0 ? min(999, round(($spent / $budget_amount) * 100, 1)) : 0,
            'is_set' => $budget_amount > 0
        ];
    }

    $incoming_stmt = $conn->prepare("SELECT c.id, c.user1_id AS sender_id, u.username, u.fullname, u.email, c.created_at FROM couples c JOIN users u ON u.id = c.user1_id WHERE c.user2_id = ? AND c.status = 'pending' ORDER BY c.created_at DESC");
    $incoming_stmt->bind_param('i', $user_id);
    $incoming_stmt->execute();
    $incoming = [];
    $incoming_result = $incoming_stmt->get_result();
    while ($row = $incoming_result->fetch_assoc()) $incoming[] = $row;

    $outgoing_stmt = $conn->prepare("SELECT c.id, c.user2_id AS receiver_id, u.username, u.fullname, u.email, c.created_at FROM couples c JOIN users u ON u.id = c.user2_id WHERE c.user1_id = ? AND c.status = 'pending' ORDER BY c.created_at DESC");
    $outgoing_stmt->bind_param('i', $user_id);
    $outgoing_stmt->execute();
    $outgoing = [];
    $outgoing_result = $outgoing_stmt->get_result();
    while ($row = $outgoing_result->fetch_assoc()) $outgoing[] = $row;

    echo json_encode([
        'success' => true,
        'current_user' => $current_user,
        'linked' => (bool)$accepted,
        'couple' => $accepted,
        'partner' => $partner,
        'incoming_requests' => $incoming,
        'outgoing_requests' => $outgoing,
        'shared_transactions' => $shared_transactions,
        'totals' => $totals,
        'budget' => $budget
    ]);
    exit();
}

ensure_couple_schema($conn);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    output_state($conn, $user_id);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input) || empty($input['action'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing action']);
    exit();
}

$action = $input['action'];

if ($action === 'send_request') {
    $identifier = ltrim(trim($input['partner'] ?? ''), '@');
    if ($identifier === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Please enter partner username or email']);
        exit();
    }

    $partner_stmt = $conn->prepare("SELECT id, username, email, fullname FROM users WHERE username = ? OR email = ? LIMIT 1");
    $partner_stmt->bind_param('ss', $identifier, $identifier);
    $partner_stmt->execute();
    $partner = $partner_stmt->get_result()->fetch_assoc();

    if (!$partner) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Partner account not found. Ask your partner to register first.']);
        exit();
    }

    $partner_id = (int)$partner['id'];
    if ($partner_id === $user_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'You cannot link with your own account']);
        exit();
    }

    if (get_accepted_couple($conn, $user_id) || get_accepted_couple($conn, $partner_id)) {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'One of these accounts is already linked with a partner']);
        exit();
    }

    $existing_stmt = $conn->prepare("SELECT id, status FROM couples WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?) LIMIT 1");
    $existing_stmt->bind_param('iiii', $user_id, $partner_id, $partner_id, $user_id);
    $existing_stmt->execute();
    $existing = $existing_stmt->get_result()->fetch_assoc();

    if ($existing && $existing['status'] === 'pending') {
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'A pending request already exists between these accounts']);
        exit();
    }

    if ($existing) {
        $request_id = (int)$existing['id'];
        $update_stmt = $conn->prepare("UPDATE couples SET user1_id = ?, user2_id = ?, status = 'pending', created_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $update_stmt->bind_param('iii', $user_id, $partner_id, $request_id);
        $update_stmt->execute();
    } else {
        $insert_stmt = $conn->prepare("INSERT INTO couples (user1_id, user2_id, status) VALUES (?, ?, 'pending')");
        $insert_stmt->bind_param('ii', $user_id, $partner_id);
        $insert_stmt->execute();
        $request_id = $conn->insert_id;
    }

    create_alert($conn, $partner_id, 'New couple invitation', '@' . $username . ' sent you a couple workspace invitation. Open Couple Management to accept or reject it.', 'info');
    create_alert($conn, $user_id, 'Invitation sent', 'Your couple invitation was sent to @' . $partner['username'] . '. You will be notified when they accept or reject it.', 'info');

    echo json_encode(['success' => true, 'message' => 'Invite sent to @' . $partner['username'] . '. Notification created.', 'request_id' => $request_id]);
    exit();
}

if ($action === 'accept_request' || $action === 'reject_request') {
    $request_id = (int)($input['request_id'] ?? 0);
    $request_stmt = $conn->prepare("SELECT id, user1_id, user2_id FROM couples WHERE id = ? AND user2_id = ? AND status = 'pending' LIMIT 1");
    $request_stmt->bind_param('ii', $request_id, $user_id);
    $request_stmt->execute();
    $request = $request_stmt->get_result()->fetch_assoc();

    if (!$request) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Pending request not found']);
        exit();
    }

    $sender_id = (int)$request['user1_id'];

    if ($action === 'accept_request') {
        if (get_accepted_couple($conn, $user_id) || get_accepted_couple($conn, $sender_id)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'One of these accounts is already linked with another partner']);
            exit();
        }

        $conn->begin_transaction();
        try {
            $reject_others = $conn->prepare("UPDATE couples SET status = 'rejected', updated_at = CURRENT_TIMESTAMP WHERE status = 'pending' AND id <> ? AND (user1_id IN (?, ?) OR user2_id IN (?, ?))");
            $reject_others->bind_param('iiiii', $request_id, $user_id, $sender_id, $user_id, $sender_id);
            $reject_others->execute();
            $accept_stmt = $conn->prepare("UPDATE couples SET status = 'accepted', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $accept_stmt->bind_param('i', $request_id);
            $accept_stmt->execute();
            $conn->commit();
        } catch (Throwable $e) {
            $conn->rollback();
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to accept request']);
            exit();
        }

        create_alert($conn, $sender_id, 'Couple invitation accepted', '@' . $username . ' accepted your invitation. Your shared budget workspace is now active.', 'info');
        create_alert($conn, $user_id, 'Couple workspace connected', 'You accepted the invitation. Your shared budget workspace is now active.', 'info');
        echo json_encode(['success' => true, 'message' => 'Request accepted. Shared budget workspace is active.']);
        exit();
    }

    $reject_stmt = $conn->prepare("UPDATE couples SET status = 'rejected', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $reject_stmt->bind_param('i', $request_id);
    $reject_stmt->execute();
    create_alert($conn, $sender_id, 'Couple invitation rejected', '@' . $username . ' rejected your couple invitation.', 'warning');
    create_alert($conn, $user_id, 'Invitation rejected', 'You rejected the couple invitation.', 'warning');
    echo json_encode(['success' => true, 'message' => 'Request rejected.']);
    exit();
}

if ($action === 'cancel_request') {
    $request_id = (int)($input['request_id'] ?? 0);
    $request_stmt = $conn->prepare("SELECT id, user2_id FROM couples WHERE id = ? AND user1_id = ? AND status = 'pending' LIMIT 1");
    $request_stmt->bind_param('ii', $request_id, $user_id);
    $request_stmt->execute();
    $request = $request_stmt->get_result()->fetch_assoc();

    if (!$request) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Sent request not found']);
        exit();
    }

    $receiver_id = (int)$request['user2_id'];
    $stmt = $conn->prepare("UPDATE couples SET status = 'rejected', updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    $stmt->bind_param('i', $request_id);
    $stmt->execute();
    create_alert($conn, $receiver_id, 'Couple invitation cancelled', '@' . $username . ' cancelled the couple invitation.', 'warning');
    create_alert($conn, $user_id, 'Invitation cancelled', 'Your sent couple invitation was cancelled.', 'warning');
    echo json_encode(['success' => true, 'message' => 'Invitation cancelled.']);
    exit();
}

if ($action === 'add_shared_expense') {
    $accepted = get_accepted_couple($conn, $user_id);
    if (!$accepted) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You must connect with a partner before adding couple expenses']);
        exit();
    }

    $description = trim($input['description'] ?? '');
    $category = trim($input['category'] ?? 'Other');
    $amount = (float)($input['amount'] ?? 0);
    $date = trim($input['date'] ?? date('Y-m-d'));
    $note = trim($input['note'] ?? '');

    if ($description === '' || $category === '' || $date === '' || $amount <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Please fill in description, category, amount, and date']);
        exit();
    }

    $couple_id = (int)$accepted['id'];
    $partner_id = ((int)$accepted['user1_id'] === $user_id) ? (int)$accepted['user2_id'] : (int)$accepted['user1_id'];
    $stmt = $conn->prepare("INSERT INTO transactions (user_id, description, category, amount, type, date, note, is_couple_shared, couple_id) VALUES (?, ?, ?, ?, 'expense', ?, ?, 1, ?)");
    $stmt->bind_param('issdssi', $user_id, $description, $category, $amount, $date, $note, $couple_id);

    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to add shared expense']);
        exit();
    }

    create_alert($conn, $partner_id, 'New shared couple expense', '@' . $username . ' added a couple expense: ' . $description . ' - $' . number_format($amount, 2), 'info');
    create_alert($conn, $user_id, 'Shared expense added', 'Your couple expense was added to the shared workspace.', 'info');

    echo json_encode(['success' => true, 'message' => 'Shared couple expense added. Your partner was notified.', 'id' => $conn->insert_id]);
    exit();
}

if ($action === 'set_budget') {
    $accepted = get_accepted_couple($conn, $user_id);
    if (!$accepted) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You must connect with a partner before setting a couple budget']);
        exit();
    }

    $couple_id = (int)$accepted['id'];
    $partner_id = ((int)$accepted['user1_id'] === $user_id) ? (int)$accepted['user2_id'] : (int)$accepted['user1_id'];
    $month = trim($input['month'] ?? date('Y-m'));
    $amount = (float)($input['budget_amount'] ?? 0);

    if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Budget month must use YYYY-MM format']);
        exit();
    }

    if ($amount < 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Budget amount cannot be negative']);
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO couple_budgets (couple_id, month, budget_amount, created_by) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE budget_amount = VALUES(budget_amount), created_by = VALUES(created_by), updated_at = CURRENT_TIMESTAMP");
    $stmt->bind_param('isdi', $couple_id, $month, $amount, $user_id);
    if (!$stmt->execute()) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to save couple budget']);
        exit();
    }

    create_alert($conn, $partner_id, 'Couple budget updated', '@' . $username . ' updated the shared budget for ' . $month . ' to $' . number_format($amount, 2), 'info');
    create_alert($conn, $user_id, 'Couple budget saved', 'Your shared budget for ' . $month . ' was saved.', 'info');
    echo json_encode(['success' => true, 'message' => 'Couple budget saved.']);
    exit();
}

if ($action === 'delete_shared_expense') {
    $expense_id = (int)($input['expense_id'] ?? 0);
    $accepted = get_accepted_couple($conn, $user_id);
    if (!$accepted) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'No active couple workspace']);
        exit();
    }
    $couple_id = (int)$accepted['id'];
    $stmt = $conn->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ? AND couple_id = ? AND is_couple_shared = 1");
    $stmt->bind_param('iii', $expense_id, $user_id, $couple_id);
    $stmt->execute();
    echo json_encode(['success' => true, 'message' => 'Shared expense deleted.']);
    exit();
}

if ($action === 'disconnect') {
    $accepted = get_accepted_couple($conn, $user_id);
    if (!$accepted) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'No active partner connection']);
        exit();
    }

    $partner_id = ((int)$accepted['user1_id'] === $user_id) ? (int)$accepted['user2_id'] : (int)$accepted['user1_id'];
    $couple_id = (int)$accepted['id'];
    $delete_stmt = $conn->prepare("DELETE FROM couples WHERE id = ? AND status = 'accepted'");
    $delete_stmt->bind_param('i', $couple_id);
    $delete_stmt->execute();
    create_alert($conn, $partner_id, 'Partner disconnected', '@' . $username . ' disconnected the couple workspace. You can no longer view the shared couple expenses together.', 'warning');
    create_alert($conn, $user_id, 'Partner disconnected', 'You disconnected the couple workspace. Shared budget access has stopped.', 'warning');
    echo json_encode(['success' => true, 'message' => 'Partner disconnected. Shared budget access stopped.']);
    exit();
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Unknown action']);
?>
