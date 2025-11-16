<?php
require_once 'config/config.php';

$page_title = 'Checkout';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['error_message'] = 'Please login to access checkout.';
    redirect('login.php');
}

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;

if (!$booking_id) {
    $_SESSION['error_message'] = 'Invalid booking.';
    redirect('bookings.php');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get booking details
    $booking_query = "SELECT b.*, c.title as car_title, c.brand, c.model, c.main_image, u.name as user_name, u.email as user_email
                      FROM bookings b 
                      LEFT JOIN cars c ON b.car_id = c.id 
                      LEFT JOIN users u ON b.user_id = u.id
                      WHERE b.id = ? AND b.user_id = ?";
    $booking_stmt = $db->prepare($booking_query);
    $booking_stmt->execute([$booking_id, $_SESSION['user_id']]);
    $booking = $booking_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        $_SESSION['error_message'] = 'Booking not found.';
        redirect('bookings.php');
    }
    
    if ($booking['payment_status'] == 'completed') {
        $_SESSION['info_message'] = 'This booking has already been paid.';
        redirect('bookings.php');
    }
    
} catch(PDOException $exception) {
    $_SESSION['error_message'] = 'An error occurred.';
    redirect('bookings.php');
}

// Handle payment simulation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['simulate_payment'])) {
    try {
        // Simulate successful payment
        $update_query = "UPDATE bookings SET 
                         payment_status = 'completed', 
                         booking_status = 'confirmed',
                         transaction_id = ?,
                         updated_at = NOW() 
                         WHERE id = ?";
        $transaction_id = 'TXN' . time() . rand(1000, 9999);
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$transaction_id, $booking_id]);
        
        $_SESSION['success_message'] = 'Payment successful! Your booking is confirmed.';
        redirect('booking-confirmation.php?booking_id=' . $booking_id);
        
    } catch(PDOException $exception) {
        $_SESSION['error_message'] = 'Payment processing failed.';
    }
}

include 'includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Checkout Header -->
            <div class="text-center mb-4">
                <h2 class="fw-bold">Complete Your Booking</h2>
                <p class="text-muted">Review your booking details and proceed with payment</p>
            </div>
            
            <!-- Booking Summary -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-receipt me-2"></i>Booking Summary
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <?php if ($booking['main_image']): ?>
                                <img src="<?php echo SITE_URL . $booking['main_image']; ?>" 
                                     class="img-fluid rounded" alt="<?php echo htmlspecialchars($booking['car_title']); ?>">
                            <?php else: ?>
                                <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 150px;">
                                    <i class="fas fa-car fa-3x text-muted"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-8">
                            <h4><?php echo htmlspecialchars($booking['car_title']); ?></h4>
                            <p class="text-muted"><?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?></p>
                            
                            <div class="booking-details">
                                <div class="row mb-2">
                                    <div class="col-sm-6">
                                        <strong>Booking ID:</strong><br>
                                        <span class="text-primary"><?php echo htmlspecialchars($booking['booking_id']); ?></span>
                                    </div>
                                    <div class="col-sm-6">
                                        <strong>Duration:</strong><br>
                                        <?php echo $booking['total_days']; ?> day(s)
                                    </div>
                                </div>
                                
                                <div class="row mb-2">
                                    <div class="col-sm-6">
                                        <strong>Pickup:</strong><br>
                                        <?php echo date('M d, Y', strtotime($booking['pickup_date'])); ?> at <?php echo date('h:i A', strtotime($booking['pickup_time'])); ?>
                                    </div>
                                    <div class="col-sm-6">
                                        <strong>Return:</strong><br>
                                        <?php echo date('M d, Y', strtotime($booking['return_date'])); ?> at <?php echo date('h:i A', strtotime($booking['return_time'])); ?>
                                    </div>
                                </div>
                                
                                <?php if ($booking['pickup_location']): ?>
                                <div class="row">
                                    <div class="col-sm-6">
                                        <strong>Pickup Location:</strong><br>
                                        <?php echo htmlspecialchars($booking['pickup_location']); ?>
                                    </div>
                                    <div class="col-sm-6">
                                        <strong>Return Location:</strong><br>
                                        <?php echo htmlspecialchars($booking['return_location'] ?: 'Same as pickup'); ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Pricing Breakdown -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-calculator me-2"></i>Price Breakdown
                    </h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Car rental (<?php echo $booking['total_days']; ?> days × <?php echo format_currency($booking['price_per_day']); ?>)</span>
                        <span><?php echo format_currency($booking['subtotal']); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Tax & Fees (18% GST)</span>
                        <span><?php echo format_currency($booking['tax_amount']); ?></span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold h5">
                        <span>Total Amount</span>
                        <span class="text-primary"><?php echo format_currency($booking['total_amount']); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Payment Methods -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-credit-card me-2"></i>Payment Method
                    </h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="payment-methods mb-4">
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="payment_method" id="razorpay" value="razorpay" checked>
                                <label class="form-check-label d-flex align-items-center" for="razorpay">
                                    <i class="fas fa-credit-card me-2 text-primary"></i>
                                    <div>
                                        <strong>Razorpay</strong><br>
                                        <small class="text-muted">Credit/Debit Card, UPI, Net Banking</small>
                                    </div>
                                </label>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="payment_method" id="stripe" value="stripe">
                                <label class="form-check-label d-flex align-items-center" for="stripe">
                                    <i class="fab fa-stripe me-2 text-info"></i>
                                    <div>
                                        <strong>Stripe</strong><br>
                                        <small class="text-muted">International Cards</small>
                                    </div>
                                </label>
                            </div>
                            
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="radio" name="payment_method" id="paypal" value="paypal">
                                <label class="form-check-label d-flex align-items-center" for="paypal">
                                    <i class="fab fa-paypal me-2 text-warning"></i>
                                    <div>
                                        <strong>PayPal</strong><br>
                                        <small class="text-muted">PayPal Account</small>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Demo Payment Button -->
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Demo Mode:</strong> This is a demonstration. Click "Pay Now" to simulate a successful payment.
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" name="simulate_payment" class="btn btn-primary btn-lg">
                                <i class="fas fa-lock me-2"></i>Pay Now - <?php echo format_currency($booking['total_amount']); ?>
                            </button>
                            <a href="bookings.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Bookings
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Security Notice -->
            <div class="card border-success">
                <div class="card-body text-center">
                    <i class="fas fa-shield-alt fa-2x text-success mb-2"></i>
                    <h6>Secure Payment</h6>
                    <p class="text-muted mb-0">
                        Your payment information is encrypted and secure. We never store your card details.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.payment-methods .form-check {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 1rem;
    transition: all 0.3s ease;
}

.payment-methods .form-check:hover {
    border-color: #1266f1;
    background-color: #f8f9ff;
}

.payment-methods .form-check-input:checked + .form-check-label {
    color: #1266f1;
}

.payment-methods .form-check-input:checked ~ * {
    border-color: #1266f1;
}

.booking-details .row {
    margin-bottom: 0.5rem;
}
</style>

<?php include 'includes/footer.php'; ?>
