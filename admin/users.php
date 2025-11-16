<?php
require_once '../config/config.php';

$page_title = 'Users Management';

// Handle actions
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'update_status':
                    $user_id = (int)$_POST['user_id'];
                    $status = sanitize_input($_POST['status']);
                    
                    $query = "UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$status, $user_id]);
                    
                    $_SESSION['admin_success_message'] = 'User status updated successfully!';
                    redirect('admin/users.php');
                    break;
                    
                case 'delete':
                    $delete_id = (int)$_POST['delete_id'];
                    $query = "UPDATE users SET status = 'inactive' WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$delete_id]);
                    $_SESSION['admin_success_message'] = 'User deactivated successfully!';
                    redirect('admin/users.php');
                    break;
            }
        }
    }
    
    // Get users list
    if ($action == 'list') {
        $search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
        $status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
        
        $where_conditions = ["1=1"];
        $params = [];
        
        if ($search) {
            $where_conditions[] = "(name LIKE ? OR email LIKE ? OR phone LIKE ?)";
            $search_param = '%' . $search . '%';
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        if ($status_filter) {
            $where_conditions[] = "status = ?";
            $params[] = $status_filter;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $users_query = "SELECT u.*, 
                        (SELECT COUNT(*) FROM bookings WHERE user_id = u.id) as total_bookings,
                        (SELECT COALESCE(SUM(COALESCE(total_amount, 0)), 0) FROM bookings WHERE user_id = u.id AND payment_status = 'completed') as total_spent
                        FROM users u 
                        WHERE $where_clause 
                        ORDER BY u.created_at DESC";
        $users_stmt = $db->prepare($users_query);
        $users_stmt->execute($params);
        $users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get single user for view
    if ($action == 'view' && $user_id) {
        $user_query = "SELECT u.*, 
                       (SELECT COUNT(*) FROM bookings WHERE user_id = u.id) as total_bookings,
                       (SELECT COALESCE(SUM(COALESCE(total_amount, 0)), 0) FROM bookings WHERE user_id = u.id AND payment_status = 'completed') as total_spent
                       FROM users u 
                       WHERE u.id = ?";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->execute([$user_id]);
        $user = $user_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            $_SESSION['admin_error_message'] = 'User not found!';
            redirect('admin/users.php');
        }
        
        // Get user's recent bookings
        $bookings_query = "SELECT b.*, c.title as car_title 
                           FROM bookings b 
                           LEFT JOIN cars c ON b.car_id = c.id 
                           WHERE b.user_id = ? 
                           ORDER BY b.created_at DESC 
                           LIMIT 10";
        $bookings_stmt = $db->prepare($bookings_query);
        $bookings_stmt->execute([$user_id]);
        $user_bookings = $bookings_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
} catch(PDOException $exception) {
    $_SESSION['admin_error_message'] = 'Database error: ' . $exception->getMessage();
    $users = [];
}

include 'includes/header.php';
?>

<?php if ($action == 'list'): ?>
<!-- Users List -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Users Management</h4>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary" onclick="exportUsers()">
            <i class="fas fa-download me-2"></i>Export
        </button>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <?php
    $stats_query = "SELECT 
                    COUNT(*) as total_users,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_users,
                    SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) as blocked_users,
                    SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END) as new_today
                    FROM users";
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    ?>
    
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-icon text-primary">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo $stats['active_users']; ?></div>
                    <div class="stat-label">Active Users</div>
                </div>
                <div class="stat-icon text-success">
                    <i class="fas fa-user-check"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo $stats['blocked_users']; ?></div>
                    <div class="stat-label">Blocked Users</div>
                </div>
                <div class="stat-icon text-danger">
                    <i class="fas fa-user-slash"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo $stats['new_today']; ?></div>
                    <div class="stat-label">New Today</div>
                </div>
                <div class="stat-icon text-info">
                    <i class="fas fa-user-plus"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="admin-card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" 
                       placeholder="Search users..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?php echo ($status_filter ?? '') == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="blocked" <?php echo ($status_filter ?? '') == 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-admin-primary">
                    <i class="fas fa-search me-2"></i>Search
                </button>
            </div>
            <div class="col-md-3 text-end">
                <a href="users.php" class="btn btn-outline-secondary">
                    <i class="fas fa-refresh me-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="admin-table">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User Details</th>
                    <th>Contact</th>
                    <th>Bookings</th>
                    <th>Total Spent</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                <tr>
                    <td colspan="8" class="text-center py-4">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No users found</p>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><strong>#<?php echo $user['id']; ?></strong></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="user-avatar me-3">
                                    <?php if ($user['profile_image']): ?>
                                        <img src="../<?php echo $user['profile_image']; ?>" 
                                             alt="<?php echo htmlspecialchars($user['name']); ?>" 
                                             class="rounded-circle" width="40" height="40" style="object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center text-white fw-bold" 
                                             style="width: 40px; height: 40px;">
                                            <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($user['name']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($user['phone']): ?>
                                <i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($user['phone']); ?><br>
                            <?php endif; ?>
                            <?php if ($user['address']): ?>
                                <small class="text-muted">
                                    <i class="fas fa-map-marker-alt me-1"></i>
                                    <?php echo htmlspecialchars(substr($user['address'], 0, 30)) . '...'; ?>
                                </small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-info"><?php echo $user['total_bookings']; ?></span>
                        </td>
                        <td>
                            <strong><?php echo format_currency($user['total_spent']); ?></strong>
                        </td>
                        <td>
                            <span class="badge <?php echo $user['status'] == 'active' ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo date('M d, Y', strtotime($user['created_at'])); ?>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="users.php?action=view&id=<?php echo $user['id']; ?>" 
                                   class="btn btn-sm btn-outline-info" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-warning" 
                                        onclick="toggleUserStatus(<?php echo $user['id']; ?>, '<?php echo $user['status']; ?>')" 
                                        title="Toggle Status">
                                    <i class="fas fa-toggle-<?php echo $user['status'] == 'active' ? 'on' : 'off'; ?>"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                        onclick="deleteUser(<?php echo $user['id']; ?>)" title="Deactivate">
                                    <i class="fas fa-user-slash"></i>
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

<?php elseif ($action == 'view'): ?>
<!-- View User -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">User Details</h4>
    <a href="users.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to List
    </a>
</div>

<div class="row">
    <div class="col-lg-4">
        <div class="admin-card">
            <div class="card-body text-center">
                <?php if ($user['profile_image']): ?>
                    <img src="../<?php echo $user['profile_image']; ?>" 
                         alt="<?php echo htmlspecialchars($user['name']); ?>" 
                         class="rounded-circle mb-3" width="120" height="120" style="object-fit: cover;">
                <?php else: ?>
                    <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center text-white fw-bold mx-auto mb-3" 
                         style="width: 120px; height: 120px; font-size: 3rem;">
                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                    </div>
                <?php endif; ?>
                
                <h4><?php echo htmlspecialchars($user['name']); ?></h4>
                <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                
                <span class="badge <?php echo $user['status'] == 'active' ? 'bg-success' : 'bg-danger'; ?> mb-3">
                    <?php echo ucfirst($user['status']); ?>
                </span>
                
                <div class="d-grid gap-2">
                    <button class="btn btn-outline-primary" onclick="toggleUserStatus(<?php echo $user['id']; ?>, '<?php echo $user['status']; ?>')">
                        <i class="fas fa-toggle-<?php echo $user['status'] == 'active' ? 'on' : 'off'; ?> me-2"></i>
                        <?php echo $user['status'] == 'active' ? 'Block User' : 'Activate User'; ?>
                    </button>
                </div>
            </div>
        </div>
        
        <div class="admin-card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Statistics</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span>Total Bookings:</span>
                    <strong><?php echo $user['total_bookings']; ?></strong>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Total Spent:</span>
                    <strong><?php echo format_currency($user['total_spent']); ?></strong>
                </div>
                <div class="d-flex justify-content-between">
                    <span>Member Since:</span>
                    <strong><?php echo date('M Y', strtotime($user['created_at'])); ?></strong>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="card-header">
                <h5 class="mb-0">User Information</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Full Name</label>
                        <p><?php echo htmlspecialchars($user['name']); ?></p>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Email Address</label>
                        <p><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Phone Number</label>
                        <p><?php echo $user['phone'] ? htmlspecialchars($user['phone']) : 'Not provided'; ?></p>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Status</label>
                        <p>
                            <span class="badge <?php echo $user['status'] == 'active' ? 'bg-success' : 'bg-danger'; ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                        </p>
                    </div>
                    
                    <div class="col-12 mb-3">
                        <label class="form-label fw-bold">Address</label>
                        <p><?php echo $user['address'] ? nl2br(htmlspecialchars($user['address'])) : 'Not provided'; ?></p>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Joined Date</label>
                        <p><?php echo date('M d, Y h:i A', strtotime($user['created_at'])); ?></p>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-bold">Last Updated</label>
                        <p><?php echo date('M d, Y h:i A', strtotime($user['updated_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Bookings -->
        <div class="admin-card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Recent Bookings</h5>
            </div>
            <div class="card-body">
                <?php if (empty($user_bookings)): ?>
                    <p class="text-muted text-center">No bookings found</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Car</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($user_bookings as $booking): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($booking['booking_id']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['car_title']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></td>
                                    <td><?php echo format_currency($booking['total_amount']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $booking['booking_status'] == 'completed' ? 'success' : 'info'; ?>">
                                            <?php echo ucfirst($booking['booking_status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php endif; ?>

<!-- Status Update Modal -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Update User Status</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to change this user's status?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="user_id" id="statusUserId">
                    <input type="hidden" name="status" id="statusValue">
                    <button type="submit" class="btn btn-warning">Update Status</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Deactivate User</h5>
                <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to deactivate this user? This will block their access to the system.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="delete_id" id="deleteUserId">
                    <button type="submit" class="btn btn-danger">Deactivate</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleUserStatus(userId, currentStatus) {
    const newStatus = currentStatus === 'active' ? 'blocked' : 'active';
    document.getElementById('statusUserId').value = userId;
    document.getElementById('statusValue').value = newStatus;
    const modal = new mdb.Modal(document.getElementById('statusModal'));
    modal.show();
}

function deleteUser(userId) {
    document.getElementById('deleteUserId').value = userId;
    const modal = new mdb.Modal(document.getElementById('deleteModal'));
    modal.show();
}

function exportUsers() {
    window.open('export.php?type=users', '_blank');
}
</script>

<?php include 'includes/footer.php'; ?>
