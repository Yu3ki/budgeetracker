<?php
include 'config.php';

$users_sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$conn->query($users_sql);

$transactions_sql = "CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    description VARCHAR(255) NOT NULL,
    category VARCHAR(50) NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    date DATE NOT NULL,
    note TEXT NULL,
    is_couple_shared TINYINT(1) NOT NULL DEFAULT 0,
    couple_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_date (user_id, date),
    INDEX idx_type (type),
    INDEX idx_user_type (user_id, type),
    INDEX idx_couple_shared (couple_id, is_couple_shared, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$conn->query($transactions_sql);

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

$couples_sql = "CREATE TABLE IF NOT EXISTS couples (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user1_id INT NOT NULL,
    user2_id INT NOT NULL,
    status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user1_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (user2_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_couple (user1_id, user2_id),
    INDEX idx_couple_status (status),
    INDEX idx_user1_status (user1_id, status),
    INDEX idx_user2_status (user2_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$conn->query($couples_sql);

$couple_updated_check = $conn->query("SHOW COLUMNS FROM couples LIKE 'updated_at'");
if ($couple_updated_check && $couple_updated_check->num_rows === 0) {
    $conn->query("ALTER TABLE couples ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
}



$couple_budgets_sql = "CREATE TABLE IF NOT EXISTS couple_budgets (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$conn->query($couple_budgets_sql);

$alerts_sql = "CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$conn->query($alerts_sql);

echo json_encode([
    'success' => true,
    'message' => 'Database initialized/updated successfully'
]);
?>
