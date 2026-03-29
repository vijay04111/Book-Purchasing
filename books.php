<?php
/**
 * Book Management Page
 * Library Management System
 */

$current_page = 'books';
$page_title = 'Books';
$base_url = '';

// Include database connection
require_once 'config.php';

// Initialize variables
$success_msg = '';
$error_msg = '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 6; // default 6 items per page for visible pagination
if (!in_array($limit, [3, 4, 6, 8, 10], true)) {
    $limit = 6;
}
$offset = ($page - 1) * $limit;

// Handle Add Book
if (isset($_POST['add_book'])) {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $author = isset($_POST['author']) ? trim($_POST['author']) : '';
    $category = isset($_POST['category']) ? trim($_POST['category']) : '';
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
    $image_url = isset($_POST['image_url']) ? trim($_POST['image_url']) : 'https://images.unsplash.com/photo-1507842217343-583f20270319?w=300&h=400&fit=crop';
    
    if (empty($title) || empty($author) || empty($category) || $quantity <= 0) {
        $error_msg = 'All fields are required and quantity must be greater than 0';
    } else {
        $stmt = $conn->prepare('INSERT INTO books (title, author, category, quantity, image_url) VALUES (?, ?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('sssss', $title, $author, $category, $quantity, $image_url);
            if ($stmt->execute()) {
                $success_msg = 'Book added successfully!';
                $_POST = []; // Clear form
            } else {
                $error_msg = 'Error adding book: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Handle Delete Book
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $book_id = (int)$_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM books WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $book_id);
        if ($stmt->execute()) {
            $success_msg = 'Book deleted successfully!';
        } else {
            $error_msg = 'Error deleting book: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle Update Book
if (isset($_POST['update_book'])) {
    $book_id = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $author = isset($_POST['author']) ? trim($_POST['author']) : '';
    $category = isset($_POST['category']) ? trim($_POST['category']) : '';
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
    $image_url = isset($_POST['image_url']) ? trim($_POST['image_url']) : 'https://images.unsplash.com/photo-1507843217343-583f20270319?w=300&h=400&fit=crop';
    
    if (empty($title) || empty($author) || empty($category) || $quantity < 0) {
        $error_msg = 'All fields are required and quantity must be 0 or greater';
    } else {
        $stmt = $conn->prepare('UPDATE books SET title = ?, author = ?, category = ?, quantity = ?, image_url = ? WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('sssssi', $title, $author, $category, $quantity, $image_url, $book_id);
            if ($stmt->execute()) {
                $success_msg = 'Book updated successfully!';
                $_POST = []; // Clear form
            } else {
                $error_msg = 'Error updating book: ' . $stmt->error;
            }
            $stmt->close();
        }
    }
}

// Handle Buy Book
if (isset($_POST['buy_book'])) {
    session_start();
    $admin_id = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0;
    $book_id = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
    $buy_qty = isset($_POST['buy_qty']) ? (int)$_POST['buy_qty'] : 1;
    $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'upi';
    $payment_status = 'completed';

    if ($admin_id && $book_id && $buy_qty > 0) {
        $book = $conn->prepare('SELECT quantity FROM books WHERE id = ?');
        $book->bind_param('i', $book_id);
        $book->execute();
        $book_res = $book->get_result()->fetch_assoc();

        if ($book_res && $book_res['quantity'] >= $buy_qty) {
            $price_per_book = 100.00; // static price for demo
            $total_price = $price_per_book * $buy_qty;

            $purchase_stmt = $conn->prepare('INSERT INTO purchases (admin_id, book_id, quantity, total_price, payment_method, payment_status) VALUES (?, ?, ?, ?, ?, ?)');
            if ($purchase_stmt) {
                $purchase_stmt->bind_param('iiidss', $admin_id, $book_id, $buy_qty, $total_price, $payment_method, $payment_status);
                if ($purchase_stmt->execute()) {
                    $update_book = $conn->prepare('UPDATE books SET quantity = quantity - ? WHERE id = ?');
                    $update_book->bind_param('ii', $buy_qty, $book_id);
                    $update_book->execute();
                    $success_msg = 'Purchase completed successfully! Total: ₹' . number_format($total_price, 2);
                    if ($update_book) $update_book->close();
                } else {
                    $error_msg = 'Purchase failed: ' . $purchase_stmt->error;
                }
                $purchase_stmt->close();
            }
        } else {
            $error_msg = 'Not enough stock to buy ' . $buy_qty . ' books.';
        }

        if ($book) $book->close();
    } else {
        $error_msg = 'Invalid purchase request.';
    }
}

$existing_books = $conn->query('SELECT COUNT(*) as total FROM books')->fetch_assoc()['total'];

// Get total books count for pagination
if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $count_result = $conn->prepare('SELECT COUNT(*) as total FROM books WHERE title LIKE ? OR author LIKE ? OR category LIKE ?');
    $count_result->bind_param('sss', $search_term, $search_term, $search_term);
    $count_result->execute();
    $count_data = $count_result->get_result()->fetch_assoc();
    $total_books = $count_data['total'];
    $count_result->close();
} else {
    $total_books = $existing_books;
}

$total_pages = ceil($total_books / $limit);

// Get books
if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $stmt = $conn->prepare('SELECT * FROM books WHERE title LIKE ? OR author LIKE ? OR category LIKE ? ORDER BY created_at DESC LIMIT ? OFFSET ?');
    $stmt->bind_param('sssii', $search_term, $search_term, $search_term, $limit, $offset);
    $stmt->execute();
    $books_result = $stmt->get_result();
} else {
    $stmt = $conn->prepare('SELECT * FROM books ORDER BY created_at DESC LIMIT ? OFFSET ?');
    $stmt->bind_param('ii', $limit, $offset);
    $stmt->execute();
    $books_result = $stmt->get_result();
}

// Get book for editing if edit mode
$edit_book = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $book_id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM books WHERE id = ?');
    $stmt->bind_param('i', $book_id);
    $stmt->execute();
    $edit_result = $stmt->get_result();
    if ($edit_result->num_rows > 0) {
        $edit_book = $edit_result->fetch_assoc();
    }
    $stmt->close();
}

?>
<?php include 'includes/header.php'; ?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-4"><i class="fas fa-book"></i> Book Management</h2>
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
        <!-- Add/Edit Book Form -->
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><?php echo $edit_book ? 'Edit Book' : 'Add New Book'; ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php if ($edit_book): ?>
                            <input type="hidden" name="book_id" value="<?php echo $edit_book['id']; ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Book Title *</label>
                            <input type="text" class="form-control" name="title" value="<?php echo $edit_book ? htmlspecialchars($edit_book['title']) : (isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Author *</label>
                            <input type="text" class="form-control" name="author" value="<?php echo $edit_book ? htmlspecialchars($edit_book['author']) : (isset($_POST['author']) ? htmlspecialchars($_POST['author']) : ''); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Category *</label>
                            <select class="form-control" name="category" required>
                                <option value="">Select Category</option>
                                <option value="Fiction" <?php echo ($edit_book && $edit_book['category'] == 'Fiction') ? 'selected' : ''; ?>>Fiction</option>
                                <option value="Non-Fiction" <?php echo ($edit_book && $edit_book['category'] == 'Non-Fiction') ? 'selected' : ''; ?>>Non-Fiction</option>
                                <option value="Science" <?php echo ($edit_book && $edit_book['category'] == 'Science') ? 'selected' : ''; ?>>Science</option>
                                <option value="History" <?php echo ($edit_book && $edit_book['category'] == 'History') ? 'selected' : ''; ?>>History</option>
                                <option value="Romance" <?php echo ($edit_book && $edit_book['category'] == 'Romance') ? 'selected' : ''; ?>>Romance</option>
                                <option value="Self-Help" <?php echo ($edit_book && $edit_book['category'] == 'Self-Help') ? 'selected' : ''; ?>>Self-Help</option>
                                <option value="Business" <?php echo ($edit_book && $edit_book['category'] == 'Business') ? 'selected' : ''; ?>>Business</option>
                                <option value="Technology" <?php echo ($edit_book && $edit_book['category'] == 'Technology') ? 'selected' : ''; ?>>Technology</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Quantity *</label>
                            <input type="number" class="form-control" name="quantity" value="<?php echo $edit_book ? htmlspecialchars($edit_book['quantity']) : (isset($_POST['quantity']) ? htmlspecialchars($_POST['quantity']) : ''); ?>" min="0" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Image URL</label>
                            <input type="url" class="form-control" name="image_url" placeholder="https://images.unsplash.com/..." value="<?php echo $edit_book ? htmlspecialchars($edit_book['image_url']) : (isset($_POST['image_url']) ? htmlspecialchars($_POST['image_url']) : ''); ?>">
                            <small class="text-muted">Leave empty for default image</small>
                        </div>

                        <div class="d-grid gap-2"> 
                            <button type="submit" name="<?php echo $edit_book ? 'update_book' : 'add_book'; ?>" class="btn btn-primary"><i class="fas fa-<?php echo $edit_book ? 'edit' : 'plus'; ?>"></i> <?php echo $edit_book ? 'Update Book' : 'Add Book'; ?></button>
                            <?php if ($edit_book): ?>
                                <a href="books.php" class="btn btn-secondary"><i class="fas fa-times"></i> Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>


                    <!-- Books Gallery -->
        <!-- Books List -->
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-list"></i> Books List</h5>
                </div>
                <div class="card-body">
                    <!-- Search + Per-page selector -->
                    <form method="GET" class="mb-3">
                        <div class="row">
                            <div class="col-md-8 mb-2 mb-md-0">
                                <div class="input-group">
                                    <input 
                                        type="text" 
                                        class="form-control" 
                                        name="search" 
                                        placeholder="Search by title, author, or category"
                                        value="<?php echo htmlspecialchars($search); ?>"
                                    >
                                    <button class="btn btn-outline-primary" type="submit">
                                        <i class="fas fa-search"></i> Search
                                    </button>
                                    <?php if (!empty($search)): ?>
                                        <a href="books.php" class="btn btn-outline-secondary">Clear</a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="input-group">
                                    <label class="input-group-text" for="limit-select">Per page</label>
                                    <select class="form-select" id="limit-select" name="limit" onchange="this.form.submit()">
                                        <option value="3" <?php echo $limit === 3 ? 'selected' : ''; ?>>3</option>
                                        <option value="4" <?php echo $limit === 4 ? 'selected' : ''; ?>>4</option>
                                        <option value="6" <?php echo $limit === 6 ? 'selected' : ''; ?>>6</option>
                                        <option value="8" <?php echo $limit === 8 ? 'selected' : ''; ?>>8</option>
                                        <option value="10" <?php echo $limit === 10 ? 'selected' : ''; ?>>10</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Books Gallery -->
                    <?php if ($books_result->num_rows > 0): ?>
                        <div class="books-gallery">
                            <?php while ($book = $books_result->fetch_assoc()): ?>
                                <div class="book-card">
                                    <div class="book-image">
                                        <img src="<?php echo !empty($book['image_url']) ? htmlspecialchars($book['image_url']) : 'https://images.unsplash.com/photo-1507842217343-583f20270319?w=500&h=600&fit=crop'; ?>" alt="<?php echo htmlspecialchars($book['title']); ?>" onerror="this.src='https://via.placeholder.com/280x220?text=No+Image';">
                                    </div>
                                    <div class="book-body">
                                            <h5 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h5>
                                            <p class="book-author">by <?php echo htmlspecialchars($book['author']); ?></p>
                                            <span class="badge category-badge"><?php echo htmlspecialchars($book['category']); ?></span>
                                            <p class="book-qty">Quantity: <strong><?php echo $book['quantity']; ?></strong></p>
                                            <div class="book-actions">
                                                <form method="POST" class="d-flex gap-1">
                                                    <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                                    <input type="number" name="buy_qty" class="form-control form-control-sm" value="1" min="1" max="<?php echo $book['quantity']; ?>" style="width: 75px;">
                                                    <select name="payment_method" class="form-select form-select-sm" style="width: 120px;">
                                                        <option value="upi">UPI</option>
                                                        <option value="credit_card">Credit Card</option>
                                                        <option value="debit_card">Debit Card</option>
                                                        <option value="net_banking">Net Banking</option>
                                                        <option value="cod">COD</option>
                                                    </select>
                                                    <button type="submit" name="buy_book" class="btn btn-sm btn-success">Buy</button>
                                                </form>
                                            </div>
                                            <div class="d-grid gap-2 mt-1">
                                                <a href="books.php?edit=<?php echo $book['id']; ?>" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="books.php?delete=<?php echo $book['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?');">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                            <?php endwhile; ?>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Page navigation" class="mt-4">
                                <ul class="pagination justify-content-center flex-wrap">
                                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="books.php?page=<?php echo max(1, $page - 1); ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" aria-label="Previous">
                                            <span aria-hidden="true">&laquo;</span>
                                            <span class="visually-hidden">Previous</span>
                                        </a>
                                    </li>

                                    <?php
                                    $visiblePages = 5;
                                    $startPage = max(1, $page - floor($visiblePages / 2));
                                    $endPage = min($total_pages, $startPage + $visiblePages - 1);
                                    if ($endPage - $startPage + 1 < $visiblePages) {
                                        $startPage = max(1, $endPage - $visiblePages + 1);
                                    }
                                    if ($startPage > 1): ?>
                                        <li class="page-item"><a class="page-link" href="books.php?page=1<?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">1</a></li>
                                        <?php if ($startPage > 2): ?>
                                            <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="books.php?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"><?php echo $i; ?></a>
                                        </li>
                                    <?php endfor; ?>

                                    <?php if ($endPage < $total_pages): ?>
                                        <?php if ($endPage < $total_pages - 1): ?>
                                            <li class="page-item disabled"><span class="page-link">&hellip;</span></li>
                                        <?php endif; ?>
                                        <li class="page-item"><a class="page-link" href="books.php?page=<?php echo $total_pages; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"><?php echo $total_pages; ?></a></li>
                                    <?php endif; ?>

                                    <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                                        <a class="page-link" href="books.php?page=<?php echo min($total_pages, $page + 1); ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>" aria-label="Next">
                                            <span aria-hidden="true">&raquo;</span>
                                            <span class="visually-hidden">Next</span>
                                        </a>
                                    </li>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-center text-muted">No books found. Add a new book to get started!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
