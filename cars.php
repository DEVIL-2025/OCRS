<?php
require_once 'config/config.php';

$page_title = 'Browse Cars';
$meta_description = 'Browse our extensive collection of rental cars. Find the perfect vehicle for your needs with competitive prices and excellent service.';

// Get filter parameters
$category_filter = isset($_GET['category']) ? sanitize_input($_GET['category']) : '';
$fuel_filter = isset($_GET['fuel_type']) ? sanitize_input($_GET['fuel_type']) : '';
$transmission_filter = isset($_GET['transmission']) ? sanitize_input($_GET['transmission']) : '';
$price_min = isset($_GET['price_min']) ? (int)$_GET['price_min'] : 0;
$price_max = isset($_GET['price_max']) ? (int)$_GET['price_max'] : 10000;
$search_query = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'popularity';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$cars_per_page = CARS_PER_PAGE;
$offset = ($page - 1) * $cars_per_page;

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Build WHERE clause
    $where_conditions = ["c.status = 'active'"];
    $params = [];
    
    if ($category_filter) {
        $where_conditions[] = "cc.name = ?";
        $params[] = $category_filter;
    }
    
    if ($fuel_filter) {
        $where_conditions[] = "c.fuel_type = ?";
        $params[] = $fuel_filter;
    }
    
    if ($transmission_filter) {
        $where_conditions[] = "c.transmission = ?";
        $params[] = $transmission_filter;
    }
    
    if ($price_min > 0) {
        $where_conditions[] = "c.price_per_day >= ?";
        $params[] = $price_min;
    }
    
    if ($price_max < 10000) {
        $where_conditions[] = "c.price_per_day <= ?";
        $params[] = $price_max;
    }
    
    if ($search_query) {
        $where_conditions[] = "(c.title LIKE ? OR c.brand LIKE ? OR c.model LIKE ? OR c.description LIKE ?)";
        $search_param = '%' . $search_query . '%';
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Build ORDER BY clause
    $order_by = "c.created_at DESC";
    switch ($sort_by) {
        case 'price_low':
            $order_by = "c.price_per_day ASC";
            break;
        case 'price_high':
            $order_by = "c.price_per_day DESC";
            break;
        case 'rating':
            $order_by = "c.rating DESC";
            break;
        case 'popularity':
            $order_by = "c.total_bookings DESC";
            break;
        case 'newest':
            $order_by = "c.created_at DESC";
            break;
    }
    
    // Get total count for pagination
    $count_query = "SELECT COUNT(*) as total 
                    FROM cars c 
                    LEFT JOIN car_categories cc ON c.category_id = cc.id 
                    WHERE $where_clause";
    $count_stmt = $db->prepare($count_query);
    $count_stmt->execute($params);
    $total_cars = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_cars / $cars_per_page);
    
    // Get cars
    $cars_query = "SELECT c.*, cc.name as category_name,
                   COALESCE(c.total_bookings, 0) as total_bookings,
                   COALESCE(c.rating, 5.0) as rating
                   FROM cars c 
                   LEFT JOIN car_categories cc ON c.category_id = cc.id 
                   WHERE $where_clause 
                   ORDER BY $order_by 
                   LIMIT $cars_per_page OFFSET $offset";
    $cars_stmt = $db->prepare($cars_query);
    $cars_stmt->execute($params);
    $cars = $cars_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get categories for filter
    $categories_query = "SELECT DISTINCT name FROM car_categories WHERE status = 'active' ORDER BY name";
    $categories_stmt = $db->prepare($categories_query);
    $categories_stmt->execute();
    $categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $exception) {
    $cars = [];
    $categories = [];
    $total_cars = 0;
    $total_pages = 0;
}

include 'includes/header.php';
?>

