<?php
require_once 'config/config.php';

// Get car ID from URL
$car_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$car_id) {
    $_SESSION['error_message'] = 'Car not found.';
    redirect('cars.php');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get car details
    $car_query = "SELECT c.*, cc.name as category_name 
                  FROM cars c 
                  LEFT JOIN car_categories cc ON c.category_id = cc.id 
                  WHERE c.id = ? AND c.status = 'active'";
    $car_stmt = $db->prepare($car_query);
    $car_stmt->execute([$car_id]);
    $car = $car_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$car) {
        $_SESSION['error_message'] = 'Car not found or unavailable.';
        redirect('cars.php');
    }
    
    // Update car views
    $update_views_query = "UPDATE cars SET views = views + 1 WHERE id = ?";
    $update_views_stmt = $db->prepare($update_views_query);
    $update_views_stmt->execute([$car_id]);
    
    // Get car reviews
    $reviews_query = "SELECT r.*, u.name as user_name 
                      FROM reviews r 
                      LEFT JOIN users u ON r.user_id = u.id 
                      WHERE r.car_id = ? AND r.status = 'approved' 
                      ORDER BY r.created_at DESC 
                      LIMIT 10";
    $reviews_stmt = $db->prepare($reviews_query);
    $reviews_stmt->execute([$car_id]);
    $reviews = $reviews_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get related cars
    $related_query = "SELECT c.*, cc.name as category_name 
                      FROM cars c 
                      LEFT JOIN car_categories cc ON c.category_id = cc.id 
                      WHERE c.category_id = ? AND c.id != ? AND c.status = 'active' AND c.availability_status = 'available'
                      ORDER BY c.total_bookings DESC 
                      LIMIT 4";
    $related_stmt = $db->prepare($related_query);
    $related_stmt->execute([$car['category_id'], $car_id]);
    $related_cars = $related_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check availability for next 30 days
    $availability_query = "SELECT pickup_date, return_date 
                           FROM bookings 
                           WHERE car_id = ? AND booking_status IN ('confirmed', 'active') 
                           AND return_date >= CURDATE() 
                           ORDER BY pickup_date";
    $availability_stmt = $db->prepare($availability_query);
    $availability_stmt->execute([$car_id]);
    $booked_dates = $availability_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $exception) {
    $_SESSION['error_message'] = 'An error occurred while loading car details.';
    redirect('cars.php');
}

$page_title = $car['title'];
$meta_description = substr($car['description'], 0, 160);

include 'includes/header.php';
?>

<!-- Car Detail Header -->
<section class="py-4 bg-light">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="cars.php">Cars</a></li>
                <li class="breadcrumb-item active"><?php echo htmlspecialchars($car['title']); ?></li>
            </ol>
        </nav>
    </div>
</section>

