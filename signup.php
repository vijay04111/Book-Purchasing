<?php
/**
 * Admin Signup Page
 * Allows creating new admin accounts for library system
 */

session_start();

// If already logged in, redirect
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    $confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';

    if (empty($name) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'All fields are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } else {
        require_once 'config.php';

        // Check if email already exists
        $check = $conn->prepare('SELECT id FROM admins WHERE email = ?');
        if ($check) {
            $check->bind_param('s', $email);
            $check->execute();
            $result = $check->get_result();

            if ($result && $result->num_rows > 0) {
                $error = 'Email already registered. Please login.';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);

                $insert = $conn->prepare('INSERT INTO admins (name, email, password) VALUES (?, ?, ?)');
                if ($insert) {
                    $insert->bind_param('sss', $name, $email, $hashed);
                    if ($insert->execute()) {
                        $success = 'Registration successful. Please login.';
                        header('refresh:2;url=index.php');
                    } else {
                        $error = 'Registration failed: ' . $insert->error;
                    }
                    $insert->close();
                } else {
                    $error = 'Database error: ' . $conn->error;
                }
            }
            $check->close();
        } else {
            $error = 'Database error while checking existing email: ' . $conn->error;
        }

        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Sign Up - Library Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <style>
        body { background: linear-gradient(135deg, #8d6e63 0%, #cbb69c 100%); min-height: 100vh; display: flex; justify-content: center; align-items: center; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .card { width: 100%; max-width: 420px; border-radius: 12px; box-shadow: 0 15px 35px rgba(0,0,0,0.2); position: relative; overflow: hidden; }
        .card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background-image: url('https://images.unsplash.com/photo-1507842217343-583f20270319?w=400&h=600&fit=crop'); background-size: cover; background-position: center; opacity: 0.1; z-index: 0; }
        .card-body { padding: 25px; position: relative; z-index: 1; }
        .mickey-mouse { position: absolute; bottom: 20px; right: 20px; width: 80px; height: 80px; background-image: url('https://i.imgur.com/ctYV3V5.png'); background-size: contain; background-repeat: no-repeat; background-position: center; border-radius: 50%; z-index: 2; }
        .form-control { border-radius: 8px; }
        .btn-primary { background: linear-gradient(135deg,#667eea 0%,#764ba2 100%); border: none; }
    </style>
</head>
<body>
    <div class="card">
        <div class="mickey-mouse"></div>
        <div class="card-body">
            <h3 class="text-center mb-4"><i class="fas fa-user-plus"></i> Librarian Sign Up</h3>
            <?php if ($error): ?>
                <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success" role="alert"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Sign Up</button>
            </form>

            <div class="text-center mt-3">
                Already registered? <a href="index.php">Login</a>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>