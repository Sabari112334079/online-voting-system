<?php
// my-jobs.php - Manage Posted Jobs (Employer Only)
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 🔐 Access Control
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employer') {
    header("Location: login.php?access_denied=1");
    exit;
}

// 🔑 Database Config
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

// 📊 Handle Actions: Close/Delete Job
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $job_id = intval($_POST['job_id'] ?? 0);
    $action = $_POST['action'];
    
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER, DB_PASS
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        if ($action === 'close' && $job_id > 0) {
            $stmt = $pdo->prepare("UPDATE jobs SET status = 'closed' WHERE id = ? AND employer_id = ?");
            $stmt->execute([$job_id, $_SESSION['user_id']]);
            $success = "Job closed successfully.";
        } 
        elseif ($action === 'delete' && $job_id > 0) {
            $stmt = $pdo->prepare("DELETE FROM jobs WHERE id = ? AND employer_id = ?");
            $stmt->execute([$job_id, $_SESSION['user_id']]);
            $success = "Job deleted successfully.";
        }
        elseif ($action === 'activate' && $job_id > 0) {
            $stmt = $pdo->prepare("UPDATE jobs SET status = 'active' WHERE id = ? AND employer_id = ?");
            $stmt->execute([$job_id, $_SESSION['user_id']]);
            $success = "Job reactivated.";
        }
    } catch (PDOException $e) {
        $error = "Action failed. Please try again.";
        // error_log($e->getMessage());
    }
}

// 📋 Fetch Employer's Jobs
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->prepare("
        SELECT id, title, company_name, location, job_type, experience_level, 
               salary_min, salary_max, salary_currency, status, 
               applications_count, views_count, created_at, application_deadline
        FROM jobs 
        WHERE employer_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Could not load jobs. Please try again later.";
}

