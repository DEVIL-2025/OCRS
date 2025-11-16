<?php
require_once 'config/config.php';

$page_title = 'My Bookings';
$meta_description = 'View and manage your car rental bookings. Download invoices, check booking status, and manage your reservations.';

// Check if user is logged in
if (!is_logged_in()) {
    $_SESSION['error_message'] = 'Please login to view your bookings.';
    redirect('login.php?redirect=bookings.php');
}

$user_id = $_SESSION['user_id'];

// Handle booking actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        switch ($_POST['action']) {
            case 'cancel_booking':
                $booking_id = (int)$_POST['booking_id'];
                
                // Check if booking belongs to user and can be cancelled
                $check_query = "SELECT * FROM bookings WHERE id = ? AND user_id = ? AND booking_status IN ('pending', 'confirmed') AND pickup_date > DATE_ADD(NOW(), INTERVAL 24 HOUR)";
                $check_stmt = $db->prepare($check_query);
                $check_stmt->execute([$booking_id, $user_id]);
                
                if ($check_stmt->rowCount() > 0) {
                    $update_query = "UPDATE bookings SET booking_status = 'cancelled', updated_at = NOW() WHERE id = ?";
                    $update_stmt = $db->prepare($update_query);
                    $update_stmt->execute([$booking_id]);
                    
                    $_SESSION['success_message'] = 'Booking cancelled successfully!';
                } else {
                    $_SESSION['error_message'] = 'Cannot cancel this booking. Cancellation is only allowed 24 hours before pickup.';
                }
                break;
        }
        
        redirect('bookings.php');
        
    } catch(PDOException $exception) {
        $_SESSION['error_message'] = 'An error occurred. Please try again.';
    }
}

// Get user bookings
try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Filter parameters
    $status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
    $date_filter = isset($_GET['date_range']) ? sanitize_input($_GET['date_range']) : '';
    
    $where_conditions = ["b.user_id = ?"];
    $params = [$user_id];
    
    if ($status_filter) {
        $where_conditions[] = "b.booking_status = ?";
        $params[] = $status_filter;
    }
    
    if ($date_filter) {
        switch ($date_filter) {
            case 'upcoming':
                $where_conditions[] = "b.pickup_date > NOW()";
                break;
            case 'past':
                $where_conditions[] = "b.return_date < NOW()";
                break;
            case 'current':
                $where_conditions[] = "b.pickup_date <= NOW() AND b.return_date >= NOW()";
                break;
        }
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    $bookings_query = "SELECT b.*, c.title as car_title, c.brand, c.model, c.main_image, c.seats, c.fuel_type, c.transmission
                       FROM bookings b 
                       LEFT JOIN cars c ON b.car_id = c.id 
                       WHERE $where_clause 
                       ORDER BY b.created_at DESC";
    
    $bookings_stmt = $db->prepare($bookings_query);
    $bookings_stmt->execute($params);
    $bookings = $bookings_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get booking statistics
    $stats_query = "SELECT 
                    COUNT(*) as total_bookings,
                    SUM(CASE WHEN booking_status = 'completed' THEN 1 ELSE 0 END) as completed_bookings,
                    SUM(CASE WHEN booking_status = 'active' THEN 1 ELSE 0 END) as active_bookings,
                    SUM(CASE WHEN booking_status = 'pending' THEN 1 ELSE 0 END) as pending_bookings,
                    SUM(CASE WHEN payment_status = 'completed' THEN total_amount ELSE 0 END) as total_spent
                    FROM bookings 
                    WHERE user_id = ?";
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute([$user_id]);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $exception) {
    $bookings = [];
    $stats = ['total_bookings' => 0, 'completed_bookings' => 0, 'active_bookings' => 0, 'pending_bookings' => 0, 'total_spent' => 0];
}

include 'includes/header.php';
?>

<!-- Page Header -->
<section class="py-4 bg-light">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="display-6 fw-bold mb-2">My Bookings</h1>
                <p class="text-muted mb-0">Manage your car rental reservations</p>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="cars.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Book New Car
                </a>
            </div>
        </div>
    </div>
</section>

