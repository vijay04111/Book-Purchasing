<?php
/**
 * Dashboard Page
 * Library Management System
 */

$current_page = 'dashboard';
$page_title = 'Dashboard';
$base_url = '';

// Include database connection
require_once 'config.php';

// Get total books count
$books_result = $conn->query('SELECT COUNT(*) as total FROM books');
$books_count = $books_result->fetch_assoc()['total'];

// Get total users count
$users_result = $conn->query('SELECT COUNT(*) as total FROM users');
$users_count = $users_result->fetch_assoc()['total'];

// Get issued books count (not returned)
$issued_result = $conn->query('SELECT COUNT(*) as total FROM issued_books WHERE status = "issued"');
$issued_count = $issued_result->fetch_assoc()['total'];

// Get recently issued books
$recent_query = $conn->query('
    SELECT ib.id, ib.issue_date, b.title, u.name 
    FROM issued_books ib 
    JOIN books b ON ib.book_id = b.id 
    JOIN users u ON ib.user_id = u.id 
    WHERE ib.status = "issued"
    ORDER BY ib.issue_date DESC 
    LIMIT 5
');

?>
<?php include 'includes/header.php'; ?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-4"><i class="fas fa-chart-line"></i> Dashboard</h2>
        </div>
    </div>

    <!-- Dashboard Stats -->
    <div class="row">
        <!-- Total Books -->
        <div class="col-md-4 mb-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon books-icon">
                        <i class="fas fa-book"></i>
                    </div>
                    <h5 class="card-title mt-3">Total Books</h5>
                    <p class="stat-value"><?php echo $books_count; ?></p>
                    <a href="books.php" class="btn btn-sm btn-primary mt-2">View Books</a>
                </div>
            </div>
        </div>

        <!-- Total Users -->
        <div class="col-md-4 mb-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon users-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h5 class="card-title mt-3">Total Users</h5>
                    <p class="stat-value"><?php echo $users_count; ?></p>
                    <a href="users.php" class="btn btn-sm btn-primary mt-2">View Users</a>
                </div>
            </div>
        </div>

        <!-- Issued Books -->
        <div class="col-md-4 mb-3">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon issued-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h5 class="card-title mt-3">Books Issued</h5>
                    <p class="stat-value"><?php echo $issued_count; ?></p>
                    <a href="return.php" class="btn btn-sm btn-primary mt-2">View Issued</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Recently Issued Books -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-history"></i> Recently Issued Books</h5>
                </div>
                <div class="card-body">
                    <?php if ($recent_query->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Book Title</th>
                                        <th>User Name</th>
                                        <th>Issued Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($row = $recent_query->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['title']); ?></td>
                                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($row['issue_date'])); ?></td>
                                            <td>
                                                <span class="badge bg-warning text-dark">Issued</span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-muted">No issued books at the moment.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
