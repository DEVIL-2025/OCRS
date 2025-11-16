<?php
require_once 'config/config.php';

$page_title = 'Home';
$meta_description = 'Premium car rental service with wide range of vehicles for all your travel needs. Book now and enjoy hassle-free travel experience.';

// Get featured cars
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT c.*, cc.name as category_name,
              COALESCE(c.total_bookings, 0) as total_bookings,
              COALESCE(c.rating, 5.0) as rating
              FROM cars c 
              LEFT JOIN car_categories cc ON c.category_id = cc.id 
              WHERE c.status = 'active' AND c.availability_status = 'available' 
              ORDER BY c.total_bookings DESC, c.rating DESC 
              LIMIT 6";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $featured_cars = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $stats_query = "SELECT 
                    (SELECT COUNT(*) FROM cars WHERE status = 'active') as total_cars,
                    (SELECT COUNT(*) FROM users WHERE status = 'active') as total_customers,
                    (SELECT COUNT(*) FROM bookings WHERE booking_status = 'completed') as total_bookings,
                    (SELECT COUNT(DISTINCT car_id) FROM bookings) as cars_rented";
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
} catch(PDOException $exception) {
    $featured_cars = [];
    $stats = ['total_cars' => 0, 'total_customers' => 0, 'total_bookings' => 0, 'cars_rented' => 0];
}

include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <div class="hero-content text-white">
                    <h1 class="hero-title fade-in">Find Your Perfect Ride</h1>
                    <p class="hero-subtitle fade-in">
                        Discover premium car rental services with unbeatable prices. 
                        Choose from our wide range of vehicles for your next adventure.
                    </p>
                    <div class="hero-buttons fade-in">
                        <a href="cars.php" class="btn btn-light btn-lg me-3">
                            <i class="fas fa-car me-2"></i>Browse Cars
                        </a>
                        <a href="#how-it-works" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-play me-2"></i>How It Works
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <!-- Quick Search Form -->
                <div class="search-form slide-up">
                    <h4 class="mb-4 text-center">Quick Car Search</h4>
                    <form action="cars.php" method="GET">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="pickup_date" class="form-label">Pickup Date</label>
                                <input type="date" class="form-control" id="pickup_date" name="pickup_date" required>
                            </div>
                            <div class="col-md-6">
                                <label for="return_date" class="form-label">Return Date</label>
                                <input type="date" class="form-control" id="return_date" name="return_date" required>
                            </div>
                            <div class="col-md-6">
                                <label for="pickup_time" class="form-label">Pickup Time</label>
                                <input type="time" class="form-control" id="pickup_time" name="pickup_time" value="10:00" required>
                            </div>
                            <div class="col-md-6">
                                <label for="return_time" class="form-label">Return Time</label>
                                <input type="time" class="form-control" id="return_time" name="return_time" value="10:00" required>
                            </div>
                            <div class="col-12">
                                <label for="location" class="form-label">Pickup Location</label>
                                <select class="form-select" id="location" name="location">
                                    <option value="">Select Location</option>
                                    <option value="airport">Airport</option>
                                    <option value="city_center">City Center</option>
                                    <option value="railway_station">Railway Station</option>
                                    <option value="hotel">Hotel Pickup</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary w-100 btn-lg">
                                    <i class="fas fa-search me-2"></i>Search Cars
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col-lg-8 mx-auto">
                <h2 class="display-5 fw-bold mb-3">Why Choose RentCar Pro?</h2>
                <p class="lead text-muted">Experience the best car rental service with our premium features and exceptional customer support.</p>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-lg-3 col-md-6">
                <div class="text-center">
                    <div class="feature-icon">
                        <i class="fas fa-car"></i>
                    </div>
                    <h5 class="fw-bold">Wide Selection</h5>
                    <p class="text-muted">Choose from our extensive fleet of economy, luxury, and sports cars.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="text-center">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h5 class="fw-bold">Fully Insured</h5>
                    <p class="text-muted">All our vehicles are fully insured for your peace of mind.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="text-center">
                    <div class="feature-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h5 class="fw-bold">24/7 Support</h5>
                    <p class="text-muted">Round-the-clock customer support for all your needs.</p>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="text-center">
                    <div class="feature-icon">
                        <i class="fas fa-tags"></i>
                    </div>
                    <h5 class="fw-bold">Best Prices</h5>
                    <p class="text-muted">Competitive pricing with no hidden fees or charges.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Cars Section -->
