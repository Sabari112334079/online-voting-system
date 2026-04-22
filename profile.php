<?php
// profile.php - User Profile Management
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1); // Set to 0 in production

// 🔐 Access Control
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?access_denied=1");
    exit;
}

// 🔑 Database Config
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];
$success = '';
$errors = [];

// 🔄 Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // ✏️ UPDATE PROFILE INFO
        if (isset($_POST['update_profile'])) {
            $full_name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $location = trim($_POST['location'] ?? '');
            $website = trim($_POST['website'] ?? '');
            $bio = trim($_POST['bio'] ?? '');
            
            // Validation
            if (empty($full_name)) $errors[] = "Full name is required.";
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";
            
            // Check email uniqueness (excluding current user)
            if (empty($errors)) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $user_id]);
                if ($stmt->fetch()) {
                    $errors[] = "This email is already registered to another account.";
                }
            }
            
            // 🖼️ Handle Profile Picture Upload
            $profile_picture = null;
            if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
                $ext = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));
                
                if (!in_array($ext, $allowed_ext)) {
                    $errors[] = "Invalid image type. Only JPG, PNG, GIF allowed.";
                } elseif ($_FILES['profile_picture']['size'] > 2 * 1024 * 1024) {
                    $errors[] = "Image exceeds 2MB limit.";
                } else {
                    $uploadDir = __DIR__ . '/uploads/avatars/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    
                    $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $_FILES['profile_picture']['name']);
                    $fileName = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
                    $destPath = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $destPath)) {
                        // Delete old avatar if exists
                        $oldStmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
                        $oldStmt->execute([$user_id]);
                        $oldPic = $oldStmt->fetchColumn();
                        if ($oldPic && file_exists(__DIR__ . '/' . $oldPic)) {
                            unlink(__DIR__ . '/' . $oldPic);
                        }
                        $profile_picture = 'uploads/avatars/' . $fileName;
                    }
                }
            }
            
            // 💾 Update Database
            if (empty($errors)) {
                $sql = "UPDATE users SET full_name = ?, email = ?, phone = ?, location = ?, website = ?, bio = ?";
                $params = [$full_name, $email, $phone, $location, $website, $bio];
                
                if ($profile_picture) {
                    $sql .= ", profile_picture = ?";
                    $params[] = $profile_picture;
                }
                $sql .= " WHERE id = ?";
                $params[] = $user_id;
                
                $pdo->prepare($sql)->execute($params);
                
                // Update session name if changed
                if ($_SESSION['user_name'] !== $full_name) {
                    $_SESSION['user_name'] = $full_name;
                }
                
                $success = "Profile updated successfully!";
            }
        }
        
        // 🔐 UPDATE PASSWORD
        elseif (isset($_POST['update_password'])) {
            $current_pass = $_POST['current_password'] ?? '';
            $new_pass = $_POST['new_password'] ?? '';
            $confirm_pass = $_POST['confirm_password'] ?? '';
            
            if (empty($current_pass)) $errors[] = "Current password is required.";
            if (strlen($new_pass) < 6) $errors[] = "New password must be at least 6 characters.";
            if ($new_pass !== $confirm_pass) $errors[] = "Passwords do not match.";
            
            if (empty($errors)) {
                // Verify current password
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $hash = $stmt->fetchColumn();
                
                if (password_verify($current_pass, $hash)) {
                    $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$new_hash, $user_id]);
                    $success = "Password updated successfully!";
                } else {
                    $errors[] = "Current password is incorrect.";
                }
            }
        }
        
        // Redirect to avoid form resubmission
        if ($success || !empty($errors)) {
            $redirect = "profile.php";
            if ($success) $redirect .= "?success=1";
            if (!empty($errors)) $redirect .= "?error=1";
            header("Location: $redirect");
            exit;
        }
        
    } catch (PDOException $e) {
        $errors[] = "Database error. Please try again.";
    }
}