// 🎉 Show success message if redirected from post-job.php
$showSuccess = isset($_GET['posted']) && $_GET['posted'] == '1';
$newJobId = intval($_GET['job_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Jobs | JobPortal</title>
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
            --neutral: #6b7280;
            --neutral-light: #f3f4f6;
            --border: #e2e5ed;
            --radius: 14px;
            --radius-sm: 8px;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.08), 0 2px 6px rgba(0,0,0,0.05);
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
            z-index: 100;
            box-shadow: var(--shadow-sm);
        }
        .page-header .container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
        }
        .page-header-left {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .page-header-icon {
            width: 44px;
            height: 44px;
            background: var(--accent);
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 1.1rem;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(37,99,235,0.35);
        }
        .page-title {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 1.25rem;
            color: var(--ink);
            line-height: 1.2;
        }
        .page-subtitle {
            font-size: 0.82rem;
            color: var(--ink-muted);
            font-weight: 400;
            margin-top: 2px;
        }
        .btn-post-new {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: var(--radius-sm);
            border: none;
            background: var(--accent);
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            transition: all var(--transition);
            box-shadow: 0 4px 12px rgba(37,99,235,0.3);
        }
        .btn-post-new:hover {
            background: #1d4ed8;
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(37,99,235,0.4);
        }

        /* ── MAIN CONTENT ── */
        .main-layout {
            max-width: 980px;
            margin: 0 auto;
            padding: 28px 16px 60px;
        }

        /* ── ALERT BANNERS ── */
        .alert-banner {
            border-radius: var(--radius);
            padding: 14px 18px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 20px;
            animation: slideDown 0.3s ease;
            position: relative;
        }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .alert-banner.success-banner {
            background: var(--success-light);
            border: 1.5px solid #6ee7b7;
        }
        .alert-banner.error-banner {
            background: var(--danger-light);
            border: 1.5px solid #fca5a5;
        }
        .alert-icon {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            flex-shrink: 0;
            color: #fff;
        }
        .alert-icon.si { background: var(--success); }
        .alert-icon.ei { background: var(--danger); }
        .alert-body { flex: 1; }
        .alert-title {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--ink);
        }
        .alert-links { margin-top: 4px; font-size: 0.82rem; }
        .alert-links a {
            color: var(--accent);
            font-weight: 500;
            text-decoration: none;
        }
        .alert-links a:hover { text-decoration: underline; }
        .alert-close {
            background: none;
            border: none;
            color: var(--ink-muted);
            cursor: pointer;
            font-size: 0.85rem;
            padding: 2px 4px;
            line-height: 1;
            transition: color var(--transition);
        }
        .alert-close:hover { color: var(--ink); }

        /* ── STATS STRIP ── */
        .stats-strip {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 18px 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: var(--shadow-sm);
            transition: all var(--transition);
            animation: fadeUp 0.4s ease both;
        }
        .stat-card:nth-child(2) { animation-delay: 0.05s; }
        .stat-card:nth-child(3) { animation-delay: 0.1s; }
        .stat-card:nth-child(4) { animation-delay: 0.15s; }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
        .stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
        }
        .si-blue  { background: var(--accent-light);   color: var(--accent); }
        .si-green { background: var(--success-light);  color: var(--success); }
        .si-gray  { background: var(--neutral-light);  color: var(--neutral); }
        .si-amber { background: var(--warning-light);  color: var(--warning); }
        .stat-num {
            font-family: 'Syne', sans-serif;
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--ink);
            line-height: 1;
        }
        .stat-label {
            font-size: 0.78rem;
            color: var(--ink-muted);
            margin-top: 2px;
        }

        /* ── FILTER BAR ── */
        .filter-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }
        .filter-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--ink-muted);
            margin-right: 4px;
        }
        .filter-btn {
            padding: 6px 14px;
            border-radius: 100px;
            border: 1.5px solid var(--border);
            background: var(--surface);
            color: var(--ink-soft);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.8rem;
            font-weight: 500;
            cursor: pointer;
            transition: all var(--transition);
        }
        .filter-btn:hover { border-color: var(--accent); color: var(--accent); }
        .filter-btn.active {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        .filter-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            font-size: 0.68rem;
            font-weight: 700;
            margin-left: 5px;
        }
        .filter-btn.active .filter-count { background: rgba(255,255,255,0.25); color: #fff; }
        .filter-btn:not(.active) .filter-count { background: var(--surface-3); color: var(--ink-muted); }

        /* ── JOB LIST ── */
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
            content: '';
            position: absolute;
            left: 0; top: 0; bottom: 0;
            width: 4px;
            border-radius: 4px 0 0 4px;
        }
        .job-card.active-card::before  { background: var(--accent); }
        .job-card.closed-card::before  { background: var(--neutral); }
        .job-card.draft-card::before   { background: var(--warning); }
        .job-card:hover { box-shadow: var(--shadow-md); transform: translateY(-1px); }
        .job-card.closed-card { opacity: 0.82; }

        .job-card-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
        }
        .job-card-main { flex: 1; min-width: 0; }

        .job-card-title-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }
        .job-title {
            font-family: 'Syne', sans-serif;
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.3;
        }

        /* ── STATUS BADGE ── */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 100px;
            font-size: 0.73rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            flex-shrink: 0;
        }
        .status-badge::before {
            content: '';
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }
        .badge-active  { background: var(--success-light); color: #065f46; }
        .badge-active::before  { background: var(--success); }
        .badge-closed  { background: var(--neutral-light);  color: #374151; }
        .badge-closed::before  { background: var(--neutral); }
        .badge-draft   { background: var(--warning-light);  color: #92400e; }
        .badge-draft::before   { background: var(--warning); }

        .job-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 4px 16px;
            font-size: 0.82rem;
            color: var(--ink-muted);
            margin-bottom: 10px;
        }
        .job-meta span { display: flex; align-items: center; gap: 5px; }
        .job-meta i { font-size: 0.75rem; opacity: 0.7; }

        .job-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .job-tag {
            padding: 3px 10px;
            background: var(--surface-3);
            border-radius: 100px;
            font-size: 0.75rem;
            color: var(--ink-soft);
            font-weight: 500;
        }
        .job-tag.salary { background: var(--accent-light); color: var(--accent); font-weight: 600; }
        .job-tag.deadline { background: var(--warning-light); color: #92400e; }

        /* ── CARD ACTIONS ── */
        .job-card-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            align-items: flex-end;
            flex-shrink: 0;
        }
        .btn-applicants {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 16px;
            border-radius: var(--radius-sm);
            border: 1.5px solid var(--accent);
            background: var(--accent-light);
            color: var(--accent);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            transition: all var(--transition);
            white-space: nowrap;
        }
        .btn-applicants:hover {
            background: var(--accent);
            color: #fff;
        }
        .btn-applicants .app-count {
            background: var(--accent);
            color: #fff;
            border-radius: 100px;
            padding: 1px 7px;
            font-size: 0.72rem;
            font-weight: 700;
            transition: background var(--transition), color var(--transition);
        }
        .btn-applicants:hover .app-count {
            background: rgba(255,255,255,0.25);
        }
        .btn-edit {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: var(--radius-sm);
            border: 1.5px solid var(--border);
            background: var(--surface);
            color: var(--ink-soft);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.82rem;
            font-weight: 500;
            text-decoration: none;
            transition: all var(--transition);
        }
        .btn-edit:hover { border-color: var(--ink-soft); color: var(--ink); background: var(--surface-3); }

        /* ── CARD FOOTER ── */
        .job-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid var(--border);
            flex-wrap: wrap;
            gap: 10px;
        }
        .job-card-meta-right {
            display: flex;
            align-items: center;
            gap: 16px;
            font-size: 0.8rem;
            color: var(--ink-muted);
        }
        .job-card-meta-right span { display: flex; align-items: center; gap: 5px; }

        /* ── STATUS ACTION FORM ── */
        .status-actions {
            display: flex;
            gap: 6px;
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 12px;
            border-radius: var(--radius-sm);
            border: 1.5px solid;
            background: transparent;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.78rem;
            font-weight: 500;
            cursor: pointer;
            transition: all var(--transition);
        }
        .btn-action.close-btn  { border-color: #fcd34d; color: var(--warning); }
        .btn-action.close-btn:hover  { background: var(--warning-light); }
        .btn-action.reopen-btn { border-color: #6ee7b7; color: var(--success); }
        .btn-action.reopen-btn:hover { background: var(--success-light); }
        .btn-action.delete-btn { border-color: #fca5a5; color: var(--danger); }
        .btn-action.delete-btn:hover { background: var(--danger-light); }

        /* ── EMPTY STATE ── */
        .empty-state {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 64px 32px;
            text-align: center;
            box-shadow: var(--shadow-sm);
        }
        .empty-icon {
            width: 72px;
            height: 72px;
            background: var(--surface-3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 1.8rem;
            color: var(--ink-muted);
        }
        .empty-title {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 1.15rem;
            color: var(--ink);
            margin-bottom: 8px;
        }
        .empty-desc {
            font-size: 0.88rem;
            color: var(--ink-muted);
            max-width: 340px;
            margin: 0 auto 22px;
            line-height: 1.6;
        }
        .btn-empty {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 24px;
            border-radius: var(--radius-sm);
            border: none;
            background: var(--accent);
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            transition: all var(--transition);
            box-shadow: 0 4px 14px rgba(37,99,235,0.3);
        }
        .btn-empty:hover { background: #1d4ed8; color: #fff; transform: translateY(-1px); }

        /* ── SITE FOOTER ── */
        .site-footer {
            background: var(--ink);
            color: #9ca3af;
            text-align: center;
            padding: 18px;
            font-size: 0.8rem;
        }

        /* ── MODAL ── */
        .confirm-modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(13,15,20,0.55);
            backdrop-filter: blur(3px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        .confirm-modal-backdrop.open { display: flex; }
        .confirm-modal {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 28px;
            max-width: 380px;
            width: 90%;
            box-shadow: var(--shadow-lg);
            animation: popUp 0.2s ease;
        }
        @keyframes popUp {
            from { opacity: 0; transform: scale(0.94); }
            to   { opacity: 1; transform: scale(1); }
        }
        .confirm-modal-icon {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            font-size: 1.2rem;
        }
        .confirm-modal-title {
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 1.05rem;
            text-align: center;
            margin-bottom: 8px;
        }
        .confirm-modal-desc {
            font-size: 0.85rem;
            color: var(--ink-muted);
            text-align: center;
            line-height: 1.55;
            margin-bottom: 22px;
        }
        .confirm-modal-btns {
            display: flex;
            gap: 10px;
        }
        .btn-modal-cancel {
            flex: 1;
            padding: 10px;
            border-radius: var(--radius-sm);
            border: 1.5px solid var(--border);
            background: var(--surface);
            color: var(--ink-soft);
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            font-weight: 500;
            cursor: pointer;
            transition: all var(--transition);
        }
        .btn-modal-cancel:hover { background: var(--surface-3); }
        .btn-modal-confirm {
            flex: 1;
            padding: 10px;
            border-radius: var(--radius-sm);
            border: none;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition);
            color: #fff;
        }
        .btn-modal-confirm.danger { background: var(--danger); }
        .btn-modal-confirm.danger:hover { background: #b91c1c; }
        .btn-modal-confirm.warning { background: var(--warning); }
        .btn-modal-confirm.warning:hover { background: #b45309; }
        .btn-modal-confirm.success { background: var(--success); }
        .btn-modal-confirm.success:hover { background: #047857; }

        /* ── RESPONSIVE ── */
        @media (max-width: 768px) {
            .stats-strip { grid-template-columns: 1fr 1fr; }
            .job-card { padding: 18px 16px; }
            .job-card-actions { flex-direction: row; align-items: center; }
        }
        @media (max-width: 480px) {
            .stats-strip { grid-template-columns: 1fr 1fr; }
            .job-card-top { flex-direction: column; }
            .job-card-actions { flex-direction: row; width: 100%; }
            .btn-applicants, .btn-edit { flex: 1; justify-content: center; }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<!-- ── PAGE HEADER ── -->
<div class="page-header">
    <div class="container">
        <div class="page-header-left">
            <div class="page-header-icon">
                <i class="fas fa-briefcase"></i>
            </div>
            <div>
                <div class="page-title">My Jobs</div>
                <div class="page-subtitle">Manage your posted listings</div>
            </div>
        </div>
        <a href="post-job.php" class="btn-post-new">
            <i class="fas fa-plus"></i> Post New Job
        </a>
    </div>
</div>

<main class="main-layout">

    <!-- ── SUCCESS / ERROR BANNERS ── -->
    <?php if ($showSuccess): ?>
    <div class="alert-banner success-banner" id="bannerPosted">
        <div class="alert-icon si"><i class="fas fa-check"></i></div>
        <div class="alert-body">
            <div class="alert-title">Job posted successfully!</div>
            <?php if ($newJobId > 0): ?>
            <div class="alert-links">
                <a href="job-detail.php?id=<?= $newJobId ?>">View listing</a>
                &nbsp;·&nbsp;
                <a href="candidates.php?job_id=<?= $newJobId ?>">View candidates</a>
            </div>
            <?php endif; ?>
        </div>
        <button class="alert-close" onclick="this.closest('.alert-banner').remove()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
    <div class="alert-banner success-banner">
        <div class="alert-icon si"><i class="fas fa-check"></i></div>
        <div class="alert-body">
            <div class="alert-title"><?= htmlspecialchars($success) ?></div>
        </div>
        <button class="alert-close" onclick="this.closest('.alert-banner').remove()">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
    <div class="alert-banner error-banner">
        <div class="alert-icon ei"><i class="fas fa-times"></i></div>
        <div class="alert-body">
            <div class="alert-title"><?= htmlspecialchars($error) ?></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (empty($jobs)): ?>
        <!-- ── EMPTY STATE ── -->
        <div class="empty-state">
            <div class="empty-icon"><i class="fas fa-clipboard-list"></i></div>
            <div class="empty-title">No jobs posted yet</div>
            <p class="empty-desc">Start attracting top talent by posting your first job listing. It only takes a few minutes.</p>
            <a href="post-job.php" class="btn-empty">
                <i class="fas fa-plus"></i> Post Your First Job
            </a>
        </div>
    <?php else: ?>

        <!-- ── STATS STRIP ── -->
        <div class="stats-strip">
            <div class="stat-card">
                <div class="stat-icon si-blue"><i class="fas fa-layer-group"></i></div>
                <div>
                    <div class="stat-num"><?= count($jobs) ?></div>
                    <div class="stat-label">Total Jobs</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-green"><i class="fas fa-check-circle"></i></div>
                <div>
                    <div class="stat-num"><?= count(array_filter($jobs, fn($j) => $j['status'] === 'active')) ?></div>
                    <div class="stat-label">Active</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-gray"><i class="fas fa-pause-circle"></i></div>
                <div>
                    <div class="stat-num"><?= count(array_filter($jobs, fn($j) => $j['status'] === 'closed')) ?></div>
                    <div class="stat-label">Closed</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon si-amber"><i class="fas fa-users"></i></div>
                <div>
                    <div class="stat-num"><?= array_sum(array_column($jobs, 'applications_count')) ?></div>
                    <div class="stat-label">Applications</div>
                </div>
            </div>
        </div>

        <!-- ── FILTER BAR ── -->
        <?php
        $totalAll    = count($jobs);
        $totalActive = count(array_filter($jobs, fn($j) => $j['status'] === 'active'));
        $totalClosed = count(array_filter($jobs, fn($j) => $j['status'] === 'closed'));
        $totalDraft  = count(array_filter($jobs, fn($j) => $j['status'] === 'draft'));
        ?>
        <div class="filter-bar">
            <span class="filter-label">Filter:</span>
            <button class="filter-btn active" data-filter="all">
                All <span class="filter-count"><?= $totalAll ?></span>
            </button>
            <?php if ($totalActive > 0): ?>
            <button class="filter-btn" data-filter="active">
                Active <span class="filter-count"><?= $totalActive ?></span>
            </button>
            <?php endif; ?>
            <?php if ($totalClosed > 0): ?>
            <button class="filter-btn" data-filter="closed">
                Closed <span class="filter-count"><?= $totalClosed ?></span>
            </button>
            <?php endif; ?>
            <?php if ($totalDraft > 0): ?>
            <button class="filter-btn" data-filter="draft">
                Draft <span class="filter-count"><?= $totalDraft ?></span>
            </button>
            <?php endif; ?>
        </div>

        <!-- ── JOBS LIST ── -->
        <div class="jobs-list" id="jobsList">
            <?php foreach ($jobs as $i => $job):
                // Salary
                $salaryDisplay = 'Negotiable';
                if ($job['salary_min'] && $job['salary_max']) {
                    $sym = ['USD'=>'$','EUR'=>'€','GBP'=>'£','INR'=>'₹'][$job['salary_currency']] ?? $job['salary_currency'];
                    $salaryDisplay = $sym . number_format($job['salary_min']) . ' – ' . $sym . number_format($job['salary_max']);
                } elseif ($job['salary_min']) {
                    $sym = ['USD'=>'$','EUR'=>'€','GBP'=>'£','INR'=>'₹'][$job['salary_currency']] ?? $job['salary_currency'];
                    $salaryDisplay = 'From ' . $sym . number_format($job['salary_min']);
                }

                $statusBadge = match($job['status']) {
                    'active' => ['class' => 'badge-active', 'label' => 'Active'],
                    'closed' => ['class' => 'badge-closed', 'label' => 'Closed'],
                    'draft'  => ['class' => 'badge-draft',  'label' => 'Draft'],
                    default  => ['class' => 'badge-active', 'label' => ucfirst($job['status'])],
                };
                $cardClass = match($job['status']) {
                    'active' => 'active-card',
                    'closed' => 'closed-card',
                    'draft'  => 'draft-card',
                    default  => 'active-card',
                };
            ?>
            <div class="job-card <?= $cardClass ?>"
                 data-status="<?= $job['status'] ?>"
                 style="animation-delay: <?= $i * 0.04 ?>s">

                <div class="job-card-top">
                    <div class="job-card-main">
                        <div class="job-card-title-row">
                            <span class="job-title"><?= htmlspecialchars($job['title']) ?></span>
                            <span class="status-badge <?= $statusBadge['class'] ?>"><?= $statusBadge['label'] ?></span>
                        </div>
                        <div class="job-meta">
                            <span><i class="fas fa-building"></i><?= htmlspecialchars($job['company_name']) ?></span>
                            <span><i class="fas fa-map-marker-alt"></i><?= htmlspecialchars($job['location']) ?></span>
                            <span><i class="fas fa-briefcase"></i><?= ucfirst(str_replace('-', ' ', $job['job_type'])) ?></span>
                            <span><i class="fas fa-layer-group"></i><?= ucfirst($job['experience_level']) ?> Level</span>
                        </div>
                        <div class="job-tags">
                            <span class="job-tag salary"><i class="fas fa-coins" style="font-size:0.7rem;"></i> <?= $salaryDisplay ?></span>
                            <span class="job-tag"><i class="fas fa-eye" style="font-size:0.7rem;"></i> <?= $job['views_count'] ?> views</span>
                            <?php if ($job['application_deadline']): ?>
                            <span class="job-tag deadline"><i class="fas fa-calendar-times" style="font-size:0.7rem;"></i> Deadline <?= date('M j, Y', strtotime($job['application_deadline'])) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="job-card-actions">
                        <a href="job-applications.php?job_id=<?= $job['id'] ?>" class="btn-applicants">
                            <i class="fas fa-users" style="font-size:0.8rem;"></i>
                            Applications
                            <span class="app-count"><?= $job['applications_count'] ?></span>
                        </a>
                        <a href="edit-job.php?id=<?= $job['id'] ?>" class="btn-edit">
                            <i class="fas fa-pencil-alt" style="font-size:0.75rem;"></i> Edit
                        </a>
                    </div>
                </div>

                <div class="job-card-footer">
                    <div class="job-card-meta-right">
                        <span><i class="fas fa-clock"></i> Posted <?= date('M j, Y', strtotime($job['created_at'])) ?></span>
                    </div>
                    <div class="status-actions">
                        <form method="POST" style="display:contents;">
                            <input type="hidden" name="job_id" value="<?= $job['id'] ?>">
                            <?php if ($job['status'] === 'active'): ?>
                                <button type="button" class="btn-action close-btn"
                                    onclick="confirmAction(this, 'close', 'Close this job?', 'This will stop accepting new applications.', 'warning')">
                                    <i class="fas fa-pause" style="font-size:0.7rem;"></i> Close
                                </button>
                            <?php elseif ($job['status'] === 'closed'): ?>
                                <button type="button" class="btn-action reopen-btn"
                                    onclick="confirmAction(this, 'activate', 'Reopen this job?', 'This will make it visible to candidates again.', 'success')">
                                    <i class="fas fa-play" style="font-size:0.7rem;"></i> Reopen
                                </button>
                            <?php endif; ?>
                            <button type="button" class="btn-action delete-btn"
                                onclick="confirmAction(this, 'delete', 'Delete this job?', 'This action cannot be undone. All associated applications will also be removed.', 'danger')">
                                <i class="fas fa-trash" style="font-size:0.7rem;"></i> Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>
</main>

<!-- ── CONFIRM MODAL ── -->
<div class="confirm-modal-backdrop" id="confirmModal">
    <div class="confirm-modal">
        <div class="confirm-modal-icon" id="modalIcon"></div>
        <div class="confirm-modal-title" id="modalTitle"></div>
        <div class="confirm-modal-desc" id="modalDesc"></div>
        <div class="confirm-modal-btns">
            <button class="btn-modal-cancel" onclick="closeModal()">Cancel</button>
            <button class="btn-modal-confirm" id="modalConfirmBtn" onclick="submitAction()">Confirm</button>
        </div>
    </div>
</div>

<footer class="site-footer">
    &copy; <?= date('Y') ?> JobPortal. All rights reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ── FILTER ── */
document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        const filter = this.dataset.filter;
        document.querySelectorAll('#jobsList .job-card').forEach(card => {
            card.style.display = (filter === 'all' || card.dataset.status === filter) ? '' : 'none';
        });
    });
});

/* ── CONFIRM MODAL ── */
let _pendingForm = null, _pendingAction = null;

const iconMap = {
    danger:  { bg: '#fee2e2', color: '#dc2626', icon: 'fa-trash' },
    warning: { bg: '#fef3c7', color: '#d97706', icon: 'fa-pause' },
    success: { bg: '#d1fae5', color: '#059669', icon: 'fa-play'  },
};

function confirmAction(btn, action, title, desc, type) {
    _pendingForm   = btn.closest('form');
    _pendingAction = action;
    const cfg = iconMap[type] || iconMap.danger;
    const modal = document.getElementById('confirmModal');
    document.getElementById('modalIcon').innerHTML  = `<i class="fas ${cfg.icon}"></i>`;
    document.getElementById('modalIcon').style.cssText = `background:${cfg.bg};color:${cfg.color};width:48px;height:48px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:1.2rem;`;
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalDesc').textContent  = desc;
    const confirmBtn = document.getElementById('modalConfirmBtn');
    confirmBtn.className = `btn-modal-confirm ${type}`;
    confirmBtn.textContent = action.charAt(0).toUpperCase() + action.slice(1);
    modal.classList.add('open');
}

function closeModal() {
    document.getElementById('confirmModal').classList.remove('open');
    _pendingForm = null; _pendingAction = null;
}

function submitAction() {
    if (!_pendingForm || !_pendingAction) return;
    const input = document.createElement('input');
    input.type  = 'hidden';
    input.name  = 'action';
    input.value = _pendingAction;
    _pendingForm.appendChild(input);
    _pendingForm.submit();
}

document.getElementById('confirmModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
</script>

</body>
</html>