<div class="container my-5">
    <!-- Booking Statistics -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="fas fa-calendar-check fa-2x text-primary mb-2"></i>
                    <h4 class="fw-bold"><?php echo $stats['total_bookings']; ?></h4>
                    <small class="text-muted">Total Bookings</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="fas fa-check-circle fa-2x text-success mb-2"></i>
                    <h4 class="fw-bold"><?php echo $stats['completed_bookings']; ?></h4>
                    <small class="text-muted">Completed</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="fas fa-car fa-2x text-info mb-2"></i>
                    <h4 class="fw-bold"><?php echo $stats['active_bookings']; ?></h4>
                    <small class="text-muted">Active</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card text-center">
                <div class="card-body">
                    <i class="fas fa-rupee-sign fa-2x text-warning mb-2"></i>
                    <h4 class="fw-bold"><?php echo format_currency($stats['total_spent']); ?></h4>
                    <small class="text-muted">Total Spent</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Filter by Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Filter by Date</label>
                    <select name="date_range" class="form-select">
                        <option value="">All Dates</option>
                        <option value="upcoming" <?php echo $date_filter == 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                        <option value="current" <?php echo $date_filter == 'current' ? 'selected' : ''; ?>>Current</option>
                        <option value="past" <?php echo $date_filter == 'past' ? 'selected' : ''; ?>>Past</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fas fa-filter me-2"></i>Apply Filters
                    </button>
                    <a href="bookings.php" class="btn btn-outline-secondary">
                        <i class="fas fa-refresh me-2"></i>Reset
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Bookings List -->
    <?php if (empty($bookings)): ?>
        <div class="text-center py-5">
            <i class="fas fa-calendar-times fa-4x text-muted mb-4"></i>
            <h4>No Bookings Found</h4>
            <p class="text-muted mb-4">You haven't made any bookings yet. Start exploring our cars!</p>
            <a href="cars.php" class="btn btn-primary btn-lg">
                <i class="fas fa-car me-2"></i>Browse Cars
            </a>
        </div>
    <?php else: ?>
        <div class="row">
            <?php foreach ($bookings as $booking): ?>
            <div class="col-lg-6 mb-4">
                <div class="card booking-card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="mb-0 fw-bold">Booking #<?php echo htmlspecialchars($booking['booking_id']); ?></h6>
                            <small class="text-muted">Booked on <?php echo date('M d, Y', strtotime($booking['created_at'])); ?></small>
                        </div>
                        <div>
                            <?php
                            $status_class = '';
                            switch($booking['booking_status']) {
                                case 'confirmed': $status_class = 'bg-success'; break;
                                case 'pending': $status_class = 'bg-warning'; break;
                                case 'active': $status_class = 'bg-info'; break;
                                case 'completed': $status_class = 'bg-primary'; break;
                                case 'cancelled': $status_class = 'bg-danger'; break;
                                default: $status_class = 'bg-secondary';
                            }
                            ?>
                            <span class="badge <?php echo $status_class; ?>">
                                <?php echo ucfirst($booking['booking_status']); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <?php if ($booking['main_image']): ?>
                                    <img src="<?php echo SITE_URL . $booking['main_image']; ?>" 
                                         class="img-fluid rounded" alt="<?php echo htmlspecialchars($booking['car_title']); ?>">
                                <?php else: ?>
                                    <div class="bg-light rounded d-flex align-items-center justify-content-center" style="height: 120px;">
                                        <i class="fas fa-car fa-2x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-8">
                                <h5 class="card-title"><?php echo htmlspecialchars($booking['car_title']); ?></h5>
                                <p class="text-muted mb-2">
                                    <?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?>
                                </p>
                                
                                <div class="booking-details">
                                    <div class="row text-sm">
                                        <div class="col-6">
                                            <i class="fas fa-calendar me-1 text-primary"></i>
                                            <strong>Pickup:</strong><br>
                                            <small><?php echo date('M d, Y', strtotime($booking['pickup_date'])); ?></small><br>
                                            <small><?php echo date('h:i A', strtotime($booking['pickup_time'])); ?></small>
                                        </div>
                                        <div class="col-6">
                                            <i class="fas fa-calendar-check me-1 text-success"></i>
                                            <strong>Return:</strong><br>
                                            <small><?php echo date('M d, Y', strtotime($booking['return_date'])); ?></small><br>
                                            <small><?php echo date('h:i A', strtotime($booking['return_time'])); ?></small>
                                        </div>
                                    </div>
                                    
                                    <div class="row mt-2">
                                        <div class="col-6">
                                            <i class="fas fa-map-marker-alt me-1 text-info"></i>
                                            <strong>Location:</strong><br>
                                            <small><?php echo htmlspecialchars($booking['pickup_location'] ?: 'Not specified'); ?></small>
                                        </div>
                                        <div class="col-6">
                                            <i class="fas fa-clock me-1 text-warning"></i>
                                            <strong>Duration:</strong><br>
                                            <small><?php echo $booking['total_days']; ?> day(s)</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-footer bg-transparent">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0 text-primary fw-bold">
                                    <?php echo format_currency($booking['total_amount']); ?>
                                </h5>
                                <small class="text-muted">
                                    Payment: 
                                    <span class="badge <?php echo $booking['payment_status'] == 'completed' ? 'bg-success' : 'bg-warning'; ?>">
                                        <?php echo ucfirst($booking['payment_status']); ?>
                                    </span>
                                </small>
                            </div>
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-outline-primary dropdown-toggle" 
                                        data-mdb-toggle="dropdown">
                                    Actions
                                </button>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item" href="booking-detail.php?id=<?php echo $booking['id']; ?>">
                                            <i class="fas fa-eye me-2"></i>View Details
                                        </a>
                                    </li>
                                    <?php if ($booking['payment_status'] == 'completed'): ?>
                                    <li>
                                        <a class="dropdown-item" href="invoice.php?booking_id=<?php echo $booking['id']; ?>" target="_blank">
                                            <i class="fas fa-download me-2"></i>Download Invoice
                                        </a>
                                    </li>
                                    <?php endif; ?>
                                    <?php if (in_array($booking['booking_status'], ['pending', 'confirmed']) && strtotime($booking['pickup_date']) > strtotime('+24 hours')): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item text-danger" href="#" 
                                           onclick="cancelBooking(<?php echo $booking['id']; ?>)">
                                            <i class="fas fa-times me-2"></i>Cancel Booking
                                        </a>
                                    </li>
                                    <?php endif; ?>
                                    <?php if ($booking['booking_status'] == 'completed'): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item" href="review.php?booking_id=<?php echo $booking['id']; ?>">
                                            <i class="fas fa-star me-2"></i>Write Review
                                        </a>
                                    </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Cancel Booking Modal -->