// 📊 Fetch User Data & Stats
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // User Info
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        session_destroy();
        header("Location: login.php");
        exit;
    }
    
    // 📈 Role-Specific Stats
    $stats = [];
    if ($user_type === 'job_seeker') {
        // Applications sent, saved jobs, etc.
        $stats['applications'] = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE user_id = ?");
        $stats['applications']->execute([$user_id]);
        $stats['applications_count'] = $stats['applications']->fetchColumn();
        
        $stats['saved'] = $pdo->prepare("SELECT COUNT(*) FROM saved_jobs WHERE user_id = ?");
        $stats['saved']->execute([$user_id]);
        $stats['saved_count'] = $stats['saved']->fetchColumn();
        
        $stats['label'] = 'Applications Sent';
    } elseif ($user_type === 'employer') {
        // Jobs posted, total applicants, etc.
        $stats['jobs'] = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE employer_id = ?");
        $stats['jobs']->execute([$user_id]);
        $stats['jobs_count'] = $stats['jobs']->fetchColumn();
        
        $stats['applicants'] = $pdo->prepare("
            SELECT COUNT(DISTINCT a.id) FROM applications a 
            JOIN jobs j ON a.job_id = j.id 
            WHERE j.employer_id = ?
        ");
        $stats['applicants']->execute([$user_id]);
        $stats['applicants_count'] = $stats['applicants']->fetchColumn();
        
        $stats['label'] = 'Jobs Posted';
    }
    
} catch (PDOException $e) {
    $errors[] = "Could not load profile data.";
}

