<?php
// 🔐 Secure Session Configuration
session_start([
    'cookie_httponly' => true,
    'cookie_secure' => false, // Set to true if using HTTPS
    'cookie_samesite' => 'Lax'
]);

error_reporting(E_ALL);
ini_set('display_errors', 1);

// 🔑 Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

$errors = [];
$old_email = '';
$success_msg = '';

// ✅ Show registration success message if redirected from register.php
if (isset($_GET['registered']) && $_GET['registered'] == '1') {
    $success_msg = "✅ Registration successful! Please log in with your credentials.";
}

// 🔄 Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $old_email = $email;

    // 📝 Basic Validation
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    }

    // 🚀 Proceed if no validation errors
    if (empty($errors)) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER, DB_PASS
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // 🔍 Fetch user by email
            $stmt = $pdo->prepare("SELECT id, full_name, password, user_type, status FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // 🔒 Check account status
                if ($user['status'] !== 'active') {
                    $errors[] = "Your account is inactive. Please contact support or verify your email.";
                } 
                // ✅ Verify password
                elseif (password_verify($password, $user['password'])) {
                    // 🎉 Login Successful: Set Session Variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_type'] = $user['user_type'];
                    $_SESSION['login_time'] = time();

                    // 🔄 Redirect to dashboard/home
                    header("Location: index.php");
                    exit;
                } else {
                    $errors[] = "Invalid email or password.";
                }
            } else {
                // 🔒 Security: Generic message to prevent email enumeration
                $errors[] = "Invalid email or password.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database connection error. Please try again later.";
            // In production: error_log($e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | JobPortal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            max-width: 400px;
            width: 100%;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 30px;
        }
        .login-card h3 { font-weight: 700; color: #2c3e50; }
        .btn-login { background: #0d6efd; border: none; padding: 10px; font-weight: 600; }
        .btn-login:hover { background: #0b5ed7; }
    </style>
</head>
<body>

<div class="login-card">
    <h3 class="text-center mb-4"><i class="fas fa-sign-in-alt me-2"></i>Welcome Back</h3>

    <?php if ($success_msg): ?>
        <div class="alert alert-success text-center"><?= htmlspecialchars($success_msg) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                <input type="email" name="email" class="form-control" placeholder="you@example.com" 
                       value="<?= htmlspecialchars($old_email) ?>" required>
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label">Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 btn-login">
            <i class="fas fa-sign-in-alt me-1"></i>Login
        </button>
    </form>

    <div class="text-center mt-3">
        <a href="#" class="text-decoration-none text-muted">Forgot Password?</a>
    </div>
    <hr>
    <div class="text-center">
        Don't have an account? <a href="register.php" class="text-decoration-none">Register here</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>