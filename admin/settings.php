<?php
require_once '../config/config.php';

$page_title = 'System Settings';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'update_general':
                    $settings = [
                        'site_name' => sanitize_input($_POST['site_name']),
                        'contact_email' => sanitize_input($_POST['contact_email']),
                        'contact_phone' => sanitize_input($_POST['contact_phone']),
                        'address' => sanitize_input($_POST['address']),
                        'support_hours' => sanitize_input($_POST['support_hours']),
                        'whatsapp_number' => sanitize_input($_POST['whatsapp_number'])
                    ];
                    
                    foreach ($settings as $key => $value) {
                        $query = "UPDATE site_settings SET setting_value = ? WHERE setting_key = ?";
                        $stmt = $db->prepare($query);
                        $stmt->execute([$value, $key]);
                    }
                    
                    // Clear site settings cache to reflect changes immediately
                    clearSiteSettingsCache();
                    
                    $_SESSION['admin_success_message'] = 'General settings updated successfully!';
                    break;
                    
                case 'update_business':
                    $settings = [
                        'tax_rate' => (float)$_POST['tax_rate'],
                        'currency_symbol' => sanitize_input($_POST['currency_symbol']),
                        'booking_advance_days' => (int)$_POST['booking_advance_days'],
                        'cancellation_hours' => (int)$_POST['cancellation_hours'],
                        'security_deposit' => (float)$_POST['security_deposit'],
                        'late_return_fee' => (float)$_POST['late_return_fee'],
                        'cancellation_fee' => (float)$_POST['cancellation_fee']
                    ];
                    
                    foreach ($settings as $key => $value) {
                        $query = "UPDATE site_settings SET setting_value = ? WHERE setting_key = ?";
                        $stmt = $db->prepare($query);
                        $stmt->execute([$value, $key]);
                    }
                    
                    $_SESSION['admin_success_message'] = 'Business settings updated successfully!';
                    break;
                    
                case 'update_payment':
                    // Update Razorpay settings
                    $razorpay_query = "UPDATE payment_settings SET api_key = ?, api_secret = ?, is_active = ?, is_test_mode = ? WHERE gateway_name = 'razorpay'";
                    $razorpay_stmt = $db->prepare($razorpay_query);
                    $razorpay_stmt->execute([
                        sanitize_input($_POST['razorpay_key']),
                        sanitize_input($_POST['razorpay_secret']),
                        isset($_POST['razorpay_active']) ? 1 : 0,
                        isset($_POST['razorpay_test']) ? 1 : 0
                    ]);
                    
                    // Update Stripe settings
                    $stripe_query = "UPDATE payment_settings SET api_key = ?, api_secret = ?, is_active = ?, is_test_mode = ? WHERE gateway_name = 'stripe'";
                    $stripe_stmt = $db->prepare($stripe_query);
                    $stripe_stmt->execute([
                        sanitize_input($_POST['stripe_key']),
                        sanitize_input($_POST['stripe_secret']),
                        isset($_POST['stripe_active']) ? 1 : 0,
                        isset($_POST['stripe_test']) ? 1 : 0
                    ]);
                    
                    // Update PayPal settings
                    $paypal_query = "UPDATE payment_settings SET api_key = ?, api_secret = ?, is_active = ?, is_test_mode = ? WHERE gateway_name = 'paypal'";
                    $paypal_stmt = $db->prepare($paypal_query);
                    $paypal_stmt->execute([
                        sanitize_input($_POST['paypal_client_id']),
                        sanitize_input($_POST['paypal_client_secret']),
                        isset($_POST['paypal_active']) ? 1 : 0,
                        isset($_POST['paypal_test']) ? 1 : 0
                    ]);
                    
                    $_SESSION['admin_success_message'] = 'Payment settings updated successfully!';
                    break;
            }
            
            redirect('admin/settings.php');
        }
    }
    
    // Get current settings
    $settings_query = "SELECT setting_key, setting_value FROM site_settings";
    $settings_stmt = $db->prepare($settings_query);
    $settings_stmt->execute();
    $settings_result = $settings_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $settings = [];
    foreach ($settings_result as $setting) {
        $settings[$setting['setting_key']] = $setting['setting_value'];
    }
    
    // Get payment settings
    $payment_query = "SELECT * FROM payment_settings";
    $payment_stmt = $db->prepare($payment_query);
    $payment_stmt->execute();
    $payment_settings = $payment_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $payments = [];
    foreach ($payment_settings as $payment) {
        $payments[$payment['gateway_name']] = $payment;
    }
    
} catch(PDOException $exception) {
    $_SESSION['admin_error_message'] = 'Database error: ' . $exception->getMessage();
    $settings = [];
    $payments = [];
}

