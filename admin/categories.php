<?php
require_once '../config/config.php';

$page_title = 'Categories Management';

// Handle actions
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$category_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                case 'edit':
                    $name = sanitize_input($_POST['name']);
                    $description = sanitize_input($_POST['description']);
                    $icon = sanitize_input($_POST['icon']);
                    $status = sanitize_input($_POST['status']);
                    
                    if ($_POST['action'] == 'add') {
                        $query = "INSERT INTO car_categories (name, description, icon, status, created_at) VALUES (?, ?, ?, ?, NOW())";
                        $stmt = $db->prepare($query);
                        $stmt->execute([$name, $description, $icon, $status]);
                        $_SESSION['admin_success_message'] = 'Category added successfully!';
                    } else {
                        $query = "UPDATE car_categories SET name = ?, description = ?, icon = ?, status = ? WHERE id = ?";
                        $stmt = $db->prepare($query);
                        $stmt->execute([$name, $description, $icon, $status, $category_id]);
                        $_SESSION['admin_success_message'] = 'Category updated successfully!';
                    }
                    
                    redirect('admin/categories.php');
                    break;
                    
                case 'delete':
                    $delete_id = (int)$_POST['delete_id'];
                    $query = "UPDATE car_categories SET status = 'inactive' WHERE id = ?";
                    $stmt = $db->prepare($query);
                    $stmt->execute([$delete_id]);
                    $_SESSION['admin_success_message'] = 'Category deleted successfully!';
                    redirect('admin/categories.php');
                    break;
            }
        }
    }
    
    // Get categories list
    if ($action == 'list') {
        $search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
        $status_filter = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
        
        $where_conditions = ["1=1"];
        $params = [];
        
        if ($search) {
            $where_conditions[] = "(name LIKE ? OR description LIKE ?)";
            $search_param = '%' . $search . '%';
            $params[] = $search_param;
            $params[] = $search_param;
        }
        
        if ($status_filter) {
            $where_conditions[] = "status = ?";
            $params[] = $status_filter;
        }
        
        $where_clause = implode(' AND ', $where_conditions);
        
        $categories_query = "SELECT cc.*, 
                             (SELECT COUNT(*) FROM cars WHERE category_id = cc.id AND status = 'active') as car_count
                             FROM car_categories cc 
                             WHERE $where_clause 
                             ORDER BY cc.created_at DESC";
        $categories_stmt = $db->prepare($categories_query);
        $categories_stmt->execute($params);
        $categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    // Get single category for edit
    if ($action == 'edit' && $category_id) {
        $category_query = "SELECT * FROM car_categories WHERE id = ?";
        $category_stmt = $db->prepare($category_query);
        $category_stmt->execute([$category_id]);
        $category = $category_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$category) {
            $_SESSION['admin_error_message'] = 'Category not found!';
            redirect('admin/categories.php');
        }
    }
    
} catch(PDOException $exception) {
    $_SESSION['admin_error_message'] = 'Database error: ' . $exception->getMessage();
    $categories = [];
}

include 'includes/header.php';
?>

<?php if ($action == 'list'): ?>
<!-- Categories List -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0">Categories Management</h4>
    <a href="categories.php?action=add" class="btn btn-admin-primary">
        <i class="fas fa-plus me-2"></i>Add New Category
    </a>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <?php
    $stats_query = "SELECT 
                    COUNT(*) as total_categories,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_categories,
                    SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_categories
                    FROM car_categories";
    $stats_stmt = $db->prepare($stats_query);
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    ?>
    
    <div class="col-xl-4 col-md-6 mb-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo $stats['total_categories']; ?></div>
                    <div class="stat-label">Total Categories</div>
                </div>
                <div class="stat-icon text-primary">
                    <i class="fas fa-tags"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4 col-md-6 mb-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo $stats['active_categories']; ?></div>
                    <div class="stat-label">Active</div>
                </div>
                <div class="stat-icon text-success">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-4 col-md-6 mb-3">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="stat-number"><?php echo $stats['inactive_categories']; ?></div>
                    <div class="stat-label">Inactive</div>
                </div>
                <div class="stat-icon text-secondary">
                    <i class="fas fa-times-circle"></i>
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
                       placeholder="Search categories..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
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
                <a href="categories.php" class="btn btn-outline-secondary">
                    <i class="fas fa-refresh me-2"></i>Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Categories Table -->
