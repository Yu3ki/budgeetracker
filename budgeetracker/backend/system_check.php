<?php
// System check and validation script
header("Content-Type: application/json");

$checks = [
    'php_version' => [
        'name' => 'PHP Version',
        'required' => '7.4',
        'current' => PHP_VERSION,
        'status' => version_compare(PHP_VERSION, '7.4', '>=') ? 'pass' : 'fail'
    ],
    'mysqli' => [
        'name' => 'MySQLi Extension',
        'required' => 'Enabled',
        'current' => extension_loaded('mysqli') ? 'Enabled' : 'Disabled',
        'status' => extension_loaded('mysqli') ? 'pass' : 'fail'
    ],
    'session' => [
        'name' => 'Session Support',
        'required' => 'Enabled',
        'current' => extension_loaded('session') ? 'Enabled' : 'Disabled',
        'status' => extension_loaded('session') ? 'pass' : 'fail'
    ],
    'json' => [
        'name' => 'JSON Support',
        'required' => 'Enabled',
        'current' => extension_loaded('json') ? 'Enabled' : 'Disabled',
        'status' => extension_loaded('json') ? 'pass' : 'fail'
    ]
];

// Try to connect to database
$db_check = [
    'name' => 'Database Connection',
    'required' => 'Connected',
    'current' => 'Testing...',
    'status' => 'unknown'
];

try {
    include 'config.php';
    if ($conn->connect_error) {
        $db_check['current'] = $conn->connect_error;
        $db_check['status'] = 'fail';
    } else {
        $db_check['current'] = 'Connected to ' . DB_HOST;
        $db_check['status'] = 'pass';
        
        // Check if database exists
        $result = $conn->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'");
        if ($result->num_rows === 0) {
            $db_check['current'] .= ' (Database not initialized - run init_db.php)';
            $db_check['status'] = 'warn';
        }
    }
} catch (Exception $e) {
    $db_check['current'] = 'Connection failed: ' . $e->getMessage();
    $db_check['status'] = 'fail';
}

$checks['database'] = $db_check;

// Calculate overall status
$overall = 'pass';
foreach ($checks as $check) {
    if ($check['status'] === 'fail') {
        $overall = 'fail';
        break;
    }
    if ($check['status'] === 'warn' && $overall !== 'fail') {
        $overall = 'warn';
    }
}

echo json_encode([
    'overall' => $overall,
    'checks' => $checks,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>