<div class="container my-5">
    <div class="row">
        <!-- Car Images -->
        <div class="col-lg-8">
            <div class="car-gallery mb-4">
                <div class="main-image mb-3">
                    <?php if ($car['main_image']): ?>
                        <img src="<?php echo SITE_URL . $car['main_image']; ?>" 
                             class="img-fluid rounded shadow gallery-image" 
                             alt="<?php echo htmlspecialchars($car['title']); ?>"
                             style="width: 100%; height: 400px; object-fit: cover; cursor: pointer;">
                    <?php else: ?>
                        <div class="bg-light rounded d-flex align-items-center justify-content-center shadow" 
                             style="height: 400px;">
                            <i class="fas fa-car fa-4x text-muted"></i>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Thumbnail Gallery -->
                <?php if ($car['gallery']): ?>
                    <?php $gallery_images = json_decode($car['gallery'], true); ?>
                    <?php if (!empty($gallery_images) && is_array($gallery_images)): ?>
                    <div class="row g-2">
                        <!-- Main image thumbnail -->
                        <?php if ($car['main_image']): ?>
                        <div class="col-3">
                            <img src="<?php echo SITE_URL . $car['main_image']; ?>" 
                                 class="img-fluid rounded gallery-thumbnail active" 
                                 alt="Main Image"
                                 style="height: 80px; object-fit: cover; cursor: pointer; border: 2px solid var(--primary-color);"
                                 onclick="changeMainImage('<?php echo SITE_URL . $car['main_image']; ?>', this)">
                        </div>
                        <?php endif; ?>
                        
                        <!-- Gallery thumbnails -->
                        <?php foreach (array_slice($gallery_images, 0, 7) as $image): ?>
                        <div class="col-3">
                            <img src="<?php echo SITE_URL . $image['url']; ?>" 
                                 class="img-fluid rounded gallery-thumbnail" 
                                 alt="<?php echo htmlspecialchars($image['name'] ?? 'Gallery Image'); ?>"
                                 style="height: 80px; object-fit: cover; cursor: pointer; border: 2px solid transparent; transition: all 0.3s ease;"
                                 onclick="changeMainImage('<?php echo SITE_URL . $image['url']; ?>', this)"
                                 onmouseover="this.style.borderColor='var(--primary-color)'"
                                 onmouseout="if(!this.classList.contains('active')) this.style.borderColor='transparent'">
                        </div>
                        <?php endforeach; ?>
                        
                        <!-- Show more button if there are more images -->
                        <?php if (count($gallery_images) > 7): ?>
                        <div class="col-3">
                            <div class="bg-light rounded d-flex align-items-center justify-content-center" 
                                 style="height: 80px; cursor: pointer; border: 2px solid #ddd;"
                                 onclick="showAllImages()">
                                <span class="text-muted">
                                    <i class="fas fa-plus"></i><br>
                                    <small>+<?php echo count($gallery_images) - 7; ?> more</small>
                                </span>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            
            <!-- Car Details -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h1 class="card-title mb-3"><?php echo htmlspecialchars($car['title']); ?></h1>
                            <div class="car-meta mb-3">
                                <span class="badge bg-primary me-2"><?php echo htmlspecialchars($car['category_name']); ?></span>
                                <span class="badge bg-info me-2"><?php echo ucfirst($car['availability_status']); ?></span>
                                <span class="text-muted">
                                    <i class="fas fa-eye me-1"></i><?php echo number_format($car['views']); ?> views
                                </span>
                            </div>
                            
                            <div class="rating mb-3">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= $car['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                <?php endfor; ?>
                                <span class="ms-2">
                                    <?php echo number_format($car['rating'], 1); ?> 
                                    (<?php echo $car['total_bookings']; ?> bookings)
                                </span>
                            </div>
                            
                            <p class="card-text"><?php echo nl2br(htmlspecialchars($car['description'])); ?></p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <div class="price-section">
                                <h2 class="text-primary fw-bold mb-2">
                                    <?php echo format_currency($car['price_per_day']); ?>
                                    <small class="text-muted fs-6">/day</small>
                                </h2>
                                <?php if ($car['availability_status'] == 'available'): ?>
                                    <a href="#book-now" class="btn btn-primary btn-lg">
                                        <i class="fas fa-calendar-plus me-2"></i>Book Now
                                    </a>
                                <?php else: ?>
                                    <button class="btn btn-secondary btn-lg" disabled>
                                        <i class="fas fa-ban me-2"></i>Unavailable
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Car Specifications -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-cog me-2"></i>Specifications
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-3 col-6">
                            <div class="spec-item text-center">
                                <i class="fas fa-car fa-2x text-primary mb-2"></i>
                                <h6><?php echo htmlspecialchars($car['brand']); ?></h6>
                                <small class="text-muted">Brand</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="spec-item text-center">
                                <i class="fas fa-calendar fa-2x text-primary mb-2"></i>
                                <h6><?php echo $car['year']; ?></h6>
                                <small class="text-muted">Year</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="spec-item text-center">
                                <i class="fas fa-users fa-2x text-primary mb-2"></i>
                                <h6><?php echo $car['seats']; ?> Seats</h6>
                                <small class="text-muted">Capacity</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="spec-item text-center">
                                <i class="fas fa-cog fa-2x text-primary mb-2"></i>
                                <h6><?php echo ucfirst($car['transmission']); ?></h6>
                                <small class="text-muted">Transmission</small>
                            </div>
                        </div>
                        <div class="col-md-3 col-6">
                            <div class="spec-item text-center">
                                <i class="fas fa-gas-pump fa-2x text-primary mb-2"></i>
                                <h6><?php echo ucfirst($car['fuel_type']); ?></h6>
                                <small class="text-muted">Fuel Type</small>
                            </div>
                        </div>
                        <?php if ($car['mileage']): ?>
                        <div class="col-md-3 col-6">
                            <div class="spec-item text-center">
                                <i class="fas fa-tachometer-alt fa-2x text-primary mb-2"></i>
                                <h6><?php echo htmlspecialchars($car['mileage']); ?></h6>
                                <small class="text-muted">Mileage</small>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Features -->
            <?php if ($car['features']): ?>
                <?php $features = json_decode($car['features'], true); ?>
                <?php if (!empty($features)): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-star me-2"></i>Features
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($features as $feature): ?>
                            <div class="col-md-6 col-lg-4 mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                <?php echo htmlspecialchars(trim($feature)); ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            <?php endif; ?>
            
            <!-- Reviews -->
            <?php if (!empty($reviews)): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-comments me-2"></i>Customer Reviews
                    </h5>
                </div>
                <div class="card-body">
                    <?php foreach ($reviews as $review): ?>
                    <div class="review-item mb-3 pb-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="mb-1"><?php echo htmlspecialchars($review['user_name']); ?></h6>
                                <div class="rating">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <small class="text-muted"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                        </div>
                        <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['review_text'])); ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Booking Sidebar -->
        <div class="col-lg-4">
            <div class="booking-sidebar">
                <!-- Booking Form -->
                <div class="card sticky-top" id="book-now">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-calendar-plus me-2"></i>Book This Car
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($car['availability_status'] != 'available'): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                This car is currently <?php echo $car['availability_status']; ?>.
                            </div>
                        <?php elseif (!is_logged_in()): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                Please <a href="login.php?redirect=car-detail.php?id=<?php echo $car_id; ?>">login</a> to book this car.
                            </div>
                        <?php else: ?>
                            <form method="POST" action="booking.php" class="needs-validation" novalidate>
                                <input type="hidden" name="car_id" value="<?php echo $car_id; ?>">
                                
                                <div class="mb-3">
                                    <label class="form-label">Pickup Date *</label>
                                    <input type="date" class="form-control" name="pickup_date" 
                                           min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                                    <div class="invalid-feedback">Please select pickup date.</div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Return Date *</label>
                                    <input type="date" class="form-control" name="return_date" 
                                           min="<?php echo date('Y-m-d', strtotime('+2 days')); ?>" required>
                                    <div class="invalid-feedback">Please select return date.</div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Pickup Time *</label>
                                        <input type="time" class="form-control" name="pickup_time" value="10:00" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Return Time *</label>
                                        <input type="time" class="form-control" name="return_time" value="10:00" required>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Pickup Location</label>
                                    <select class="form-select" name="pickup_location">
                                        <option value="">Select Location</option>
                                        <option value="airport">Airport</option>
                                        <option value="city_center">City Center</option>
                                        <option value="railway_station">Railway Station</option>
                                        <option value="hotel">Hotel Pickup</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Return Location</label>
                                    <select class="form-select" name="return_location">
                                        <option value="">Same as pickup</option>
                                        <option value="airport">Airport</option>
                                        <option value="city_center">City Center</option>
                                        <option value="railway_station">Railway Station</option>
                                        <option value="hotel">Hotel Drop-off</option>
                                    </select>
                                </div>
                                
                                <!-- Pricing Summary -->
                                <div class="pricing-summary bg-light p-3 rounded mb-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Price per day:</span>
                                        <span id="price-per-day" data-price="<?php echo $car['price_per_day']; ?>">
                                            <?php echo format_currency($car['price_per_day']); ?>
                                        </span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Total days:</span>
                                        <span id="total-days">0</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Subtotal:</span>
                                        <span id="subtotal-amount">₹0.00</span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Tax (18%):</span>
                                        <span id="tax-amount">₹0.00</span>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between fw-bold">
                                        <span>Total Amount:</span>
                                        <span id="total-amount" class="text-primary">₹0.00</span>
                                    </div>
                                </div>
                                
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-calendar-check me-2"></i>Proceed to Book
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Contact Info -->
                <div class="card mt-4">
                    <div class="card-body text-center">
                        <h6>Need Help?</h6>
                        <p class="text-muted mb-3">Contact our support team</p>
                        <div class="d-grid gap-2">
                            <a href="tel:+919876543210" class="btn btn-outline-primary">
                                <i class="fas fa-phone me-2"></i>Call Now
                            </a>
                            <a href="https://wa.me/919876543210" target="_blank" class="btn btn-outline-success">
                                <i class="fab fa-whatsapp me-2"></i>WhatsApp
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Related Cars -->
    <?php if (!empty($related_cars)): ?>
    <section class="mt-5">
        <h3 class="mb-4">Related Cars</h3>
        <div class="row">
            <?php foreach ($related_cars as $related_car): ?>
            <div class="col-lg-3 col-md-6 mb-4">
                <div class="card h-100">
                    <?php if ($related_car['main_image']): ?>
                        <img src="<?php echo SITE_URL . $related_car['main_image']; ?>" 
                             class="card-img-top" alt="<?php echo htmlspecialchars($related_car['title']); ?>"
                             style="height: 200px; object-fit: cover;">
                    <?php else: ?>
                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                            <i class="fas fa-car fa-2x text-muted"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="card-body">
                        <h6 class="card-title"><?php echo htmlspecialchars($related_car['title']); ?></h6>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-primary fw-bold">
                                <?php echo format_currency($related_car['price_per_day']); ?>/day
                            </span>
                            <div class="rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= $related_car['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-footer bg-transparent">
                        <a href="car-detail.php?id=<?php echo $related_car['id']; ?>" class="btn btn-outline-primary w-100">
                            View Details
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>

