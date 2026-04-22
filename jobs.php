<?php
// jobs.php - Browse Jobs with Application Modal
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1); // Set to 0 in production

// 🔑 Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

// 🔐 User Context
$isLoggedIn = isset($_SESSION['user_id']);
$isJobSeeker = $isLoggedIn && ($_SESSION['user_type'] ?? '') === 'job_seeker';
$user_id = $_SESSION['user_id'] ?? null;

// 🔄 Handle POST Actions: Apply / Save / Unsave
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msg = '';
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // 📄 APPLY JOB
        if (isset($_POST['apply_submit']) && $isJobSeeker) {
            $job_id = intval($_POST['job_id']);
            $cover_letter = trim($_POST['cover_letter'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $portfolio = trim($_POST['portfolio'] ?? '');
            $resume_path = null;

            // Check if already applied
            $check = $pdo->prepare("SELECT id FROM applications WHERE job_id = ? AND user_id = ?");
            $check->execute([$job_id, $user_id]);
            if ($check->fetch()) {
                $msg = "You have already applied for this job.";
            } else {
                // 📁 Handle File Upload
                if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
                    $allowed_ext = ['pdf', 'doc', 'docx'];
                    $ext = strtolower(pathinfo($_FILES['resume']['name'], PATHINFO_EXTENSION));
                    
                    if (!in_array($ext, $allowed_ext)) throw new Exception("Invalid file type. Only PDF, DOC, DOCX allowed.");
                    if ($_FILES['resume']['size'] > 5 * 1024 * 1024) throw new Exception("File exceeds 5MB limit.");

                    $uploadDir = __DIR__ . '/uploads/resumes/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

                    $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $_FILES['resume']['name']);
                    $fileName = uniqid('res_') . '_' . $safeName;
                    $destPath = $uploadDir . $fileName;

                    if (!move_uploaded_file($_FILES['resume']['tmp_name'], $destPath)) {
                        throw new Exception("Failed to upload resume.");
                    }
                    $resume_path = 'uploads/resumes/' . $fileName;
                }

                // 💾 Save Application
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("INSERT INTO applications (job_id, user_id, cover_letter, phone, portfolio_link, resume_path) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$job_id, $user_id, $cover_letter, $phone, $portfolio, $resume_path]);
                $pdo->prepare("UPDATE jobs SET applications_count = applications_count + 1 WHERE id = ?")->execute([$job_id]);
                $pdo->commit();
                $msg = "Application submitted successfully!";
            }
        } 
        // 🔖 SAVE / UNSAVE
        elseif (isset($_POST['action'], $_POST['job_id']) && $isJobSeeker) {
            $job_id = intval($_POST['job_id']);
            if ($_POST['action'] === 'save') {
                $pdo->prepare("INSERT IGNORE INTO saved_jobs (user_id, job_id) VALUES (?, ?)")->execute([$user_id, $job_id]);
                $msg = "Job saved!";
            } elseif ($_POST['action'] === 'unsave') {
                $pdo->prepare("DELETE FROM saved_jobs WHERE user_id = ? AND job_id = ?")->execute([$user_id, $job_id]);
                $msg = "Job removed from saved.";
            }
        }

        header("Location: jobs.php?msg=" . urlencode($msg));
        exit;
    } catch (Exception $e) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        header("Location: jobs.php?error=1&msg=" . urlencode("Error: " . $e->getMessage()));
        exit;
    }
}

// 🔍 GET Parameters & Pagination
$search = trim($_GET['search'] ?? '');
$location = trim($_GET['location'] ?? '');
$job_type = in_array($_GET['job_type'] ?? '', ['full-time', 'part-time', 'contract', 'internship', 'remote']) ? $_GET['job_type'] : '';
$experience = in_array($_GET['experience'] ?? '', ['entry', 'mid', 'senior', 'lead']) ? $_GET['experience'] : '';
$min_salary = !empty($_GET['min_salary']) && is_numeric($_GET['min_salary']) ? floatval($_GET['min_salary']) : null;
$sort = in_array($_GET['sort'] ?? '', ['newest', 'oldest', 'salary_high', 'salary_low', 'location']) ? $_GET['sort'] : 'newest';

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

