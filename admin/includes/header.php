<?php
// Check if admin is logged in
if (!is_admin()) {
    redirect('admin/index.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - Admin Panel - ' . getSiteName() : 'Admin Panel - ' . getSiteName(); ?></title>
    
    <!-- MDBootstrap CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/6.4.2/mdb.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom Admin CSS -->
    <style>
        :root {
            --admin-primary: #2c3e50;
            --admin-secondary: #6c757d;
            --admin-success: #00b74a;
            --admin-danger: #f93154;
            --admin-warning: #fbbd08;
            --admin-info: #39c0ed;
            --admin-dark: #212529;
            --admin-light: #f8f9fa;
            --sidebar-width: 280px;
            --gradient-primary: linear-gradient(135deg, #2c3e50 0%, #34495e 25%, #2c3e50 50%, #1a252f 75%, #0f1419 100%);
            --gradient-secondary: linear-gradient(135deg, #34495e 0%, #2c3e50 100%);
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f5f6fa;
            overflow-x: hidden;
        }
        
        /* Sidebar */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: var(--gradient-primary);
            color: white;
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
        }
        
        .admin-sidebar.collapsed {
            width: 70px;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .sidebar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: white;
            text-decoration: none;
        }
        
        .sidebar-nav {
            padding: 1rem 0;
        }
        
        .nav-item {
            margin-bottom: 0.25rem;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s ease;
            border-radius: 0;
        }
        
        .nav-link:hover,
        .nav-link.active {
            background: rgba(255,255,255,0.15);
            color: white;
            transform: translateX(5px);
            border-left: 3px solid rgba(255,255,255,0.8);
        }
        
        .nav-link i {
            width: 20px;
            margin-right: 0.75rem;
            text-align: center;
        }
        
        .nav-text {
            transition: opacity 0.3s ease;
        }
        
        .admin-sidebar.collapsed .nav-text,
        .admin-sidebar.collapsed .sidebar-brand {
            opacity: 0;
        }
        
        /* Main Content */
        .admin-main {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            transition: all 0.3s ease;
        }
        
        .admin-main.expanded {
            margin-left: 70px;
        }
        
        /* Top Navigation */
        .admin-navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 1rem 2rem;
            display: flex;
            justify-content: between;
            align-items: center;
        }
        
        .navbar-left {
            display: flex;
            align-items: center;
        }
        
        .navbar-right {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-left: auto;
        }
        
        .sidebar-toggle {
            background: none;
            border: none;
            font-size: 1.25rem;
            color: var(--admin-dark);
            cursor: pointer;
            margin-right: 1rem;
        }
        
        /* Content Area */
        .admin-content {
            padding: 2rem;
        }
        
        /* Cards */
        .admin-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border: none;
            margin-bottom: 2rem;
        }
        
        .admin-card .card-header {
            background: transparent;
            border-bottom: 1px solid #eee;
            padding: 1.5rem;
            font-weight: 600;
        }
        
        .admin-card .card-body {
            padding: 1.5rem;
        }
        
        /* Stats Cards */
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            border-left: 4px solid var(--admin-primary);
            transition: all 0.3s ease;
            min-height: 100px;
            display: flex;
            align-items: center;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--admin-primary);
            word-break: break-word;
            line-height: 1.1;
        }
        
        /* Responsive font size for revenue */
        @media (max-width: 1400px) {
            .stat-number {
                font-size: 1.5rem;
            }
        }
        
        @media (max-width: 992px) {
            .stat-number {
                font-size: 1.3rem;
            }
        }
        
        /* Currency specific styling */
        .stat-number.currency {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            letter-spacing: -1px;
            font-size: 1.4rem !important;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
            display: block;
        }
        
        /* Currency responsive sizing */
        @media (max-width: 1400px) {
            .stat-number.currency {
                font-size: 1.2rem !important;
            }
        }
        
        @media (max-width: 992px) {
            .stat-number.currency {
                font-size: 1rem !important;
            }
        }
        
        /* For very small screens, make currency even smaller */
        @media (max-width: 576px) {
            .stat-number.currency {
                font-size: 0.9rem !important;
                white-space: normal;
                word-break: break-all;
            }
        }
        
        /* Ensure stat cards content doesn't overflow */
        .stat-card .d-flex {
            width: 100%;
        }
        
        .stat-card .d-flex > div:first-child {
            flex: 1;
            min-width: 0; /* Allow shrinking */
            max-width: calc(100% - 60px); /* Reserve space for icon */
        }
        
        .stat-card .stat-icon {
            flex-shrink: 0;
            width: 50px;
            text-align: center;
        }
        
        .stat-label {
            color: var(--admin-secondary);
            font-weight: 500;
        }
        
        .stat-icon {
            font-size: 2rem;
            opacity: 0.7;
        }
        
        /* Secondary stats (smaller cards) currency styling */
        .card-body h4.currency {
            font-size: 1.2rem !important;
            letter-spacing: -0.5px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        @media (max-width: 992px) {
            .card-body h4.currency {
                font-size: 1rem !important;
            }
        }
        
        /* Tables */
        .admin-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .admin-table .table {
            margin-bottom: 0;
        }
        
        .admin-table .table th {
            background: #f8f9fa;
            border: none;
            font-weight: 600;
            color: var(--admin-dark);
            padding: 1rem;
        }
        
        .admin-table .table td {
            padding: 1rem;
            border-color: #f0f0f0;
            vertical-align: middle;
        }
        
        /* Buttons */
        .btn-admin-primary {
            background: var(--gradient-secondary);
            border: none;
            color: white;
            font-weight: 500;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            transition: all 0.3s ease;
        }
        
        .btn-admin-primary:hover {
            background: var(--gradient-primary);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(44, 62, 80, 0.3);
            color: white;
        }
        
        /* Badges */
        .badge-status {
            padding: 0.5rem 0.75rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.75rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                transform: translateX(-100%);
            }
            
            .admin-sidebar.show {
                transform: translateX(0);
            }
            
            .admin-main {
                margin-left: 0;
            }
            
            .admin-content {
                padding: 1rem;
            }
        }
        
        /* Loading Spinner */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255,255,255,0.9);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #2c3e50;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Custom Scrollbar */
        .admin-sidebar::-webkit-scrollbar {
            width: 6px;
        }
        
        .admin-sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }
        
        .admin-sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
        }
        
        .admin-sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.5);
        }
        
        /* Enhanced Theme Styles */
        .form-control:focus,
        .form-select:focus {
            border-color: #2c3e50;
            box-shadow: 0 0 0 0.2rem rgba(44, 62, 80, 0.25);
        }
        
        .page-title {
            background: var(--gradient-secondary);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }
        
        .dropdown-menu {
            border: none;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        }
        
        .nav-tabs .nav-link.active {
            background: var(--gradient-secondary);
            color: white;
            border: none;
        }
        
        .nav-tabs .nav-link:hover {
            background: rgba(44, 62, 80, 0.1);
            border: none;
        }
        
        /* Card Headers with Gradient */
        .admin-card .card-header.gradient-header {
            background: var(--gradient-secondary);
            color: white;
            border-bottom: none;
        }
        
        /* Progress Bars */
        .progress-bar {
            background: var(--gradient-secondary);
        }
        
        /* Alert Styling */
        .alert-info {
            background: linear-gradient(135deg, rgba(44, 62, 80, 0.1) 0%, rgba(52, 73, 94, 0.1) 100%);
            border-color: #2c3e50;
            color: #2c3e50;
        }
    </style>