<script>
// Gallery functionality
function changeMainImage(imageUrl, thumbnailElement) {
    // Update main image
    const mainImage = document.querySelector('.main-image img');
    if (mainImage) {
        mainImage.src = imageUrl;
        
        // Add loading effect
        mainImage.style.opacity = '0.5';
        setTimeout(() => {
            mainImage.style.opacity = '1';
        }, 200);
    }
    
    // Update active thumbnail
    document.querySelectorAll('.gallery-thumbnail').forEach(thumb => {
        thumb.classList.remove('active');
        thumb.style.borderColor = 'transparent';
    });
    
    thumbnailElement.classList.add('active');
    thumbnailElement.style.borderColor = 'var(--primary-color)';
}

// Show all images in modal
function showAllImages() {
    const gallery = <?php echo json_encode($gallery_images ?? []); ?>;
    const mainImage = '<?php echo $car['main_image'] ?? ''; ?>';
    
    // Create modal
    const modal = document.createElement('div');
    modal.className = 'modal fade';
    modal.innerHTML = `
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-images me-2"></i>
                        <?php echo htmlspecialchars($car['title']); ?> - Image Gallery
                    </h5>
                    <button type="button" class="btn-close" data-mdb-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3" id="galleryGrid">
                        <!-- Images will be loaded here -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Populate gallery
    const galleryGrid = modal.querySelector('#galleryGrid');
    
    // Add main image first
    if (mainImage) {
        const mainImageDiv = document.createElement('div');
        mainImageDiv.className = 'col-md-4 col-sm-6';
        mainImageDiv.innerHTML = `
            <div class="position-relative">
                <img src="<?php echo SITE_URL; ?>${mainImage}" 
                     class="img-fluid rounded shadow-sm gallery-modal-image" 
                     alt="Main Image"
                     style="width: 100%; height: 250px; object-fit: cover; cursor: pointer;"
                     onclick="openImageViewer('<?php echo SITE_URL; ?>${mainImage}')">
                <div class="position-absolute top-0 start-0 m-2">
                    <span class="badge bg-primary">Main Image</span>
                </div>
            </div>
        `;
        galleryGrid.appendChild(mainImageDiv);
    }
    
    // Add gallery images
    gallery.forEach((image, index) => {
        const imageDiv = document.createElement('div');
        imageDiv.className = 'col-md-4 col-sm-6';
        imageDiv.innerHTML = `
            <div class="position-relative">
                <img src="<?php echo SITE_URL; ?>${image.url}" 
                     class="img-fluid rounded shadow-sm gallery-modal-image" 
                     alt="${image.name || 'Gallery Image'}"
                     style="width: 100%; height: 250px; object-fit: cover; cursor: pointer;"
                     onclick="openImageViewer('<?php echo SITE_URL; ?>${image.url}')">
                <div class="position-absolute bottom-0 start-0 end-0 p-2 bg-dark bg-opacity-75 text-white">
                    <small class="text-truncate d-block">${image.name || 'Gallery Image'}</small>
                </div>
            </div>
        `;
        galleryGrid.appendChild(imageDiv);
    });
    
    // Show modal
    const modalInstance = new mdb.Modal(modal);
    modalInstance.show();
    
    // Clean up when modal is hidden
    modal.addEventListener('hidden.mdb.modal', () => {
        document.body.removeChild(modal);
    });
}

// Open image in full screen viewer
function openImageViewer(imageUrl) {
    const viewer = document.createElement('div');
    viewer.className = 'position-fixed top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center';
    viewer.style.cssText = 'background: rgba(0,0,0,0.9); z-index: 9999; cursor: pointer;';
    
    viewer.innerHTML = `
        <div class="position-relative">
            <img src="${imageUrl}" class="img-fluid" style="max-width: 90vw; max-height: 90vh;">
            <button class="btn btn-light position-absolute top-0 end-0 m-3" onclick="this.closest('.position-fixed').remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    viewer.onclick = (e) => {
        if (e.target === viewer) {
            viewer.remove();
        }
    };
    
    document.body.appendChild(viewer);
}

