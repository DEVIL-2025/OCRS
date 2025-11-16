<?php
// Setup Script for Car Rental System
// This script helps initialize the database and create necessary directories

error_reporting(E_ALL);
ini_set('display_errors', 1);

$setup_complete = false;
$messages = [];
$errors = [];

// Check if setup is already completed
if (file_exists('setup_complete.txt')) {
    $setup_complete = true;
    $messages[] = "Setup has already been completed. Delete 'setup_complete.txt' to run setup again.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$setup_complete) {
    $db_host = $_POST['db_host'] ?? 'localhost';
    $db_name = $_POST['db_name'] ?? 'car_rental_system';
    $db_user = $_POST['db_user'] ?? 'root';
    $db_pass = $_POST['db_pass'] ?? '';
    $admin_name = $_POST['admin_name'] ?? 'Administrator';
    $admin_email = $_POST['admin_email'] ?? 'admin@rentcarpro.com';
    $admin_password = $_POST['admin_password'] ?? 'admin123';
    $site_name = $_POST['site_name'] ?? 'RentCar Pro';
    $site_url = $_POST['site_url'] ?? 'http://localhost/CAR%20RENTAL/';
    
    try {
        // Test database connection
        $pdo = new PDO("mysql:host=$db_host", $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Create database if it doesn't exist
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$db_name`");
        
        $messages[] = "✓ Database connection successful";
        
        // Read and execute schema
        $schema_file = 'database/schema.sql';
        if (file_exists($schema_file)) {
            $schema = file_get_contents($schema_file);
            // Remove USE database statement as we already selected it
            $schema = preg_replace('/USE\s+car_rental_system;/', '', $schema);
            
            // Split into individual queries
            $queries = array_filter(array_map('trim', explode(';', $schema)));
            
            foreach ($queries as $query) {
                if (!empty($query)) {
                    $pdo->exec($query);
                }
            }
            
            $messages[] = "✓ Database schema created successfully";
        } else {
            $errors[] = "Schema file not found: $schema_file";
        }
        
        // Update admin user with provided credentials
        $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE admin_users SET name = ?, email = ?, password = ? WHERE id = 1");
        $stmt->execute([$admin_name, $admin_email, $hashed_password]);
        
        $messages[] = "✓ Admin user updated successfully";
        
        // Load sample data if requested
        if (isset($_POST['load_sample_data'])) {
            $sample_file = 'database/sample_data.sql';
            if (file_exists($sample_file)) {
                $sample_data = file_get_contents($sample_file);
                // Remove USE database statement
                $sample_data = preg_replace('/USE\s+car_rental_system;/', '', $sample_data);
                
                $queries = array_filter(array_map('trim', explode(';', $sample_data)));
                
                foreach ($queries as $query) {
                    if (!empty($query) && !preg_match('/^(CREATE INDEX|ALTER TABLE)/', trim($query))) {
                        try {
                            $pdo->exec($query);
                        } catch (Exception $e) {
                            // Ignore duplicate entry errors for sample data
                            if (strpos($e->getMessage(), 'Duplicate entry') === false) {
                                throw $e;
                            }
                        }
                    }
                }
                
                $messages[] = "✓ Sample data loaded successfully";
            }
        }
        
        // Update configuration file
        $config_content = file_get_contents('config/config.php');
        $config_content = str_replace("define('DB_HOST', 'localhost');", "define('DB_HOST', '$db_host');", $config_content);
        $config_content = str_replace("define('DB_NAME', 'car_rental_system');", "define('DB_NAME', '$db_name');", $config_content);
        $config_content = str_replace("define('DB_USER', 'root');", "define('DB_USER', '$db_user');", $config_content);
        $config_content = str_replace("define('DB_PASS', '');", "define('DB_PASS', '$db_pass');", $config_content);
        $config_content = str_replace("define('SITE_NAME', 'RentCar Pro');", "define('SITE_NAME', '$site_name');", $config_content);
        $config_content = str_replace("define('SITE_URL', 'http://localhost/CAR%20RENTAL/');", "define('SITE_URL', '$site_url');", $config_content);
        
        file_put_contents('config/config.php', $config_content);
        $messages[] = "✓ Configuration file updated";
        
        // Create upload directories
        $directories = [
            'uploads',
            'uploads/cars',
            'uploads/users',
            'uploads/documents',
            'uploads/temp'
        ];
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
                $messages[] = "✓ Created directory: $dir";
            }
        }
        
        // Create .htaccess for upload security
        $htaccess_content = "Options -Indexes\n<Files *.php>\nDeny from all\n</Files>";
        file_put_contents('uploads/.htaccess', $htaccess_content);
        $messages[] = "✓ Upload security configured";
        
        // Mark setup as complete
        file_put_contents('setup_complete.txt', date('Y-m-d H:i:s') . "\nSetup completed successfully");
        $setup_complete = true;
        
        $messages[] = "🎉 Setup completed successfully!";
        $messages[] = "You can now access your car rental system.";
        $messages[] = "Admin Panel: <a href='admin/' target='_blank'>admin/</a>";
        $messages[] = "User Interface: <a href='index.php' target='_blank'>index.php</a>";
        
    } catch (Exception $e) {
        $errors[] = "Database Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Car Rental System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .setup-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        .setup-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .setup-header {
            background: linear-gradient(135deg, #1266f1 0%, #0d47a1 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .setup-body {
            padding: 2rem;
        }
        .message {
            padding: 0.75rem 1rem;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            border-left: 4px solid;
        }
        .message.success {
            background-color: #d4edda;
            border-color: #28a745;
            color: #155724;
        }
        .message.error {
            background-color: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
        }
        .form-section {
            margin-bottom: 2rem;
            padding: 1.5rem;
            background: #f8f9fa;
            border-radius: 10px;
        }
        .form-section h5 {
            color: #1266f1;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        .btn-setup {
            background: linear-gradient(135deg, #1266f1 0%, #0d47a1 100%);
            border: none;
            padding: 1rem 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            border-radius: 10px;
            color: white;
            transition: all 0.3s ease;
        }
        .btn-setup:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(18, 102, 241, 0.4);
        }
        .feature-list {
            list-style: none;
            padding: 0;
        }
        .feature-list li {
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }
        .feature-list li:last-child {
            border-bottom: none;
        }
        .feature-list i {
            color: #28a745;
            margin-right: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="setup-card">
            <div class="setup-header">
                <h1><i class="fas fa-car me-3"></i>Car Rental System Setup</h1>
                <p class="mb-0">Welcome! Let's set up your car rental management system.</p>
            </div>
            
            <div class="setup-body">
                <?php if ($setup_complete): ?>
                    <div class="text-center">
                        <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                        <h3 class="text-success mt-3">Setup Complete!</h3>
                        <p class="text-muted">Your car rental system is ready to use.</p>
                        
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-users fa-2x text-primary mb-3"></i>
                                        <h5>User Interface</h5>
                                        <p class="text-muted">Customer-facing website</p>
                                        <a href="index.php" class="btn btn-primary">Visit Site</a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <i class="fas fa-cog fa-2x text-success mb-3"></i>
                                        <h5>Admin Panel</h5>
                                        <p class="text-muted">Management dashboard</p>
                                        <a href="admin/" class="btn btn-success">Admin Login</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="alert alert-info mt-4">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Important:</strong> For security reasons, please delete this setup.php file after setup is complete.
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Messages -->
                    <?php foreach ($messages as $message): ?>
                        <div class="message success">
                            <?php echo $message; ?>
                        </div>
                    <?php endforeach; ?>
                    
                    <?php foreach ($errors as $error): ?>
                        <div class="message error">
                            <?php echo $error; ?>
                        </div>
                    <?php endforeach; ?>
                    
                    <!-- Setup Form -->
                    <form method="POST">
                        <!-- Database Configuration -->
                        <div class="form-section">
                            <h5><i class="fas fa-database me-2"></i>Database Configuration</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-outline mb-3">
                                        <input type="text" class="form-control" name="db_host" value="localhost" required>
                                        <label class="form-label">Database Host</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-outline mb-3">
                                        <input type="text" class="form-control" name="db_name" value="car_rental_system" required>
                                        <label class="form-label">Database Name</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-outline mb-3">
                                        <input type="text" class="form-control" name="db_user" value="root" required>
                                        <label class="form-label">Database Username</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-outline mb-3">
                                        <input type="password" class="form-control" name="db_pass">
                                        <label class="form-label">Database Password</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Admin Account -->
                        <div class="form-section">
                            <h5><i class="fas fa-user-shield me-2"></i>Admin Account</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-outline mb-3">
                                        <input type="text" class="form-control" name="admin_name" value="Administrator" required>
                                        <label class="form-label">Admin Name</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-outline mb-3">
                                        <input type="email" class="form-control" name="admin_email" value="admin@rentcarpro.com" required>
                                        <label class="form-label">Admin Email</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-outline mb-3">
                                        <input type="password" class="form-control" name="admin_password" value="admin123" required>
                                        <label class="form-label">Admin Password</label>
                                    </div>
                                    <small class="text-muted">Please change this password after first login</small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Site Configuration -->
                        <div class="form-section">
                            <h5><i class="fas fa-globe me-2"></i>Site Configuration</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-outline mb-3">
                                        <input type="text" class="form-control" name="site_name" value="RentCar Pro" required>
                                        <label class="form-label">Site Name</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-outline mb-3">
                                        <input type="url" class="form-control" name="site_url" value="http://localhost/CAR%20RENTAL/" required>
                                        <label class="form-label">Site URL</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sample Data -->
                        <div class="form-section">
                            <h5><i class="fas fa-download me-2"></i>Sample Data</h5>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="load_sample_data" id="load_sample_data" checked>
                                <label class="form-check-label" for="load_sample_data">
                                    Load sample data (recommended for testing)
                                </label>
                            </div>
                            <small class="text-muted">This will add sample cars, users, bookings, and other test data</small>
                        </div>
                        
                        <!-- Features Overview -->
                        <div class="form-section">
                            <h5><i class="fas fa-star me-2"></i>What You'll Get</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <ul class="feature-list">
                                        <li><i class="fas fa-check"></i> User Registration & Login</li>
                                        <li><i class="fas fa-check"></i> Car Browsing & Search</li>
                                        <li><i class="fas fa-check"></i> Online Booking System</li>
                                        <li><i class="fas fa-check"></i> Payment Integration</li>
                                        <li><i class="fas fa-check"></i> User Dashboard</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <ul class="feature-list">
                                        <li><i class="fas fa-check"></i> Admin Panel</li>
                                        <li><i class="fas fa-check"></i> Car Management</li>
                                        <li><i class="fas fa-check"></i> Booking Management</li>
                                        <li><i class="fas fa-check"></i> Reports & Analytics</li>
                                        <li><i class="fas fa-check"></i> Mobile Responsive</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center">
                            <button type="submit" class="btn btn-setup">
                                <i class="fas fa-rocket me-2"></i>Start Setup
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.js"></script>
</body>
</html>