</head>
<body>
    
    <!-- Sidebar -->
    <nav class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-brand">
                <i class="fas fa-car me-2"></i>
                <span class="nav-text"><?php echo getSiteName(); ?></span>
            </a>
        </div>
        
        <ul class="sidebar-nav">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span class="nav-text">Dashboard</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="cars.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'cars.php' ? 'active' : ''; ?>">
                    <i class="fas fa-car"></i>
                    <span class="nav-text">Cars</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="bookings.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check"></i>
                    <span class="nav-text">Bookings</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="users.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i>
                    <span class="nav-text">Users</span>
                </a>
            </li>
            
            <li class="nav-item">
                <a href="categories.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tags"></i>
                    <span class="nav-text">Categories</span>
                </a>
            </li>
            
            
            
            <li class="nav-item">
                <a href="settings.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    <span class="nav-text">Settings</span>
                </a>
            </li>
        </ul>
    </nav>
    
    <!-- Main Content -->
    <div class="admin-main" id="adminMain">
        <!-- Top Navigation -->
        <nav class="admin-navbar">
            <div class="navbar-left">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h5 class="mb-0 fw-bold"><?php echo isset($page_title) ? $page_title : 'Admin Panel'; ?></h5>
            </div>
            
            <div class="navbar-right">
                <!-- Notifications -->
                <div class="dropdown">
                    <button class="btn btn-link text-dark" type="button" data-mdb-toggle="dropdown">
                        <i class="fas fa-bell fa-lg"></i>
                        <span class="badge bg-danger badge-sm position-absolute">3</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header">Notifications</h6></li>
                        <li><a class="dropdown-item" href="#">New booking received</a></li>
                        <li><a class="dropdown-item" href="#">Payment completed</a></li>
                        <li><a class="dropdown-item" href="#">Support ticket created</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-center" href="#">View all notifications</a></li>
                    </ul>
                </div>
                
                <!-- User Menu -->
                <div class="dropdown">
                    <button class="btn btn-link text-dark d-flex align-items-center" type="button" data-mdb-toggle="dropdown">
                        <span class="fw-semibold"><?php echo $_SESSION['admin_name']; ?></span>
                        <i class="fas fa-chevron-down ms-2"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header">
                            <?php echo $_SESSION['admin_name']; ?><br>
                            <small class="text-muted"><?php echo ucfirst($_SESSION['admin_role']); ?></small>
                        </h6></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="profile.php">
                            <i class="fas fa-user me-2"></i>Profile
                        </a></li>
                        <li><a class="dropdown-item" href="settings.php">
                            <i class="fas fa-cog me-2"></i>Settings
                        </a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="../index.php" target="_blank">
                            <i class="fas fa-external-link-alt me-2"></i>View Site
                        </a></li>
                        <li><a class="dropdown-item text-danger" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Logout
                        </a></li>
                    </ul>
                </div>
            </div>
        </nav>
        
        <!-- Content Area -->
        <div class="admin-content">
            
            <!-- Alert Messages -->
            <?php if (isset($_SESSION['admin_success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo $_SESSION['admin_success_message']; unset($_SESSION['admin_success_message']); ?>
                    <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['admin_error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <?php echo $_SESSION['admin_error_message']; unset($_SESSION['admin_error_message']); ?>
                    <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['admin_info_message'])): ?>
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="fas fa-info-circle me-2"></i>
                    <?php echo $_SESSION['admin_info_message']; unset($_SESSION['admin_info_message']); ?>
                    <button type="button" class="btn-close" data-mdb-dismiss="alert"></button>
                </div>
            <?php endif; ?>