<div class="modal fade" id="cancelBookingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cancel Booking</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Are you sure you want to cancel this booking?</strong>
                </div>
                <p>This action cannot be undone. If you cancel:</p>
                <ul>
                    <li>Your booking will be cancelled immediately</li>
                    <li>Refund will be processed according to our cancellation policy</li>
                    <li>You may be charged a cancellation fee</li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Keep Booking</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="cancel_booking">
                    <input type="hidden" name="booking_id" id="cancelBookingId">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times me-2"></i>Cancel Booking
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.booking-card {
    transition: all 0.3s ease;
    border: 1px solid #e3f2fd;
}

.booking-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.booking-details {
    font-size: 0.9rem;
}

.booking-details .row {
    margin-bottom: 0.5rem;
}

.booking-details i {
    width: 16px;
}

@media (max-width: 768px) {
    .booking-card .card-body .row {
        text-align: center;
    }
    
    .booking-card .card-body .col-md-4 {
        margin-bottom: 1rem;
    }
}
</style>

<script>
function cancelBooking(bookingId) {
    document.getElementById('cancelBookingId').value = bookingId;
    const modal = new mdb.Modal(document.getElementById('cancelBookingModal'));
    modal.show();
}

// Auto-refresh booking status every 2 minutes
setInterval(function() {
    // Only refresh if there are active bookings
    const activeBookings = document.querySelectorAll('.badge.bg-info, .badge.bg-warning');
    if (activeBookings.length > 0) {
        location.reload();
    }
}, 120000); // 2 minutes
</script>

<?php include 'includes/footer.php'; ?>
