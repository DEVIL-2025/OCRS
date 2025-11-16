<?php
require_once 'config/config.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['login_redirect'] = 'profile.php';
    redirect('login.php');
}

$page_title = 'My Profile';
$success_message = '';
$error_message = '';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $name = sanitize_input($_POST['name']);
        $email = sanitize_input($_POST['email']);
        $phone = sanitize_input($_POST['phone']);
        $address = sanitize_input($_POST['address']);
        
        // Validate input
        if (empty($name) || empty($email)) {
            $error_message = 'Name and email are required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Please enter a valid email address.';
        } else {
            // Check if email already exists for another user
            $check_email = $db->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $check_email->execute([$email, $_SESSION['user_id']]);
            
            if ($check_email->rowCount() > 0) {
                $error_message = 'This email is already registered to another account.';
            } else {
                // Handle profile image upload
                $profile_image = $_SESSION['user_profile_image'] ?? '';
                
                if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                    $upload_dir = 'uploads/users/';
                    
                    // Create directory if it doesn't exist
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
                    $new_filename = 'user_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_extension;
                    $target_file = $upload_dir . $new_filename;
                    
                    // Check if file is an actual image
                    $check = getimagesize($_FILES['profile_image']['tmp_name']);
                    if ($check !== false) {
                        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_file)) {
                            // Delete old profile image if exists and not default
                            if (!empty($profile_image) && strpos($profile_image, 'default') === false) {
                                @unlink($profile_image);
                            }
                            $profile_image = $target_file;
                        }
                    }
                }
                
                // Update user data
                $query = "UPDATE users SET name = ?, email = ?, phone = ?, address = ?";
                $params = [$name, $email, $phone, $address];
                
                if (!empty($profile_image)) {
                    $query .= ", profile_image = ?";
                    $params[] = $profile_image;
                }
                
                $query .= " WHERE id = ?";
                $params[] = $_SESSION['user_id'];
                
                $stmt = $db->prepare($query);
                
                if ($stmt->execute($params)) {
                    // Update session data
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    if (!empty($profile_image)) {
                        $_SESSION['user_profile_image'] = $profile_image;
                    }
                    
                    $success_message = 'Profile updated successfully!';
                } else {
                    $error_message = 'Failed to update profile. Please try again.';
                }
            }
        }
    }
    
    // Get user data
    $query = "SELECT * FROM users WHERE id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        session_destroy();
        redirect('login.php');
    }
    
} catch(PDOException $exception) {
    $error_message = 'Database error: ' . $exception->getMessage();
}

