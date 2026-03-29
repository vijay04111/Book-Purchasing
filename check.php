<?php
/**
 * System Check Page
 * Verify that the Library Management System is properly configured
 */

session_start();

// Disable redirect to check system
$is_system_check = true;

$checks = array(
    'PHP Version' => array(
        'pass' => version_compare(PHP_VERSION, '7.4.0', '>='),
        'required' => '7.4.0+',
        'current' => PHP_VERSION,
        'type' => 'requirement'
    ),
    'MySQLi Extension' => array(
        'pass' => extension_loaded('mysqli'),
        'type' => 'extension'
    ),
    'PDO Extension' => array(
        'pass' => extension_loaded('pdo'),
        'type' => 'extension'
    ),
    'cURL Extension' => array(
        'pass' => extension_loaded('curl'),
        'type' => 'extension'
    ),
    'OpenSSL Extension' => array(
        'pass' => extension_loaded('openssl'),
        'type' => 'extension'
    ),
);

// Check file permissions
$files_to_check = array(
    'config.php' => 'readable',
    'includes/header.php' => 'readable',
    'includes/footer.php' => 'readable',
    'css/style.css' => 'readable',
    'js/script.js' => 'readable',
);

$file_checks = array();
$base_path = dirname(__FILE__) . '/';

foreach ($files_to_check as $file => $permission) {
    $file_path = $base_path . $file;
    $exists = file_exists($file_path);
    $file_checks[$file] = array(
        'exists' => $exists,
        'readable' => $exists && is_readable($file_path),
        'writable' => $exists && is_writable($file_path),
    );
}