<!-- Page Header -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <h1 class="display-5 fw-bold mb-3">Browse Cars</h1>
                <p class="lead text-muted">
                    Choose from our extensive collection of <?php echo number_format($total_cars); ?> vehicles
                </p>
            </div>
            <div class="col-lg-4">
                <!-- Search Bar -->
                <form method="GET" class="d-flex">
                    <input type="text" class="form-control me-2" name="search" 
                           placeholder="Search cars..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                    </button>
                    <?php if ($search_query): ?>
                        <a href="cars.php" class="btn btn-outline-secondary ms-2">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</section>

<div class="container my-5">
    <div class="row">
        <!-- Filters Sidebar -->
        <div class="col-lg-3 col-md-4">
            <div class="filters-sidebar">
                <h5 class="filter-title">
                    <i class="fas fa-filter me-2"></i>Filters
                </h5>
                
                <form method="GET" id="car-filters">
                    <!-- Preserve search query -->
                    <?php if ($search_query): ?>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search_query); ?>">
                    <?php endif; ?>
                    
                    <!-- Category Filter -->
                    <div class="filter-group">
                        <h6 class="filter-title">Category</h6>
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo htmlspecialchars($category['name']); ?>" 
                                        <?php echo $category_filter == $category['name'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Fuel Type Filter -->
                    <div class="filter-group">
                        <h6 class="filter-title">Fuel Type</h6>
                        <select name="fuel_type" class="form-select">
                            <option value="">All Fuel Types</option>
                            <option value="petrol" <?php echo $fuel_filter == 'petrol' ? 'selected' : ''; ?>>Petrol</option>
                            <option value="diesel" <?php echo $fuel_filter == 'diesel' ? 'selected' : ''; ?>>Diesel</option>
                            <option value="electric" <?php echo $fuel_filter == 'electric' ? 'selected' : ''; ?>>Electric</option>
                            <option value="hybrid" <?php echo $fuel_filter == 'hybrid' ? 'selected' : ''; ?>>Hybrid</option>
                        </select>
                    </div>
                    
                    <!-- Transmission Filter -->
                    <div class="filter-group">
                        <h6 class="filter-title">Transmission</h6>
                        <select name="transmission" class="form-select">
                            <option value="">All Transmissions</option>
                            <option value="manual" <?php echo $transmission_filter == 'manual' ? 'selected' : ''; ?>>Manual</option>
                            <option value="automatic" <?php echo $transmission_filter == 'automatic' ? 'selected' : ''; ?>>Automatic</option>
                        </select>
                    </div>
                    
                    <!-- Price Range Filter -->
                    <div class="filter-group">
                        <h6 class="filter-title">Price Range (per day)</h6>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="number" class="form-control" name="price_min" 
                                       placeholder="Min" value="<?php echo $price_min > 0 ? $price_min : ''; ?>">
                            </div>
                            <div class="col-6">
                                <input type="number" class="form-control" name="price_max" 
                                       placeholder="Max" value="<?php echo $price_max < 10000 ? $price_max : ''; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter me-2"></i>Apply Filters
                        </button>
                        <a href="cars.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-2"></i>Clear All
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Cars Grid -->
        <div class="col-lg-9 col-md-8">
            <!-- Sort and Results Info -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <p class="text-muted mb-0">
                        Showing <?php echo min($offset + 1, $total_cars); ?>-<?php echo min($offset + $cars_per_page, $total_cars); ?> 
                        of <?php echo number_format($total_cars); ?> cars
                        <?php if ($search_query): ?>
                            for "<?php echo htmlspecialchars($search_query); ?>"
                        <?php endif; ?>
                    </p>
                </div>
                <div>
                    <select id="sort-cars" class="form-select" style="width: auto;">
                        <option value="popularity" <?php echo $sort_by == 'popularity' ? 'selected' : ''; ?>>Most Popular</option>
                        <option value="price_low" <?php echo $sort_by == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_high" <?php echo $sort_by == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="rating" <?php echo $sort_by == 'rating' ? 'selected' : ''; ?>>Highest Rated</option>
                        <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                    </select>
                </div>
            </div>
            
            <!-- Cars Grid -->
            <div class="row g-4" id="car-grid">
                <?php if (empty($cars)): ?>
                    <div class="col-12">
                        <div class="text-center py-5">
                            <i class="fas fa-car fa-4x text-muted mb-4"></i>
                            <h4>No cars found</h4>
                            <p class="text-muted">Try adjusting your filters or search criteria.</p>
                            <a href="cars.php" class="btn btn-primary">
                                <i class="fas fa-refresh me-2"></i>View All Cars
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($cars as $car): ?>
                    <div class="col-lg-6 col-xl-4">
                        <div class="card car-card h-100">
                            <?php if ($car['main_image']): ?>
                                <img src="<?php echo SITE_URL . $car['main_image']; ?>" 
                                     class="card-img-top" alt="<?php echo htmlspecialchars($car['title']); ?>">
                            <?php else: ?>
                                <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                                    <i class="fas fa-car fa-3x text-muted"></i>
                                </div>
                            <?php endif; ?>
                            
                            <span class="badge bg-primary"><?php echo htmlspecialchars($car['category_name'] ?? 'Car'); ?></span>
                            
                            <?php if ($car['availability_status'] != 'available'): ?>
                                <span class="badge bg-danger" style="top: 1rem; left: 1rem;">
                                    <?php echo ucfirst($car['availability_status']); ?>
                                </span>
                            <?php endif; ?>
                            
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($car['title']); ?></h5>
                                <p class="card-text text-muted">
                                    <?php echo htmlspecialchars(substr($car['description'], 0, 100)) . '...'; ?>
                                </p>
                                
                                <div class="car-features">
                                    <span class="car-feature">
                                        <i class="fas fa-users me-1"></i><?php echo $car['seats']; ?> Seats
                                    </span>
                                    <span class="car-feature">
                                        <i class="fas fa-cog me-1"></i><?php echo ucfirst($car['transmission']); ?>
                                    </span>
                                    <span class="car-feature">
                                        <i class="fas fa-gas-pump me-1"></i><?php echo ucfirst($car['fuel_type']); ?>
                                    </span>
                                    <?php if ($car['mileage']): ?>
                                    <span class="car-feature">
                                        <i class="fas fa-tachometer-alt me-1"></i><?php echo $car['mileage']; ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <div class="price-tag">
                                        <?php echo format_currency($car['price_per_day']); ?>/day
                                    </div>
                                    <div class="rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $car['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                        <?php endfor; ?>
                                        <small class="text-muted ms-1">(<?php echo $car['total_bookings']; ?>)</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-footer bg-transparent">
                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="car-detail.php?id=<?php echo $car['id']; ?>" class="btn btn-outline-primary">
                                        <i class="fas fa-eye me-2"></i>View Details
                                    </a>
                                    <?php if ($car['availability_status'] == 'available'): ?>
                                        <a href="car-detail.php?id=<?php echo $car['id']; ?>#book-now" class="btn btn-primary">
                                            <i class="fas fa-calendar-plus me-2"></i>Book Now
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-secondary" disabled>
                                            <i class="fas fa-ban me-2"></i>Unavailable
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
            <nav aria-label="Cars pagination" class="mt-5">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);
                    
                    if ($start_page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>">1</a>
                        </li>
                        <?php if ($start_page > 2): ?>
                            <li class="page-item disabled"><span class="page-link">...</span></li>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($end_page < $total_pages): ?>
                        <?php if ($end_page < $total_pages - 1): ?>
                            <li class="page-item disabled"><span class="page-link">...</span></li>
                        <?php endif; ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $total_pages])); ?>">
                                <?php echo $total_pages; ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Sort functionality
document.getElementById('sort-cars').addEventListener('change', function() {
    const currentUrl = new URL(window.location);
    currentUrl.searchParams.set('sort', this.value);
    currentUrl.searchParams.delete('page'); // Reset to first page
    window.location.href = currentUrl.toString();
});
</script>

<?php include 'includes/footer.php'; ?>
