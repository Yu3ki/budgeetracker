<?php
session_start();
include 'config.php';

// Destroy session
session_destroy();

echo json_encode(['success' => true, 'message' => 'Logout successful']);
?>
