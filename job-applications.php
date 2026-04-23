<?php
// job-applications.php - View Applicants for a Specific Job (Employer Only)
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 🔐 Access Control
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['employer', 'admin'])) {
    header("Location: login.php?access_denied=1");
    exit;
}

// 🔑 Database Config
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

$employer_id = $_SESSION['user_id'];
$job_id      = intval($_GET['job_id'] ?? 0);

if ($job_id <= 0) {
    header("Location: my-jobs.php");
    exit;
}

$success = '';
$error   = '';

// 🔄 Handle Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['application_id'], $_POST['status'])) {
    $allowed_statuses = ['pending', 'reviewed', 'shortlisted', 'rejected'];
    $new_status = $_POST['status'];
    $app_id     = intval($_POST['application_id']);

    if (in_array($new_status, $allowed_statuses) && $app_id > 0) {
        try {
            $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $stmt = $pdo->prepare("
                UPDATE applications a
                JOIN jobs j ON a.job_id = j.id
                SET a.status = ?
                WHERE a.id = ? AND j.employer_id = ?
            ");
            $stmt->execute([$new_status, $app_id, $employer_id]);
            $success = "Application status updated.";
        } catch (PDOException $e) {
            $error = "Could not update status.";
        }
    }
    header("Location: job-applications.php?job_id=$job_id&msg=" . urlencode($success ?: $error));
    exit;
}

// 📋 Fetch Job Info + Applications
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Verify job belongs to this employer (or admin)
    if ($_SESSION['user_type'] === 'employer') {
        $jobStmt = $pdo->prepare("SELECT * FROM jobs WHERE id = ? AND employer_id = ?");
        $jobStmt->execute([$job_id, $employer_id]);
    } else {
        $jobStmt = $pdo->prepare("SELECT * FROM jobs WHERE id = ?");
        $jobStmt->execute([$job_id]);
    }
    $job = $jobStmt->fetch(PDO::FETCH_ASSOC);

    if (!$job) {
        header("Location: my-jobs.php");
        exit;
    }

    // ✅ FIX: use a.applied_at (not a.created_at); removed u.bio and u.profile_picture (not in users table)
    $appStmt = $pdo->prepare("
        SELECT
            a.id               AS app_id,
            a.status           AS app_status,
            a.cover_letter,
            a.phone,
            a.portfolio_link,
            a.resume_path,
            a.applied_at,
            u.id               AS user_id,
            u.full_name,
            u.email,
            u.location,
            u.experience_years,
            u.skills
        FROM applications a
        JOIN users u ON a.user_id = u.id
        WHERE a.job_id = ?
        ORDER BY a.applied_at DESC
    ");
    $appStmt->execute([$job_id]);
    $applications = $appStmt->fetchAll(PDO::FETCH_ASSOC);

    // Count by status
    $statusCounts = ['pending' => 0, 'reviewed' => 0, 'shortlisted' => 0, 'rejected' => 0];
    foreach ($applications as $app) {
        $s = $app['app_status'] ?? 'pending';
        if (isset($statusCounts[$s])) $statusCounts[$s]++;
    }

} catch (PDOException $e) {
    $error        = "Database error: " . $e->getMessage();
    $job          = null;
    $applications = [];
    $statusCounts = [];
}

// Status filter
$filterStatus = trim($_GET['status'] ?? '');