include 'includes/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-4">
            <div class="card shadow-sm mb-4">
                <div class="card-body text-center">
                    <div class="profile-picture-container mb-3">
                        <?php if (!empty($user['profile_image'])): ?>
                            <img src="<?php echo SITE_URL . $user['profile_image']; ?>" 
                                 alt="Profile Picture" 
                                 class="rounded-circle" 
                                 style="width: 150px; height: 150px; object-fit: cover;">
                        <?php else: ?>
                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center mx-auto" 
                                 style="width: 150px; height: 150px; font-size: 3.5rem; color: white;">
                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        
                        <form id="profileImageForm" action="profile.php" method="POST" enctype="multipart/form-data" class="mt-3">
                            <div class="d-grid">
                                <label for="profile_image" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-camera me-1"></i> Change Photo
                                </label>
                                <input type="file" id="profile_image" name="profile_image" style="display: none;" accept="image/*">
                                <input type="hidden" name="action" value="update_image">
                            </div>
                        </form>
                    </div>
                    
                    <h4 class="mb-1"><?php echo htmlspecialchars($user['name']); ?></h4>
                    <p class="text-muted mb-3"><?php echo htmlspecialchars($user['email']); ?></p>
                    
                    <div class="d-grid gap-2">
                        <a href="change-password.php" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-key me-1"></i> Change Password
                        </a>
                    </div>
                </div>
                
                <div class="card-footer bg-white border-top">
                    <div class="d-flex justify-content-between text-center">
                        <div>
                            <h6 class="mb-0"><?php echo $user['total_bookings'] ?? 0; ?></h6>
                            <small class="text-muted">Bookings</small>
                        </div>
                        <div class="border-start px-3">
                            <h6 class="mb-0">Member Since</h6>
                            <small class="text-muted"><?php echo date('M Y', strtotime($user['created_at'])); ?></small>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h6 class="mb-0">Account Status</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Email Verified:</span>
                        <span class="fw-medium">
                            <?php if ($user['email_verified']): ?>
                                <span class="text-success"><i class="fas fa-check-circle me-1"></i> Verified</span>
                            <?php else: ?>
                                <a href="verify-email.php" class="text-danger text-decoration-none">
                                    <i class="fas fa-times-circle me-1"></i> Not Verified
                                </a>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Account Status:</span>
                        <span class="badge bg-<?php echo $user['status'] == 'active' ? 'success' : 'danger'; ?>">
                            <?php echo ucfirst($user['status']); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Profile Information</h5>
                </div>
                <div class="card-body">
                    <?php if ($success_message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error_message): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label for="address" class="form-label">Address</label>
                                <input type="text" class="form-control" id="address" name="address" 
                                       value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fas fa-save me-1"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="card shadow-sm mt-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0">Recent Bookings</h5>
                </div>
                <div class="card-body">
                    <?php
                    try {
                        $bookings_query = "SELECT b.*, c.title as car_title, c.main_image 
                                         FROM bookings b 
                                         JOIN cars c ON b.car_id = c.id 
                                         WHERE b.user_id = ? 
                                         ORDER BY b.id DESC 
                                         LIMIT 5";
                        $bookings_stmt = $db->prepare($bookings_query);
                        $bookings_stmt->execute([$_SESSION['user_id']]);
                        $recent_bookings = $bookings_stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        if (count($recent_bookings) > 0):
                            foreach ($recent_bookings as $booking):
                    ?>
                                <div class="d-flex mb-3 pb-3 border-bottom">
                                    <div class="flex-shrink-0">
                                        <?php if (!empty($booking['main_image'])): ?>
                                            <img src="<?php echo SITE_URL . 'uploads/cars/' . $booking['main_image']; ?>" 
                                                 alt="<?php echo htmlspecialchars($booking['car_title']); ?>" 
                                                 class="rounded" style="width: 80px; height: 60px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-light rounded d-flex align-items-center justify-content-center" 
                                                 style="width: 80px; height: 60px;">
                                                <i class="fas fa-car text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h6 class="mb-1">
                                            <a href="booking-details.php?id=<?php echo $booking['id']; ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($booking['car_title']); ?>
                                            </a>
                                        </h6>
                                        <div class="d-flex justify-content-between text-muted small">
                                            <span>#<?php echo $booking['booking_id']; ?></span>
                                            <span><?php echo date('M d, Y', strtotime($booking['pickup_date'])); ?></span>
                                            <span class="badge bg-<?php 
                                                echo $booking['booking_status'] == 'completed' ? 'success' : 
                                                    ($booking['booking_status'] == 'cancelled' ? 'danger' : 'primary'); ?>">
                                                <?php echo ucfirst($booking['booking_status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                    <?php 
                            endforeach; 
                        else:
                    ?>
                            <div class="text-center py-4">
                                <div class="mb-3">
                                    <i class="fas fa-calendar-alt fa-3x text-muted"></i>
                                </div>
                                <h5>No Bookings Yet</h5>
                                <p class="text-muted">You haven't made any bookings yet.</p>
                                <a href="cars.php" class="btn btn-primary">Rent a Car</a>
                            </div>
                    <?php 
                        endif; 
                    } catch (Exception $e) {
                        echo '<div class="alert alert-warning">Unable to load recent bookings. Please try again later.</div>';
                    }
                    ?>
                    
                    <div class="text-end mt-3">
                        <a href="bookings.php" class="btn btn-outline-primary btn-sm">View All Bookings</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Auto-submit the form when a new image is selected
document.getElementById('profile_image').addEventListener('change', function() {
    if (this.files.length > 0) {
        document.getElementById('profileImageForm').submit();
    }
});
</script>

<?php include 'includes/footer.php'; ?>