// Check database connection
$db_check = array();
try {
    require_once 'config.php';
    if ($conn->connect_error) {
        $db_check['connected'] = false;
        $db_check['error'] = $conn->connect_error;
    } else {
        $db_check['connected'] = true;
        $db_check['error'] = null;
        
        // Check tables
        $tables = array('admins', 'books', 'users', 'issued_books');
        $db_check['tables'] = array();
        
        foreach ($tables as $table) {
            $result = $conn->query("SHOW TABLES LIKE '$table'");
            $db_check['tables'][$table] = ($result && $result->num_rows > 0);
        }
        
        $conn->close();
    }
} catch (Exception $e) {
    $db_check['connected'] = false;
    $db_check['error'] = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Check - Library Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .check-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            padding: 40px;
            max-width: 800px;
            margin: 0 auto;
        }
        .check-header {
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 20px;
        }
        .check-header h1 {
            color: #667eea;
            font-size: 28px;
            margin-bottom: 10px;
        }
        .check-section {
            margin-bottom: 30px;
        }
        .check-section h3 {
            color: #333;
            font-size: 18px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
            padding-left: 15px;
        }
        .check-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 15px;
            border-bottom: 1px solid #e5e7eb;
        }
        .check-item:last-child {
            border-bottom: none;
        }
        .check-item-name {
            font-size: 14px;
            color: #555;
        }
        .check-item-status {
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
        }
        .status-pass {
            background: #d1fae5;
            color: #065f46;
        }
        .status-fail {
            background: #fee2e2;
            color: #991b1b;
        }
        .status-warning {
            background: #fef3c7;
            color: #92400e;
        }
        .check-value {
            color: #667eea;
            font-weight: 500;
            margin-left: 10px;
        }
        .footer-text {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            color: #666;
            font-size: 13px;
        }
        .success-box {
            background: #d1fae5;
            border-left: 4px solid #10b981;
            padding: 15px;
            border-radius: 5px;
            color: #065f46;
            margin-top: 20px;
        }
        .error-box {
            background: #fee2e2;
            border-left: 4px solid #ef4444;
            padding: 15px;
            border-radius: 5px;
            color: #991b1b;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="check-container">
        <div class="check-header">
            <h1><i class="fas fa-stethoscope"></i> System Health Check</h1>
            <p>Library Management System Configuration Verification</p>
        </div>

        <!-- PHP & Extensions -->
        <div class="check-section">
            <h3><i class="fas fa-cogs"></i> System Requirements</h3>
            <?php foreach ($checks as $name => $check): ?>
                <div class="check-item">
                    <span class="check-item-name">
                        <?php echo htmlspecialchars($name); ?>
                        <?php if (isset($check['current'])): ?>
                            <span class="check-value">(<?php echo htmlspecialchars($check['current']); ?>)</span>
                        <?php endif; ?>
                    </span>
                    <span class="check-item-status <?php echo $check['pass'] ? 'status-pass' : 'status-fail'; ?>">
                        <?php echo $check['pass'] ? '✓ OK' : '✗ FAIL'; ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Files -->
        <div class="check-section">
            <h3><i class="fas fa-files"></i> File Structure</h3>
            <?php foreach ($file_checks as $file => $status): ?>
                <div class="check-item">
                    <span class="check-item-name"><?php echo htmlspecialchars($file); ?></span>
                    <span class="check-item-status <?php echo $status['exists'] && $status['readable'] ? 'status-pass' : 'status-fail'; ?>">
                        <?php 
                        if (!$status['exists']) {
                            echo '✗ NOT FOUND';
                        } elseif (!$status['readable']) {
                            echo '✗ NOT READABLE';
                        } else {
                            echo '✓ OK';
                        }
                        ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Database -->
        <div class="check-section">
            <h3><i class="fas fa-database"></i> Database Configuration</h3>
            <div class="check-item">
                <span class="check-item-name">Database Connection</span>
                <span class="check-item-status <?php echo $db_check['connected'] ? 'status-pass' : 'status-fail'; ?>">
                    <?php echo $db_check['connected'] ? '✓ OK' : '✗ FAILED'; ?>
                </span>
            </div>
            
            <?php if (!$db_check['connected']): ?>
                <div class="error-box">
                    <strong>Connection Error:</strong><br>
                    <?php echo htmlspecialchars($db_check['error']); ?><br><br>
                    <small>Make sure:</small><br>
                    • MySQL is running in XAMPP<br>
                    • Database credentials in config.php are correct<br>
                    • Database "library_management" exists<br>
                    • Database.sql has been imported
                </div>
            <?php else: ?>
                <?php foreach ($db_check['tables'] as $table => $exists): ?>
                    <div class="check-item">
                        <span class="check-item-name">Table: <?php echo htmlspecialchars($table); ?></span>
                        <span class="check-item-status <?php echo $exists ? 'status-pass' : 'status-fail'; ?>">
                            <?php echo $exists ? '✓ EXISTS' : '✗ NOT FOUND'; ?>
                        </span>
                    </div>
                <?php endforeach; ?>
                <div class="success-box">
                    ✓ Database is properly configured!
                </div>
            <?php endif; ?>
        </div>

        <!-- Summary -->
        <div class="check-section">
            <h3><i class="fas fa-check-circle"></i> Summary</h3>
            <?php 
            $all_pass = true;
            foreach ($checks as $check) {
                if (!$check['pass']) $all_pass = false;
            }
            foreach ($file_checks as $status) {
                if (!$status['exists'] || !$status['readable']) $all_pass = false;
            }
            if (!$db_check['connected']) $all_pass = false;
            ?>
            
            <?php if ($all_pass): ?>
                <div class="success-box">
                    <strong>✓ All systems are GO!</strong><br>
                    Your Library Management System is ready to use.<br>
                    <br>
                    <a href="index.php" class="btn btn-success btn-sm mt-2">
                        <i class="fas fa-sign-in-alt"></i> Go to Login
                    </a>
                </div>
            <?php else: ?>
                <div class="error-box">
                    <strong>✗ Some issues detected</strong><br>
                    Please fix the issues marked as FAILED above before using the system.
                </div>
            <?php endif; ?>
        </div>

        <div class="footer-text">
            <p>Library Management System v1.0</p>
            <p>Access this page at: <code>http://localhost/library/check.php</code></p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