// Avatar color helper
function avatarColor(string $name): array {
    $palettes = [
        ['bg' => '#dbeafe', 'color' => '#1d4ed8'],
        ['bg' => '#d1fae5', 'color' => '#065f46'],
        ['bg' => '#ede9fe', 'color' => '#5b21b6'],
        ['bg' => '#fce7f3', 'color' => '#9d174d'],
        ['bg' => '#fef3c7', 'color' => '#92400e'],
        ['bg' => '#fee2e2', 'color' => '#991b1b'],
        ['bg' => '#ccfbf1', 'color' => '#134e4a'],
        ['bg' => '#e0f2fe', 'color' => '#0c4a6e'],
    ];
    return $palettes[ord($name[0] ?? 'A') % count($palettes)];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Applications – <?= htmlspecialchars($job['title'] ?? 'Job') ?> | JobPortal</title>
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
            --purple: #7c3aed;
            --purple-light: #ede9fe;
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
            width: 44px; height: 44px; background: var(--accent);
            border-radius: 11px; display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 1.1rem; flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(37,99,235,0.35);
        }
        .page-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1.2rem; color: var(--ink); line-height: 1.25; }
        .page-subtitle { font-size: 0.8rem; color: var(--ink-muted); margin-top: 2px; }
        .btn-back {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 9px 18px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft); font-size: 0.85rem; font-weight: 500;
            text-decoration: none; transition: all var(--transition);
        }
        .btn-back:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-light); }

        /* ── MAIN ── */
        .main-layout { max-width: 1060px; margin: 0 auto; padding: 28px 16px 60px; }

        /* ── ALERT ── */
        .alert-banner {
            border-radius: var(--radius); padding: 13px 18px;
            display: flex; align-items: center; gap: 10px;
            margin-bottom: 20px; font-size: 0.88rem;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:translateY(0); } }
        .alert-banner.success { background: var(--success-light); border: 1.5px solid #6ee7b7; color: #065f46; }
        .alert-banner.error   { background: var(--danger-light);  border: 1.5px solid #fca5a5; color: #991b1b; }
        .ab-close { margin-left: auto; background: none; border: none; cursor: pointer; color: inherit; opacity: 0.6; font-size: 0.85rem; }
        .ab-close:hover { opacity: 1; }

        @keyframes fadeUp { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

        /* ── JOB SUMMARY CARD ── */
        .job-summary {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px 24px;
            display: flex; align-items: center; justify-content: space-between;
            gap: 16px; flex-wrap: wrap;
            box-shadow: var(--shadow-sm);
            margin-bottom: 20px;
            animation: fadeUp 0.35s ease both;
        }
        .job-summary-left { display: flex; align-items: center; gap: 14px; }
        .job-summary-icon {
            width: 46px; height: 46px; border-radius: 11px;
            background: var(--accent-light); color: var(--accent);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; flex-shrink: 0;
        }
        .job-summary-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1.05rem; color: var(--ink); }
        .job-summary-meta { display: flex; flex-wrap: wrap; gap: 4px 14px; margin-top: 4px; }
        .job-summary-meta span { font-size: 0.78rem; color: var(--ink-muted); display: flex; align-items: center; gap: 4px; }
        .job-summary-meta i { font-size: 0.7rem; }
        .status-pill {
            padding: 4px 12px; border-radius: 100px; font-size: 0.73rem; font-weight: 600;
            display: inline-flex; align-items: center; gap: 5px;
        }
        .status-pill::before { content: ''; width: 6px; height: 6px; border-radius: 50%; }
        .pill-active  { background: var(--success-light); color: #065f46; }
        .pill-active::before { background: var(--success); }
        .pill-closed  { background: var(--surface-3); color: var(--ink-muted); }
        .pill-closed::before { background: var(--ink-muted); }

        /* ── STATS STRIP ── */
        .stats-strip {
            display: grid; grid-template-columns: repeat(5, 1fr);
            gap: 12px; margin-bottom: 20px;
        }
        .stat-card {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 16px 14px; text-align: center;
            box-shadow: var(--shadow-sm); transition: all var(--transition);
            animation: fadeUp 0.35s ease both; cursor: pointer;
        }
        .stat-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
        .stat-card.active-filter { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); }
        .stat-num { font-family: 'Syne', sans-serif; font-size: 1.5rem; font-weight: 800; line-height: 1; }
        .stat-lbl { font-size: 0.72rem; color: var(--ink-muted); margin-top: 4px; }
        .sn-total    { color: var(--ink); }
        .sn-pending  { color: var(--warning); }
        .sn-reviewed { color: var(--accent); }
        .sn-short    { color: var(--success); }
        .sn-rejected { color: var(--danger); }

        /* ── FILTER BAR ── */
        .filter-bar { display: flex; align-items: center; gap: 8px; margin-bottom: 16px; flex-wrap: wrap; }
        .filter-btn {
            padding: 6px 14px; border-radius: 100px;
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft); font-family: 'DM Sans', sans-serif;
            font-size: 0.79rem; font-weight: 500; cursor: pointer; transition: all var(--transition);
        }
        .filter-btn:hover { border-color: var(--accent); color: var(--accent); }
        .filter-btn.active { background: var(--accent); border-color: var(--accent); color: #fff; }

        /* ── APPLICATION CARDS ── */
        .apps-list { display: flex; flex-direction: column; gap: 14px; }

        .app-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            box-shadow: var(--shadow-sm);
            overflow: hidden;
            transition: all var(--transition);
            animation: fadeUp 0.35s ease both;
            position: relative;
        }
        .app-card::before {
            content: ''; position: absolute;
            left: 0; top: 0; bottom: 0; width: 4px;
        }
        .app-card.status-pending::before     { background: var(--warning); }
        .app-card.status-reviewed::before    { background: var(--accent); }
        .app-card.status-shortlisted::before { background: var(--success); }
        .app-card.status-rejected::before    { background: var(--danger); }
        .app-card:hover { box-shadow: var(--shadow-md); transform: translateY(-1px); }

        .app-card-top {
            display: flex; align-items: flex-start; gap: 16px;
            padding: 20px 22px; cursor: pointer;
        }

        /* ── AVATAR ── */
        .applicant-avatar {
            width: 50px; height: 50px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.1rem;
            flex-shrink: 0;
        }

        .app-main { flex: 1; min-width: 0; }
        .app-name-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px; }
        .app-name  { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 0.98rem; color: var(--ink); }
        .app-email { font-size: 0.79rem; color: var(--ink-muted); margin-bottom: 7px; }
        .app-meta  { display: flex; flex-wrap: wrap; gap: 4px 14px; }
        .app-meta span { font-size: 0.78rem; color: var(--ink-muted); display: flex; align-items: center; gap: 4px; }
        .app-meta i { font-size: 0.7rem; opacity: 0.75; }

        /* ── APPLICATION STATUS BADGE ── */
        .app-status-badge {
            padding: 3px 10px; border-radius: 100px;
            font-size: 0.72rem; font-weight: 600; letter-spacing: 0.02em;
            flex-shrink: 0;
        }
        .asb-pending     { background: var(--warning-light); color: var(--warning); }
        .asb-reviewed    { background: var(--accent-light);  color: var(--accent); }
        .asb-shortlisted { background: var(--success-light); color: var(--success); }
        .asb-rejected    { background: var(--danger-light);  color: var(--danger); }

        .app-card-actions { display: flex; flex-direction: column; gap: 7px; align-items: flex-end; flex-shrink: 0; }

        /* ── EXPANDABLE DETAILS ── */
        .app-details { display: none; padding: 0 22px 20px; border-top: 1px solid var(--border); }
        .app-details.open { display: block; }
        .details-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 16px; }
        .detail-block { display: flex; flex-direction: column; gap: 5px; }
        .detail-label { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ink-muted); }
        .detail-value { font-size: 0.84rem; color: var(--ink-soft); line-height: 1.55; }
        .detail-value.cover-letter { font-style: italic; border-left: 3px solid var(--border); padding-left: 10px; }
        .detail-value.skills-wrap { display: flex; flex-wrap: wrap; gap: 5px; }
        .skill-chip { padding: 2px 9px; border-radius: 100px; background: var(--accent-light); color: var(--accent); font-size: 0.73rem; font-weight: 600; }

        /* ── ACTION BUTTONS ── */
        .btn-resume {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 7px 14px; border-radius: var(--radius-sm);
            border: none; background: var(--accent); color: #fff;
            font-family: 'DM Sans', sans-serif; font-size: 0.79rem; font-weight: 600;
            text-decoration: none; transition: all var(--transition);
            box-shadow: 0 2px 8px rgba(37,99,235,0.3);
        }
        .btn-resume:hover { background: #1d4ed8; color: #fff; }
        .btn-resume.no-resume { background: var(--surface-3); color: var(--ink-muted); box-shadow: none; cursor: default; pointer-events: none; }

        .btn-profile {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 7px 13px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft); font-family: 'DM Sans', sans-serif;
            font-size: 0.79rem; font-weight: 500; text-decoration: none; transition: all var(--transition);
        }
        .btn-profile:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-light); }

        .btn-expand {
            display: inline-flex; align-items: center; gap: 5px;
            padding: 6px 11px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-muted); font-family: 'DM Sans', sans-serif;
            font-size: 0.78rem; font-weight: 500; cursor: pointer; transition: all var(--transition);
        }
        .btn-expand:hover { border-color: var(--ink-soft); color: var(--ink); }
        .btn-expand i { transition: transform var(--transition); }
        .btn-expand.open i { transform: rotate(180deg); }

        /* ── STATUS DROPDOWN ── */
        .status-select {
            font-family: 'DM Sans', sans-serif; font-size: 0.79rem;
            padding: 6px 28px 6px 10px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft); cursor: pointer; outline: none;
            transition: all var(--transition);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='11' height='11' viewBox='0 0 24 24' fill='none' stroke='%237c7f8e' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 8px center;
            -webkit-appearance: none;
        }
        .status-select:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-glow); }

        /* ── EMPTY STATE ── */
        .empty-state {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 60px 32px; text-align: center;
            box-shadow: var(--shadow-sm);
        }
        .empty-icon { width: 70px; height: 70px; background: var(--surface-3); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 18px; font-size: 1.7rem; color: var(--ink-muted); }
        .empty-title { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 1.05rem; color: var(--ink); margin-bottom: 7px; }
        .empty-desc { font-size: 0.86rem; color: var(--ink-muted); line-height: 1.6; }

        /* ── SITE FOOTER ── */
        .site-footer { background: var(--ink); color: #9ca3af; text-align: center; padding: 18px; font-size: 0.8rem; }

        /* ── RESPONSIVE ── */
        @media (max-width: 760px) {
            .stats-strip { grid-template-columns: repeat(3, 1fr); }
            .details-grid { grid-template-columns: 1fr; }
            .app-card-top { flex-wrap: wrap; }
            .app-card-actions { flex-direction: row; flex-wrap: wrap; }
        }
        @media (max-width: 480px) {
            .stats-strip { grid-template-columns: 1fr 1fr; }
            .job-summary { flex-direction: column; align-items: flex-start; }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<!-- ── PAGE HEADER ── -->
<div class="page-header">
    <div class="container">
        <div class="page-header-left">
            <div class="page-header-icon"><i class="fas fa-users"></i></div>
            <div>
                <div class="page-title">Job Applications</div>
                <div class="page-subtitle">Review candidates who applied</div>
            </div>
        </div>
        <a href="my-jobs.php" class="btn-back">
            <i class="fas fa-arrow-left" style="font-size:0.75rem;"></i> My Jobs
        </a>
    </div>
</div>

<main class="main-layout">

    <!-- ── ALERTS ── -->
    <?php if (!empty($_GET['msg'])): ?>
    <div class="alert-banner success">
        <i class="fas fa-check-circle"></i>
        <?= htmlspecialchars($_GET['msg']) ?>
        <button class="ab-close" onclick="this.closest('.alert-banner').remove()"><i class="fas fa-times"></i></button>
    </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
    <div class="alert-banner error">
        <i class="fas fa-exclamation-triangle"></i>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <?php if ($job): ?>

    <!-- ── JOB SUMMARY ── -->
    <div class="job-summary">
        <div class="job-summary-left">
            <div class="job-summary-icon"><i class="fas fa-briefcase"></i></div>
            <div>
                <div class="job-summary-title"><?= htmlspecialchars($job['title'] ?? 'Untitled Job') ?></div>
                <div class="job-summary-meta">
                    <?php if (!empty($job['company_name'])): ?>
                    <span><i class="fas fa-building"></i><?= htmlspecialchars($job['company_name']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($job['location'])): ?>
                    <span><i class="fas fa-map-marker-alt"></i><?= htmlspecialchars($job['location']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($job['job_type'])): ?>
                    <span><i class="fas fa-layer-group"></i><?= ucfirst(str_replace('-', ' ', $job['job_type'])) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($job['created_at'])): ?>
                    <span><i class="fas fa-calendar-alt"></i>Posted <?= date('M j, Y', strtotime($job['created_at'])) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php if (!empty($job['status'])): ?>
        <span class="status-pill <?= $job['status'] === 'active' ? 'pill-active' : 'pill-closed' ?>">
            <?= ucfirst($job['status']) ?>
        </span>
        <?php endif; ?>
    </div>

    <!-- ── STATS STRIP ── -->
    <?php $total = count($applications); ?>
    <div class="stats-strip">
        <div class="stat-card <?= $filterStatus === '' ? 'active-filter' : '' ?>" onclick="setFilter('')">
            <div class="stat-num sn-total"><?= $total ?></div>
            <div class="stat-lbl">Total</div>
        </div>
        <div class="stat-card <?= $filterStatus === 'pending' ? 'active-filter' : '' ?>" onclick="setFilter('pending')">
            <div class="stat-num sn-pending"><?= $statusCounts['pending'] ?></div>
            <div class="stat-lbl">Pending</div>
        </div>
        <div class="stat-card <?= $filterStatus === 'reviewed' ? 'active-filter' : '' ?>" onclick="setFilter('reviewed')">
            <div class="stat-num sn-reviewed"><?= $statusCounts['reviewed'] ?></div>
            <div class="stat-lbl">Reviewed</div>
        </div>
        <div class="stat-card <?= $filterStatus === 'shortlisted' ? 'active-filter' : '' ?>" onclick="setFilter('shortlisted')">
            <div class="stat-num sn-short"><?= $statusCounts['shortlisted'] ?></div>
            <div class="stat-lbl">Shortlisted</div>
        </div>
        <div class="stat-card <?= $filterStatus === 'rejected' ? 'active-filter' : '' ?>" onclick="setFilter('rejected')">
            <div class="stat-num sn-rejected"><?= $statusCounts['rejected'] ?></div>
            <div class="stat-lbl">Rejected</div>
        </div>
    </div>

    <!-- ── FILTER BAR ── -->
    <div class="filter-bar">
        <span style="font-size:0.79rem;font-weight:600;color:var(--ink-muted);">Filter:</span>
        <button class="filter-btn <?= $filterStatus === '' ? 'active' : '' ?>"              onclick="setFilter('')">All</button>
        <button class="filter-btn <?= $filterStatus === 'pending'     ? 'active' : '' ?>"   onclick="setFilter('pending')">Pending</button>
        <button class="filter-btn <?= $filterStatus === 'reviewed'    ? 'active' : '' ?>"   onclick="setFilter('reviewed')">Reviewed</button>
        <button class="filter-btn <?= $filterStatus === 'shortlisted' ? 'active' : '' ?>"   onclick="setFilter('shortlisted')">Shortlisted</button>
        <button class="filter-btn <?= $filterStatus === 'rejected'    ? 'active' : '' ?>"   onclick="setFilter('rejected')">Rejected</button>
    </div>

    <!-- ── APPLICATIONS LIST ── -->
    <?php if (empty($applications)): ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fas fa-inbox"></i></div>
            <div class="empty-title">No applications yet</div>
            <p class="empty-desc">No one has applied for this job yet. Share your listing to attract more candidates.</p>
        </div>
    <?php else: ?>
        <div class="apps-list" id="appsList">
            <?php foreach ($applications as $i => $app):
                $colors     = avatarColor($app['full_name']);
                $initials   = strtoupper(substr($app['full_name'], 0, 2));
                $status     = $app['app_status'] ?? 'pending';
                $daysAgo    = floor((time() - strtotime($app['applied_at'])) / 86400);
                $appliedText = $daysAgo === 0 ? 'Today' : ($daysAgo === 1 ? 'Yesterday' : $daysAgo . ' days ago');
                // ✅ skills from users table (nullable)
                $skillsList = (!empty($app['skills'])) ? array_map('trim', explode(',', $app['skills'])) : [];
                // ✅ resume: check path stored in applications table
                $hasResume  = !empty($app['resume_path']) && file_exists(__DIR__ . '/' . $app['resume_path']);

                $statusBadgeClass = match($status) {
                    'reviewed'    => 'asb-reviewed',
                    'shortlisted' => 'asb-shortlisted',
                    'rejected'    => 'asb-rejected',
                    default       => 'asb-pending',
                };
            ?>
            <div class="app-card status-<?= htmlspecialchars($status) ?>"
                 data-status="<?= htmlspecialchars($status) ?>"
                 style="animation-delay:<?= min($i * 0.04, 0.4) ?>s">

                <!-- Top Row -->
                <div class="app-card-top" onclick="toggleDetails(<?= $app['app_id'] ?>)">

                    <!-- Avatar (initials only — no profile_picture in DB) -->
                    <div class="applicant-avatar" style="background:<?= $colors['bg'] ?>;color:<?= $colors['color'] ?>;">
                        <?= htmlspecialchars($initials) ?>
                    </div>

                    <!-- Info -->
                    <div class="app-main">
                        <div class="app-name-row">
                            <span class="app-name"><?= htmlspecialchars($app['full_name']) ?></span>
                            <span class="app-status-badge <?= $statusBadgeClass ?>"><?= ucfirst($status) ?></span>
                        </div>
                        <div class="app-email"><?= htmlspecialchars($app['email']) ?></div>
                        <div class="app-meta">
                            <?php if (!empty($app['location'])): ?>
                            <span><i class="fas fa-map-marker-alt"></i><?= htmlspecialchars($app['location']) ?></span>
                            <?php endif; ?>
                            <?php if ((int)($app['experience_years'] ?? 0) > 0): ?>
                            <span><i class="fas fa-briefcase"></i><?= (int)$app['experience_years'] ?> yr<?= $app['experience_years'] > 1 ? 's' : '' ?> exp</span>
                            <?php endif; ?>
                            <?php if (!empty($app['phone'])): ?>
                            <span><i class="fas fa-phone"></i><?= htmlspecialchars($app['phone']) ?></span>
                            <?php endif; ?>
                            <span><i class="fas fa-clock"></i><?= $appliedText ?></span>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="app-card-actions" onclick="event.stopPropagation()">

                        <!-- Status updater -->
                        <form method="POST" id="statusForm_<?= $app['app_id'] ?>">
                            <input type="hidden" name="application_id" value="<?= $app['app_id'] ?>">
                            <select name="status" class="status-select"
                                onchange="document.getElementById('statusForm_<?= $app['app_id'] ?>').submit()">
                                <option value="pending"     <?= $status === 'pending'     ? 'selected' : '' ?>>⏳ Pending</option>
                                <option value="reviewed"    <?= $status === 'reviewed'    ? 'selected' : '' ?>>👁 Reviewed</option>
                                <option value="shortlisted" <?= $status === 'shortlisted' ? 'selected' : '' ?>>⭐ Shortlisted</option>
                                <option value="rejected"    <?= $status === 'rejected'    ? 'selected' : '' ?>>✕ Rejected</option>
                            </select>
                        </form>

                        <!-- Resume (path stored in applications.resume_path) -->
                        <?php if ($hasResume): ?>
                        <a href="<?= htmlspecialchars($app['resume_path']) ?>" target="_blank" class="btn-resume">
                            <i class="fas fa-file-alt" style="font-size:0.75rem;"></i> Resume
                        </a>
                        <?php else: ?>
                        <span class="btn-resume no-resume">
                            <i class="fas fa-file-alt" style="font-size:0.75rem;"></i> No Resume
                        </span>
                        <?php endif; ?>

                      

                        <!-- Expand toggle -->
                        <button class="btn-expand" id="expandBtn_<?= $app['app_id'] ?>"
                            onclick="toggleDetails(<?= $app['app_id'] ?>)">
                            <i class="fas fa-chevron-down" style="font-size:0.72rem;"></i>
                            Details
                        </button>

                    </div>
                </div>

                <!-- Expandable Details -->
                <div class="app-details" id="details_<?= $app['app_id'] ?>">
                    <div class="details-grid">

                        <!-- Cover Letter -->
                        <div class="detail-block" style="grid-column:1/-1;">
                            <div class="detail-label">Cover Letter</div>
                            <?php if (!empty($app['cover_letter'])): ?>
                                <div class="detail-value cover-letter"><?= nl2br(htmlspecialchars($app['cover_letter'])) ?></div>
                            <?php else: ?>
                                <div class="detail-value" style="color:var(--ink-muted);font-style:italic;">No cover letter provided.</div>
                            <?php endif; ?>
                        </div>

                        <!-- Skills (from users.skills — nullable, may be NULL) -->
                        <?php if (!empty($skillsList)): ?>
                        <div class="detail-block">
                            <div class="detail-label">Skills</div>
                            <div class="detail-value skills-wrap">
                                <?php foreach (array_slice($skillsList, 0, 8) as $sk): ?>
                                    <span class="skill-chip"><?= htmlspecialchars($sk) ?></span>
                                <?php endforeach; ?>
                                <?php if (count($skillsList) > 8): ?>
                                    <span class="skill-chip" style="background:var(--surface-3);color:var(--ink-muted);">+<?= count($skillsList) - 8 ?> more</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Portfolio -->
                        <?php if (!empty($app['portfolio_link'])): ?>
                        <div class="detail-block">
                            <div class="detail-label">Portfolio / LinkedIn</div>
                            <div class="detail-value">
                                <a href="<?= htmlspecialchars($app['portfolio_link']) ?>" target="_blank"
                                   style="color:var(--accent);font-weight:500;word-break:break-all;">
                                    <?= htmlspecialchars($app['portfolio_link']) ?>
                                </a>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Email CTA -->
                        <div class="detail-block">
                            <div class="detail-label">Contact</div>
                            <div class="detail-value">
                                <a href="mailto:<?= htmlspecialchars($app['email']) ?>"
                                   style="color:var(--accent);font-weight:500;">
                                    <i class="fas fa-envelope" style="font-size:0.8rem;margin-right:4px;"></i>
                                    <?= htmlspecialchars($app['email']) ?>
                                </a>
                            </div>
                        </div>

                        <!-- Applied date -->
                        <div class="detail-block">
                            <div class="detail-label">Applied On</div>
                            <div class="detail-value"><?= date('F j, Y \a\t g:i A', strtotime($app['applied_at'])) ?></div>
                        </div>

                    </div>
                </div>

            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php endif; // $job ?>

</main>

<footer class="site-footer">
    &copy; <?= date('Y') ?> JobPortal. All rights reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ── EXPAND / COLLAPSE ── */
function toggleDetails(appId) {
    const details = document.getElementById('details_' + appId);
    const btn     = document.getElementById('expandBtn_' + appId);
    const isOpen  = details.classList.contains('open');
    details.classList.toggle('open', !isOpen);
    btn.classList.toggle('open', !isOpen);
}

/* ── CLIENT-SIDE FILTER ── */
let activeFilter = '<?= htmlspecialchars($filterStatus) ?>';

function setFilter(status) {
    activeFilter = status;
    document.querySelectorAll('.stat-card').forEach((c, i) => {
        const filters = ['', 'pending', 'reviewed', 'shortlisted', 'rejected'];
        c.classList.toggle('active-filter', filters[i] === status);
    });
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.toggle('active', btn.textContent.trim().toLowerCase() === (status || 'all'));
    });
    document.querySelectorAll('#appsList .app-card').forEach(card => {
        card.style.display = (!status || card.dataset.status === status) ? '' : 'none';
    });
}

document.addEventListener('DOMContentLoaded', () => {
    const urlStatus = new URLSearchParams(window.location.search).get('status') || '';
    if (urlStatus) setFilter(urlStatus);
});
</script>

</body>
</html>