// Calculate total price when dates change
document.addEventListener('DOMContentLoaded', function() {
    const pickupDate = document.querySelector('input[name="pickup_date"]');
    const returnDate = document.querySelector('input[name="return_date"]');
    const pricePerDay = parseFloat(document.getElementById('price-per-day').dataset.price);
    
    function calculateTotal() {
        if (pickupDate.value && returnDate.value) {
            const pickup = new Date(pickupDate.value);
            const returnD = new Date(returnDate.value);
            const timeDiff = returnD.getTime() - pickup.getTime();
            const daysDiff = Math.ceil(timeDiff / (1000 * 3600 * 24));
            
            if (daysDiff > 0) {
                const subtotal = pricePerDay * daysDiff;
                const tax = subtotal * 0.18;
                const total = subtotal + tax;
                
                document.getElementById('total-days').textContent = daysDiff;
                document.getElementById('subtotal-amount').textContent = formatCurrency(subtotal);
                document.getElementById('tax-amount').textContent = formatCurrency(tax);
                document.getElementById('total-amount').textContent = formatCurrency(total);
            }
        }
    }
    
    if (pickupDate && returnDate) {
        pickupDate.addEventListener('change', function() {
            returnDate.min = this.value;
            calculateTotal();
        });
        
        returnDate.addEventListener('change', calculateTotal);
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

function formatCurrency(amount) {
    return '₹' + parseFloat(amount).toLocaleString('en-IN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}
</script>

<?php include 'includes/footer.php'; ?>
