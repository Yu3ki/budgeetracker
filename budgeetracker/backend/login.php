<?php
session_start();
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents("php://input"), true);
    
    // Validate input
    if (!isset($input['username']) || !isset($input['password'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Missing username or password']);
        exit();
    }
    
    $username = $conn->real_escape_string($input['username']);
    
    // Query database for user
    $sql = "SELECT id, fullname, email, password FROM users WHERE username = '$username'";
    $result = $conn->query($sql);
    
    if ($result->num_rows === 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
        exit();
    }
    
    $user = $result->fetch_assoc();
    
    // Verify password
    if (!password_verify($input['password'], $user['password'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
        exit();
    }
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $username;
    $_SESSION['fullname'] = $user['fullname'];
    
    // For demo, determine role based on username
    $role = ($username === 'admin') ? 'admin' : 'user';
    $_SESSION['role'] = $role;
    
    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'user' => [
            'id' => $user['id'],
            'username' => $username,
            'fullname' => $user['fullname'],
            'email' => $user['email'],
            'role' => $role
        ]
    ]);
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