$savedJobIds = [];
if ($isJobSeeker) {
    try {
        $pdo_temp = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
        $stmt = $pdo_temp->prepare("SELECT job_id FROM saved_jobs WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $savedJobIds = array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'job_id');
    } catch (Exception $e) {}
}

// 🗄️ Fetch Jobs & Filters
$jobs = []; $totalJobs = 0; $totalPages = 1;
$filterLocations = []; $filterJobTypes = []; $filterExperiences = [];
$error = '';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $where = ["j.status = 'active'", "(j.application_deadline IS NULL OR j.application_deadline >= CURDATE())"];
    $params = [];
    
    if ($search !== '') { $where[] = "(j.title LIKE ? OR j.description LIKE ? OR j.company_name LIKE ?)"; $s = "%$search%"; $params[] = $s; $params[] = $s; $params[] = $s; }
    if ($location !== '') { $where[] = "j.location LIKE ?"; $params[] = "%$location%"; }
    if ($job_type !== '') { $where[] = "j.job_type = ?"; $params[] = $job_type; }
    if ($experience !== '') { $where[] = "j.experience_level = ?"; $params[] = $experience; }
    if ($min_salary !== null) { $where[] = "(j.salary_max IS NULL OR j.salary_max >= ?)"; $params[] = $min_salary; }
    
    $whereClause = implode(' AND ', $where);
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM jobs j WHERE $whereClause");
    $countStmt->execute($params);
    $totalJobs = $countStmt->fetchColumn();
    $totalPages = ceil($totalJobs / $perPage);
    
    $sortMap = ['newest' => 'j.created_at DESC', 'oldest' => 'j.created_at ASC', 'salary_high' => 'j.salary_max DESC', 'salary_low' => 'j.salary_min ASC', 'location' => 'j.location ASC'];
    $orderBy = $sortMap[$sort];
    
    $sql = "SELECT j.*, u.full_name as employer_name FROM jobs j LEFT JOIN users u ON j.employer_id = u.id WHERE $whereClause ORDER BY $orderBy LIMIT " . intval($perPage) . " OFFSET " . intval($offset);
    $stmt = $pdo->prepare($sql); $stmt->execute($params);
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $filterLocations = $pdo->query("SELECT DISTINCT location FROM jobs WHERE status='active' AND location != '' ORDER BY location")->fetchAll(PDO::FETCH_COLUMN);
    $filterJobTypes = $pdo->query("SELECT DISTINCT job_type FROM jobs WHERE status='active' ORDER BY job_type")->fetchAll(PDO::FETCH_COLUMN);
    $filterExperiences = $pdo->query("SELECT DISTINCT experience_level FROM jobs WHERE status='active' ORDER BY FIELD(experience_level, 'entry', 'mid', 'senior', 'lead')")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) { $error = "Database error: " . $e->getMessage(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Jobs | JobPortal</title>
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
            position: sticky;
            top: 0;
            z-index: 200;
            box-shadow: var(--shadow-sm);
        }
        .page-header .container {
            display: flex; align-items: center;
            justify-content: space-between; gap: 16px; flex-wrap: wrap;
        }
        .page-header-left { display: flex; align-items: center; gap: 14px; }
        .page-header-icon {
            width: 44px; height: 44px; background: var(--accent);
            border-radius: 11px; display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 1.1rem; flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(37,99,235,0.35);
        }
        .page-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1.25rem; color: var(--ink); line-height: 1.2; }
        .page-subtitle { font-size: 0.82rem; color: var(--ink-muted); margin-top: 2px; }
        .btn-saved-jobs {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 9px 18px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft); font-family: 'DM Sans', sans-serif;
            font-size: 0.85rem; font-weight: 500; text-decoration: none;
            transition: all var(--transition);
        }
        .btn-saved-jobs:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-light); }

        /* ── ALERT ── */
        .alert-banner {
            border-radius: var(--radius); padding: 13px 18px;
            display: flex; align-items: center; gap: 10px;
            margin-bottom: 18px; font-size: 0.88rem;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:translateY(0); } }
        .alert-banner.success { background: var(--success-light); border: 1.5px solid #6ee7b7; color: #065f46; }
        .alert-banner.error   { background: var(--danger-light);  border: 1.5px solid #fca5a5; color: #991b1b; }
        .alert-banner .close-btn {
            margin-left: auto; background: none; border: none;
            cursor: pointer; color: inherit; opacity: 0.6; font-size: 0.85rem;
            transition: opacity var(--transition);
        }
        .alert-banner .close-btn:hover { opacity: 1; }

        /* ── LAYOUT ── */
        .main-layout { max-width: 1180px; margin: 0 auto; padding: 28px 16px 60px; }
        .layout-grid { display: grid; grid-template-columns: 280px 1fr; gap: 22px; align-items: start; }

        /* ── FILTER SIDEBAR ── */
        .filter-sidebar {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 22px;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 86px;
            animation: fadeUp 0.35s ease both;
        }
        @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

        .sidebar-title {
            font-family: 'Syne', sans-serif;
            font-weight: 700; font-size: 0.95rem; color: var(--ink);
            display: flex; align-items: center; gap: 8px;
            margin-bottom: 20px; padding-bottom: 14px;
            border-bottom: 1px solid var(--border);
        }
        .sidebar-title i { color: var(--accent); font-size: 0.9rem; }

        .filter-group { margin-bottom: 18px; }
        .filter-label {
            font-size: 0.72rem; font-weight: 700; color: var(--ink-muted);
            letter-spacing: 0.06em; text-transform: uppercase; margin-bottom: 7px;
            display: block;
        }
        .form-control, .form-select {
            font-family: 'DM Sans', sans-serif;
            font-size: 0.86rem; color: var(--ink);
            background: var(--surface); border: 1.5px solid var(--border);
            border-radius: var(--radius-sm); padding: 8px 12px;
            transition: all var(--transition); outline: none; width: 100%;
        }
        .form-control::placeholder { color: #b0b4c1; }
        .form-control:focus, .form-select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); }
        .form-select {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%237c7f8e' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 11px center;
            padding-right: 32px; -webkit-appearance: none; cursor: pointer;
        }

        .btn-apply-filter {
            width: 100%; padding: 9px; border-radius: var(--radius-sm); border: none;
            background: var(--accent); color: #fff;
            font-family: 'DM Sans', sans-serif; font-size: 0.85rem; font-weight: 600;
            cursor: pointer; transition: all var(--transition); margin-bottom: 8px;
            display: flex; align-items: center; justify-content: center; gap: 7px;
        }
        .btn-apply-filter:hover { background: #1d4ed8; }
        .btn-clear-filter {
            width: 100%; padding: 8px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft); font-family: 'DM Sans', sans-serif;
            font-size: 0.85rem; font-weight: 500; cursor: pointer;
            transition: all var(--transition); text-decoration: none;
            display: flex; align-items: center; justify-content: center; gap: 7px;
        }
        .btn-clear-filter:hover { border-color: var(--danger); color: var(--danger); background: var(--danger-light); }

        /* ── ACTIVE FILTER CHIPS ── */
        .active-filters { display: flex; flex-wrap: wrap; gap: 7px; margin-bottom: 14px; }
        .filter-chip {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 11px; border-radius: 100px;
            background: var(--accent-light); color: var(--accent);
            font-size: 0.76rem; font-weight: 600;
        }
        .filter-chip a { color: var(--accent); text-decoration: none; opacity: 0.7; transition: opacity var(--transition); }
        .filter-chip a:hover { opacity: 1; }

        /* ── RESULTS HEADER ── */
        .results-header {
            display: flex; align-items: center; justify-content: space-between;
            gap: 12px; margin-bottom: 16px; flex-wrap: wrap;
        }
        .results-count { font-size: 0.85rem; color: var(--ink-muted); }
        .results-count strong { color: var(--ink); font-weight: 700; }
        .sort-select {
            font-family: 'DM Sans', sans-serif; font-size: 0.82rem;
            padding: 7px 32px 7px 11px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft); cursor: pointer; outline: none;
            transition: all var(--transition);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='11' height='11' viewBox='0 0 24 24' fill='none' stroke='%237c7f8e' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 10px center;
            -webkit-appearance: none;
        }
        .sort-select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); }

        /* ── JOB CARDS ── */
        .jobs-list { display: flex; flex-direction: column; gap: 12px; }

        .job-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 22px 24px;
            box-shadow: var(--shadow-sm);
            transition: all var(--transition);
            position: relative;
            overflow: hidden;
            animation: fadeUp 0.35s ease both;
        }
        .job-card::before {
            content: ''; position: absolute;
            left: 0; top: 0; bottom: 0; width: 4px;
            background: var(--accent);
            border-radius: 4px 0 0 4px;
        }
        .job-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); border-color: #c7d2fe; }

        .job-card-inner { display: flex; gap: 18px; align-items: flex-start; }
        .job-card-main { flex: 1; min-width: 0; }
        .job-card-actions-col { display: flex; flex-direction: column; gap: 8px; flex-shrink: 0; align-items: flex-end; }

        .job-card-title-row { display: flex; align-items: center; gap: 8px; margin-bottom: 5px; flex-wrap: wrap; }
        .job-title {
            font-family: 'Syne', sans-serif; font-weight: 700;
            font-size: 1.05rem; color: var(--ink); line-height: 1.3;
        }

        /* job type pill */
        .type-pill {
            padding: 2px 10px; border-radius: 100px;
            font-size: 0.71rem; font-weight: 600; letter-spacing: 0.02em;
            flex-shrink: 0;
        }
        .pill-full-time  { background: #dbeafe; color: #1d4ed8; }
        .pill-part-time  { background: #ede9fe; color: #5b21b6; }
        .pill-contract   { background: #fef3c7; color: #92400e; }
        .pill-internship { background: #d1fae5; color: #065f46; }
        .pill-remote     { background: #ccfbf1; color: #134e4a; }

        .company-name {
            font-size: 0.88rem; font-weight: 600; color: var(--ink-soft);
            display: flex; align-items: center; gap: 6px; margin-bottom: 8px;
        }
        .company-name i { font-size: 0.75rem; color: var(--ink-muted); }

        .job-meta {
            display: flex; flex-wrap: wrap; gap: 4px 16px;
            font-size: 0.8rem; color: var(--ink-muted); margin-bottom: 12px;
        }
        .job-meta span { display: flex; align-items: center; gap: 5px; }
        .job-meta i { font-size: 0.72rem; opacity: 0.7; }
        .job-meta .deadline { color: var(--danger); }

        .job-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
        .salary-chip {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 4px 12px; border-radius: 100px;
            background: var(--accent-light); color: var(--accent);
            font-size: 0.78rem; font-weight: 700;
        }

        .job-excerpt { font-size: 0.82rem; color: var(--ink-muted); line-height: 1.6; }

        /* ── NEW badge ── */
        .badge-new {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 2px 8px; border-radius: 100px;
            background: var(--success-light); color: var(--success);
            font-size: 0.68rem; font-weight: 700; letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        /* ── ACTION BUTTONS ── */
        .btn-save {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 7px 14px; border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif; font-size: 0.8rem; font-weight: 500;
            border: 1.5px solid; cursor: pointer; transition: all var(--transition);
            white-space: nowrap; text-decoration: none;
        }
        .btn-save.unsaved { border-color: var(--border); background: var(--surface); color: var(--ink-muted); }
        .btn-save.unsaved:hover { border-color: var(--warning); color: var(--warning); background: var(--warning-light); }
        .btn-save.saved { border-color: var(--warning); background: var(--warning-light); color: var(--warning); }
        .btn-save.saved:hover { border-color: var(--danger); color: var(--danger); background: var(--danger-light); }

        .btn-apply {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 16px; border-radius: var(--radius-sm);
            border: none; background: var(--accent); color: #fff;
            font-family: 'DM Sans', sans-serif; font-size: 0.82rem; font-weight: 600;
            cursor: pointer; transition: all var(--transition);
            box-shadow: 0 3px 10px rgba(37,99,235,0.3); white-space: nowrap;
        }
        .btn-apply:hover { background: #1d4ed8; transform: translateY(-1px); box-shadow: 0 5px 14px rgba(37,99,235,0.4); }

        .btn-details {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 7px 14px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft); font-family: 'DM Sans', sans-serif;
            font-size: 0.8rem; font-weight: 500; text-decoration: none;
            transition: all var(--transition); white-space: nowrap;
        }
        .btn-details:hover { border-color: var(--ink-soft); color: var(--ink); background: var(--surface-3); }

        .btn-login-apply {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 14px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--accent); background: var(--accent-light);
            color: var(--accent); font-family: 'DM Sans', sans-serif;
            font-size: 0.8rem; font-weight: 600; text-decoration: none;
            transition: all var(--transition); white-space: nowrap;
        }
        .btn-login-apply:hover { background: var(--accent); color: #fff; }

        /* ── EMPTY STATE ── */
        .empty-state {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 60px 32px; text-align: center;
            box-shadow: var(--shadow-sm);
        }
        .empty-icon {
            width: 72px; height: 72px; background: var(--surface-3); border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px; font-size: 1.8rem; color: var(--ink-muted);
        }
        .empty-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1.1rem; color: var(--ink); margin-bottom: 8px; }
        .empty-desc { font-size: 0.88rem; color: var(--ink-muted); margin-bottom: 20px; }
        .btn-reset {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 10px 22px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--accent); background: var(--accent-light);
            color: var(--accent); font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem; font-weight: 600; text-decoration: none; transition: all var(--transition);
        }
        .btn-reset:hover { background: var(--accent); color: #fff; }

        /* ── PAGINATION ── */
        .pagination-wrap { display: flex; justify-content: center; margin-top: 28px; }
        .pag-list { display: flex; gap: 5px; list-style: none; align-items: center; }
        .pag-item a, .pag-item span {
            display: flex; align-items: center; justify-content: center;
            width: 36px; height: 36px; border-radius: var(--radius-sm);
            font-family: 'DM Sans', sans-serif; font-size: 0.85rem; font-weight: 500;
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft); text-decoration: none; transition: all var(--transition);
        }
        .pag-item a:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-light); }
        .pag-item.active a { background: var(--accent); border-color: var(--accent); color: #fff; box-shadow: 0 3px 10px rgba(37,99,235,0.3); }
        .pag-item.disabled span { opacity: 0.4; cursor: not-allowed; }
        .pag-item.dots span { border-color: transparent; background: transparent; }

        /* ── APPLY MODAL ── */
        .modal-backdrop-custom {
            display: none; position: fixed; inset: 0;
            background: rgba(13,15,20,0.6); backdrop-filter: blur(4px);
            z-index: 9000; align-items: center; justify-content: center;
        }
        .modal-backdrop-custom.open { display: flex; }
        .modal-box {
            background: var(--surface); border-radius: var(--radius);
            width: 100%; max-width: 520px; margin: 16px;
            box-shadow: var(--shadow-lg);
            animation: popUp 0.22s ease;
            max-height: 90vh; overflow-y: auto;
        }
        @keyframes popUp { from { opacity:0; transform:scale(0.95); } to { opacity:1; transform:scale(1); } }
        .modal-head {
            display: flex; align-items: flex-start; justify-content: space-between;
            gap: 12px; padding: 22px 24px 18px;
            border-bottom: 1px solid var(--border);
        }
        .modal-head-left { display: flex; align-items: center; gap: 12px; }
        .modal-head-icon {
            width: 40px; height: 40px; border-radius: 10px;
            background: var(--accent-light); color: var(--accent);
            display: flex; align-items: center; justify-content: center; font-size: 1rem;
            flex-shrink: 0;
        }
        .modal-title-text { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1rem; color: var(--ink); }
        .modal-job-name { font-size: 0.8rem; color: var(--ink-muted); margin-top: 2px; }
        .modal-close {
            background: none; border: none; cursor: pointer;
            color: var(--ink-muted); font-size: 1rem; padding: 4px;
            transition: color var(--transition); flex-shrink: 0;
        }
        .modal-close:hover { color: var(--ink); }
        .modal-body-wrap { padding: 22px 24px; display: flex; flex-direction: column; gap: 16px; }
        .modal-field { display: flex; flex-direction: column; gap: 6px; }
        .modal-field-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .modal-label { font-size: 0.8rem; font-weight: 600; color: var(--ink-soft); }
        .modal-label .req { color: var(--danger); }
        .modal-input {
            font-family: 'DM Sans', sans-serif; font-size: 0.88rem; color: var(--ink);
            background: var(--surface); border: 1.5px solid var(--border);
            border-radius: var(--radius-sm); padding: 9px 13px;
            outline: none; transition: all var(--transition); width: 100%;
        }
        .modal-input:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); }
        .modal-input::placeholder { color: #b0b4c1; }
        textarea.modal-input { resize: none; min-height: 88px; line-height: 1.6; }
        .upload-zone {
            border: 1.5px dashed var(--border); border-radius: var(--radius-sm);
            padding: 16px; text-align: center; cursor: pointer;
            transition: all var(--transition); background: var(--surface-2);
            position: relative;
        }
        .upload-zone:hover { border-color: var(--accent); background: var(--accent-light); }
        .upload-zone input[type="file"] {
            position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%;
        }
        .upload-zone-icon { font-size: 1.4rem; color: var(--ink-muted); margin-bottom: 6px; }
        .upload-zone-text { font-size: 0.82rem; color: var(--ink-muted); }
        .upload-zone-hint { font-size: 0.74rem; color: var(--ink-muted); margin-top: 3px; opacity: 0.8; }
        .modal-footer-wrap {
            padding: 16px 24px 22px;
            display: flex; gap: 10px; justify-content: flex-end;
            border-top: 1px solid var(--border);
        }
        .btn-modal-cancel {
            padding: 10px 20px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft); font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem; font-weight: 500; cursor: pointer; transition: all var(--transition);
        }
        .btn-modal-cancel:hover { background: var(--surface-3); }
        .btn-modal-submit {
            padding: 10px 24px; border-radius: var(--radius-sm);
            border: none; background: var(--accent); color: #fff;
            font-family: 'DM Sans', sans-serif; font-size: 0.88rem; font-weight: 600;
            cursor: pointer; transition: all var(--transition);
            box-shadow: 0 3px 12px rgba(37,99,235,0.3);
            display: flex; align-items: center; gap: 7px;
        }
        .btn-modal-submit:hover { background: #1d4ed8; }
        .btn-modal-submit:disabled { opacity: 0.65; cursor: not-allowed; }

        /* ── SITE FOOTER ── */
        .site-footer { background: var(--ink); color: #9ca3af; text-align: center; padding: 18px; font-size: 0.8rem; }

        /* ── RESPONSIVE ── */
        @media (max-width: 900px) {
            .layout-grid { grid-template-columns: 1fr; }
            .filter-sidebar { position: static; }
        }
        @media (max-width: 600px) {
            .job-card-inner { flex-direction: column; }
            .job-card-actions-col { flex-direction: row; width: 100%; }
            .modal-field-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<!-- ── PAGE HEADER ── -->
<div class="page-header">
    <div class="container">
        <div class="page-header-left">
            <div class="page-header-icon"><i class="fas fa-search"></i></div>
            <div>
                <div class="page-title">Browse Jobs</div>
                <div class="page-subtitle"><?= number_format($totalJobs) ?> active position<?= $totalJobs !== 1 ? 's' : '' ?> available</div>
            </div>
        </div>
        <?php if ($isJobSeeker): ?>
        <a href="saved-jobs.php" class="btn-saved-jobs">
            <i class="fas fa-bookmark" style="font-size:0.8rem;"></i> Saved Jobs
        </a>
        <?php endif; ?>
    </div>
</div>

<main class="main-layout">

    <!-- ── ALERTS ── -->
    <?php if (!empty($_GET['msg'])): ?>
    <div class="alert-banner <?= isset($_GET['error']) ? 'error' : 'success' ?>">
        <i class="fas <?= isset($_GET['error']) ? 'fa-exclamation-triangle' : 'fa-check-circle' ?>"></i>
        <?= htmlspecialchars($_GET['msg']) ?>
        <button class="close-btn" onclick="this.closest('.alert-banner').remove()"><i class="fas fa-times"></i></button>
    </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
    <div class="alert-banner error">
        <i class="fas fa-exclamation-triangle"></i>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <div class="layout-grid">

        <!-- ── FILTER SIDEBAR ── -->
        <aside>
            <div class="filter-sidebar">
                <div class="sidebar-title"><i class="fas fa-sliders-h"></i> Filters</div>
                <form method="GET" action="jobs.php" id="filterForm">
                    <div class="filter-group">
                        <label class="filter-label">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Title, company, keywords…" value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Location</label>
                        <input type="text" name="location" class="form-control" placeholder="City or Remote" value="<?= htmlspecialchars($location) ?>" list="locList">
                        <datalist id="locList"><?php foreach ($filterLocations as $l): ?><option value="<?= htmlspecialchars($l) ?>"><?php endforeach; ?></datalist>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Job Type</label>
                        <select name="job_type" class="form-select">
                            <option value="">All Types</option>
                            <?php foreach ($filterJobTypes as $t): ?>
                            <option value="<?= htmlspecialchars($t) ?>" <?= $job_type === $t ? 'selected' : '' ?>><?= ucfirst(str_replace('-', ' ', $t)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Experience</label>
                        <select name="experience" class="form-select">
                            <option value="">Any Level</option>
                            <?php foreach ($filterExperiences as $e): ?>
                            <option value="<?= htmlspecialchars($e) ?>" <?= $experience === $e ? 'selected' : '' ?>><?= ucfirst($e) ?> Level</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label class="filter-label">Min. Salary (USD)</label>
                        <input type="number" name="min_salary" class="form-control" placeholder="e.g. 50000" min="0" step="1000" value="<?= htmlspecialchars($_GET['min_salary'] ?? '') ?>">
                    </div>
                    <!-- hidden sort preserved -->
                    <input type="hidden" name="sort" id="hiddenSort" value="<?= htmlspecialchars($sort) ?>">
                    <button type="submit" class="btn-apply-filter">
                        <i class="fas fa-filter" style="font-size:0.78rem;"></i> Apply Filters
                    </button>
                    <?php if ($search || $location || $job_type || $experience || $min_salary): ?>
                    <a href="jobs.php" class="btn-clear-filter">
                        <i class="fas fa-times" style="font-size:0.78rem;"></i> Clear All
                    </a>
                    <?php endif; ?>
                </form>
            </div>
        </aside>

        <!-- ── RESULTS COLUMN ── -->
        <div>
            <!-- Active filter chips -->
            <?php if ($search || $location || $job_type || $experience || $min_salary): ?>
            <div class="active-filters">
                <?php
                $base = array_filter(['sort' => $sort]);
                if ($search):    $q = http_build_query(array_filter(array_merge($base, ['location'=>$location,'job_type'=>$job_type,'experience'=>$experience,'min_salary'=>$_GET['min_salary']??'']))); ?>
                <span class="filter-chip"><i class="fas fa-search" style="font-size:0.68rem;"></i>"<?= htmlspecialchars($search) ?>"<a href="jobs.php?<?= $q ?>">×</a></span>
                <?php endif; if ($location): $q = http_build_query(array_filter(array_merge($base, ['search'=>$search,'job_type'=>$job_type,'experience'=>$experience,'min_salary'=>$_GET['min_salary']??'']))); ?>
                <span class="filter-chip"><i class="fas fa-map-marker-alt" style="font-size:0.68rem;"></i><?= htmlspecialchars($location) ?><a href="jobs.php?<?= $q ?>">×</a></span>
                <?php endif; if ($job_type): $q = http_build_query(array_filter(array_merge($base, ['search'=>$search,'location'=>$location,'experience'=>$experience,'min_salary'=>$_GET['min_salary']??'']))); ?>
                <span class="filter-chip"><i class="fas fa-briefcase" style="font-size:0.68rem;"></i><?= ucfirst(str_replace('-',' ',$job_type)) ?><a href="jobs.php?<?= $q ?>">×</a></span>
                <?php endif; if ($experience): $q = http_build_query(array_filter(array_merge($base, ['search'=>$search,'location'=>$location,'job_type'=>$job_type,'min_salary'=>$_GET['min_salary']??'']))); ?>
                <span class="filter-chip"><i class="fas fa-layer-group" style="font-size:0.68rem;"></i><?= ucfirst($experience) ?> Level<a href="jobs.php?<?= $q ?>">×</a></span>
                <?php endif; if ($min_salary): $q = http_build_query(array_filter(array_merge($base, ['search'=>$search,'location'=>$location,'job_type'=>$job_type,'experience'=>$experience]))); ?>
                <span class="filter-chip"><i class="fas fa-coins" style="font-size:0.68rem;"></i>$<?= number_format($min_salary) ?>+<a href="jobs.php?<?= $q ?>">×</a></span>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Results header -->
            <div class="results-header">
                <span class="results-count">
                    Showing <strong><?= count($jobs) ?></strong> of <strong><?= number_format($totalJobs) ?></strong> jobs
                    <?php if ($page > 1): ?>&nbsp;· Page <?= $page ?><?php endif; ?>
                </span>
                <select class="sort-select" id="sortSelect">
                    <option value="newest"     <?= $sort === 'newest'     ? 'selected' : '' ?>>Newest first</option>
                    <option value="oldest"     <?= $sort === 'oldest'     ? 'selected' : '' ?>>Oldest first</option>
                    <option value="salary_high"<?= $sort === 'salary_high'? 'selected' : '' ?>>Highest salary</option>
                    <option value="salary_low" <?= $sort === 'salary_low' ? 'selected' : '' ?>>Lowest salary</option>
                    <option value="location"   <?= $sort === 'location'   ? 'selected' : '' ?>>Location A–Z</option>
                </select>
            </div>

            <?php if (empty($jobs)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-briefcase"></i></div>
                    <div class="empty-title">No jobs match your filters</div>
                    <p class="empty-desc">Try adjusting your search criteria or check back later.</p>
                    <a href="jobs.php" class="btn-reset"><i class="fas fa-undo" style="font-size:0.8rem;"></i> Reset Filters</a>
                </div>
            <?php else: ?>
                <div class="jobs-list">
                    <?php foreach ($jobs as $i => $job):
                        $salaryDisplay = 'Negotiable';
                        if ($job['salary_min'] && $job['salary_max']) $salaryDisplay = $job['salary_currency'] . number_format($job['salary_min']) . ' – ' . $job['salary_currency'] . number_format($job['salary_max']);
                        elseif ($job['salary_min']) $salaryDisplay = 'From ' . $job['salary_currency'] . number_format($job['salary_min']);
                        elseif ($job['salary_max']) $salaryDisplay = 'Up to ' . $job['salary_currency'] . number_format($job['salary_max']);

                        $isSaved = in_array($job['id'], $savedJobIds);
                        $daysAgo = floor((time() - strtotime($job['created_at'])) / 86400);
                        $postedText = $daysAgo == 0 ? 'Today' : ($daysAgo == 1 ? 'Yesterday' : $daysAgo . 'd ago');
                        $isNew = $daysAgo <= 2;

                        $typePillMap = ['full-time'=>'pill-full-time','part-time'=>'pill-part-time','contract'=>'pill-contract','internship'=>'pill-internship','remote'=>'pill-remote'];
                        $typePill = $typePillMap[$job['job_type']] ?? 'pill-full-time';
                    ?>
                    <div class="job-card" style="animation-delay: <?= min($i * 0.04, 0.3) ?>s">
                        <div class="job-card-inner">
                            <div class="job-card-main">
                                <div class="job-card-title-row">
                                    <span class="job-title"><?= htmlspecialchars($job['title']) ?></span>
                                    <span class="type-pill <?= $typePill ?>"><?= ucfirst(str_replace('-', ' ', $job['job_type'])) ?></span>
                                    <?php if ($isNew): ?><span class="badge-new">New</span><?php endif; ?>
                                </div>
                                <div class="company-name">
                                    <i class="fas fa-building"></i>
                                    <?= htmlspecialchars($job['company_name']) ?>
                                </div>
                                <div class="job-meta">
                                    <span><i class="fas fa-map-marker-alt"></i><?= htmlspecialchars($job['location']) ?></span>
                                    <span><i class="fas fa-layer-group"></i><?= ucfirst($job['experience_level']) ?> Level</span>
                                    <span><i class="fas fa-clock"></i><?= $postedText ?></span>
                                    <?php if ($job['application_deadline']): ?>
                                    <span class="deadline"><i class="fas fa-calendar-times"></i>Deadline <?= date('M j', strtotime($job['application_deadline'])) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="job-tags">
                                    <span class="salary-chip"><i class="fas fa-coins" style="font-size:0.7rem;"></i><?= $salaryDisplay ?></span>
                                </div>
                                <p class="job-excerpt"><?= htmlspecialchars(mb_strimwidth($job['description'], 0, 200, '…')) ?></p>
                            </div>
                            <div class="job-card-actions-col">
                                <?php if ($isJobSeeker): ?>
                                    <form method="POST" style="display:contents;">
                                        <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                                        <button type="submit" name="action" value="<?= $isSaved ? 'unsave' : 'save' ?>"
                                            class="btn-save <?= $isSaved ? 'saved' : 'unsaved' ?>">
                                            <i class="fas fa-bookmark" style="font-size:0.75rem;"></i>
                                            <?= $isSaved ? 'Saved' : 'Save' ?>
                                        </button>
                                    </form>
                                    <button type="button" class="btn-apply open-apply-modal"
                                        data-job-id="<?= $job['id'] ?>"
                                        data-job-title="<?= htmlspecialchars($job['title']) ?>">
                                        <i class="fas fa-paper-plane" style="font-size:0.75rem;"></i> Apply
                                    </button>
                                <?php else: ?>
                                    <a href="login.php?redirect=jobs.php" class="btn-login-apply">
                                        <i class="fas fa-sign-in-alt" style="font-size:0.75rem;"></i> Login to Apply
                                    </a>
                                <?php endif; ?>
                                <a href="job-detail.php?id=<?= $job['id'] ?>" class="btn-details">
                                    <i class="fas fa-eye" style="font-size:0.75rem;"></i> Details
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- ── PAGINATION ── -->
                <?php if ($totalPages > 1): ?>
                <div class="pagination-wrap">
                    <ul class="pag-list">
                        <li class="pag-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <?php if ($page > 1): ?><a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>"><i class="fas fa-chevron-left" style="font-size:0.75rem;"></i></a>
                            <?php else: ?><span><i class="fas fa-chevron-left" style="font-size:0.75rem;"></i></span><?php endif; ?>
                        </li>
                        <?php
                        $range = 2; $start = max(1, $page - $range); $end = min($totalPages, $page + $range);
                        if ($start > 1) { echo '<li class="pag-item"><a href="?'.http_build_query(array_merge($_GET,['page'=>1])).'">1</a></li>'; if ($start > 2) echo '<li class="pag-item dots"><span>…</span></li>'; }
                        for ($i = $start; $i <= $end; $i++) { echo '<li class="pag-item'.($i==$page?' active':'').'"><a href="?'.http_build_query(array_merge($_GET,['page'=>$i])).'">'.$i.'</a></li>'; }
                        if ($end < $totalPages) { if ($end < $totalPages - 1) echo '<li class="pag-item dots"><span>…</span></li>'; echo '<li class="pag-item"><a href="?'.http_build_query(array_merge($_GET,['page'=>$totalPages])).'">'.$totalPages.'</a></li>'; }
                        ?>
                        <li class="pag-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <?php if ($page < $totalPages): ?><a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>"><i class="fas fa-chevron-right" style="font-size:0.75rem;"></i></a>
                            <?php else: ?><span><i class="fas fa-chevron-right" style="font-size:0.75rem;"></i></span><?php endif; ?>
                        </li>
                    </ul>
                </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>
    </div>
</main>

<!-- ── APPLY MODAL (custom, no Bootstrap dependency) ── -->
<div class="modal-backdrop-custom" id="applyModalWrap">
    <div class="modal-box">
        <form method="POST" enctype="multipart/form-data" id="applyForm">
            <input type="hidden" name="job_id" id="modalJobId">
            <input type="hidden" name="apply_submit" value="1">

            <div class="modal-head">
                <div class="modal-head-left">
                    <div class="modal-head-icon"><i class="fas fa-paper-plane"></i></div>
                    <div>
                        <div class="modal-title-text">Apply for Position</div>
                        <div class="modal-job-name" id="modalJobTitle"></div>
                    </div>
                </div>
                <button type="button" class="modal-close" id="closeApplyModal"><i class="fas fa-times"></i></button>
            </div>

            <div class="modal-body-wrap">
                <div class="modal-field">
                    <label class="modal-label">Resume / CV <span class="req">*</span></label>
                    <div class="upload-zone" id="uploadZone">
                        <input type="file" name="resume" accept=".pdf,.doc,.docx" required id="resumeInput">
                        <div class="upload-zone-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                        <div class="upload-zone-text" id="uploadText">Click to upload or drag & drop</div>
                        <div class="upload-zone-hint">PDF, DOC, DOCX · Max 5 MB</div>
                    </div>
                </div>
                <div class="modal-field">
                    <label class="modal-label">Cover Letter</label>
                    <textarea name="cover_letter" class="modal-input" rows="3" placeholder="Why are you a great fit for this role?"></textarea>
                </div>
                <div class="modal-field-row">
                    <div class="modal-field">
                        <label class="modal-label">Phone Number</label>
                        <input type="tel" name="phone" class="modal-input" placeholder="+1 234 567 890">
                    </div>
                    <div class="modal-field">
                        <label class="modal-label">Portfolio / LinkedIn</label>
                        <input type="url" name="portfolio" class="modal-input" placeholder="https://…">
                    </div>
                </div>
            </div>

            <div class="modal-footer-wrap">
                <button type="button" class="btn-modal-cancel" id="cancelApply">Cancel</button>
                <button type="submit" class="btn-modal-submit" id="applySubmitBtn">
                    <i class="fas fa-paper-plane" style="font-size:0.78rem;"></i> Submit Application
                </button>
            </div>
        </form>
    </div>
</div>

<footer class="site-footer">
    &copy; <?= date('Y') ?> JobPortal. All rights reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    /* ── SORT SELECT ── */
    document.getElementById('sortSelect').addEventListener('change', function () {
        document.getElementById('hiddenSort').value = this.value;
        document.getElementById('filterForm').submit();
    });

    /* ── AUTO-SUBMIT FILTER ON SELECT CHANGE ── */
    document.querySelectorAll('#filterForm select').forEach(el => {
        el.addEventListener('change', () => document.getElementById('filterForm').submit());
    });

    /* ── PAGINATION SCROLL ── */
    document.querySelectorAll('.pag-list a').forEach(link => {
        link.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    });

    /* ── APPLY MODAL ── */
    const modalWrap = document.getElementById('applyModalWrap');

    function openModal(jobId, jobTitle) {
        document.getElementById('modalJobId').value = jobId;
        document.getElementById('modalJobTitle').textContent = jobTitle;
        document.getElementById('applyForm').reset();
        document.getElementById('uploadText').textContent = 'Click to upload or drag & drop';
        const btn = document.getElementById('applySubmitBtn');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane" style="font-size:0.78rem;"></i> Submit Application';
        modalWrap.classList.add('open');
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modalWrap.classList.remove('open');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.open-apply-modal').forEach(btn => {
        btn.addEventListener('click', () => openModal(btn.dataset.jobId, btn.dataset.jobTitle));
    });

    document.getElementById('closeApplyModal').addEventListener('click', closeModal);
    document.getElementById('cancelApply').addEventListener('click', closeModal);
    modalWrap.addEventListener('click', e => { if (e.target === modalWrap) closeModal(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

    /* ── FILE NAME DISPLAY ── */
    document.getElementById('resumeInput').addEventListener('change', function () {
        const name = this.files[0]?.name;
        document.getElementById('uploadText').textContent = name || 'Click to upload or drag & drop';
        if (name) document.getElementById('uploadZone').style.borderColor = 'var(--success)';
    });

    /* ── SUBMIT LOADING STATE ── */
    document.getElementById('applyForm').addEventListener('submit', function () {
        const btn = document.getElementById('applySubmitBtn');
        btn.disabled = true;
        btn.innerHTML = '<span style="display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,0.4);border-top-color:#fff;border-radius:50%;animation:spin 0.6s linear infinite;"></span> Submitting…';
    });
});
</script>
<style>
@keyframes spin { to { transform: rotate(360deg); } }
</style>

</body>
</html>