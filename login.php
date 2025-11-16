<?php
require_once 'config/config.php';

$page_title = 'Login';
$body_class = 'auth-page';

// Redirect if already logged in
if (is_logged_in()) {
    redirect('index.php');
}

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    $remember_me = isset($_POST['remember_me']);
    $is_admin = isset($_POST['is_admin']) && $_POST['is_admin'] == '1';
    
    if (empty($email) || empty($password)) {
        $error_message = 'Please fill in all fields.';
    } else {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // Check if logging in as admin or regular user
            if ($is_admin) {
                $query = "SELECT id, name, email, password, role, status FROM admin_users WHERE email = ? AND status = 'active'";
                $redirect_url = 'admin/dashboard.php';
            } else {
                $query = "SELECT id, name, email, password, status FROM users WHERE email = ? AND status = 'active'";
                $redirect_url = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php';
            }
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(1, $email);
            $stmt->execute();
            
            if ($stmt->rowCount() == 1) {
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (password_verify($password, $user['password'])) {
                    // Set session variables
                    if ($is_admin) {
                        $_SESSION['admin_id'] = $user['id'];
                        $_SESSION['admin_name'] = $user['name'];
                        $_SESSION['admin_email'] = $user['email'];
                        $_SESSION['admin_role'] = $user['role'];
                        $welcome_message = 'Welcome back, Admin ' . $user['name'] . '!';
                    } else {
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_email'] = $user['email'];
                        $welcome_message = 'Welcome back, ' . $user['name'] . '!';
                        
                        // Set remember me cookie only for regular users
                        if ($remember_me) {
                            $token = bin2hex(random_bytes(32));
                            setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/'); // 30 days
                            
                            // Store token in database
                            $update_query = "UPDATE users SET remember_token = ? WHERE id = ?";
                            $update_stmt = $db->prepare($update_query);
                            $update_stmt->execute([$token, $user['id']]);
                        }
                    }
                    
                    // Update last login time for admin
                    if ($is_admin) {
                        $update_query = "UPDATE admin_users SET last_login = NOW() WHERE id = ?";
                        $update_stmt = $db->prepare($update_query);
                        $update_stmt->execute([$user['id']]);
                    }
                    
                    $_SESSION['success_message'] = $welcome_message;
                    redirect($redirect_url);
                } else {
                    $error_message = 'Invalid email or password.';
                }
            } else {
                $error_message = 'Invalid email or password.';
            }
        } catch(PDOException $exception) {
            $error_message = 'Login failed. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<div class="auth-container">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card auth-card shadow-lg">
                    <div class="card-body p-5">
                        <!-- Logo/Brand -->
                        <div class="text-center mb-4">
                            <h2 class="text-primary fw-bold">
                                <i class="fas fa-car me-2"></i><?php echo SITE_NAME; ?>
                            </h2>
                            <p class="text-muted">Welcome back! Please sign in to your account.</p>
                        </div>
                        
                        <!-- Error/Success Messages -->
                        <?php if ($error_message): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error_message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success_message): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i><?php echo $success_message; ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Login Form -->
                        <form method="POST" class="needs-validation" novalidate>
                            <!-- Admin Login Toggle -->
                            <div class="mb-3 d-flex justify-content-end align-items-center">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_admin" name="is_admin" value="1">
                                    <label class="form-check-label" for="is_admin">
                                        <i class="fas fa-user-shield me-1"></i>Admin Login
                                    </label>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-envelope"></i>
                                    </span>
                                    <input type="email" class="form-control" id="email" name="email" 
                                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                           required>
                                    <div class="invalid-feedback">
                                        Please provide a valid email address.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                    <button type="button" class="btn btn-outline-secondary" id="togglePassword">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <div class="invalid-feedback">
                                        Please provide your password.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3 d-flex justify-content-between align-items-center">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="remember_me" name="remember_me">
                                    <label class="form-check-label" for="remember_me">
                                        Remember me
                                    </label>
                                </div>
                                <a href="forgot-password.php" class="text-decoration-none">
                                    Forgot Password?
                                </a>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>Sign In
                                </button>
                            </div>
                        </form>
                        
                        <!-- Social Login (Optional) -->
                        <div id="social-login-section">
                            <div class="text-center my-4">
                                <span class="text-muted">or sign in with</span>
                            </div>
                            
                            <div class="row g-2">
                                <div class="col-6">
                                    <button class="btn btn-outline-danger w-100" type="button">
                                        <i class="fab fa-google me-2"></i>Google
                                    </button>
                                </div>
                                <div class="col-6">
                                    <button class="btn btn-outline-primary w-100" type="button">
                                        <i class="fab fa-facebook-f me-2"></i>Facebook
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Register Link -->
                        <div class="text-center mt-4">
                            <p class="text-muted">
                                Don't have an account? 
                                <a href="register.php" class="text-decoration-none fw-bold">
                                    Create Account
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Back to Home -->
                <div class="text-center mt-3">
                    <a href="index.php" class="text-muted text-decoration-none">
                        <i class="fas fa-arrow-left me-2"></i>Back to Home
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle password visibility
document.getElementById('togglePassword').addEventListener('click', function() {
    const password = document.getElementById('password');
    const icon = this.querySelector('i');
    
    if (password.type === 'password') {
        password.type = 'text';
        icon.classList.remove('fa-eye');

// Toggle admin login UI
document.getElementById('is_admin').addEventListener('change', function() {
    const socialLoginSection = document.getElementById('social-login-section');
    const rememberMe = document.querySelector('.form-check-input[name="remember_me"]').closest('.form-check');
    const forgotPassword = document.querySelector('a[href="forgot-password.php"]');
    const registerLink = document.querySelector('a[href="register.php"]');
    
    if (this.checked) {
        // Admin login is checked
        socialLoginSection.style.display = 'none';
        rememberMe.style.display = 'none';
        if (forgotPassword) forgotPassword.style.display = 'none';
        if (registerLink) registerLink.closest('p').style.display = 'none';
    } else {
        // Regular user login
        socialLoginSection.style.display = 'block';
        rememberMe.style.display = 'flex';
        if (forgotPassword) forgotPassword.style.display = 'inline';
        if (registerLink) registerLink.closest('p').style.display = 'block';
    }
});
        icon.classList.add('fa-eye-slash');
    } else {
        password.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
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