// Default avatar if none uploaded
$avatar = $user['profile_picture'] ?? '';
$avatarUrl = $avatar && file_exists(__DIR__ . '/' . $avatar) ? $avatar : 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name']) . '&background=0d6efd&color=fff&size=128';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | JobPortal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; }
        .profile-header {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 25px;
        }
        .avatar-container {
            position: relative;
            width: 120px;
            height: 120px;
            margin: 0 auto 15px;
        }
        .avatar-img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .avatar-upload {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: white;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            color: #0d6efd;
        }
        .avatar-upload input { display: none; }
        .stats-card {
            background: white;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 15px;
        }
        .stats-card .number {
            font-size: 2rem;
            font-weight: 700;
            color: #0d6efd;
        }
        .stats-card .label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .form-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .form-section-title {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13,110,253,0.25);
        }
        .btn-save {
            background: #0d6efd;
            border: none;
            padding: 10px 25px;
            font-weight: 500;
        }
        .btn-save:hover { background: #0b5ed7; }
        .role-badge {
            background: rgba(255,255,255,0.2);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            margin-left: 10px;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<main class="container py-4">
    
    <!-- Profile Header -->
    <div class="profile-header text-center">
        <div class="avatar-container">
            <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Profile" class="avatar-img" id="avatarPreview">
            <label class="avatar-upload" title="Change photo">
                <i class="fas fa-camera"></i>
                <input type="file" name="profile_picture" form="profileForm" accept="image/*" id="avatarInput">
            </label>
        </div>
        <h3 class="mb-0"><?= htmlspecialchars($user['full_name']) ?></h3>
        <p class="mb-0 opacity-75"><?= htmlspecialchars($user['email']) ?></p>
        <span class="role-badge"><?= ucfirst(str_replace('_', ' ', $user['user_type'])) ?></span>
    </div>

    <!-- Messages -->
    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="fas fa-check-circle me-2"></i>Changes saved successfully!
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && !empty($errors)): ?>
    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <div class="row g-4">
        
        <!-- 📊 Stats Sidebar -->
        <div class="col-lg-3">
            <?php if ($user_type === 'job_seeker'): ?>
            <div class="stats-card">
                <div class="number"><?= $stats['applications_count'] ?? 0 ?></div>
                <div class="label">Applications Sent</div>
            </div>
            <div class="stats-card">
                <div class="number"><?= $stats['saved_count'] ?? 0 ?></div>
                <div class="label">Saved Jobs</div>
            </div>
            <a href="applications.php" class="btn btn-outline-primary w-100 mb-2">
                <i class="fas fa-paper-plane me-1"></i>View Applications
            </a>
            
            
            <?php elseif ($user_type === 'employer'): ?>
            <div class="stats-card">
                <div class="number"><?= $stats['jobs_count'] ?? 0 ?></div>
                <div class="label">Jobs Posted</div>
            </div>
            <div class="stats-card">
                <div class="number"><?= $stats['applicants_count'] ?? 0 ?></div>
                <div class="label">Total Applicants</div>
            </div>
            <a href="my-jobs.php" class="btn btn-outline-primary w-100 mb-2">
                <i class="fas fa-briefcase me-1"></i>Manage Jobs
            </a>
            <a href="candidates.php" class="btn btn-outline-secondary w-100">
                <i class="fas fa-users me-1"></i>Browse Candidates
            </a>
            <?php endif; ?>
        </div>

        <!-- ✏️ Edit Profile Form -->
        <div class="col-lg-9">
            
            <!-- Profile Information -->
            <div class="form-section">
                <h5 class="form-section-title"><i class="fas fa-user-edit me-2"></i>Profile Information</h5>
                <form method="POST" enctype="multipart/form-data" id="profileForm">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="full_name" class="form-control" 
                                   value="<?= htmlspecialchars($user['full_name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?= htmlspecialchars($user['email']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" 
                                   placeholder="+1 234 567 890"
                                   value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Location</label>
                            <input type="text" name="location" class="form-control" 
                                   placeholder="City, Country"
                                   value="<?= htmlspecialchars($user['location'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Website / Portfolio</label>
                            <input type="url" name="website" class="form-control" 
                                   placeholder="https://yourportfolio.com"
                                   value="<?= htmlspecialchars($user['website'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Bio / About Me</label>
                            <textarea name="bio" class="form-control" rows="3" 
                                      placeholder="Tell us about yourself..."><?= htmlspecialchars($user['bio'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="mt-4 text-end">
                        
                    </div>
                </form>
            </div>

            <!-- 🔐 Change Password -->
            <div class="form-section">
                <h5 class="form-section-title"><i class="fas fa-lock me-2"></i>Change Password</h5>
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        <div class="col-md-6"></div>
                        <div class="col-md-6">
                            <label class="form-label">New Password</label>
                            <input type="password" name="new_password" class="form-control" 
                                   placeholder="Min 6 characters" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    <div class="mt-4 text-end">
                        <button type="submit" name="update_password" class="btn btn-outline-primary">
                            <i class="fas fa-key me-1"></i>Update Password
                        </button>
                    </div>
                </form>
            </div>

            <!-- ⚠️ Account Actions -->
            <div class="form-section border-danger">
                <h5 class="form-section-title text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Danger Zone</h5>
                <p class="text-muted small">Once you delete your account, there is no going back. Please be certain.</p>
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">
                    <i class="fas fa-trash-alt me-1"></i>Delete Account
                </button>
            </div>

        </div>
    </div>
</main>

<!-- 🗑️ Delete Account Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header border-danger">
        <h5 class="modal-title text-danger">Delete Account</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p>Are you sure you want to permanently delete your account? This action cannot be undone.</p>
        <p class="text-danger small"><strong>All your data will be lost:</strong></p>
        <ul class="small text-muted">
            <li>Posted jobs (if employer)</li>
            <li>Applications and saved jobs (if job seeker)</li>
            <li>Profile information and uploaded files</li>
        </ul>
        <form method="POST" action="delete-account.php" class="mt-3">
            <input type="hidden" name="user_id" value="<?= $user_id ?>">
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="confirmDelete" required>
                <label class="form-check-label small" for="confirmDelete">
                    I understand that this action is permanent and irreversible.
                </label>
            </div>
            <div class="d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger" id="deleteBtn" disabled>Delete My Account</button>
            </div>
        </form>
      </div>
    </div>
  </div>
</div>

<footer class="bg-dark text-white text-center py-3 mt-5">
    <small>&copy; <?= date('Y') ?> JobPortal. All rights reserved.</small>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Avatar preview on select
document.getElementById('avatarInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('avatarPreview').src = e.target.result;
        }
        reader.readAsDataURL(file);
    }
});

// Enable delete button only when checkbox is checked
document.getElementById('confirmDelete').addEventListener('change', function() {
    document.getElementById('deleteBtn').disabled = !this.checked;
});
</script>
</body>
</html>