<?php
require_once '../config/config.php';

$page_title = 'Cars Management';

// Handle actions
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$car_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                case 'edit':
                    // Get existing car data for edit operations
                    $existing_car = null;
                    if ($_POST['action'] == 'edit') {
                        $existing_query = "SELECT * FROM cars WHERE id = ?";
                        $existing_stmt = $db->prepare($existing_query);
                        $existing_stmt->execute([$car_id]);
                        $existing_car = $existing_stmt->fetch(PDO::FETCH_ASSOC);
                    }
                    
                    $title = sanitize_input($_POST['title']);
                    $description = sanitize_input($_POST['description']);
                    $category_id = (int)$_POST['category_id'];
                    $brand = sanitize_input($_POST['brand']);
                    $model = sanitize_input($_POST['model']);
                    $year = (int)$_POST['year'];
                    $fuel_type = sanitize_input($_POST['fuel_type']);
                    $transmission = sanitize_input($_POST['transmission']);
                    $seats = (int)$_POST['seats'];
                    $price_per_day = (float)$_POST['price_per_day'];
                    $mileage = sanitize_input($_POST['mileage']);
                    $features = json_encode(array_filter(explode(',', $_POST['features'])));
                    $availability_status = sanitize_input($_POST['availability_status']);
                    $status = sanitize_input($_POST['status']);
                    
                    // Handle image upload
                    $main_image = '';
                    $gallery_images = [];
                    $upload_errors = [];
                    
                    // Create upload directory if it doesn't exist
                    $upload_dir = '../uploads/cars/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/bmp', 'image/tiff', 'image/svg+xml'];
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tiff', 'svg'];
                    $max_size = 10 * 1024 * 1024; // 10MB per file
                    $max_files = 10; // Maximum 10 images
                    
                    // Function to process single file upload
                    function processImageUpload($file, $upload_dir, $allowed_types, $allowed_extensions, $max_size) {
                        if ($file['error'] !== 0) {
                            return ['success' => false, 'error' => 'Upload error code: ' . $file['error']];
                        }
                        
                        $file_type = $file['type'];
                        $file_size = $file['size'];
                        $file_tmp = $file['tmp_name'];
                        $file_name = $file['name'];
                        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                        
                        // Validate file
                        if (!in_array($file_type, $allowed_types) && !in_array($file_ext, $allowed_extensions)) {
                            return ['success' => false, 'error' => 'Invalid file type: ' . $file_name];
                        }
                        
                        if ($file_size > $max_size) {
                            return ['success' => false, 'error' => 'File too large: ' . $file_name . ' (' . round($file_size/1024/1024, 2) . 'MB)'];
                        }
                        
                        // Generate unique filename
                        $new_filename = 'car_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                        $upload_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($file_tmp, $upload_path)) {
                            return ['success' => true, 'filename' => 'uploads/cars/' . $new_filename, 'original_name' => $file_name];
                        } else {
                            return ['success' => false, 'error' => 'Failed to move file: ' . $file_name];
                        }
                    }
                    
                    // Handle main image upload
                    if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] == 0) {
                        $result = processImageUpload($_FILES['main_image'], $upload_dir, $allowed_types, $allowed_extensions, $max_size);
                        if ($result['success']) {
                            $main_image = $result['filename'];
                        } else {
                            $upload_errors[] = 'Main image: ' . $result['error'];
                        }
                    }
                    
                    // Handle gallery images upload
                    if (isset($_FILES['gallery_images']) && is_array($_FILES['gallery_images']['name'])) {
                        $file_count = count($_FILES['gallery_images']['name']);
                        
                        if ($file_count > $max_files) {
                            $upload_errors[] = "Too many files. Maximum $max_files images allowed.";
                        } else {
                            for ($i = 0; $i < $file_count; $i++) {
                                if ($_FILES['gallery_images']['error'][$i] == 0) {
                                    $file = [
                                        'name' => $_FILES['gallery_images']['name'][$i],
                                        'type' => $_FILES['gallery_images']['type'][$i],
                                        'tmp_name' => $_FILES['gallery_images']['tmp_name'][$i],
                                        'error' => $_FILES['gallery_images']['error'][$i],
                                        'size' => $_FILES['gallery_images']['size'][$i]
                                    ];
                                    
                                    $result = processImageUpload($file, $upload_dir, $allowed_types, $allowed_extensions, $max_size);
                                    if ($result['success']) {
                                        $gallery_images[] = [
                                            'url' => $result['filename'],
                                            'name' => $result['original_name'],
                                            'uploaded_at' => date('Y-m-d H:i:s')
                                        ];
                                    } else {
                                        $upload_errors[] = 'Gallery image: ' . $result['error'];
                                    }
                                }
                            }
                        }
                    }
                    
                    // Show upload errors if any
                    if (!empty($upload_errors)) {
                        $_SESSION['admin_error_message'] = 'Upload errors: ' . implode('; ', $upload_errors);
                    }
                    
                    // Handle gallery image removal and merging for updates
                    if ($_POST['action'] == 'edit' && $existing_car) {
                        $existing_gallery = $existing_car['gallery'] ? json_decode($existing_car['gallery'], true) : [];
                        
                        // Handle removal of existing gallery images
                        if (isset($_POST['remove_gallery_images']) && is_array($_POST['remove_gallery_images'])) {
                            foreach ($_POST['remove_gallery_images'] as $remove_url) {
                                // Remove from existing gallery array
                                $existing_gallery = array_filter($existing_gallery, function($img) use ($remove_url) {
                                    return $img['url'] !== $remove_url;
                                });
                                
                                // Delete physical file
                                $file_path = '../' . $remove_url;
                                if (file_exists($file_path)) {
                                    unlink($file_path);
                                }
                            }
                        }
                        
                        // Merge existing gallery with new images
                        if (is_array($existing_gallery)) {
                            $gallery_images = array_merge(array_values($existing_gallery), $gallery_images);
                        }
                        
                        // Use existing main image if no new one uploaded
                        if (!$main_image) {
                            $main_image = $existing_car['main_image'];
                        }
                    }
                    
                    // Convert gallery to JSON
                    $gallery_json = json_encode($gallery_images);
                    
                    // Only proceed if no critical upload errors
                    if (empty($upload_errors)) {
                        if ($_POST['action'] == 'add') {
                            $query = "INSERT INTO cars (title, description, category_id, brand, model, year, fuel_type, transmission, seats, price_per_day, mileage, features, main_image, gallery, availability_status, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
                            $stmt = $db->prepare($query);
                            $stmt->execute([$title, $description, $category_id, $brand, $model, $year, $fuel_type, $transmission, $seats, $price_per_day, $mileage, $features, $main_image, $gallery_json, $availability_status, $status]);
                            $_SESSION['admin_success_message'] = 'Car added successfully!';
                        } else {
                            // For updates, delete old main image if a new one was uploaded
                            if ($main_image && $existing_car && $existing_car['main_image'] && $main_image != $existing_car['main_image']) {
                                if (file_exists('../' . $existing_car['main_image'])) {
                                    unlink('../' . $existing_car['main_image']);
                                }
                            }
                            
                            $query = "UPDATE cars SET title = ?, description = ?, category_id = ?, brand = ?, model = ?, year = ?, fuel_type = ?, transmission = ?, seats = ?, price_per_day = ?, mileage = ?, features = ?, main_image = ?, gallery = ?, availability_status = ?, status = ?, updated_at = NOW() WHERE id = ?";
                            $stmt = $db->prepare($query);
                            $stmt->execute([$title, $description, $category_id, $brand, $model, $year, $fuel_type, $transmission, $seats, $price_per_day, $mileage, $features, $main_image, $gallery_json, $availability_status, $status, $car_id]);
                            $_SESSION['admin_success_message'] = 'Car updated successfully!';
                        }
                        
                        redirect('admin/cars.php');
                    }
                    break;
                    
                case 'delete':
                    $delete_id = (int)$_POST['delete_id'];
                    $query = "UPDATE cars SET status = 'deleted' WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$delete_id]);
                    $_SESSION['admin_success_message'] = 'Car deleted successfully!';
                    redirect('admin/cars.php');
                    break;
            }
        }
    }
    
    // Handle GET delete requests (fallback)
    if ($action == 'delete' && isset($_GET['id'])) {
        $delete_id = (int)$_GET['id'];
        $query = "UPDATE cars SET status = 'deleted' WHERE id = ?";
        $stmt = $db->prepare($query);
        $stmt->execute([$delete_id]);
        $_SESSION['admin_success_message'] = 'Car deleted successfully!';
        redirect('admin/cars.php');
    }
    
    // Get categories for dropdown
    $categories_query = "SELECT * FROM car_categories WHERE status = 'active' ORDER BY name";
    $categories_stmt = $db->prepare($categories_query);
    $categories_stmt->execute();
    $categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get cars list
    if ($action == 'list') {
        $search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
        $status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
        
        $where_conditions = ["c.status != 'deleted'"];
        $params = [];
        
        if ($search) {
            $where_conditions[] = "(c.title LIKE ? OR c.brand LIKE ? OR c.model LIKE ?)";
            $search_param = '%' . $search . '%';
            $params[] = $search_param;
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        if ($status_filter) {
            $where_conditions[] = "c.status = ?";
            $params[] = $status_filter;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $cars_query = "SELECT c.*, cc.name as category_name,
                       COALESCE(c.total_bookings, 0) as total_bookings,
                       COALESCE(c.rating, 5.0) as rating
                       FROM cars c 
                       LEFT JOIN car_categories cc ON c.category_id = cc.id 
                       WHERE $where_clause 
                       ORDER BY c.created_at DESC";
        $cars_stmt = $db->prepare($cars_query);
        $cars_stmt->execute($params);
        $cars = $cars_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get single car for edit
    if ($action == 'edit' && $car_id) {
        $car_query = "SELECT * FROM cars WHERE id = ?";
        $car_stmt = $db->prepare($car_query);
        $car_stmt->execute([$car_id]);
        $car = $car_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$car) {
            $_SESSION['admin_error_message'] = 'Car not found!';
            redirect('admin/cars.php');
        }
    }
    
} catch(PDOException $exception) {
    $_SESSION['admin_error_message'] = 'Database error: ' . $exception->getMessage();
    $cars = [];
    $categories = [];
}

include 'includes/header.php';
?>

<?php if ($action == 'list'): ?>
<!-- Cars List -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Cars Management</h4>
    <a href="cars.php?action=add" class="btn btn-admin-primary">
        <i class="fas fa-plus me-2"></i>Add New Car
    </a>
</div>

<!-- Filters -->
<div class="admin-card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" 
                       placeholder="Search cars..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="active" <?php echo ($status_filter ?? '') == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo ($status_filter ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-admin-primary">
                    <i class="fas fa-search me-2"></i>Search
                </button>
            </div>
            <div class="col-md-3 text-end">
                <a href="cars.php" class="btn btn-outline-secondary">
                    <i class="fas fa-refresh me-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Cars Table -->
<div class="admin-table">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Car Details</th>
                    <th>Category</th>
                    <th>Price/Day</th>
                    <th>Availability</th>
                    <th>Status</th>
                    <th>Bookings</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cars)): ?>
                <tr>
                    <td colspan="8" class="text-center py-4">
                        <i class="fas fa-car fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No cars found</p>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($cars as $car): ?>
                    <tr>
                        <td><strong>#<?php echo $car['id']; ?></strong></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="car-image me-3">
                                    <?php if ($car['main_image']): ?>
                                        <img src="../<?php echo $car['main_image']; ?>" 
                                             alt="<?php echo htmlspecialchars($car['title']); ?>" 
                                             class="rounded" width="60" height="40" style="object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-light rounded d-flex align-items-center justify-content-center" 
                                             style="width: 60px; height: 40px;">
                                            <i class="fas fa-car text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h6 class="mb-1"><?php echo htmlspecialchars($car['title']); ?></h6>
                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($car['brand'] . ' ' . $car['model'] . ' ' . $car['year']); ?>
                                    </small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-info"><?php echo htmlspecialchars($car['category_name'] ?? 'N/A'); ?></span>
                        </td>
                        <td>
                            <strong><?php echo format_currency($car['price_per_day']); ?></strong>
                        </td>
                        <td>
                            <?php
                            $availability_class = '';
                            switch($car['availability_status']) {
                                case 'available': $availability_class = 'bg-success'; break;
                                case 'unavailable': $availability_class = 'bg-danger'; break;
                                case 'maintenance': $availability_class = 'bg-warning'; break;
                                default: $availability_class = 'bg-secondary';
                            }
                            ?>
                            <span class="badge <?php echo $availability_class; ?>">
                                <?php echo ucfirst($car['availability_status']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo $car['status'] == 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                                <?php echo ucfirst($car['status']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-primary"><?php echo $car['total_bookings']; ?></span>
                            <div class="text-warning">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= $car['rating'] ? '' : 'text-muted'; ?>"></i>
                                <?php endfor; ?>
                                <small>(<?php echo number_format($car['rating'], 1); ?>)</small>
                            </div>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="cars.php?action=edit&id=<?php echo $car['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="../car-detail.php?id=<?php echo $car['id']; ?>" 
                                   target="_blank" class="btn btn-sm btn-outline-info" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <form method="POST" style="display: inline;" 
                                      onsubmit="return confirm('Are you sure you want to delete this car? This action cannot be undone.')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="delete_id" value="<?php echo $car['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($action == 'add' || $action == 'edit'): ?>
<!-- Add/Edit Car Form -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?php echo $action == 'add' ? 'Add New Car' : 'Edit Car'; ?></h4>
    <a href="cars.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to List
    </a>
</div>

<div class="admin-card">
    <div class="card-body">
        <form method="POST" class="needs-validation" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="action" value="<?php echo $action; ?>">
            
            <div class="row">
                <div class="col-md-8">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Car Title *</label>
                            <input type="text" class="form-control" name="title" 
                                   value="<?php echo isset($car) ? htmlspecialchars($car['title']) : ''; ?>" 
                                   required>
                            <div class="invalid-feedback">Please provide a car title.</div>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="4"><?php echo isset($car) ? htmlspecialchars($car['description']) : ''; ?></textarea>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Brand *</label>
                            <input type="text" class="form-control" name="brand" 
                                   value="<?php echo isset($car) ? htmlspecialchars($car['brand']) : ''; ?>" 
                                   required>
                            <div class="invalid-feedback">Please provide the brand.</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Model *</label>
                            <input type="text" class="form-control" name="model" 
                                   value="<?php echo isset($car) ? htmlspecialchars($car['model']) : ''; ?>" 
                                   required>
                            <div class="invalid-feedback">Please provide the model.</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Year *</label>
                            <input type="number" class="form-control" name="year" min="1990" max="2030"
                                   value="<?php echo isset($car) ? $car['year'] : date('Y'); ?>" 
                                   required>
                            <div class="invalid-feedback">Please provide a valid year.</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category *</label>
                            <select class="form-select" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" 
                                        <?php echo (isset($car) && $car['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a category.</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Fuel Type *</label>
                            <select class="form-select" name="fuel_type" required>
                                <option value="">Select Fuel Type</option>
                                <option value="petrol" <?php echo (isset($car) && $car['fuel_type'] == 'petrol') ? 'selected' : ''; ?>>Petrol</option>
                                <option value="diesel" <?php echo (isset($car) && $car['fuel_type'] == 'diesel') ? 'selected' : ''; ?>>Diesel</option>
                                <option value="electric" <?php echo (isset($car) && $car['fuel_type'] == 'electric') ? 'selected' : ''; ?>>Electric</option>
                                <option value="hybrid" <?php echo (isset($car) && $car['fuel_type'] == 'hybrid') ? 'selected' : ''; ?>>Hybrid</option>
                            </select>
                            <div class="invalid-feedback">Please select fuel type.</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Transmission *</label>
                            <select class="form-select" name="transmission" required>
                                <option value="">Select Transmission</option>
                                <option value="manual" <?php echo (isset($car) && $car['transmission'] == 'manual') ? 'selected' : ''; ?>>Manual</option>
                                <option value="automatic" <?php echo (isset($car) && $car['transmission'] == 'automatic') ? 'selected' : ''; ?>>Automatic</option>
                            </select>
                            <div class="invalid-feedback">Please select transmission type.</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Seats *</label>
                            <input type="number" class="form-control" name="seats" min="2" max="12"
                                   value="<?php echo isset($car) ? $car['seats'] : '5'; ?>" 
                                   required>
                            <div class="invalid-feedback">Please provide number of seats.</div>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Price per Day (₹) *</label>
                            <input type="number" class="form-control" name="price_per_day" min="0" step="0.01"
                                   value="<?php echo isset($car) ? $car['price_per_day'] : ''; ?>" 
                                   required>
                            <div class="invalid-feedback">Please provide price per day.</div>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Mileage</label>
                            <input type="text" class="form-control" name="mileage" 
                                   placeholder="e.g., 15 km/l or 300 km range"
                                   value="<?php echo isset($car) ? htmlspecialchars($car['mileage']) : ''; ?>">
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Features</label>
                            <input type="text" class="form-control" name="features" 
                                   placeholder="Separate features with commas (e.g., Air Conditioning, GPS, Bluetooth)"
                                   value="<?php echo isset($car) ? htmlspecialchars(implode(', ', json_decode($car['features'] ?? '[]', true))) : ''; ?>">
                            <div class="form-text">Enter features separated by commas</div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="row">
                        <div class="col-12 mb-3">
                            <label class="form-label">Availability Status *</label>
                            <select class="form-select" name="availability_status" required>
                                <option value="available" <?php echo (isset($car) && $car['availability_status'] == 'available') ? 'selected' : ''; ?>>Available</option>
                                <option value="unavailable" <?php echo (isset($car) && $car['availability_status'] == 'unavailable') ? 'selected' : ''; ?>>Unavailable</option>
                                <option value="maintenance" <?php echo (isset($car) && $car['availability_status'] == 'maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                            </select>
                        </div>
                        
                        <div class="col-12 mb-3">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" required>
                                <option value="active" <?php echo (isset($car) && $car['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo (isset($car) && $car['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            </select>
                        </div>
                        
                        <!-- Main Image Upload -->
                        <div class="col-12 mb-4">
                            <label class="form-label">Main Car Image</label>
                            <input type="file" class="form-control" name="main_image" 
                                   accept="image/*,.jpg,.jpeg,.png,.gif,.webp,.bmp,.tiff,.svg" 
                                   onchange="previewMainImage(this)">
                            <div class="form-text">Upload main car image (JPG, PNG, GIF, WebP, BMP, TIFF, SVG - max 10MB)</div>
                            
                            <div class="mt-3">
                                <img id="mainImagePreview" 
                                     src="<?php echo isset($car) && $car['main_image'] ? '../' . $car['main_image'] : 'https://via.placeholder.com/300x200/f8f9fa/6c757d?text=No+Main+Image'; ?>" 
                                     alt="Main Image Preview" class="img-fluid rounded shadow-sm" style="max-height: 200px;">
                            </div>
                        </div>
                        
                        <!-- Gallery Images Upload -->
                        <div class="col-12 mb-4">
                            <label class="form-label">Gallery Images</label>
                            <input type="file" class="form-control" name="gallery_images[]" 
                                   accept="image/*,.jpg,.jpeg,.png,.gif,.webp,.bmp,.tiff,.svg" 
                                   multiple onchange="previewGalleryImages(this)">
                            <div class="form-text">
                                Upload multiple gallery images (Max 10 files, 10MB each)<br>
                                <strong>Supported formats:</strong> JPG, JPEG, PNG, GIF, WebP, BMP, TIFF, SVG
                            </div>
                            
                            <!-- Gallery Preview -->
                            <div id="galleryPreview" class="mt-3">
                                <?php if (isset($car) && $car['gallery']): ?>
                                    <?php 
                                    $gallery = json_decode($car['gallery'], true);
                                    if (is_array($gallery) && !empty($gallery)): 
                                    ?>
                                    <div class="row g-2">
                                        <?php foreach ($gallery as $index => $image): ?>
                                        <div class="col-md-3 col-sm-4 col-6">
                                            <div class="position-relative">
                                                <img src="../<?php echo htmlspecialchars($image['url']); ?>" 
                                                     alt="Gallery Image" 
                                                     class="img-fluid rounded shadow-sm" 
                                                     style="height: 120px; width: 100%; object-fit: cover;">
                                                <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1" 
                                                        onclick="removeGalleryImage(<?php echo $index; ?>, '<?php echo htmlspecialchars($image['url']); ?>')">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                                <div class="small text-muted mt-1 text-truncate">
                                                    <?php echo htmlspecialchars($image['name'] ?? 'Image'); ?>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            
                            <!-- New Images Preview -->
                            <div id="newGalleryPreview" class="mt-3"></div>
                        </div>
                        
                        <!-- Image Upload Statistics -->
                        <div class="col-12 mb-3">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Image Upload Guidelines:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>Main image will be displayed as the primary car photo</li>
                                    <li>Gallery images will be shown in car details and image carousel</li>
                                    <li>All major image formats supported (JPG, PNG, GIF, WebP, BMP, TIFF, SVG)</li>
                                    <li>Maximum file size: 10MB per image</li>
                                    <li>Maximum gallery images: 10 files</li>
                                    <li>Images will be automatically optimized for web display</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-12">
                    <hr>
                    <div class="d-flex justify-content-end gap-2">
                        <a href="cars.php" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-admin-primary">
                            <i class="fas fa-save me-2"></i><?php echo $action == 'add' ? 'Add Car' : 'Update Car'; ?>
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php endif; ?>


<script>

// Preview main image
function previewMainImage(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        
        // Validate file size (10MB)
        if (file.size > 10 * 1024 * 1024) {
            alert('File too large! Maximum size is 10MB.');
            input.value = '';
            return;
        }
        
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/bmp', 'image/tiff', 'image/svg+xml'];
        if (!allowedTypes.includes(file.type)) {
            alert('Invalid file type! Please upload JPG, PNG, GIF, WebP, BMP, TIFF, or SVG images.');
            input.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('mainImagePreview').src = e.target.result;
        };
        reader.readAsDataURL(file);
    }
}

// Preview gallery images
function previewGalleryImages(input) {
    const previewContainer = document.getElementById('newGalleryPreview');
    previewContainer.innerHTML = '';
    
    if (input.files && input.files.length > 0) {
        // Check file count limit
        if (input.files.length > 10) {
            alert('Too many files! Maximum 10 images allowed.');
            input.value = '';
            return;
        }
        
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp', 'image/bmp', 'image/tiff', 'image/svg+xml'];
        const maxSize = 10 * 1024 * 1024; // 10MB
        
        // Create preview container
        const previewRow = document.createElement('div');
        previewRow.className = 'row g-2 mt-2';
        
        let validFiles = 0;
        
        Array.from(input.files).forEach((file, index) => {
            // Validate file
            if (!allowedTypes.includes(file.type)) {
                alert(`Invalid file type for "${file.name}"! Please upload JPG, PNG, GIF, WebP, BMP, TIFF, or SVG images.`);
                return;
            }
            
            if (file.size > maxSize) {
                alert(`File "${file.name}" is too large! Maximum size is 10MB.`);
                return;
            }
            
            validFiles++;
            
            // Create preview element
            const colDiv = document.createElement('div');
            colDiv.className = 'col-md-3 col-sm-4 col-6';
            
            const imgContainer = document.createElement('div');
            imgContainer.className = 'position-relative';
            
            const img = document.createElement('img');
            img.className = 'img-fluid rounded shadow-sm';
            img.style.cssText = 'height: 120px; width: 100%; object-fit: cover;';
            img.alt = 'New Gallery Image';
            
            const fileName = document.createElement('div');
            fileName.className = 'small text-muted mt-1 text-truncate';
            fileName.textContent = file.name;
            
            // File size info
            const fileSize = document.createElement('div');
            fileSize.className = 'small text-info';
            fileSize.textContent = `${(file.size / 1024 / 1024).toFixed(2)} MB`;
            
            imgContainer.appendChild(img);
            imgContainer.appendChild(fileName);
            imgContainer.appendChild(fileSize);
            colDiv.appendChild(imgContainer);
            previewRow.appendChild(colDiv);
            
            // Read and display image
            const reader = new FileReader();
            reader.onload = function(e) {
                img.src = e.target.result;
            };
            reader.readAsDataURL(file);
        });
        
        if (validFiles > 0) {
            const headerDiv = document.createElement('div');
            headerDiv.className = 'col-12';
            headerDiv.innerHTML = `<h6 class="text-primary"><i class="fas fa-images me-2"></i>New Images Preview (${validFiles} files)</h6>`;
            previewRow.insertBefore(headerDiv, previewRow.firstChild);
            
            previewContainer.appendChild(previewRow);
        }
        
        // Clear input if no valid files
        if (validFiles === 0) {
            input.value = '';
        }
    }
}

// Remove existing gallery image
function removeGalleryImage(index, imageUrl) {
    if (confirm('Are you sure you want to remove this image?')) {
        // Create a hidden input to mark image for deletion
        const form = document.querySelector('form');
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = 'remove_gallery_images[]';
        hiddenInput.value = imageUrl;
        form.appendChild(hiddenInput);
        
        // Hide the image container
        const imageContainer = event.target.closest('.col-md-3, .col-sm-4, .col-6');
        if (imageContainer) {
            imageContainer.style.display = 'none';
        }
        
        // Show success message
        showToast('Image marked for removal. Save the form to confirm deletion.', 'info');
    }
}

// Show toast notification
function showToast(message, type = 'info') {
    // Create toast element
    const toast = document.createElement('div');
    toast.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    toast.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(toast);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        if (toast.parentNode) {
            toast.parentNode.removeChild(toast);
        }
    }, 3000);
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
