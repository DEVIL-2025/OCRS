<?php
require_once '../config/config.php';

$page_title = 'Bookings Management';

// Handle actions
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'update_status':
                    $booking_id = (int)$_POST['booking_id'];
                    $booking_status = sanitize_input($_POST['booking_status']);
                    $payment_status = sanitize_input($_POST['payment_status']);
                    
                    $query = "UPDATE bookings SET booking_status = ?, payment_status = ?, updated_at = NOW() WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$booking_status, $payment_status, $booking_id]);
                    
                    $_SESSION['admin_success_message'] = 'Booking status updated successfully!';
                    redirect('admin/bookings.php');
                    break;
                    
                case 'delete':
                    $delete_id = (int)$_POST['delete_id'];
                    $query = "DELETE FROM bookings WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$delete_id]);
                    $_SESSION['admin_success_message'] = 'Booking deleted successfully!';
                    redirect('admin/bookings.php');
                    break;
            }
        }
    }
    
    // Get bookings list
    if ($action == 'list') {
        $search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
        $status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
        $payment_filter = isset($_GET['payment']) ? sanitize_input($_GET['payment']) : '';
        
        $where_conditions = ["1=1"];
        $params = [];
        
        if ($search) {
            $where_conditions[] = "(b.booking_id LIKE ? OR u.name LIKE ? OR c.title LIKE ?)";
            $search_param = '%' . $search . '%';
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        if ($status_filter) {
            $where_conditions[] = "b.booking_status = ?";
            $params[] = $status_filter;
        }
        
        if ($payment_filter) {
            $where_conditions[] = "b.payment_status = ?";
            $params[] = $payment_filter;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $bookings_query = "SELECT b.*, u.name as user_name, u.email as user_email, c.title as car_title, c.brand, c.model
                           FROM bookings b 
                           LEFT JOIN users u ON b.user_id = u.id 
                           LEFT JOIN cars c ON b.car_id = c.id 
                           WHERE $where_clause 
                           ORDER BY b.created_at DESC";
        $bookings_stmt = $db->prepare($bookings_query);
        $bookings_stmt->execute($params);
        $bookings = $bookings_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get single booking for edit
    if ($action == 'edit' && $booking_id) {
        $booking_query = "SELECT b.*, u.name as user_name, u.email as user_email, c.title as car_title, c.brand, c.model
                          FROM bookings b 
                          LEFT JOIN users u ON b.user_id = u.id 
                          LEFT JOIN cars c ON b.car_id = c.id 
                          WHERE b.id = ?";
        $booking_stmt = $db->prepare($booking_query);
        $booking_stmt->execute([$booking_id]);
        $booking = $booking_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$booking) {
            $_SESSION['admin_error_message'] = 'Booking not found!';
            redirect('admin/bookings.php');
        }
    }
    
} catch(PDOException $exception) {
    $_SESSION['admin_error_message'] = 'Database error: ' . $exception->getMessage();
    $bookings = [];
}

include 'includes/header.php';
?>

<?php if ($action == 'list'): ?>
<!-- Bookings List -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Bookings Management</h4>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary" onclick="exportBookings()">
            <i class="fas fa-download me-2"></i>Export
        </button>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <?php
    $stats_query = "SELECT 
                    COUNT(*) as total_bookings,
                    SUM(CASE WHEN booking_status = 'pending' THEN 1 ELSE 0 END) as pending_bookings,
                    SUM(CASE WHEN booking_status = 'confirmed' THEN 1 ELSE 0 END) as confirmed_bookings,
                    SUM(CASE WHEN booking_status = 'active' THEN 1 ELSE 0 END) as active_bookings,
                    SUM(CASE WHEN booking_status = 'completed' THEN 1 ELSE 0 END) as completed_bookings
                    FROM bookings";
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    ?>
    
    <div class="col-xl-2 col-md-4 mb-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo $stats['total_bookings']; ?></div>
                    <div class="stat-label">Total</div>
                </div>
                <div class="stat-icon text-primary">
                    <i class="fas fa-calendar-check"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 mb-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo $stats['pending_bookings']; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-icon text-warning">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 mb-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo $stats['confirmed_bookings']; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
                <div class="stat-icon text-info">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 mb-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo $stats['active_bookings']; ?></div>
                    <div class="stat-label">Active</div>
                </div>
                <div class="stat-icon text-success">
                    <i class="fas fa-car"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 mb-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo $stats['completed_bookings']; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
                <div class="stat-icon text-primary">
                    <i class="fas fa-flag-checkered"></i>
                </div>
            </div>
        </div>
    </div>
    
</div>

<!-- Filters -->
<div class="admin-card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" 
                       placeholder="Search bookings..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" <?php echo ($status_filter ?? '') == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="confirmed" <?php echo ($status_filter ?? '') == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                    <option value="active" <?php echo ($status_filter ?? '') == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="completed" <?php echo ($status_filter ?? '') == 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="cancelled" <?php echo ($status_filter ?? '') == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="payment" class="form-select">
                    <option value="">All Payments</option>
                    <option value="pending" <?php echo ($payment_filter ?? '') == 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="completed" <?php echo ($payment_filter ?? '') == 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="failed" <?php echo ($payment_filter ?? '') == 'failed' ? 'selected' : ''; ?>>Failed</option>
                    <option value="refunded" <?php echo ($payment_filter ?? '') == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-admin-primary">
                    <i class="fas fa-search me-2"></i>Search
                </button>
            </div>
            <div class="col-md-3 text-end">
                <a href="bookings.php" class="btn btn-outline-secondary">
                    <i class="fas fa-refresh me-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Bookings Table -->
<div class="admin-table">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Customer</th>
                    <th>Car</th>
                    <th>Dates</th>
                    <th>Amount</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bookings)): ?>
                <tr>
                    <td colspan="8" class="text-center py-4">
                        <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No bookings found</p>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($booking['booking_id']); ?></strong><br>
                            <small class="text-muted"><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></small>
                        </td>
                        <td>
                            <div>
                                <strong><?php echo htmlspecialchars($booking['user_name']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($booking['user_email']); ?></small>
                            </div>
                        </td>
                        <td>
                            <div>
                                <strong><?php echo htmlspecialchars($booking['car_title']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?></small>
                            </div>
                        </td>
                        <td>
                            <div>
                                <strong>Pickup:</strong> <?php echo date('M d, Y', strtotime($booking['pickup_date'])); ?><br>
                                <strong>Return:</strong> <?php echo date('M d, Y', strtotime($booking['return_date'])); ?><br>
                                <small class="text-muted"><?php echo $booking['total_days']; ?> day(s)</small>
                            </div>
                        </td>
                        <td>
                            <strong><?php echo format_currency($booking['total_amount']); ?></strong>
                        </td>
                        <td>
                            <?php
                            $payment_class = '';
                            switch($booking['payment_status']) {
                                case 'completed': $payment_class = 'bg-success'; break;
                                case 'pending': $payment_class = 'bg-warning'; break;
                                case 'failed': $payment_class = 'bg-danger'; break;
                                case 'refunded': $payment_class = 'bg-info'; break;
                                default: $payment_class = 'bg-secondary';
                            }
                            ?>
                            <span class="badge <?php echo $payment_class; ?>">
                                <?php echo ucfirst($booking['payment_status']); ?>
                            </span>
                        </td>
                        <td>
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
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="bookings.php?action=edit&id=<?php echo $booking['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                        onclick="deleteBooking(<?php echo $booking['id']; ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($action == 'edit'): ?>
<!-- Edit Booking -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Edit Booking</h4>
    <a href="bookings.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to List
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="card-header">
                <h5 class="mb-0">Booking Details</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Booking Status</label>
                            <select class="form-select" name="booking_status" required>
                                <option value="pending" <?php echo $booking['booking_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="confirmed" <?php echo $booking['booking_status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="active" <?php echo $booking['booking_status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="completed" <?php echo $booking['booking_status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $booking['booking_status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Payment Status</label>
                            <select class="form-select" name="payment_status" required>
                                <option value="pending" <?php echo $booking['payment_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="completed" <?php echo $booking['payment_status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="failed" <?php echo $booking['payment_status'] == 'failed' ? 'selected' : ''; ?>>Failed</option>
                                <option value="refunded" <?php echo $booking['payment_status'] == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-2">
                        <a href="bookings.php" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-admin-primary">
                            <i class="fas fa-save me-2"></i>Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="admin-card">
            <div class="card-header">
                <h5 class="mb-0">Booking Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <strong>Booking ID:</strong><br>
                    <?php echo htmlspecialchars($booking['booking_id']); ?>
                </div>
                
                <div class="mb-3">
                    <strong>Customer:</strong><br>
                    <?php echo htmlspecialchars($booking['user_name']); ?><br>
                    <small class="text-muted"><?php echo htmlspecialchars($booking['user_email']); ?></small>
                </div>
                
                <div class="mb-3">
                    <strong>Car:</strong><br>
                    <?php echo htmlspecialchars($booking['car_title']); ?><br>
                    <small class="text-muted"><?php echo htmlspecialchars($booking['brand'] . ' ' . $booking['model']); ?></small>
                </div>
                
                <div class="mb-3">
                    <strong>Duration:</strong><br>
                    <?php echo date('M d, Y', strtotime($booking['pickup_date'])); ?> to <?php echo date('M d, Y', strtotime($booking['return_date'])); ?><br>
                    <small class="text-muted"><?php echo $booking['total_days']; ?> day(s)</small>
                </div>
                
                <div class="mb-3">
                    <strong>Total Amount:</strong><br>
                    <span class="h5 text-primary"><?php echo format_currency($booking['total_amount']); ?></span>
                </div>
                
                <div class="mb-3">
                    <strong>Created:</strong><br>
                    <?php echo date('M d, Y h:i A', strtotime($booking['created_at'])); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this booking? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="delete_id" id="deleteBookingId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function deleteBooking(bookingId) {
    document.getElementById('deleteBookingId').value = bookingId;
    const modal = new mdb.Modal(document.getElementById('deleteModal'));
    modal.show();
}

function exportBookings() {
    window.open('export.php?type=bookings', '_blank');
}
</script>

<?php include 'includes/footer.php'; ?>
