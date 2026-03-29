<?php
/**
 * Issue Book Page
 * Library Management System
 */

$current_page = 'issue';
$page_title = 'Issue Book';
$base_url = '';

// Include database connection
require_once 'config.php';

// Initialize variables
$success_msg = '';
$error_msg = '';

// Handle Issue Book
if (isset($_POST['issue_book'])) {
    $book_id = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
    $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $issue_date = isset($_POST['issue_date']) ? trim($_POST['issue_date']) : date('Y-m-d');
    
    if ($book_id <= 0 || $user_id <= 0) {
        $error_msg = 'Please select both book and user';
    } else {
        // Check if book exists and has quantity
        $book_check = $conn->prepare('SELECT quantity FROM books WHERE id = ?');
        $book_check->bind_param('i', $book_id);
        $book_check->execute();
        $book_result = $book_check->get_result();
        
        if ($book_result->num_rows == 0) {
            $error_msg = 'Book not found';
        } else { 
            $book = $book_result->fetch_assoc();
            if ($book['quantity'] <= 0) {
                $error_msg = 'Book not available (quantity is 0)';
            } else {
                // Check user exists
                $user_check = $conn->prepare('SELECT id FROM users WHERE id = ?');
                $user_check->bind_param('i', $user_id);
                $user_check->execute();
                
                if ($user_check->get_result()->num_rows == 0) {
                    $error_msg = 'User not found';
                } else {
                    // Insert issued book record
                    $stmt = $conn->prepare('INSERT INTO issued_books (book_id, user_id, issue_date, status) VALUES (?, ?, ?, "issued")');
                    if ($stmt) {
                        $stmt->bind_param('iis', $book_id, $user_id, $issue_date);
                        if ($stmt->execute()) {
                            // Decrease book quantity
                            $update_stmt = $conn->prepare('UPDATE books SET quantity = quantity - 1 WHERE id = ?');
                            $update_stmt->bind_param('i', $book_id);
                            $update_stmt->execute();
                            $update_stmt->close();
                            
                            $success_msg = 'Book issued successfully!';
                            $_POST = []; // Clear form
                        } else {
                            $error_msg = 'Error issuing book: ' . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
                $user_check->close();
            }
        }
        $book_check->close();
    }
}

// Get all books
$books_query = $conn->query('SELECT id, title, author, quantity FROM books WHERE quantity > 0 ORDER BY title');

// Get all users
$users_query = $conn->query('SELECT id, name, email FROM users ORDER BY name');

// Get issued books history
$issued_query = $conn->query('
    SELECT ib.id, ib.issue_date, ib.return_date, ib.status, b.title, u.name, u.email
    FROM issued_books ib
    JOIN books b ON ib.book_id = b.id
    JOIN users u ON ib.user_id = u.id
    WHERE ib.status = "issued"
    ORDER BY ib.issue_date DESC
');

?>
<?php include 'includes/header.php'; ?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-4"><i class="fas fa-plus-circle"></i> Issue Book</h2>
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
        <!-- Issue Book Form -->
        <div class="col-md-5 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-plus"></i> Issue New Book</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Select Book *</label>
                            <select class="form-control" name="book_id" required>
                                <option value="">-- Choose a Book --</option>
                                <?php while ($book = $books_query->fetch_assoc()): ?>
                                    <option value="<?php echo $book['id']; ?>">
                                        <?php echo htmlspecialchars($book['title']); ?> 
                                        (by <?php echo htmlspecialchars($book['author']); ?>) 
                                        - Qty: <?php echo $book['quantity']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Select User *</label>
                            <select class="form-control" name="user_id" required>
                                <option value="">-- Choose a User --</option>
                                <?php while ($user = $users_query->fetch_assoc()): ?>
                                    <option value="<?php echo $user['id']; ?>">
                                        <?php echo htmlspecialchars($user['name']); ?> 
                                        (<?php echo htmlspecialchars($user['email']); ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Issue Date *</label>
                            <input 
                                type="date" 
                                class="form-control" 
                                name="issue_date" 
                                value="<?php echo date('Y-m-d'); ?>"
                                required
                            >
                        </div>

                        <button type="submit" name="issue_book" class="btn btn-primary w-100">
                            <i class="fas fa-check"></i> Issue Book
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Issued Books List -->
        <div class="col-md-7 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-list"></i> Currently Issued Books</h5>
                </div>
                <div class="card-body">
                    <?php if ($issued_query->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Book Title</th>
                                        <th>User Name</th>
                                        <th>Issue Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($issue = $issued_query->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($issue['title']); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($issue['name']); ?><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($issue['email']); ?></small>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($issue['issue_date'])); ?></td>
                                            <td>
                                                <span class="badge bg-warning text-dark">Issued</span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-center text-muted">No books currently issued.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
