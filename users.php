<?php
/**
 * User Management Page
 * Library Management System
 */

$current_page = 'users';
$page_title = 'Users';
$base_url = '';

// Include database connection
require_once 'config.php';

// Initialize variables
$success_msg = '';
$error_msg = '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Handle Add User
if (isset($_POST['add_user'])) {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    
    if (empty($name) || empty($email)) {
        $error_msg = 'Name and Email are required';
    } else {
        // Check if email already exists
        $check_stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $check_stmt->bind_param('s', $email);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $error_msg = 'Email already exists';
        } else {
            $stmt = $conn->prepare('INSERT INTO users (name, email, phone, address) VALUES (?, ?, ?, ?)');
            if ($stmt) {
                $stmt->bind_param('ssss', $name, $email, $phone, $address);
                if ($stmt->execute()) {
                    $success_msg = 'User added successfully!';
                    $_POST = []; // Clear form
                } else {
                    $error_msg = 'Error adding user: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
        $check_stmt->close();
    }
}

// Handle Delete User
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $user_id);
        if ($stmt->execute()) {
            $success_msg = 'User deleted successfully!';
        } else {
            $error_msg = 'Error deleting user: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle Update User
if (isset($_POST['update_user'])) {
    $user_id = isset($_POST['user_id']) ? (int)$_POST['user_id'] : 0;
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    
    if (empty($name) || empty($email) || $user_id <= 0) {
        $error_msg = 'Name and Email are required';
    } else {
        // Check if email exists for another user
        $check_stmt = $conn->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $check_stmt->bind_param('si', $email, $user_id);
        $check_stmt->execute();
        if ($check_stmt->get_result()->num_rows > 0) {
            $error_msg = 'Email already exists for another user';
        } else {
            $stmt = $conn->prepare('UPDATE users SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('ssssi', $name, $email, $phone, $address, $user_id);
                if ($stmt->execute()) {
                    $success_msg = 'User updated successfully!';
                    $_POST = []; // Clear form
                } else {
                    $error_msg = 'Error updating user: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
        $check_stmt->close();
    }
}

// Get total users count for pagination
if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $count_result = $conn->prepare('SELECT COUNT(*) as total FROM users WHERE name LIKE ? OR email LIKE ?');
    $count_result->bind_param('ss', $search_term, $search_term);
    $count_result->execute();
    $count_data = $count_result->get_result()->fetch_assoc();
    $total_users = $count_data['total'];
    $count_result->close();
} else {
    $total_users = $conn->query('SELECT COUNT(*) as total FROM users')->fetch_assoc()['total'];
}

$total_pages = ceil($total_users / $limit);

// Get users
if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $stmt = $conn->prepare('SELECT * FROM users WHERE name LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT ? OFFSET ?');
    $stmt->bind_param('ssii', $search_term, $search_term, $limit, $offset);
    $stmt->execute();
    $users_result = $stmt->get_result();
} else {
    $stmt = $conn->prepare('SELECT * FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?');
    $stmt->bind_param('ii', $limit, $offset);
    $stmt->execute();
    $users_result = $stmt->get_result();
}

// Get user for editing if edit mode
$edit_user = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $user_id = (int)$_GET['edit'];
    $stmt = $conn->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $edit_result = $stmt->get_result();
    if ($edit_result->num_rows > 0) {
        $edit_user = $edit_result->fetch_assoc();
    }
    $stmt->close();
}

?>
<?php include 'includes/header.php'; ?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-4"><i class="fas fa-users"></i> User Management</h2>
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
        <!-- Add/Edit User Form -->
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><?php echo $edit_user ? 'Edit User' : 'Add New User'; ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?php if ($edit_user): ?>
                            <input type="hidden" name="user_id" value="<?php echo $edit_user['id']; ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">Name *</label>
                            <input 
                                type="text" 
                                class="form-control" 
                                name="name" 
                                value="<?php echo $edit_user ? htmlspecialchars($edit_user['name']) : (isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''); ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email *</label>
                            <input 
                                type="email" 
                                class="form-control" 
                                name="email" 
                                value="<?php echo $edit_user ? htmlspecialchars($edit_user['email']) : (isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''); ?>"
                                required
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input 
                                type="tel" 
                                class="form-control" 
                                name="phone" 
                                value="<?php echo $edit_user ? htmlspecialchars($edit_user['phone']) : (isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''); ?>"
                            >
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea 
                                class="form-control" 
                                name="address" 
                                rows="3"
                            ><?php echo $edit_user ? htmlspecialchars($edit_user['address']) : (isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''); ?></textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" name="<?php echo $edit_user ? 'update_user' : 'add_user'; ?>" class="btn btn-primary">
                                <i class="fas fa-<?php echo $edit_user ? 'edit' : 'plus'; ?>"></i> 
                                <?php echo $edit_user ? 'Update User' : 'Add User'; ?>
                            </button>
                            <?php if ($edit_user): ?>
                                <a href="users.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Users List -->
        <div class="col-md-8 mb-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-list"></i> Users List</h5>
                </div>
                <div class="card-body">
                    <!-- Search -->
                    <form method="GET" class="mb-3">
                        <div class="input-group">
                            <input 
                                type="text" 
                                class="form-control" 
                                name="search" 
                                placeholder="Search by name or email"
                                value="<?php echo htmlspecialchars($search); ?>"
                            >
                            <button class="btn btn-outline-primary" type="submit">
                                <i class="fas fa-search"></i> Search
                            </button>
                            <?php if (!empty($search)): ?>
                                <a href="users.php" class="btn btn-outline-secondary">Clear</a>
                            <?php endif; ?>
                        </div>
                    </form>

                    <!-- Users Table -->
                    <?php if ($users_result->num_rows > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($user = $users_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td><?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></td>
                                            <td>
                                                <a href="users.php?edit=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning">
                                                    <i class="fas fa-edit"></i> Edit
                                                </a>
                                                <a href="users.php?delete=<?php echo $user['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?');">
                                                    <i class="fas fa-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Page navigation">
                                <ul class="pagination justify-content-center">
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="users.php?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-center text-muted">No users found. Add a new user to get started!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
