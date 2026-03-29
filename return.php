<?php
/**
 * Return Book Page
 * Library Management System
 */

$current_page = 'return';
$page_title = 'Return Book';
$base_url = '';

// Include database connection
require_once 'config.php';

// Initialize variables
$success_msg = '';
$error_msg = '';

// Handle Return Book
if (isset($_POST['return_book'])) {
    $issue_id = isset($_POST['issue_id']) ? (int)$_POST['issue_id'] : 0;
    $return_date = isset($_POST['return_date']) ? trim($_POST['return_date']) : date('Y-m-d');
    
    if ($issue_id <= 0) {
        $error_msg = 'Invalid book issue record';
    } else {
        // Get the issued book record
        $check_stmt = $conn->prepare('SELECT book_id, status FROM issued_books WHERE id = ?');
        $check_stmt->bind_param('i', $issue_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows == 0) {
            $error_msg = 'Issue record not found';
        } else {
            $issue_record = $check_result->fetch_assoc();
            
            if ($issue_record['status'] == 'returned') {
                $error_msg = 'This book has already been returned';
            } else {
                // Update issued book status
                $update_stmt = $conn->prepare('UPDATE issued_books SET status = "returned", return_date = ? WHERE id = ?');
                if ($update_stmt) {
                    $update_stmt->bind_param('si', $return_date, $issue_id);
                    if ($update_stmt->execute()) {
                        // Increase book quantity
                        $qty_stmt = $conn->prepare('UPDATE books SET quantity = quantity + 1 WHERE id = ?');
                        $qty_stmt->bind_param('i', $issue_record['book_id']);
                        $qty_stmt->execute();
                        $qty_stmt->close();
                        
                        $success_msg = 'Book returned successfully!';
                        $_POST = [];
                    } else {
                        $error_msg = 'Error returning book: ' . $update_stmt->error;
                    }
                    $update_stmt->close();
                }
            }
        }
        $check_stmt->close();
    }
}

// Get all issued books (not returned)
$issued_books_query = $conn->query('
    SELECT ib.id, ib.issue_date, b.title, u.name, u.email
    FROM issued_books ib
    JOIN books b ON ib.book_id = b.id
    JOIN users u ON ib.user_id = u.id
    WHERE ib.status = "issued"
    ORDER BY ib.issue_date ASC
');

// Get returned books history
$returned_books_query = $conn->query('
    SELECT ib.id, ib.issue_date, ib.return_date, b.title, u.name, u.email
    FROM issued_books ib
    JOIN books b ON ib.book_id = b.id
    JOIN users u ON ib.user_id = u.id
    WHERE ib.status = "returned"
    ORDER BY ib.return_date DESC
    LIMIT 50
');

?>
<?php include 'includes/header.php'; ?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-4"><i class="fas fa-reply"></i> Return Book</h2>
        </div>
    </div>

    <!-- Success/Error Messages -->
    <?php if (!empty($success_msg)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_msg); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Return Book Form -->
        <div class="col-md-5 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-undo"></i> Return Book</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Select Issued Book *</label>
                            <select class="form-control" name="issue_id" required>
                                <option value="">-- Choose Book to Return --</option>
                                <?php 
                                $issued_books_query = $conn->query('
                                    SELECT ib.id, ib.issue_date, b.title, u.name
                                    FROM issued_books ib
                                    JOIN books b ON ib.book_id = b.id
                                    JOIN users u ON ib.user_id = u.id
                                    WHERE ib.status = "issued"
                                    ORDER BY ib.issue_date ASC
                                ');
                                while ($book = $issued_books_query->fetch_assoc()): 
                                ?>
                                    <option value="<?php echo $book['id']; ?>">
                                        <?php echo htmlspecialchars($book['title']); ?> 
                                        - <?php echo htmlspecialchars($book['name']); ?>
                                        (Issued: <?php echo date('M d, Y', strtotime($book['issue_date'])); ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Return Date *</label>
                            <input 
                                type="date" 
                                class="form-control" 
                                name="return_date" 
                                value="<?php echo date('Y-m-d'); ?>"
                                required
                            >
                        </div>

                        <button type="submit" name="return_book" class="btn btn-primary w-100">
                            <i class="fas fa-check"></i> Mark as Returned
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Return History -->
        <div class="col-md-7 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-history"></i> Returned Books History</h5>
                </div>
                <div class="card-body">
                    <?php if ($returned_books_query->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover table-sm">
                                <thead class="table-light">
                                    <tr>
                                        <th>Book Title</th>
                                        <th>User</th>
                                        <th>Issued</th>
                                        <th>Returned</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($book = $returned_books_query->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($book['title']); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($book['name']); ?><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($book['email']); ?></small>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($book['issue_date'])); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($book['return_date'])); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-muted">No returned books yet.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Issued Books -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Currently Active Issues (Not Returned)</h5>
                </div>
                <div class="card-body">
                    <?php 
                    $active_issues = $conn->query('
                        SELECT ib.id, ib.issue_date, b.title, u.name, u.email,
                        DATEDIFF(CURDATE(), ib.issue_date) as days_issued
                        FROM issued_books ib
                        JOIN books b ON ib.book_id = b.id
                        JOIN users u ON ib.user_id = u.id
                        WHERE ib.status = "issued"
                        ORDER BY ib.issue_date ASC
                    ');
                    
                    if ($active_issues->num_rows > 0): 
                    ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Book Title</th>
                                        <th>User</th>
                                        <th>Issued Date</th>
                                        <th>Days Outstanding</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($issue = $active_issues->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($issue['title']); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($issue['name']); ?><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($issue['email']); ?></small>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($issue['issue_date'])); ?></td>
                                            <td>
                                                <?php 
                                                $days = $issue['days_issued'];
                                                echo $days . " day" . ($days != 1 ? "s" : "");
                                                ?>
                                            </td>
                                            <td>
                                                <?php if ($days > 14): ?>
                                                    <span class="badge bg-danger">Overdue</span>
                                                <?php elseif ($days > 7): ?>
                                                    <span class="badge bg-warning text-dark">Due Soon</span>
                                                <?php else: ?>
                                                    <span class="badge bg-info">Active</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-muted">No active issues at the moment. All books have been returned!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
