<?php
// install.php - The Hamburg System Installer
$message = "";
$step = isset($_POST['step']) ? $_POST['step'] : 1;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && $step == 2) {
    $host = $_POST['db_host'];
    $user = $_POST['db_user'];
    $pass = $_POST['db_pass'];
    $name = $_POST['db_name'];
    
    $admin_user = $_POST['admin_user'];
    $admin_pass = password_hash($_POST['admin_pass'], PASSWORD_DEFAULT);

    // 1. Attempt Connection
    $conn = @new mysqli($host, $user, $pass);

    if ($conn->connect_error) {
        $message = "<div class='alert alert-danger'>Connection Failed: " . $conn->connect_error . "</div>";
        $step = 1;
    } else {
        // 2. Create Database
        $conn->query("CREATE DATABASE IF NOT EXISTS $name");
        $conn->select_db($name);

        // 3. Define Tables
        $tables = [
            "CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                role ENUM('admin', 'staff') DEFAULT 'staff',
                department VARCHAR(100)
            )",
            "CREATE TABLE IF NOT EXISTS tools (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tool_name VARCHAR(100) NOT NULL,
                serial_number VARCHAR(100) UNIQUE NOT NULL,
                status ENUM('available', 'borrowed', 'maintenance', 'disposed') DEFAULT 'available',
                date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )",
            "CREATE TABLE IF NOT EXISTS tool_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tool_id INT,
                user_id INT,
                action VARCHAR(50),
                borrower_name VARCHAR(100),
                remarks TEXT,
                date_borrowed DATETIME,
                due_date DATE,
                date_returned DATETIME,
                maintenance_date DATETIME,
                FOREIGN KEY (tool_id) REFERENCES tools(id)
            )",
            "CREATE TABLE IF NOT EXISTS system_settings (
                id INT PRIMARY KEY AUTO_INCREMENT,
                setting_key VARCHAR(50) UNIQUE NOT NULL,
                setting_value TEXT
            )"
        ];

        foreach ($tables as $sql) { $conn->query($sql); }

        // 4. Seed Initial Data
        $conn->query("INSERT IGNORE INTO users (username, password, role, department) VALUES ('$admin_user', '$admin_pass', 'admin', 'Management')");
        $conn->query("INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES 
            ('site_name', 'Hamburg Tool Inventory'),
            ('footer_text', '© " . date('Y') . " Hamburg Tool Inventory System')");

        // 5. Write the db.php file
        $config_content = "<?php
\$host = '$host';
\$user = '$user';
\$pass = '$pass';
\$name = '$name';

\$conn = new mysqli(\$host, \$user, \$pass, \$name);

if (\$conn->connect_error) {
    die(\"Connection failed: \" . \$conn->connect_error);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>";

        if (file_put_contents('config/db.php', $config_content)) {
            $step = 3;
        } else {
            $message = "<div class='alert alert-danger'>Could not write to config/db.php. Check folder permissions.</div>";
            $step = 1;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>System Setup Wizard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f0f2f5; height: 100vh; display: flex; align-items: center; }
        .setup-card { max-width: 500px; margin: auto; border: none; border-radius: 15px; }
    </style>
</head>
<body>
<div class="container">
    <div class="card setup-card shadow-lg">
        <div class="card-header bg-dark text-white text-center py-3">
            <h4 class="mb-0">🚀 System Installation</h4>
        </div>
        <div class="card-body p-4">
            <?= $message ?>

            <?php if ($step == 1): ?>
                <form method="POST">
                    <input type="hidden" name="step" value="2">
                    <h6 class="fw-bold mb-3">Database Credentials</h6>
                    <div class="mb-2"><input type="text" name="db_host" class="form-control" placeholder="Host (localhost)" value="localhost" required></div>
                    <div class="mb-2"><input type="text" name="db_user" class="form-control" placeholder="DB Username (root)" value="root" required></div>
                    <div class="mb-2"><input type="password" name="db_pass" class="form-control" placeholder="DB Password (empty for XAMPP)"></div>
                    <div class="mb-4"><input type="text" name="db_name" class="form-control" placeholder="Database Name" value="tool_inventory_db" required></div>

                    <h6 class="fw-bold mb-3 border-top pt-3">Initial Admin Account</h6>
                    <div class="mb-2"><input type="text" name="admin_user" class="form-control" placeholder="Admin Username" required></div>
                    <div class="mb-4"><input type="password" name="admin_pass" class="form-control" placeholder="Admin Password" required></div>

                    <button type="submit" class="btn btn-primary w-100 fw-bold">Install System</button>
                </form>

            <?php elseif ($step == 3): ?>
                <div class="text-center">
                    <div class="display-1 text-success mb-3">✅</div>
                    <h5>Installation Complete!</h5>
                    <p class="text-muted">The database has been configured and the admin account is ready.</p>
                    <div class="alert alert-warning small"><strong>Security Tip:</strong> Delete <code>install.php</code> now!</div>
                    <a href="auth/login.php" class="btn btn-success w-100 fw-bold">Go to Login</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>