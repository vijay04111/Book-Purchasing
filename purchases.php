<?php
/**
 * Purchases Page
 * Show purchase history for logged-in admin/user
 */

session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

require_once 'config.php';
$admin_id = (int)$_SESSION['admin_id'];

// Handle purchase actions
$view_purchase = null;
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $action_id = (int)$_GET['id'];

    if ($action === 'cancel') {
        $cancel_stmt = $conn->prepare('UPDATE purchases SET payment_status = "failed" WHERE id = ? AND admin_id = ? AND payment_status = "pending"');
        $cancel_stmt->bind_param('ii', $action_id, $admin_id);
        $cancel_stmt->execute();
        $cancel_stmt->close();
        header('Location: purchases.php?status=' . urlencode(isset($_GET['status']) ? $_GET['status'] : 'all'));
        exit();
    }

    if ($action === 'view') {
        $view_stmt = $conn->prepare('SELECT p.*, b.title, b.author FROM purchases p JOIN books b ON p.book_id = b.id WHERE p.id = ? AND p.admin_id = ?');
        $view_stmt->bind_param('ii', $action_id, $admin_id);
        $view_stmt->execute();
        $view_purchase = $view_stmt->get_result()->fetch_assoc();
        $view_stmt->close();
    }
}

$status = isset($_GET['status']) ? $_GET['status'] : 'all';
$statusFilter = '';
if (in_array($status, ['completed', 'pending', 'failed'], true)) {
    $statusFilter = ' AND p.payment_status = ?';
}

// Get purchases for current admin
if ($statusFilter) {
    $stmt = $conn->prepare('SELECT p.*, b.title, b.author FROM purchases p JOIN books b ON p.book_id = b.id WHERE p.admin_id = ?' . $statusFilter . ' ORDER BY p.created_at DESC');
    $stmt->bind_param('is', $admin_id, $status);
} else {
    $stmt = $conn->prepare('SELECT p.*, b.title, b.author FROM purchases p JOIN books b ON p.book_id = b.id WHERE p.admin_id = ? ORDER BY p.created_at DESC');
    $stmt->bind_param('i', $admin_id);
}
$stmt->execute();
$purchases = $stmt->get_result();
$stmt->close();

// Total spent & count
$total_rows = $conn->prepare('SELECT COUNT(*) AS total_orders, COALESCE(SUM(total_price),0) AS total_spent FROM purchases WHERE admin_id = ?');
$total_rows->bind_param('i', $admin_id);
$total_rows->execute();
$stats = $total_rows->get_result()->fetch_assoc();
$total_rows->close();

$page_title = 'My Purchases';
$current_page = 'purchases';
?>
<?php include 'includes/header.php'; ?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-4"><i class="fas fa-shopping-cart"></i> My Purchases</h2>
        </div>
    </div>

    <?php if ($view_purchase): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="alert alert-info">
                    <h5>Purchase Details (#<?php echo $view_purchase['id']; ?>)</h5>
                    <ul>
                        <li>Book: <?php echo htmlspecialchars($view_purchase['title'] . ' by ' . $view_purchase['author']); ?></li>
                        <li>Quantity: <?php echo $view_purchase['quantity']; ?></li>
                        <li>Total: ₹<?php echo number_format($view_purchase['total_price'], 2); ?></li>
                        <li>Payment Method: <?php echo ucfirst(str_replace('_', ' ', $view_purchase['payment_method'])); ?></li>
                        <li>Status: <?php echo ucfirst($view_purchase['payment_status']); ?></li>
                        <li>Date: <?php echo date('M d, Y H:i', strtotime($view_purchase['created_at'])); ?></li>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="row mb-3">
        <div class="col-12">
            <div class="btn-group" role="group" aria-label="Purchase status filters">
                <a href="purchases.php?status=all" class="btn btn-sm btn-outline-secondary <?php echo $status === 'all' ? 'active' : ''; ?>">All</a>
                <a href="purchases.php?status=completed" class="btn btn-sm btn-outline-secondary <?php echo $status === 'completed' ? 'active' : ''; ?>">Completed</a>
                <a href="purchases.php?status=pending" class="btn btn-sm btn-outline-secondary <?php echo $status === 'pending' ? 'active' : ''; ?>">Pending</a>
                <a href="purchases.php?status=failed" class="btn btn-sm btn-outline-secondary <?php echo $status === 'failed' ? 'active' : ''; ?>">Failed</a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-4 mb-3">
            <div class="card stat-card">
                <div class="card-body">
                    <h5 class="card-title">Total Orders</h5>
                    <p class="stat-value"><?php echo $stats['total_orders']; ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card stat-card">
                <div class="card-body">
                    <h5 class="card-title">Total Spent</h5>
                    <p class="stat-value">₹<?php echo number_format($stats['total_spent'], 2); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-list"></i> Purchase History</h5>
                </div>
                <div class="card-body">
                    <?php if ($purchases->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Book</th>
                                        <th>Qty</th>
                                        <th>Amount</th>
                                        <th>Payment</th>
                                        <th>Status</th>
                                        <th>Purchased On</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $i = 1; while ($row = $purchases->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $i++; ?></td>
                                            <td><?php echo htmlspecialchars($row['title'] . ' by ' . $row['author']); ?></td>
                                            <td><?php echo $row['quantity']; ?></td>
                                            <td>₹<?php echo number_format($row['total_price'], 2); ?></td>
                                            <td><?php echo ucfirst(str_replace('_', ' ', $row['payment_method'])); ?></td>
                                            <td><span class="badge bg-<?php echo $row['payment_status'] == 'completed' ? 'success' : ($row['payment_status'] == 'pending' ? 'warning' : 'danger'); ?>"><?php echo ucfirst($row['payment_status']); ?></span></td>
                                            <td><?php echo date('M d, Y H:i', strtotime($row['created_at'])); ?></td>
                                            <td>
                                                <a href="purchases.php?action=view&id=<?php echo $row['id']; ?>&status=<?php echo urlencode($status); ?>" class="btn btn-sm btn-info">View</a>
                                                <?php if ($row['payment_status'] === 'pending'): ?>
                                                    <a href="purchases.php?action=cancel&id=<?php echo $row['id']; ?>&status=<?php echo urlencode($status); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this pending purchase?');">Cancel</a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-muted">No purchases yet. Go to Books and buy something!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>