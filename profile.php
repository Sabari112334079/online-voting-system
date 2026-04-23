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
        $stats['applications'] = $pdo->prepare("SELECT COUNT(*) FROM applications WHERE user_id = ?");
        $stats['applications']->execute([$user_id]);
        $stats['applications_count'] = $stats['applications']->fetchColumn();
        
        $stats['saved'] = $pdo->prepare("SELECT COUNT(*) FROM saved_jobs WHERE user_id = ?");
        $stats['saved']->execute([$user_id]);
        $stats['saved_count'] = $stats['saved']->fetchColumn();
        
        $stats['label'] = 'Applications Sent';
    } elseif ($user_type === 'employer') {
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
$avatarUrl = $avatar && file_exists(__DIR__ . '/' . $avatar) ? $avatar : 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name']) . '&background=2563eb&color=fff&size=128';

// Member since
$memberSince = isset($user['created_at']) ? date('M Y', strtotime($user['created_at'])) : 'N/A';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | JobPortal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;500;600;700;800&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;1,9..40,300&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --ink: #0d0f14;
            --ink-soft: #3a3d47;
            --ink-muted: #7c7f8e;
            --surface: #ffffff;
            --surface-2: #f4f5f8;
            --surface-3: #eceef4;
            --accent: #2563eb;
            --accent-light: #dbeafe;
            --accent-glow: rgba(37,99,235,0.15);
            --success: #059669;
            --success-light: #d1fae5;
            --danger: #dc2626;
            --danger-light: #fee2e2;
            --warning: #d97706;
            --warning-light: #fef3c7;
            --border: #e2e5ed;
            --radius: 14px;
            --radius-sm: 8px;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.08), 0 2px 6px rgba(0,0,0,0.05);
            --shadow-lg: 0 12px 40px rgba(0,0,0,0.12);
            --transition: 0.2s cubic-bezier(0.4,0,0.2,1);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: var(--surface-2);
            font-family: 'DM Sans', sans-serif;
            color: var(--ink);
            min-height: 100vh;
        }

        /* ── PAGE HEADER ── */
        .page-header {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 18px 0;
            position: sticky; top: 0; z-index: 100;
            box-shadow: var(--shadow-sm);
        }
        .page-header .container { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
        .page-header-left { display: flex; align-items: center; gap: 14px; }
        .page-header-icon {
            width: 44px; height: 44px; background: var(--accent); border-radius: 11px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 1.1rem; flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(37,99,235,0.35);
        }
        .page-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1.25rem; color: var(--ink); line-height: 1.2; }
        .page-subtitle { font-size: 0.82rem; color: var(--ink-muted); margin-top: 2px; }

        /* ── MAIN LAYOUT ── */
        .main-layout { max-width: 980px; margin: 0 auto; padding: 28px 16px 60px; }
        .profile-grid { display: grid; grid-template-columns: 280px 1fr; gap: 22px; align-items: start; }

        /* ── ALERT BANNER ── */
        .alert-banner {
            border-radius: var(--radius); padding: 13px 18px;
            display: flex; align-items: center; gap: 10px;
            margin-bottom: 20px; font-size: 0.88rem;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:translateY(0); } }
        .alert-banner.success { background: var(--success-light); border: 1.5px solid #6ee7b7; color: #065f46; }
        .alert-banner.error   { background: var(--danger-light);  border: 1.5px solid #fca5a5; color: #991b1b; }
        .alert-banner .ab-close { margin-left: auto; background: none; border: none; cursor: pointer; color: inherit; opacity: 0.6; font-size: 0.85rem; }
        .alert-banner .ab-close:hover { opacity: 1; }
        .alert-banner ul { margin: 6px 0 0; padding-left: 18px; }
        .alert-banner ul li { font-size: 0.84rem; }

        /* ── LEFT COLUMN ── */
        .left-col { display: flex; flex-direction: column; gap: 14px; position: sticky; top: 86px; }

        /* ── PROFILE CARD ── */
        .profile-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            animation: fadeUp 0.35s ease both;
        }
        @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

        .profile-card-hero {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            padding: 28px 20px 22px;
            text-align: center;
            position: relative;
        }
        .avatar-wrap {
            position: relative; width: 90px; height: 90px;
            margin: 0 auto 14px;
        }
        .avatar-img {
            width: 90px; height: 90px; border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(255,255,255,0.8);
            box-shadow: 0 4px 16px rgba(0,0,0,0.2);
        }
        .avatar-edit-btn {
            position: absolute; bottom: 2px; right: 2px;
            width: 28px; height: 28px; border-radius: 50%;
            background: var(--surface); color: var(--accent);
            display: flex; align-items: center; justify-content: center;
            font-size: 0.72rem; cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
            border: 2px solid #fff;
            transition: all var(--transition);
        }
        .avatar-edit-btn:hover { background: var(--accent-light); }
        .avatar-edit-btn input { display: none; }

        .profile-name {
            font-family: 'Syne', sans-serif; font-weight: 700;
            font-size: 1.1rem; color: #fff; margin-bottom: 3px; line-height: 1.3;
        }
        .profile-email { font-size: 0.78rem; color: rgba(255,255,255,0.72); margin-bottom: 10px; }
        .role-pill {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 3px 12px; border-radius: 100px;
            background: rgba(255,255,255,0.18); color: rgba(255,255,255,0.9);
            font-size: 0.73rem; font-weight: 600; letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .profile-card-body { padding: 18px 20px; }
        .profile-meta-item {
            display: flex; align-items: center; gap: 10px;
            padding: 8px 0; border-bottom: 1px solid var(--border);
            font-size: 0.82rem; color: var(--ink-soft);
        }
        .profile-meta-item:last-child { border-bottom: none; }
        .profile-meta-item i { width: 16px; text-align: center; color: var(--ink-muted); font-size: 0.75rem; }
        .profile-meta-item .meta-val { font-weight: 500; color: var(--ink); }

        /* ── STAT CARDS ── */
        .stat-strip {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 16px 20px;
            box-shadow: var(--shadow-sm);
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .stat-item { text-align: center; }
        .stat-num { font-family: 'Syne', sans-serif; font-size: 1.7rem; font-weight: 800; color: var(--accent); line-height: 1; }
        .stat-lbl { font-size: 0.73rem; color: var(--ink-muted); margin-top: 3px; line-height: 1.3; }

        /* ── QUICK LINKS ── */
        .quick-links { display: flex; flex-direction: column; gap: 8px; }
        .quick-link {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 14px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft); font-size: 0.84rem; font-weight: 500;
            text-decoration: none; transition: all var(--transition);
            box-shadow: var(--shadow-sm);
        }
        .quick-link i { font-size: 0.8rem; width: 16px; text-align: center; }
        .quick-link:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-light); }
        .quick-link.danger:hover { border-color: var(--danger); color: var(--danger); background: var(--danger-light); }

        /* ── RIGHT COLUMN SECTIONS ── */
        .right-col { display: flex; flex-direction: column; gap: 16px; }

        .section-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            animation: fadeUp 0.35s ease both;
        }
        .section-card:nth-child(2) { animation-delay: 0.06s; }
        .section-card:nth-child(3) { animation-delay: 0.12s; }

        .section-head {
            display: flex; align-items: center; gap: 12px;
            padding: 18px 24px; border-bottom: 1px solid var(--border);
        }
        .section-head-icon {
            width: 34px; height: 34px; border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.85rem; flex-shrink: 0;
        }
        .si-blue   { background: var(--accent-light); color: var(--accent); }
        .si-amber  { background: var(--warning-light); color: var(--warning); }
        .si-red    { background: var(--danger-light);  color: var(--danger); }
        .si-green  { background: var(--success-light); color: var(--success); }
        .section-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 0.97rem; color: var(--ink); }
        .section-desc { font-size: 0.78rem; color: var(--ink-muted); margin-top: 2px; }

        .section-body { padding: 22px 24px; }

        /* ── FORM FIELDS ── */
        .field-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .field-grid-1 { display: grid; grid-template-columns: 1fr; gap: 16px; }
        .field-group { display: flex; flex-direction: column; gap: 6px; }
        .field-label { font-size: 0.79rem; font-weight: 600; color: var(--ink-soft); letter-spacing: 0.01em; }
        .field-label .req { color: var(--danger); }

        .form-control, .form-select {
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem; color: var(--ink);
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm); padding: 9px 13px;
            transition: all var(--transition); outline: none; width: 100%;
        }
        .form-control::placeholder { color: #b0b4c1; }
        .form-control:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); }
        .form-control:disabled, .form-control[readonly] {
            background: var(--surface-3); color: var(--ink-muted);
            cursor: not-allowed; border-color: var(--border);
        }
        textarea.form-control { resize: none; line-height: 1.65; }

        /* ── READONLY LOCK BADGE ── */
        .readonly-badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 2px 8px; border-radius: 100px;
            background: var(--surface-3); color: var(--ink-muted);
            font-size: 0.68rem; font-weight: 600; letter-spacing: 0.04em;
            text-transform: uppercase; margin-left: 6px;
        }

        /* ── PASSWORD STRENGTH ── */
        .pw-strength-bar {
            height: 4px; border-radius: 4px; background: var(--surface-3);
            margin-top: 6px; overflow: hidden;
        }
        .pw-strength-fill {
            height: 100%; border-radius: 4px; width: 0%;
            transition: width 0.3s ease, background 0.3s ease;
        }
        .pw-hint { font-size: 0.73rem; color: var(--ink-muted); margin-top: 4px; }

        /* ── SHOW / HIDE PASSWORD ── */
        .pw-field { position: relative; }
        .pw-toggle {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer; color: var(--ink-muted);
            font-size: 0.82rem; padding: 0; transition: color var(--transition);
        }
        .pw-toggle:hover { color: var(--accent); }
        .pw-field .form-control { padding-right: 38px; }

        /* ── SAVE PROFILE BUTTON ── */
        .btn-save-profile {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 22px; border-radius: var(--radius-sm); border: none;
            background: var(--accent); color: #fff;
            font-family: 'DM Sans', sans-serif; font-size: 0.88rem; font-weight: 600;
            cursor: pointer; transition: all var(--transition);
            box-shadow: 0 3px 10px rgba(37,99,235,0.3);
        }
        .btn-save-profile:hover { background: #1d4ed8; transform: translateY(-1px); }

        .btn-change-pw {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 22px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--accent); background: var(--accent-light);
            color: var(--accent); font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem; font-weight: 600; cursor: pointer; transition: all var(--transition);
        }
        .btn-change-pw:hover { background: var(--accent); color: #fff; }

        .btn-delete-account {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 22px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--danger); background: var(--danger-light);
            color: var(--danger); font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem; font-weight: 600; cursor: pointer; transition: all var(--transition);
        }
        .btn-delete-account:hover { background: var(--danger); color: #fff; }

        .section-footer {
            padding: 14px 24px 18px;
            display: flex; justify-content: flex-end; gap: 10px;
        }

        /* ── DANGER ZONE ── */
        .danger-zone-list { list-style: none; padding: 0; margin: 10px 0 18px; display: flex; flex-direction: column; gap: 6px; }
        .danger-zone-list li { display: flex; align-items: center; gap: 8px; font-size: 0.83rem; color: var(--ink-soft); }
        .danger-zone-list li::before { content: '→'; color: var(--danger); font-weight: 700; }

        /* ── DELETE CONFIRM MODAL ── */
        .modal-backdrop-custom {
            display: none; position: fixed; inset: 0;
            background: rgba(13,15,20,0.6); backdrop-filter: blur(4px);
            z-index: 9000; align-items: center; justify-content: center;
        }
        .modal-backdrop-custom.open { display: flex; }
        .modal-box {
            background: var(--surface); border-radius: var(--radius);
            width: 100%; max-width: 420px; margin: 16px;
            box-shadow: var(--shadow-lg);
            animation: popUp 0.22s ease;
        }
        @keyframes popUp { from { opacity:0; transform:scale(0.95); } to { opacity:1; transform:scale(1); } }
        .modal-head {
            display: flex; align-items: center; gap: 12px;
            padding: 20px 22px 16px; border-bottom: 1px solid var(--border);
        }
        .modal-head-icon {
            width: 38px; height: 38px; border-radius: 50%;
            background: var(--danger-light); color: var(--danger);
            display: flex; align-items: center; justify-content: center; font-size: 0.95rem;
        }
        .modal-head-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1rem; color: var(--danger); }
        .modal-body-wrap { padding: 18px 22px; }
        .modal-body-wrap p { font-size: 0.88rem; color: var(--ink-soft); line-height: 1.6; margin-bottom: 14px; }
        .modal-check-label {
            display: flex; align-items: flex-start; gap: 10px;
            font-size: 0.83rem; color: var(--ink-soft); cursor: pointer; line-height: 1.5;
        }
        .modal-check-label input[type="checkbox"] { margin-top: 2px; accent-color: var(--danger); flex-shrink: 0; }
        .modal-footer-wrap {
            padding: 14px 22px 20px;
            display: flex; gap: 10px; justify-content: flex-end;
            border-top: 1px solid var(--border);
        }
        .btn-modal-cancel {
            padding: 9px 18px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft); font-family: 'DM Sans', sans-serif;
            font-size: 0.85rem; font-weight: 500; cursor: pointer; transition: all var(--transition);
        }
        .btn-modal-cancel:hover { background: var(--surface-3); }
        .btn-modal-delete {
            padding: 9px 18px; border-radius: var(--radius-sm); border: none;
            background: var(--danger); color: #fff;
            font-family: 'DM Sans', sans-serif; font-size: 0.85rem; font-weight: 600;
            cursor: pointer; transition: all var(--transition);
        }
        .btn-modal-delete:hover:not(:disabled) { background: #b91c1c; }
        .btn-modal-delete:disabled { opacity: 0.45; cursor: not-allowed; }

        /* ── SITE FOOTER ── */
        .site-footer { background: var(--ink); color: #9ca3af; text-align: center; padding: 18px; font-size: 0.8rem; }

        /* ── RESPONSIVE ── */
        @media (max-width: 860px) {
            .profile-grid { grid-template-columns: 1fr; }
            .left-col { position: static; }
        }
        @media (max-width: 520px) {
            .field-grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<!-- ── PAGE HEADER ── -->
<div class="page-header">
    <div class="container">
        <div class="page-header-left">
            <div class="page-header-icon"><i class="fas fa-user"></i></div>
            <div>
                <div class="page-title">My Profile</div>
                <div class="page-subtitle">Manage your account information</div>
            </div>
        </div>
    </div>
</div>

<main class="main-layout">

    <!-- ── ALERTS ── -->
    <?php if (isset($_GET['success'])): ?>
    <div class="alert-banner success">
        <i class="fas fa-check-circle"></i>
        Changes saved successfully!
        <button class="ab-close" onclick="this.closest('.alert-banner').remove()"><i class="fas fa-times"></i></button>
    </div>
    <?php endif; ?>
    <?php if (isset($_GET['error']) && !empty($errors)): ?>
    <div class="alert-banner error">
        <div>
            <strong>Please fix the following:</strong>
            <ul><?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?></ul>
        </div>
    </div>
    <?php endif; ?>

    <div class="profile-grid">

        <!-- ── LEFT: PROFILE CARD + STATS + QUICK LINKS ── -->
        <div class="left-col">

            <!-- Profile Card -->
            <div class="profile-card">
                <div class="profile-card-hero">
                    <form method="POST" enctype="multipart/form-data" id="avatarForm">
                        <div class="avatar-wrap">
                            <img src="<?= htmlspecialchars($avatarUrl) ?>" alt="Avatar" class="avatar-img" id="avatarPreview">
                            <label class="avatar-edit-btn" title="Change photo">
                                <i class="fas fa-camera"></i>
                                <input type="file" name="profile_picture" accept="image/*" id="avatarInput">
                            </label>
                        </div>
                        <input type="hidden" name="update_profile" value="1">
                        <input type="hidden" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>">
                        <input type="hidden" name="email" value="<?= htmlspecialchars($user['email']) ?>">
                    </form>
                    <div class="profile-name"><?= htmlspecialchars($user['full_name']) ?></div>
                    <div class="profile-email"><?= htmlspecialchars($user['email']) ?></div>
                    <span class="role-pill">
                        <i class="fas <?= $user_type === 'employer' ? 'fa-building' : 'fa-user' ?>" style="font-size:0.65rem;"></i>
                        <?= ucfirst(str_replace('_', ' ', $user['user_type'])) ?>
                    </span>
                </div>
                <div class="profile-card-body">
                    <?php if (!empty($user['location'])): ?>
                    <div class="profile-meta-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span class="meta-val"><?= htmlspecialchars($user['location']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($user['phone'])): ?>
                    <div class="profile-meta-item">
                        <i class="fas fa-phone"></i>
                        <span class="meta-val"><?= htmlspecialchars($user['phone']) ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($user['website'])): ?>
                    <div class="profile-meta-item">
                        <i class="fas fa-link"></i>
                        <a href="<?= htmlspecialchars($user['website']) ?>" target="_blank"
                           style="color:var(--accent);font-size:0.82rem;font-weight:500;text-decoration:none;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:160px;">
                            <?= htmlspecialchars(parse_url($user['website'], PHP_URL_HOST) ?: $user['website']) ?>
                        </a>
                    </div>
                    <?php endif; ?>
                    <div class="profile-meta-item">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Member since <span class="meta-val"><?= $memberSince ?></span></span>
                    </div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stat-strip">
                <?php if ($user_type === 'job_seeker'): ?>
                <div class="stat-item">
                    <div class="stat-num"><?= $stats['applications_count'] ?? 0 ?></div>
                    <div class="stat-lbl">Applications Sent</div>
                </div>
                <div class="stat-item">
                    <div class="stat-num"><?= $stats['saved_count'] ?? 0 ?></div>
                    <div class="stat-lbl">Saved Jobs</div>
                </div>
                <?php elseif ($user_type === 'employer'): ?>
                <div class="stat-item">
                    <div class="stat-num"><?= $stats['jobs_count'] ?? 0 ?></div>
                    <div class="stat-lbl">Jobs Posted</div>
                </div>
                <div class="stat-item">
                    <div class="stat-num"><?= $stats['applicants_count'] ?? 0 ?></div>
                    <div class="stat-lbl">Total Applicants</div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Quick Links -->
            <div class="quick-links">
                <?php if ($user_type === 'job_seeker'): ?>
                <a href="applications.php" class="quick-link">
                    <i class="fas fa-paper-plane"></i> My Applications
                </a>
                
                <?php elseif ($user_type === 'employer'): ?>
                <a href="my-jobs.php" class="quick-link">
                    <i class="fas fa-briefcase"></i> Manage Jobs
                </a>
                <a href="candidates.php" class="quick-link">
                    <i class="fas fa-users"></i> Browse Candidates
                </a>
                <a href="post-job.php" class="quick-link">
                    <i class="fas fa-plus-circle"></i> Post a Job
                </a>
                <?php endif; ?>
            </div>

        </div>

        <!-- ── RIGHT: FORMS ── -->
        <div class="right-col">

            <!-- ── SECTION 1: PROFILE INFO ── -->
            <div class="section-card">
                <div class="section-head">
                    <div class="section-head-icon si-blue"><i class="fas fa-user-edit"></i></div>
                    <div>
                        <div class="section-title">Profile Information</div>
                        <div class="section-desc">Update your contact details and bio</div>
                    </div>
                </div>
                <div class="section-body">
                    <form method="POST" enctype="multipart/form-data" id="profileForm">
                        <input type="hidden" name="update_profile" value="1">

                        <!-- Name & Email — read-only -->
                        <div class="field-grid-2" style="margin-bottom:16px;">
                            <div class="field-group">
                                <label class="field-label">
                                    Full Name
                                    <span class="readonly-badge"><i class="fas fa-lock" style="font-size:0.6rem;"></i> Fixed</span>
                                </label>
                                <input type="text" name="full_name" class="form-control"
                                       value="<?= htmlspecialchars($user['full_name']) ?>" readonly>
                            </div>
                            <div class="field-group">
                                <label class="field-label">
                                    Email Address
                                    <span class="readonly-badge"><i class="fas fa-lock" style="font-size:0.6rem;"></i> Fixed</span>
                                </label>
                                <input type="email" name="email" class="form-control"
                                       value="<?= htmlspecialchars($user['email']) ?>" readonly>
                            </div>
                        </div>

                        <!-- Phone & Location -->
                       
                    </form>
                </div>
                <div class="section-footer">
                    
                </div>
            </div>

            <!-- ── SECTION 2: CHANGE PASSWORD ── -->
            <div class="section-card">
                <div class="section-head">
                    <div class="section-head-icon si-amber"><i class="fas fa-key"></i></div>
                    <div>
                        <div class="section-title">Change Password</div>
                        <div class="section-desc">Use a strong password you don't use elsewhere</div>
                    </div>
                </div>
                <div class="section-body">
                    <form method="POST" id="passwordForm">
                        <input type="hidden" name="update_password" value="1">

                        <div class="field-grid-1" style="margin-bottom:16px;">
                            <div class="field-group">
                                <label class="field-label">Current Password <span class="req">*</span></label>
                                <div class="pw-field">
                                    <input type="password" name="current_password" class="form-control" id="currPw" required placeholder="Enter your current password">
                                    <button type="button" class="pw-toggle" onclick="togglePw('currPw', this)"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                        </div>

                        <div class="field-grid-2">
                            <div class="field-group">
                                <label class="field-label">New Password <span class="req">*</span></label>
                                <div class="pw-field">
                                    <input type="password" name="new_password" class="form-control" id="newPw" required placeholder="Min 6 characters" oninput="checkStrength(this.value)">
                                    <button type="button" class="pw-toggle" onclick="togglePw('newPw', this)"><i class="fas fa-eye"></i></button>
                                </div>
                                <div class="pw-strength-bar"><div class="pw-strength-fill" id="strengthFill"></div></div>
                                <div class="pw-hint" id="strengthHint">Enter a new password</div>
                            </div>
                            <div class="field-group">
                                <label class="field-label">Confirm New Password <span class="req">*</span></label>
                                <div class="pw-field">
                                    <input type="password" name="confirm_password" class="form-control" id="confirmPw" required placeholder="Re-enter new password">
                                    <button type="button" class="pw-toggle" onclick="togglePw('confirmPw', this)"><i class="fas fa-eye"></i></button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="section-footer">
                    <button type="submit" form="passwordForm" class="btn-change-pw">
                        <i class="fas fa-shield-alt" style="font-size:0.8rem;"></i> Update Password
                    </button>
                </div>
            </div>

            <!-- ── SECTION 3: DANGER ZONE ── -->
            <div class="section-card">
                <div class="section-head">
                    <div class="section-head-icon si-red"><i class="fas fa-exclamation-triangle"></i></div>
                    <div>
                        <div class="section-title" style="color:var(--danger);">Danger Zone</div>
                        <div class="section-desc">Irreversible and destructive actions</div>
                    </div>
                </div>
                <div class="section-body">
                    <p style="font-size:0.85rem;color:var(--ink-soft);margin-bottom:10px;">
                        Deleting your account is permanent. The following data will be erased:
                    </p>
                    <ul class="danger-zone-list">
                        <?php if ($user_type === 'employer'): ?>
                        <li>All posted jobs and their applications</li>
                        <?php else: ?>
                        <li>All submitted applications and saved jobs</li>
                        <?php endif; ?>
                        <li>Your profile information and uploaded files</li>
                        <li>Account credentials and session data</li>
                    </ul>
                    <button type="button" class="btn-delete-account" id="openDeleteModal">
                        <i class="fas fa-trash-alt" style="font-size:0.8rem;"></i> Delete My Account
                    </button>
                </div>
            </div>

        </div>
    </div>
</main>

<!-- ── DELETE CONFIRM MODAL ── -->
<div class="modal-backdrop-custom" id="deleteModal">
    <div class="modal-box">
        <div class="modal-head">
            <div class="modal-head-icon"><i class="fas fa-trash-alt"></i></div>
            <div class="modal-head-title">Delete Account</div>
        </div>
        <div class="modal-body-wrap">
            <p>Are you sure you want to permanently delete your account? This action <strong>cannot be undone</strong> and all your data will be lost.</p>
            <label class="modal-check-label">
                <input type="checkbox" id="confirmCheck">
                I understand this is permanent and irreversible.
            </label>
        </div>
        <div class="modal-footer-wrap">
            <button class="btn-modal-cancel" id="closeDeleteModal">Cancel</button>
            <form method="POST" action="delete-account.php" style="display:contents;">
                <input type="hidden" name="user_id" value="<?= $user_id ?>">
                <button type="submit" class="btn-modal-delete" id="deleteBtn" disabled>
                    <i class="fas fa-trash-alt" style="font-size:0.78rem;"></i> Delete Account
                </button>
            </form>
        </div>
    </div>
</div>

<footer class="site-footer">
    &copy; <?= date('Y') ?> JobPortal. All rights reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ── AVATAR PREVIEW ── */
document.getElementById('avatarInput').addEventListener('change', function (e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => document.getElementById('avatarPreview').src = e.target.result;
    reader.readAsDataURL(file);
    // Auto-submit avatar
    document.getElementById('avatarForm').submit();
});

/* ── PASSWORD VISIBILITY TOGGLE ── */
function togglePw(inputId, btn) {
    const inp = document.getElementById(inputId);
    const isText = inp.type === 'text';
    inp.type = isText ? 'password' : 'text';
    btn.innerHTML = isText ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
}

/* ── PASSWORD STRENGTH ── */
function checkStrength(val) {
    const fill = document.getElementById('strengthFill');
    const hint = document.getElementById('strengthHint');
    let score = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const levels = [
        { pct: '0%',   color: 'transparent', label: 'Enter a new password' },
        { pct: '25%',  color: '#dc2626',      label: 'Too weak' },
        { pct: '50%',  color: '#d97706',      label: 'Fair' },
        { pct: '75%',  color: '#2563eb',      label: 'Good' },
        { pct: '100%', color: '#059669',      label: 'Strong ✓' },
    ];
    const lvl = levels[Math.min(score, 4)];
    fill.style.width = lvl.pct;
    fill.style.background = lvl.color;
    hint.textContent = lvl.label;
    hint.style.color = lvl.color === 'transparent' ? 'var(--ink-muted)' : lvl.color;
}

/* ── DELETE MODAL ── */
const deleteModal = document.getElementById('deleteModal');
document.getElementById('openDeleteModal').addEventListener('click', () => { deleteModal.classList.add('open'); document.body.style.overflow = 'hidden'; });
function closeDeleteModal() { deleteModal.classList.remove('open'); document.body.style.overflow = ''; }
document.getElementById('closeDeleteModal').addEventListener('click', closeDeleteModal);
deleteModal.addEventListener('click', e => { if (e.target === deleteModal) closeDeleteModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeDeleteModal(); });

document.getElementById('confirmCheck').addEventListener('change', function () {
    document.getElementById('deleteBtn').disabled = !this.checked;
});
</script>

</body>
</html>