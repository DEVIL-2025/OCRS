<?php
require_once '../config/config.php';

$page_title = 'Dashboard';

// Get dashboard statistics
try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Total statistics
    $stats_query = "SELECT 
                    (SELECT COUNT(*) FROM cars WHERE status = 'active') as total_cars,
                    (SELECT COUNT(*) FROM cars WHERE availability_status = 'available') as available_cars,
                    (SELECT COUNT(*) FROM users WHERE status = 'active') as total_users,
                    (SELECT COUNT(*) FROM bookings) as total_bookings,
                    (SELECT COUNT(*) FROM bookings WHERE booking_status = 'active') as active_bookings,
                    (SELECT COUNT(*) FROM bookings WHERE booking_status = 'pending') as pending_bookings,
                    (SELECT COALESCE(SUM(COALESCE(total_amount, 0)), 0) FROM bookings WHERE payment_status = 'completed') as total_revenue,
                    (SELECT COALESCE(SUM(COALESCE(total_amount, 0)), 0) FROM bookings WHERE payment_status = 'completed' AND DATE(created_at) = CURDATE()) as today_revenue,
                    0 as open_tickets";
    
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Recent bookings
    $recent_bookings_query = "SELECT b.*, u.name as user_name, c.title as car_title 
                              FROM bookings b 
                              LEFT JOIN users u ON b.user_id = u.id 
                              LEFT JOIN cars c ON b.car_id = c.id 
                              ORDER BY b.created_at DESC 
                              LIMIT 5";
    $recent_bookings_stmt = $db->prepare($recent_bookings_query);
    $recent_bookings_stmt->execute();
    $recent_bookings = $recent_bookings_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Monthly revenue data for chart
    $revenue_query = "SELECT 
                      DATE_FORMAT(created_at, '%Y-%m') as month,
                      COALESCE(SUM(total_amount), 0) as revenue
                      FROM bookings 
                      WHERE payment_status = 'completed' 
                      AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                      GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                      ORDER BY month";
    $revenue_stmt = $db->prepare($revenue_query);
    $revenue_stmt->execute();
    $revenue_data = $revenue_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Popular cars
    $popular_cars_query = "SELECT c.title, c.total_bookings, c.rating 
                           FROM cars c 
                           WHERE c.status = 'active' 
                           ORDER BY c.total_bookings DESC 
                           LIMIT 5";
    $popular_cars_stmt = $db->prepare($popular_cars_query);
    $popular_cars_stmt->execute();
    $popular_cars = $popular_cars_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $exception) {
    $stats = [
        'total_cars' => 0, 'available_cars' => 0, 'total_users' => 0,
        'total_bookings' => 0, 'active_bookings' => 0, 'pending_bookings' => 0,
        'total_revenue' => 0.00, 'today_revenue' => 0.00, 'open_tickets' => 0
    ];
    $recent_bookings = [];
    $revenue_data = [];
    $popular_cars = [];
    error_log("Dashboard query error: " . $exception->getMessage());
}

include 'includes/header.php';
?>

<!-- Dashboard Stats -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo number_format($stats['total_cars']); ?></div>
                    <div class="stat-label">Total Cars</div>
                </div>
                <div class="stat-icon text-primary">
                    <i class="fas fa-car"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo number_format($stats['total_users']); ?></div>
                    <div class="stat-label">Total Users</div>
                </div>
                <div class="stat-icon text-success">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo number_format($stats['total_bookings']); ?></div>
                    <div class="stat-label">Total Bookings</div>
                </div>
                <div class="stat-icon text-info">
                    <i class="fas fa-calendar-check"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number currency"><?php echo format_currency($stats['total_revenue']); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-icon text-warning">
                    <i class="fas fa-rupee-sign"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Stats -->
