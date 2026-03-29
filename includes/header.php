<?php
/**
 * Header Include File
 * Library Management System
 */

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

// Get admin name from session
$admin_name = isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . ' - Library Management System' : 'Library Management System'; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo isset($base_url) ? $base_url : ''; ?>css/style.css">
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar Navigation -->
        <nav class="sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-tree"></i> SP Library</h3>
            </div>
            
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link <?php echo isset($current_page) && $current_page == 'dashboard' ? 'active' : ''; ?>" href="<?php echo isset($base_url) ? $base_url : ''; ?>dashboard.php">
                        <i class="fas fa-chart-line"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo isset($current_page) && $current_page == 'books' ? 'active' : ''; ?>" href="<?php echo isset($base_url) ? $base_url : ''; ?>books.php">
                        <i class="fas fa-book"></i> Books
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo isset($current_page) && $current_page == 'users' ? 'active' : ''; ?>" href="<?php echo isset($base_url) ? $base_url : ''; ?>users.php">
                        <i class="fas fa-users"></i> Users
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo isset($current_page) && $current_page == 'issue' ? 'active' : ''; ?>" href="<?php echo isset($base_url) ? $base_url : ''; ?>issue.php">
                        <i class="fas fa-plus-circle"></i> Issue Book
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo isset($current_page) && $current_page == 'return' ? 'active' : ''; ?>" href="<?php echo isset($base_url) ? $base_url : ''; ?>return.php">
                        <i class="fas fa-reply"></i> Return Book
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo isset($current_page) && $current_page == 'purchases' ? 'active' : ''; ?>" href="<?php echo isset($base_url) ? $base_url : ''; ?>purchases.php">
                        <i class="fas fa-shopping-cart"></i> My Purchases
                    </a>
                </li>
                <hr>
                <li class="nav-item">
                    <a class="nav-link text-danger" href="<?php echo isset($base_url) ? $base_url : ''; ?>logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Navigation -->
            <nav class="navbar navbar-expand-lg navbar-light bg-light border-bottom">
                <div class="container-fluid">
                    <span class="navbar-brand mb-0 h1">
                        <i class="fas fa-bars toggle-sidebar" id="sidebarToggle"></i>
                        <span class="ms-2">SP Library</span>
                        <small class="text-muted ms-2">(System)</small>
                    </span>
                    <div class="ms-auto">
                        <span class="me-3">Welcome, <strong><?php echo $admin_name; ?></strong></span>
                    </div>
                </div>
            </nav>

            <!-- Page Content -->
            <div class="content-wrapper">