<?php if (!empty($featured_cars)): ?>
<section class="py-5 bg-light">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col-lg-8 mx-auto">
                <h2 class="display-5 fw-bold mb-3">Featured Cars</h2>
                <p class="lead text-muted">Discover our most popular and highly-rated vehicles.</p>
            </div>
        </div>
        
        <div class="row g-4">
            <?php foreach ($featured_cars as $car): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card car-card h-100">
                    <?php if ($car['main_image']): ?>
                        <img src="<?php echo SITE_URL . $car['main_image']; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($car['title']); ?>">
                    <?php else: ?>
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                            <i class="fas fa-car fa-3x text-muted"></i>
                        </div>
                    <?php endif; ?>
                    
                    <span class="badge bg-primary"><?php echo htmlspecialchars($car['category_name'] ?? 'Car'); ?></span>
                    
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($car['title']); ?></h5>
                        <p class="card-text text-muted"><?php echo htmlspecialchars(substr($car['description'], 0, 100)) . '...'; ?></p>
                        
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
                            <a href="car-detail.php?id=<?php echo $car['id']; ?>#book-now" class="btn btn-primary">
                                <i class="fas fa-calendar-plus me-2"></i>Book Now
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-5">
            <a href="cars.php" class="btn btn-primary btn-lg">
                <i class="fas fa-car me-2"></i>View All Cars
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Statistics Section -->
<section class="stats-section">
    <div class="container">
        <div class="row text-center">
            <div class="col-lg-3 col-md-6">
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($stats['total_cars']); ?>+</span>
                    <span class="stat-label">Cars Available</span>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($stats['total_customers']); ?>+</span>
                    <span class="stat-label">Happy Customers</span>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($stats['total_bookings']); ?>+</span>
                    <span class="stat-label">Successful Bookings</span>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="stat-item">
                    <span class="stat-number"><?php echo number_format($stats['cars_rented']); ?>+</span>
                    <span class="stat-label">Cars Rented</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section class="py-5" id="how-it-works">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col-lg-8 mx-auto">
                <h2 class="display-5 fw-bold mb-3">How It Works</h2>
                <p class="lead text-muted">Rent a car in just 3 simple steps and start your journey.</p>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="text-center">
                    <div class="feature-icon bg-primary text-white mb-4">
                        <span class="fw-bold fs-4">1</span>
                    </div>
                    <h5 class="fw-bold">Choose Your Car</h5>
                    <p class="text-muted">Browse our extensive collection and select the perfect car for your needs.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="text-center">
                    <div class="feature-icon bg-success text-white mb-4">
                        <span class="fw-bold fs-4">2</span>
                    </div>
                    <h5 class="fw-bold">Book & Pay</h5>
                    <p class="text-muted">Select your dates, complete the booking form, and make secure payment.</p>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="text-center">
                    <div class="feature-icon bg-warning text-white mb-4">
                        <span class="fw-bold fs-4">3</span>
                    </div>
                    <h5 class="fw-bold">Drive Away</h5>
                    <p class="text-muted">Pick up your car at the scheduled time and enjoy your journey.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col-lg-8 mx-auto">
                <h2 class="display-5 fw-bold mb-3">What Our Customers Say</h2>
                <p class="lead text-muted">Read testimonials from our satisfied customers.</p>
            </div>
        </div>
        
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="card testimonial-card h-100">
                    <div class="card-body">
                        <div class="testimonial-text">
                            "Excellent service! The car was clean, well-maintained, and the booking process was seamless. Highly recommended!"
                        </div>
                        <div class="testimonial-author">
                            <strong>Sarah Johnson</strong>
                            <div class="text-warning">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="card testimonial-card h-100">
                    <div class="card-body">
                        <div class="testimonial-text">
                            "Great prices and fantastic customer support. The team was very helpful throughout the rental period."
                        </div>
                        <div class="testimonial-author">
                            <strong>Mike Chen</strong>
                            <div class="text-warning">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="card testimonial-card h-100">
                    <div class="card-body">
                        <div class="testimonial-text">
                            "Professional service with a wide range of vehicles. The online booking system is user-friendly and efficient."
                        </div>
                        <div class="testimonial-author">
                            <strong>Emily Davis</strong>
                            <div class="text-warning">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5 bg-primary text-white">
    <div class="container">
        <div class="row text-center">
            <div class="col-lg-8 mx-auto">
                <h2 class="display-5 fw-bold mb-3">Ready to Start Your Journey?</h2>
                <p class="lead mb-4">Join thousands of satisfied customers and experience premium car rental service.</p>
                <div class="d-flex flex-column flex-md-row gap-3 justify-content-center">
                    <a href="cars.php" class="btn btn-light btn-lg">
                        <i class="fas fa-car me-2"></i>Browse Cars
                    </a>
                    <?php if (!is_logged_in()): ?>
                    <a href="register.php" class="btn btn-outline-light btn-lg">
                        <i class="fas fa-user-plus me-2"></i>Create Account
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