<div class="admin-table">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Category</th>
                    <th>Description</th>
                    <th>Cars Count</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                <tr>
                    <td colspan="7" class="text-center py-4">
                        <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                        <p class="text-muted">No categories found</p>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><strong>#<?php echo $category['id']; ?></strong></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <div class="category-icon me-3">
                                    <i class="<?php echo htmlspecialchars($category['icon'] ?: 'fas fa-tag'); ?> fa-2x text-primary"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0"><?php echo htmlspecialchars($category['name']); ?></h6>
                                </div>
                            </div>
                        </td>
                        <td>
                            <p class="mb-0"><?php echo htmlspecialchars(substr($category['description'], 0, 100)) . (strlen($category['description']) > 100 ? '...' : ''); ?></p>
                        </td>
                        <td>
                            <span class="badge bg-info"><?php echo $category['car_count']; ?> cars</span>
                        </td>
                        <td>
                            <span class="badge <?php echo $category['status'] == 'active' ? 'bg-success' : 'bg-secondary'; ?>">
                                <?php echo ucfirst($category['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo date('M d, Y', strtotime($category['created_at'])); ?>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="categories.php?action=edit&id=<?php echo $category['id']; ?>" 
                                   class="btn btn-sm btn-outline-primary" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger" 
                                        onclick="deleteCategory(<?php echo $category['id']; ?>)" title="Delete">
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

<?php elseif ($action == 'add' || $action == 'edit'): ?>
<!-- Add/Edit Category Form -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="mb-0"><?php echo $action == 'add' ? 'Add New Category' : 'Edit Category'; ?></h4>
    <a href="categories.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to List
    </a>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="card-body">
                <form method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="<?php echo $action; ?>">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label class="form-label">Category Name *</label>
                                <input type="text" class="form-control" name="name" 
                                       value="<?php echo isset($category) ? htmlspecialchars($category['name']) : ''; ?>" 
                                       required>
                                <div class="invalid-feedback">Please provide a category name.</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea class="form-control" name="description" rows="4"><?php echo isset($category) ? htmlspecialchars($category['description']) : ''; ?></textarea>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="mb-3">
                                <label class="form-label">Icon Class</label>
                                <input type="text" class="form-control" name="icon" 
                                       value="<?php echo isset($category) ? htmlspecialchars($category['icon']) : 'fas fa-car'; ?>" 
                                       placeholder="fas fa-car">
                                <div class="form-text">Font Awesome icon class</div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Status *</label>
                                <select class="form-select" name="status" required>
                                    <option value="active" <?php echo (isset($category) && $category['status'] == 'active') ? 'selected' : ''; ?>>Active</option>
                                    <option value="inactive" <?php echo (isset($category) && $category['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Icon Preview</label>
                                <div class="icon-preview text-center p-3 border rounded">
                                    <i id="iconPreview" class="<?php echo isset($category) ? htmlspecialchars($category['icon']) : 'fas fa-car'; ?> fa-3x text-primary"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    <div class="d-flex justify-content-end gap-2">
                        <a href="categories.php" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-admin-primary">
                            <i class="fas fa-save me-2"></i><?php echo $action == 'add' ? 'Add Category' : 'Update Category'; ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Icon Reference -->
        <div class="admin-card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Popular Icons</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-2 col-4 mb-3">
                        <div class="icon-option p-2 border rounded cursor-pointer" onclick="selectIcon('fas fa-car')">
                            <i class="fas fa-car fa-2x text-primary mb-2"></i>
                            <small class="d-block">fas fa-car</small>
                        </div>
                    </div>
                    <div class="col-md-2 col-4 mb-3">
                        <div class="icon-option p-2 border rounded cursor-pointer" onclick="selectIcon('fas fa-car-side')">
                            <i class="fas fa-car-side fa-2x text-primary mb-2"></i>
                            <small class="d-block">fas fa-car-side</small>
                        </div>
                    </div>
                    <div class="col-md-2 col-4 mb-3">
                        <div class="icon-option p-2 border rounded cursor-pointer" onclick="selectIcon('fas fa-truck')">
                            <i class="fas fa-truck fa-2x text-primary mb-2"></i>
                            <small class="d-block">fas fa-truck</small>
                        </div>
                    </div>
                    <div class="col-md-2 col-4 mb-3">
                        <div class="icon-option p-2 border rounded cursor-pointer" onclick="selectIcon('fas fa-gem')">
                            <i class="fas fa-gem fa-2x text-primary mb-2"></i>
                            <small class="d-block">fas fa-gem</small>
                        </div>
                    </div>
                    <div class="col-md-2 col-4 mb-3">
                        <div class="icon-option p-2 border rounded cursor-pointer" onclick="selectIcon('fas fa-tachometer-alt')">
                            <i class="fas fa-tachometer-alt fa-2x text-primary mb-2"></i>
                            <small class="d-block">fas fa-tachometer-alt</small>
                        </div>
                    </div>
                    <div class="col-md-2 col-4 mb-3">
                        <div class="icon-option p-2 border rounded cursor-pointer" onclick="selectIcon('fas fa-motorcycle')">
                            <i class="fas fa-motorcycle fa-2x text-primary mb-2"></i>
                            <small class="d-block">fas fa-motorcycle</small>
                        </div>
                    </div>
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
                <p>Are you sure you want to delete this category? This action cannot be undone.</p>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Warning:</strong> Cars in this category will become uncategorized.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-mdb-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="delete_id" id="deleteCategoryId">
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.icon-option {
    transition: all 0.3s ease;
    cursor: pointer;
}

.icon-option:hover {
    background-color: #f8f9fa;
    border-color: #2c3e50 !important;
    transform: translateY(-2px);
}

.cursor-pointer {
    cursor: pointer;
}
</style>

<script>
function deleteCategory(categoryId) {
    document.getElementById('deleteCategoryId').value = categoryId;
    const modal = new mdb.Modal(document.getElementById('deleteModal'));
    modal.show();
}

function selectIcon(iconClass) {
    document.querySelector('input[name="icon"]').value = iconClass;
    document.getElementById('iconPreview').className = iconClass + ' fa-3x text-primary';
}

// Update icon preview when typing
document.addEventListener('DOMContentLoaded', function() {
    const iconInput = document.querySelector('input[name="icon"]');
    if (iconInput) {
        iconInput.addEventListener('input', function() {
            const iconClass = this.value || 'fas fa-car';
            document.getElementById('iconPreview').className = iconClass + ' fa-3x text-primary';
        });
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
</script>

<?php include 'includes/footer.php'; ?>
