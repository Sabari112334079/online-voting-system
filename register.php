<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 🔑 Database Configuration (XAMPP defaults)
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

$errors = [];
$old_input = $_POST ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 📥 Sanitize & Validate Inputs
    $full_name    = trim($_POST['full_name'] ?? '');
    $email        = trim($_POST['email'] ?? '');
    $password     = $_POST['password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';
    $user_type    = $_POST['user_type'] ?? 'job_seeker';

    // ✅ Validation Rules
    if (empty($full_name)) $errors[] = "Full name is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
    if ($password !== $confirm_pass) $errors[] = "Passwords do not match.";
    if (!in_array($user_type, ['job_seeker', 'employer'])) $errors[] = "Invalid user type selected.";

    // 🚀 If no errors, proceed to database insertion
    if (empty($errors)) {
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // 🔍 Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = "This email is already registered.";
            } else {
                // 🔐 Hash password & insert user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, user_type) VALUES (?, ?, ?, ?)");
                $stmt->execute([$full_name, $email, $hashed_password, $user_type]);

                // ✅ Redirect to login with success flag
                header("Location: login.php?registered=1");
                exit;
            }
        } catch (PDOException $e) {
            // In production, log errors instead of showing them
            $errors[] = "Database error. Please try again later.";
            // error_log($e->getMessage()); 
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | JobPortal</title>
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
        .register-card {
            max-width: 450px;
            width: 100%;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            padding: 30px;
        }
        .register-card h3 { font-weight: 700; color: #2c3e50; }
        .form-control:focus { border-color: #0d6efd; box-shadow: 0 0 0 0.2rem rgba(13,110,253,0.25); }
        .btn-register { background: #0d6efd; border: none; padding: 10px; font-weight: 600; }
        .btn-register:hover { background: #0b5ed7; }
    </style>
</head>
<body>

<div class="register-card">
    <h3 class="text-center mb-4"><i class="fas fa-user-plus me-2"></i>Create Account</h3>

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
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" placeholder="John Doe" 
                   value="<?= htmlspecialchars($old_input['full_name'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="you@example.com" 
                   value="<?= htmlspecialchars($old_input['email'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Min 6 characters" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control" required>
        </div>

        <div class="mb-4">
            <label class="form-label">I am a:</label>
            <select name="user_type" class="form-select" required>
                <option value="job_seeker" <?= ($old_input['user_type'] ?? '') === 'job_seeker' ? 'selected' : '' ?>>Job Seeker</option>
                <option value="employer" <?= ($old_input['user_type'] ?? '') === 'employer' ? 'selected' : '' ?>>Employer / Company</option>
            </select>
            <small class="text-muted">Admin accounts are created manually by system administrators.</small>
        </div>

        <button type="submit" class="btn btn-primary w-100 btn-register">
            <i class="fas fa-check-circle me-1"></i>Register Now
        </button>
    </form>

    <div class="text-center mt-3">
        Already have an account? <a href="login.php" class="text-decoration-none">Login here</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>