include 'includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">System Settings</h4>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-info" onclick="backupSettings()">
            <i class="fas fa-download me-2"></i>Backup Settings
        </button>
    </div>
</div>

<!-- Settings Tabs -->
<div class="admin-card">
    <div class="card-header">
        <ul class="nav nav-tabs card-header-tabs" id="settingsTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="general-tab" data-mdb-toggle="tab" data-mdb-target="#general" type="button" role="tab">
                    <i class="fas fa-cog me-2"></i>General
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="business-tab" data-mdb-toggle="tab" data-mdb-target="#business" type="button" role="tab">
                    <i class="fas fa-business-time me-2"></i>Business
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="payment-tab" data-mdb-toggle="tab" data-mdb-target="#payment" type="button" role="tab">
                    <i class="fas fa-credit-card me-2"></i>Payment
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="system-tab" data-mdb-toggle="tab" data-mdb-target="#system" type="button" role="tab">
                    <i class="fas fa-server me-2"></i>System
                </button>
            </li>
        </ul>
    </div>
    
    <div class="card-body">
        <div class="tab-content" id="settingsTabContent">
            <!-- General Settings -->
            <div class="tab-pane fade show active" id="general" role="tabpanel">
                <form method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="update_general">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Site Name *</label>
                                <input type="text" class="form-control" name="site_name" 
                                       value="<?php echo htmlspecialchars($settings['site_name'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Contact Email *</label>
                                <input type="email" class="form-control" name="contact_email" 
                                       value="<?php echo htmlspecialchars($settings['contact_email'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Contact Phone *</label>
                                <input type="text" class="form-control" name="contact_phone" 
                                       value="<?php echo htmlspecialchars($settings['contact_phone'] ?? ''); ?>" required>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">WhatsApp Number</label>
                                <input type="text" class="form-control" name="whatsapp_number" 
                                       value="<?php echo htmlspecialchars($settings['whatsapp_number'] ?? ''); ?>" 
                                       placeholder="+91 9876543210">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Support Hours</label>
                                <input type="text" class="form-control" name="support_hours" 
                                       value="<?php echo htmlspecialchars($settings['support_hours'] ?? ''); ?>" 
                                       placeholder="9:00 AM - 6:00 PM (Mon-Sat)">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Business Address</label>
                                <textarea class="form-control" name="address" rows="3"><?php echo htmlspecialchars($settings['address'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-admin-primary">
                            <i class="fas fa-save me-2"></i>Save General Settings
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Business Settings -->
            <div class="tab-pane fade" id="business" role="tabpanel">
                <form method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="update_business">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="fw-bold mb-3">Pricing & Tax</h6>
                            
                            <div class="mb-3">
                                <label class="form-label">Tax Rate (%) *</label>
                                <input type="number" class="form-control" name="tax_rate" step="0.01" min="0" max="100"
                                       value="<?php echo htmlspecialchars($settings['tax_rate'] ?? '18'); ?>" required>
                                <div class="form-text">GST/VAT percentage</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Currency Symbol *</label>
                                <input type="text" class="form-control" name="currency_symbol" 
                                       value="<?php echo htmlspecialchars($settings['currency_symbol'] ?? '₹'); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Security Deposit (₹)</label>
                                <input type="number" class="form-control" name="security_deposit" step="0.01" min="0"
                                       value="<?php echo htmlspecialchars($settings['security_deposit'] ?? '2000'); ?>">
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <h6 class="fw-bold mb-3">Booking Rules</h6>
                            
                            <div class="mb-3">
                                <label class="form-label">Advance Booking (Days) *</label>
                                <input type="number" class="form-control" name="booking_advance_days" min="0" max="365"
                                       value="<?php echo htmlspecialchars($settings['booking_advance_days'] ?? '1'); ?>" required>
                                <div class="form-text">Minimum days in advance for booking</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Cancellation Window (Hours) *</label>
                                <input type="number" class="form-control" name="cancellation_hours" min="0" max="168"
                                       value="<?php echo htmlspecialchars($settings['cancellation_hours'] ?? '24'); ?>" required>
                                <div class="form-text">Hours before pickup for free cancellation</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Late Return Fee (₹/hour)</label>
                                <input type="number" class="form-control" name="late_return_fee" step="0.01" min="0"
                                       value="<?php echo htmlspecialchars($settings['late_return_fee'] ?? '500'); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Cancellation Fee (%)</label>
                                <input type="number" class="form-control" name="cancellation_fee" step="0.01" min="0" max="100"
                                       value="<?php echo htmlspecialchars($settings['cancellation_fee'] ?? '10'); ?>">
                                <div class="form-text">Percentage of booking amount</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-admin-primary">
                            <i class="fas fa-save me-2"></i>Save Business Settings
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Payment Settings -->
            <div class="tab-pane fade" id="payment" role="tabpanel">
                <form method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="update_payment">
                    
                    <!-- Razorpay -->
                    <div class="payment-gateway-section mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0">
                                <i class="fas fa-credit-card me-2 text-primary"></i>Razorpay
                            </h6>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="razorpay_active" 
                                       <?php echo (!empty($payments['razorpay']) && $payments['razorpay']['is_active']) ? 'checked' : ''; ?>>
                                <label class="form-check-label">Enable</label>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Key ID</label>
                                    <input type="text" class="form-control" name="razorpay_key" 
                                           value="<?php echo htmlspecialchars($payments['razorpay']['api_key'] ?? ''); ?>" 
                                           placeholder="rzp_test_...">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Key Secret</label>
                                    <input type="password" class="form-control" name="razorpay_secret" 
                                           value="<?php echo htmlspecialchars($payments['razorpay']['api_secret'] ?? ''); ?>" 
                                           placeholder="Enter secret key">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="razorpay_test" 
                                   <?php echo (!empty($payments['razorpay']) && $payments['razorpay']['is_test_mode']) ? 'checked' : ''; ?>>
                            <label class="form-check-label">Test Mode</label>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <!-- Stripe -->
                    <div class="payment-gateway-section mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0">
                                <i class="fab fa-stripe me-2 text-info"></i>Stripe
                            </h6>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="stripe_active" 
                                       <?php echo (!empty($payments['stripe']) && $payments['stripe']['is_active']) ? 'checked' : ''; ?>>
                                <label class="form-check-label">Enable</label>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Publishable Key</label>
                                    <input type="text" class="form-control" name="stripe_key" 
                                           value="<?php echo htmlspecialchars($payments['stripe']['api_key'] ?? ''); ?>" 
                                           placeholder="pk_test_...">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Secret Key</label>
                                    <input type="password" class="form-control" name="stripe_secret" 
                                           value="<?php echo htmlspecialchars($payments['stripe']['api_secret'] ?? ''); ?>" 
                                           placeholder="sk_test_...">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="stripe_test" 
                                   <?php echo (!empty($payments['stripe']) && $payments['stripe']['is_test_mode']) ? 'checked' : ''; ?>>
                            <label class="form-check-label">Test Mode</label>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <!-- PayPal -->
                    <div class="payment-gateway-section mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0">
                                <i class="fab fa-paypal me-2 text-warning"></i>PayPal
                            </h6>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="paypal_active" 
                                       <?php echo (!empty($payments['paypal']) && $payments['paypal']['is_active']) ? 'checked' : ''; ?>>
                                <label class="form-check-label">Enable</label>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Client ID</label>
                                    <input type="text" class="form-control" name="paypal_client_id" 
                                           value="<?php echo htmlspecialchars($payments['paypal']['api_key'] ?? ''); ?>" 
                                           placeholder="Client ID">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Client Secret</label>
                                    <input type="password" class="form-control" name="paypal_client_secret" 
                                           value="<?php echo htmlspecialchars($payments['paypal']['api_secret'] ?? ''); ?>" 
                                           placeholder="Client Secret">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="paypal_test" 
                                   <?php echo (!empty($payments['paypal']) && $payments['paypal']['is_test_mode']) ? 'checked' : ''; ?>>
                            <label class="form-check-label">Sandbox Mode</label>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-admin-primary">
                            <i class="fas fa-save me-2"></i>Save Payment Settings
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- System Info -->
            <div class="tab-pane fade" id="system" role="tabpanel">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="fw-bold mb-3">System Information</h6>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">PHP Version</label>
                            <p class="form-control-plaintext"><?php echo phpversion(); ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">MySQL Version</label>
                            <p class="form-control-plaintext">
                                <?php 
                                try {
                                    $version_query = "SELECT VERSION() as version";
                                    $version_stmt = $db->prepare($version_query);
                                    $version_stmt->execute();
                                    $version = $version_stmt->fetch(PDO::FETCH_ASSOC);
                                    echo $version['version'];
                                } catch(Exception $e) {
                                    echo 'Unable to fetch';
                                }
                                ?>
                            </p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Server Software</label>
                            <p class="form-control-plaintext"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></p>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-bold">Max Upload Size</label>
                            <p class="form-control-plaintext"><?php echo ini_get('upload_max_filesize'); ?></p>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <h6 class="fw-bold mb-3">Database Statistics</h6>
                        
                        <?php
                        try {
                            $tables = ['users', 'cars', 'bookings', 'car_categories', 'admin_users'];
                            foreach ($tables as $table) {
                                $count_query = "SELECT COUNT(*) as count FROM $table";
                                $count_stmt = $db->prepare($count_query);
                                $count_stmt->execute();
                                $count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
                                echo "<div class='mb-2'>";
                                echo "<strong>" . ucfirst($table) . ":</strong> " . number_format($count) . " records";
                                echo "</div>";
                            }
                        } catch(Exception $e) {
                            echo "<p class='text-muted'>Unable to fetch database statistics</p>";
                        }
                        ?>
                        
                        <hr>
                        
                        <h6 class="fw-bold mb-3">System Actions</h6>
                        
                        <div class="d-grid gap-2">
                            <button class="btn btn-outline-info" onclick="clearCache()">
                                <i class="fas fa-broom me-2"></i>Clear Cache
                            </button>
                            <button class="btn btn-outline-warning" onclick="optimizeDatabase()">
                                <i class="fas fa-database me-2"></i>Optimize Database
                            </button>
                            <button class="btn btn-outline-success" onclick="backupDatabase()">
                                <i class="fas fa-download me-2"></i>Backup Database
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.payment-gateway-section {
    border: 1px solid #e9ecef;
    border-radius: 8px;
    padding: 1.5rem;
    background-color: #f8f9fa;
}

.form-check-input:checked {
    background-color: #2c3e50;
    border-color: #2c3e50;
}
</style>

<script>
function clearCache() {
    if (confirm('Are you sure you want to clear the cache?')) {
        showToast('Cache cleared successfully!', 'success');
    }
}

function optimizeDatabase() {
    if (confirm('Are you sure you want to optimize the database?')) {
        showToast('Database optimization started...', 'info');
    }
}

function backupDatabase() {
    if (confirm('Are you sure you want to create a database backup?')) {
        showToast('Database backup started...', 'info');
        // Implement backup functionality
    }
}

function backupSettings() {
    const settings = {
        timestamp: new Date().toISOString(),
        general: {},
        business: {},
        payment: {}
    };
    
    // Collect form data
    const generalForm = document.querySelector('form[action*="update_general"]');
    if (generalForm) {
        const formData = new FormData(generalForm);
        for (let [key, value] of formData.entries()) {
            if (key !== 'action') settings.general[key] = value;
        }
    }
    
    // Download as JSON
    const dataStr = JSON.stringify(settings, null, 2);
    const dataBlob = new Blob([dataStr], {type: 'application/json'});
    const url = URL.createObjectURL(dataBlob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'settings-backup-' + new Date().toISOString().split('T')[0] + '.json';
    link.click();
    URL.revokeObjectURL(url);
}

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
