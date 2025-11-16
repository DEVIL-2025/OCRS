<?php
require_once '../config/config.php';

$page_title = 'Admin Profile';

$admin_id = $_SESSION['admin_id'];

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'update_profile':
                    $name = sanitize_input($_POST['name']);
                    $email = sanitize_input($_POST['email']);
                    
                    // Check if email is already taken by another admin
                    $check_query = "SELECT id FROM admin_users WHERE email = ? AND id != ?";
                    $check_stmt = $db->prepare($check_query);
                    $check_stmt->execute([$email, $admin_id]);
                    
                    if ($check_stmt->rowCount() > 0) {
                        $_SESSION['admin_error_message'] = 'Email address is already in use by another admin.';
                    } else {
                        $query = "UPDATE admin_users SET name = ?, email = ?, updated_at = NOW() WHERE id = ?";
                        $stmt = $db->prepare($query);
                        $stmt->execute([$name, $email, $admin_id]);
                        
                        // Update session
                        $_SESSION['admin_name'] = $name;
                        $_SESSION['admin_email'] = $email;
                        
                        $_SESSION['admin_success_message'] = 'Profile updated successfully!';
                    }
                    break;
                    
                case 'change_password':
                    $current_password = $_POST['current_password'];
                    $new_password = $_POST['new_password'];
                    $confirm_password = $_POST['confirm_password'];
                    
                    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                        $_SESSION['admin_error_message'] = 'Please fill in all password fields.';
                    } elseif ($new_password !== $confirm_password) {
                        $_SESSION['admin_error_message'] = 'New passwords do not match.';
                    } elseif (strlen($new_password) < PASSWORD_MIN_LENGTH) {
                        $_SESSION['admin_error_message'] = 'New password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
                    } else {
                        // Verify current password
                        $verify_query = "SELECT password FROM admin_users WHERE id = ?";
                        $verify_stmt = $db->prepare($verify_query);
                        $verify_stmt->execute([$admin_id]);
                        $admin_data = $verify_stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if (password_verify($current_password, $admin_data['password'])) {
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            
                            $update_query = "UPDATE admin_users SET password = ?, updated_at = NOW() WHERE id = ?";
                            $update_stmt = $db->prepare($update_query);
                            $update_stmt->execute([$hashed_password, $admin_id]);
                            
                            $_SESSION['admin_success_message'] = 'Password changed successfully!';
                        } else {
                            $_SESSION['admin_error_message'] = 'Current password is incorrect.';
                        }
                    }
                    break;
            }
            
            redirect('admin/profile.php');
        }
    }
    
    // Get admin details
    $admin_query = "SELECT * FROM admin_users WHERE id = ?";
    $admin_stmt = $db->prepare($admin_query);
    $admin_stmt->execute([$admin_id]);
    $admin = $admin_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$admin) {
        $_SESSION['admin_error_message'] = 'Admin profile not found!';
        redirect('admin/dashboard.php');
    }
    
    // Get admin activity stats
    $activity_query = "SELECT 
                       (SELECT COUNT(*) FROM cars WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as cars_added,
                       (SELECT COUNT(*) FROM bookings WHERE updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as bookings_managed,
                       (SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) as new_users";
    $activity_stmt = $db->prepare($activity_query);
    $activity_stmt->execute();
    $activity_stats = $activity_stmt->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $exception) {
    $_SESSION['admin_error_message'] = 'Database error: ' . $exception->getMessage();
    redirect('admin/dashboard.php');
}

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Admin Profile</h4>
    <a href="dashboard.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
    </a>
</div>

<div class="row">
    <!-- Profile Information -->
    <div class="col-lg-4">
        <div class="admin-card">
            <div class="card-body text-center">
                <div class="profile-avatar mb-3">
                    <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center text-white fw-bold mx-auto" 
                         style="width: 120px; height: 120px; font-size: 3rem;">
                        <?php echo strtoupper(substr($admin['name'], 0, 1)); ?>
                    </div>
                </div>
                
                <h4><?php echo htmlspecialchars($admin['name']); ?></h4>
                <p class="text-muted"><?php echo htmlspecialchars($admin['email']); ?></p>
                
                <div class="mb-3">
                    <span class="badge bg-<?php echo $admin['role'] == 'super_admin' ? 'danger' : 'primary'; ?> fs-6">
                        <?php echo ucwords(str_replace('_', ' ', $admin['role'])); ?>
                    </span>
                </div>
                
                <div class="profile-stats">
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="stat-item">
                                <h5 class="text-primary"><?php echo $activity_stats['cars_added']; ?></h5>
                                <small class="text-muted">Cars Added</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-item">
                                <h5 class="text-success"><?php echo $activity_stats['bookings_managed']; ?></h5>
                                <small class="text-muted">Bookings</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-item">
                                <h5 class="text-info"><?php echo $activity_stats['new_users']; ?></h5>
                                <small class="text-muted">New Users</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Account Information -->
        <div class="admin-card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Account Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Admin ID</label>
                    <p class="form-control-plaintext">#<?php echo $admin['id']; ?></p>
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-bold">Role</label>
                    <p class="form-control-plaintext">
                        <span class="badge bg-<?php echo $admin['role'] == 'super_admin' ? 'danger' : 'primary'; ?>">
                            <?php echo ucwords(str_replace('_', ' ', $admin['role'])); ?>
                        </span>
                    </p>
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-bold">Status</label>
                    <p class="form-control-plaintext">
                        <span class="badge bg-<?php echo $admin['status'] == 'active' ? 'success' : 'secondary'; ?>">
                            <?php echo ucfirst($admin['status']); ?>
                        </span>
                    </p>
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-bold">Last Login</label>
                    <p class="form-control-plaintext">
                        <?php echo $admin['last_login'] ? date('M d, Y h:i A', strtotime($admin['last_login'])) : 'Never'; ?>
                    </p>
                </div>
                
                <div class="mb-3">
                    <label class="form-label fw-bold">Account Created</label>
                    <p class="form-control-plaintext">
                        <?php echo date('M d, Y', strtotime($admin['created_at'])); ?>
                    </p>
                </div>
                
                <div class="mb-0">
                    <label class="form-label fw-bold">Last Updated</label>
                    <p class="form-control-plaintext">
                        <?php echo date('M d, Y h:i A', strtotime($admin['updated_at'])); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Profile Settings -->
    <div class="col-lg-8">
        <!-- Update Profile -->
        <div class="admin-card mb-4">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-user-edit me-2"></i>Update Profile
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Full Name *</label>
                                <input type="text" class="form-control" name="name" 
                                       value="<?php echo htmlspecialchars($admin['name']); ?>" required>
                                <div class="invalid-feedback">Please provide your full name.</div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Email Address *</label>
                                <input type="email" class="form-control" name="email" 
                                       value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                                <div class="invalid-feedback">Please provide a valid email address.</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-admin-primary">
                            <i class="fas fa-save me-2"></i>Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Change Password -->
        <div class="admin-card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-key me-2"></i>Change Password
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="mb-3">
                        <label class="form-label">Current Password *</label>
                        <div class="input-group">
                            <input type="password" class="form-control" name="current_password" required>
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('current_password')">
                                <i class="fas fa-eye"></i>
                            </button>
                            <div class="invalid-feedback">Please enter your current password.</div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">New Password *</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" name="new_password" 
                                           minlength="<?php echo PASSWORD_MIN_LENGTH; ?>" required>
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('new_password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <div class="invalid-feedback">
                                        Password must be at least <?php echo PASSWORD_MIN_LENGTH; ?> characters long.
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Confirm New Password *</label>
                                <div class="input-group">
                                    <input type="password" class="form-control" name="confirm_password" required>
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('confirm_password')">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <div class="invalid-feedback">Please confirm your new password.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <strong>Password Requirements:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Minimum <?php echo PASSWORD_MIN_LENGTH; ?> characters long</li>
                            <li>Use a combination of letters, numbers, and symbols</li>
                            <li>Avoid using personal information</li>
                        </ul>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-key me-2"></i>Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.profile-avatar {
    position: relative;
}

.stat-item {
    padding: 0.5rem;
}

.stat-item h5 {
    margin-bottom: 0.25rem;
    font-weight: 700;
}

.profile-stats {
    border-top: 1px solid #e9ecef;
    padding-top: 1rem;
    margin-top: 1rem;
}
</style>

<script>
function togglePassword(fieldName) {
    const field = document.querySelector(`input[name="${fieldName}"]`);
    const button = field.nextElementSibling;
    const icon = button.querySelector('i');
    
    if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Password confirmation validation
document.querySelector('input[name="confirm_password"]').addEventListener('input', function() {
    const newPassword = document.querySelector('input[name="new_password"]').value;
    const confirmPassword = this.value;
    
    if (newPassword !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});

// Form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();
</script>

<?php include 'includes/footer.php'; ?>