<div class="row mb-4">
    <div class="col-xl-2 col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-success"><?php echo $stats['available_cars']; ?></h4>
                <small class="text-muted">Available Cars</small>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-primary"><?php echo $stats['active_bookings']; ?></h4>
                <small class="text-muted">Active Bookings</small>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-warning"><?php echo $stats['pending_bookings']; ?></h4>
                <small class="text-muted">Pending Bookings</small>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-info currency"><?php echo format_currency($stats['today_revenue']); ?></h4>
                <small class="text-muted">Today's Revenue</small>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-info"><?php echo $stats['total_users']; ?></h4>
                <small class="text-muted">Total Users</small>
            </div>
        </div>
    </div>
    
    <div class="col-xl-2 col-md-4 mb-3">
        <div class="card text-center">
            <div class="card-body">
                <h4 class="text-secondary"><?php echo date('d'); ?></h4>
                <small class="text-muted"><?php echo date('M Y'); ?></small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Revenue Chart -->
    <div class="col-xl-8 mb-4">
        <div class="admin-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Revenue Overview</h5>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-mdb-toggle="dropdown">
                        Last 12 Months
                    </button>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="#">Last 6 Months</a></li>
                        <li><a class="dropdown-item" href="#">Last 12 Months</a></li>
                        <li><a class="dropdown-item" href="#">This Year</a></li>
                    </ul>
                </div>
            </div>
            <div class="card-body">
                <canvas id="revenueChart" height="100"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Popular Cars -->
    <div class="col-xl-4 mb-4">
        <div class="admin-card">
            <div class="card-header">
                <h5 class="mb-0">Popular Cars</h5>
            </div>
            <div class="card-body">
                <?php if (empty($popular_cars)): ?>
                    <p class="text-muted text-center">No data available</p>
                <?php else: ?>
                    <?php foreach ($popular_cars as $car): ?>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="mb-1"><?php echo htmlspecialchars($car['title']); ?></h6>
                            <small class="text-muted">
                                <i class="fas fa-star text-warning"></i>
                                <?php echo number_format($car['rating'], 1); ?>
                            </small>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-primary"><?php echo $car['total_bookings']; ?> bookings</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Bookings -->
    <div class="col-xl-8 mb-4">
        <div class="admin-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Bookings</h5>
                <a href="bookings.php" class="btn btn-sm btn-admin-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_bookings)): ?>
                    <p class="text-muted text-center">No recent bookings</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Customer</th>
                                    <th>Car</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_bookings as $booking): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($booking['booking_id']); ?></strong>
                                    </td>
                                    <td><?php echo htmlspecialchars($booking['user_name']); ?></td>
                                    <td><?php echo htmlspecialchars($booking['car_title']); ?></td>
                                    <td><?php echo format_currency($booking['total_amount']); ?></td>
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
                                    <td><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="col-xl-4 mb-4">
        <div class="admin-card">
            <div class="card-header">
                <h5 class="mb-0">Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="cars.php?action=add" class="btn btn-admin-primary">
                        <i class="fas fa-plus me-2"></i>Add New Car
                    </a>
                    <a href="bookings.php?status=pending" class="btn btn-outline-warning">
                        <i class="fas fa-clock me-2"></i>Pending Bookings
                    </a>
                    <a href="reports.php" class="btn btn-outline-info">
                        <i class="fas fa-chart-bar me-2"></i>View Reports
                    </a>
                    <a href="settings.php" class="btn btn-outline-secondary">
                        <i class="fas fa-cog me-2"></i>Settings
                    </a>
                </div>
            </div>
        </div>
        
        <!-- System Status -->
        <div class="admin-card mt-4">
            <div class="card-header">
                <h5 class="mb-0">System Status</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Database</span>
                    <span class="badge bg-success">Online</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Payment Gateway</span>
                    <span class="badge bg-success">Active</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span>Email Service</span>
                    <span class="badge bg-warning">Limited</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span>Backup Status</span>
                    <span class="badge bg-info">Scheduled</span>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Revenue Chart
const revenueData = <?php echo json_encode($revenue_data); ?>;
const months = revenueData.map(item => {
    const date = new Date(item.month + '-01');
    return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric' });
});
const revenues = revenueData.map(item => parseFloat(item.revenue));

const ctx = document.getElementById('revenueChart').getContext('2d');
const revenueChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: months,
        datasets: [{
            label: 'Revenue (₹)',
            data: revenues,
            borderColor: '#2c3e50',
            backgroundColor: 'rgba(44, 62, 80, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#2c3e50',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 2,
            pointRadius: 6
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₹' + value.toLocaleString('en-IN');
                    }
                },
                grid: {
                    color: 'rgba(0,0,0,0.1)'
                }
            },
            x: {
                grid: {
                    display: false
                }
            }
        },
        elements: {
            point: {
                hoverRadius: 8
            }
        },
        interaction: {
            intersect: false,
            mode: 'index'
        }
    }
});

// Auto-refresh dashboard data every 5 minutes
function refreshDashboard() {
    location.reload();
}

setInterval(refreshDashboard, 300000); // 5 minutes

// Real-time clock
function updateClock() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('en-IN');
    const dateString = now.toLocaleDateString('en-IN', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
    
    // Update if clock element exists
    const clockElement = document.getElementById('live-clock');
    if (clockElement) {
        clockElement.innerHTML = `${timeString}<br><small>${dateString}</small>`;
    }
}

// Update clock every second
setInterval(updateClock, 1000);
updateClock(); // Initial call
</script>

<?php include 'includes/footer.php'; ?>
