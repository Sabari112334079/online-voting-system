<?php
// candidates.php - View all Job Seekers (Employer/Admin Only)
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 🔐 Access Control: Only employers & admins can view
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['employer', 'admin'])) {
    header("Location: login.php?access_denied=1");
    exit;
}

// 🔑 Database Config
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

// 🔍 Search & Filter Handling
$search = trim($_GET['search'] ?? '');
$skill_filter = trim($_GET['skill'] ?? '');
$location_filter = trim($_GET['location'] ?? '');
$sort = $_GET['sort'] ?? 'newest';

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 📊 Build Query
    $sql = "SELECT id, full_name, email, skills, location, experience_years, created_at 
            FROM users 
            WHERE user_type = 'job_seeker' AND status = 'active'";
    
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (full_name LIKE ? OR email LIKE ? OR skills LIKE ?)";
        $searchParam = "%$search%";
        $params = array_merge($params, [$searchParam, $searchParam, $searchParam]);
    }
    
    if (!empty($skill_filter)) {
        $sql .= " AND skills LIKE ?";
        $params[] = "%$skill_filter%";
    }
    
    if (!empty($location_filter)) {
        $sql .= " AND location LIKE ?";
        $params[] = "%$location_filter%";
    }
    
    // Sorting
    $sortOptions = [
        'newest' => 'created_at DESC',
        'oldest' => 'created_at ASC',
        'name_asc' => 'full_name ASC',
        'name_desc' => 'full_name DESC',
        'experience' => 'experience_years DESC'
    ];
    $orderBy = $sortOptions[$sort] ?? 'created_at DESC';
    $sql .= " ORDER BY $orderBy";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ✅ FIXED: Extract unique skills safely
    $skillsStmt = $pdo->query("SELECT DISTINCT skills FROM users WHERE user_type = 'job_seeker' AND skills IS NOT NULL AND skills != ''");
    $rawSkills = $skillsStmt->fetchAll(PDO::FETCH_COLUMN);

    $uniqueSkills = [];
    foreach ($rawSkills as $skillString) {
        if (!empty($skillString)) {
            // Split comma-separated skills, trim whitespace, and merge
            $uniqueSkills = array_merge($uniqueSkills, array_map('trim', explode(',', $skillString)));
        }
    }
    // Remove empties, get unique, and sort alphabetically
    $uniqueSkills = array_values(array_unique(array_filter($uniqueSkills)));
    sort($uniqueSkills);

} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Avatar color palette — deterministic per name
function avatarColor(string $name): array {
    $palettes = [
        ['bg'=>'#dbeafe','color'=>'#1d4ed8'],
        ['bg'=>'#d1fae5','color'=>'#065f46'],
        ['bg'=>'#ede9fe','color'=>'#5b21b6'],
        ['bg'=>'#fce7f3','color'=>'#9d174d'],
        ['bg'=>'#fef3c7','color'=>'#92400e'],
        ['bg'=>'#fee2e2','color'=>'#991b1b'],
        ['bg'=>'#ccfbf1','color'=>'#134e4a'],
        ['bg'=>'#e0f2fe','color'=>'#0c4a6e'],
    ];
    return $palettes[ord($name[0] ?? 'A') % count($palettes)];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidates | JobPortal</title>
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
            --shadow-lg: 0 12px 40px rgba(0,0,0,0.1);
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
        .page-header-left { display: flex; align-items: center; gap: 14px; }
        .page-header-icon {
            width: 44px; height: 44px;
            background: var(--accent);
            border-radius: 11px;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 1.1rem; flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(37,99,235,0.35);
        }
        .page-title {
            font-family: 'Syne', sans-serif;
            font-weight: 700; font-size: 1.25rem; color: var(--ink); line-height: 1.2;
        }
        .page-subtitle { font-size: 0.82rem; color: var(--ink-muted); margin-top: 2px; }
        .btn-post-job {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 20px; border-radius: var(--radius-sm); border: none;
            background: var(--accent); color: #fff;
            font-family: 'DM Sans', sans-serif; font-size: 0.88rem; font-weight: 600;
            text-decoration: none; transition: all var(--transition);
            box-shadow: 0 4px 12px rgba(37,99,235,0.3);
        }
        .btn-post-job:hover { background: #1d4ed8; color: #fff; transform: translateY(-1px); box-shadow: 0 6px 18px rgba(37,99,235,0.4); }

        /* ── MAIN ── */
        .main-layout { max-width: 1120px; margin: 0 auto; padding: 28px 16px 60px; }

        /* ── FILTER PANEL ── */
        .filter-panel {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 20px 24px;
            margin-bottom: 22px;
            box-shadow: var(--shadow-sm);
            animation: fadeUp 0.35s ease both;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .filter-grid {
            display: grid;
            grid-template-columns: 2fr 1.5fr 1.5fr 1fr;
            gap: 14px;
            align-items: end;
        }
        .field-group { display: flex; flex-direction: column; gap: 5px; }
        .field-label {
            font-size: 0.75rem; font-weight: 600;
            color: var(--ink-muted); letter-spacing: 0.04em; text-transform: uppercase;
        }
        .form-control, .form-select {
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem; color: var(--ink);
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 9px 13px;
            transition: all var(--transition);
            outline: none; width: 100%;
        }
        .form-control::placeholder { color: #b0b4c1; }
        .form-control:focus, .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-glow);
        }
        .form-select {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%237c7f8e' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 34px;
            -webkit-appearance: none;
            cursor: pointer;
        }
        .filter-actions {
            display: flex; align-items: center; gap: 8px; margin-top: 14px;
            padding-top: 14px; border-top: 1px solid var(--border);
            flex-wrap: wrap;
        }
        .btn-apply {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 8px 18px; border-radius: var(--radius-sm);
            border: none; background: var(--accent); color: #fff;
            font-family: 'DM Sans', sans-serif; font-size: 0.83rem; font-weight: 600;
            cursor: pointer; transition: all var(--transition);
        }
        .btn-apply:hover { background: #1d4ed8; }
        .btn-clear {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 14px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-soft);
            font-family: 'DM Sans', sans-serif; font-size: 0.83rem; font-weight: 500;
            text-decoration: none; transition: all var(--transition);
        }
        .btn-clear:hover { border-color: var(--danger); color: var(--danger); background: var(--danger-light); }
        .results-count {
            margin-left: auto;
            font-size: 0.82rem; color: var(--ink-muted); font-weight: 500;
        }
        .results-count strong { color: var(--ink); }

        /* ── ACTIVE FILTERS ── */
        .active-filters {
            display: flex; flex-wrap: wrap; gap: 7px;
            margin-bottom: 16px;
        }
        .active-filter-chip {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 4px 12px; border-radius: 100px;
            background: var(--accent-light); color: var(--accent);
            font-size: 0.78rem; font-weight: 600;
        }
        .active-filter-chip a {
            color: var(--accent); text-decoration: none; opacity: 0.7;
            transition: opacity var(--transition);
        }
        .active-filter-chip a:hover { opacity: 1; }

        /* ── ERROR BANNER ── */
        .error-banner {
            background: var(--danger-light);
            border: 1.5px solid #fca5a5;
            border-radius: var(--radius);
            padding: 14px 18px;
            display: flex; gap: 10px; align-items: center;
            font-size: 0.88rem; color: #991b1b;
            margin-bottom: 18px;
        }

        /* ── CANDIDATES GRID ── */
        .candidates-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }

        /* ── CANDIDATE CARD ── */
        .candidate-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 22px;
            box-shadow: var(--shadow-sm);
            transition: all var(--transition);
            display: flex; flex-direction: column;
            animation: fadeUp 0.35s ease both;
        }
        .candidate-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
            border-color: #c7d2fe;
        }

        /* ── AVATAR ── */
        .candidate-avatar {
            width: 52px; height: 52px;
            border-radius: 13px;
            display: flex; align-items: center; justify-content: center;
            font-family: 'Syne', sans-serif;
            font-weight: 800; font-size: 1.15rem;
            flex-shrink: 0;
        }

        .candidate-header { display: flex; gap: 14px; align-items: flex-start; margin-bottom: 14px; }
        .candidate-info { flex: 1; min-width: 0; }
        .candidate-name {
            font-family: 'Syne', sans-serif;
            font-weight: 700; font-size: 0.98rem; color: var(--ink);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
            margin-bottom: 3px;
        }
        .candidate-email {
            font-size: 0.78rem; color: var(--ink-muted);
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .candidate-meta {
            display: flex; flex-direction: column; gap: 4px;
            margin-top: 8px;
        }
        .candidate-meta-item {
            display: flex; align-items: center; gap: 6px;
            font-size: 0.79rem; color: var(--ink-muted);
        }
        .candidate-meta-item i { font-size: 0.72rem; width: 12px; text-align: center; opacity: 0.65; }

        /* ── SKILLS ── */
        .skills-area { flex: 1; margin-bottom: 16px; }
        .skills-list { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 10px; }
        .skill-chip {
            padding: 3px 10px; border-radius: 100px;
            background: var(--accent-light); color: var(--accent);
            font-size: 0.73rem; font-weight: 600;
        }
        .skill-chip.more {
            background: var(--surface-3); color: var(--ink-muted);
        }

        /* ── CARD FOOTER ── */
        .candidate-card-footer {
            display: flex; gap: 8px;
            padding-top: 14px; border-top: 1px solid var(--border);
            margin-top: auto;
        }
        .btn-profile {
            flex: 1;
            display: inline-flex; align-items: center; justify-content: center; gap: 6px;
            padding: 8px 12px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--accent); background: var(--accent-light);
            color: var(--accent); font-family: 'DM Sans', sans-serif;
            font-size: 0.82rem; font-weight: 600;
            text-decoration: none; transition: all var(--transition);
        }
        .btn-profile:hover { background: var(--accent); color: #fff; }
        .btn-email {
            display: inline-flex; align-items: center; justify-content: center;
            width: 36px; height: 36px; border-radius: var(--radius-sm);
            border: 1.5px solid var(--border); background: var(--surface);
            color: var(--ink-muted); text-decoration: none;
            transition: all var(--transition); flex-shrink: 0;
        }
        .btn-email:hover { border-color: var(--success); color: var(--success); background: var(--success-light); }
        .btn-email i { font-size: 0.8rem; }

        /* ── JOINED BADGE ── */
        .joined-badge {
            display: inline-flex; align-items: center; gap: 4px;
            padding: 2px 8px; border-radius: 100px;
            background: var(--surface-3); color: var(--ink-muted);
            font-size: 0.7rem; font-weight: 500;
            position: absolute; top: 16px; right: 16px;
        }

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
            width: 72px; height: 72px;
            background: var(--surface-3); border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px; font-size: 1.8rem; color: var(--ink-muted);
        }
        .empty-title {
            font-family: 'Syne', sans-serif; font-weight: 700;
            font-size: 1.1rem; color: var(--ink); margin-bottom: 8px;
        }
        .empty-desc { font-size: 0.88rem; color: var(--ink-muted); line-height: 1.6; }

        /* ── SITE FOOTER ── */
        .site-footer { background: var(--ink); color: #9ca3af; text-align: center; padding: 18px; font-size: 0.8rem; }

        /* ── RESPONSIVE ── */
        @media (max-width: 992px) {
            .candidates-grid { grid-template-columns: repeat(2, 1fr); }
            .filter-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 600px) {
            .candidates-grid { grid-template-columns: 1fr; }
            .filter-grid { grid-template-columns: 1fr; }
            .results-count { margin-left: 0; width: 100%; }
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
                <div class="page-title">Candidates</div>
                <div class="page-subtitle">Browse qualified job seekers</div>
            </div>
        </div>
        <a href="post-job.php" class="btn-post-job">
            <i class="fas fa-plus"></i> Post a Job
        </a>
    </div>
</div>

<main class="main-layout">

    <!-- ── FILTER PANEL ── -->
    <div class="filter-panel">
        <form method="GET" id="filterForm">
            <div class="filter-grid">
                <div class="field-group">
                    <label class="field-label">Search</label>
                    <input type="text" name="search" class="form-control"
                           placeholder="Name, email, or skills…"
                           value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="field-group">
                    <label class="field-label">Skill</label>
                    <select name="skill" class="form-select">
                        <option value="">All Skills</option>
                        <?php foreach ($uniqueSkills as $skill): ?>
                            <option value="<?= htmlspecialchars($skill) ?>"
                                    <?= $skill_filter === $skill ? 'selected' : '' ?>>
                                <?= htmlspecialchars($skill) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field-group">
                    <label class="field-label">Location</label>
                    <input type="text" name="location" class="form-control"
                           placeholder="City or remote"
                           value="<?= htmlspecialchars($location_filter) ?>">
                </div>
                <div class="field-group">
                    <label class="field-label">Sort By</label>
                    <select name="sort" class="form-select" onchange="this.form.submit()">
                        <option value="newest"     <?= $sort === 'newest'     ? 'selected' : '' ?>>Newest first</option>
                        <option value="oldest"     <?= $sort === 'oldest'     ? 'selected' : '' ?>>Oldest first</option>
                        <option value="name_asc"   <?= $sort === 'name_asc'   ? 'selected' : '' ?>>Name A – Z</option>
                        <option value="name_desc"  <?= $sort === 'name_desc'  ? 'selected' : '' ?>>Name Z – A</option>
                        <option value="experience" <?= $sort === 'experience' ? 'selected' : '' ?>>Most experience</option>
                    </select>
                </div>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn-apply">
                    <i class="fas fa-sliders-h" style="font-size:0.8rem;"></i> Apply Filters
                </button>
                <?php if ($search || $skill_filter || $location_filter): ?>
                <a href="candidates.php" class="btn-clear">
                    <i class="fas fa-times" style="font-size:0.8rem;"></i> Clear
                </a>
                <?php endif; ?>
                <span class="results-count">
                    <strong><?= count($candidates) ?></strong> candidate<?= count($candidates) !== 1 ? 's' : '' ?> found
                </span>
            </div>
        </form>
    </div>

    <!-- ── ACTIVE FILTER CHIPS ── -->
    <?php if ($search || $skill_filter || $location_filter): ?>
    <div class="active-filters">
        <?php if ($search): ?>
        <span class="active-filter-chip">
            <i class="fas fa-search" style="font-size:0.7rem;"></i>
            "<?= htmlspecialchars($search) ?>"
            <a href="?<?= http_build_query(array_filter(['skill'=>$skill_filter,'location'=>$location_filter,'sort'=>$sort])) ?>">×</a>
        </span>
        <?php endif; ?>
        <?php if ($skill_filter): ?>
        <span class="active-filter-chip">
            <i class="fas fa-tag" style="font-size:0.7rem;"></i>
            <?= htmlspecialchars($skill_filter) ?>
            <a href="?<?= http_build_query(array_filter(['search'=>$search,'location'=>$location_filter,'sort'=>$sort])) ?>">×</a>
        </span>
        <?php endif; ?>
        <?php if ($location_filter): ?>
        <span class="active-filter-chip">
            <i class="fas fa-map-marker-alt" style="font-size:0.7rem;"></i>
            <?= htmlspecialchars($location_filter) ?>
            <a href="?<?= http_build_query(array_filter(['search'=>$search,'skill'=>$skill_filter,'sort'=>$sort])) ?>">×</a>
        </span>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ── ERROR ── -->
    <?php if (isset($error)): ?>
    <div class="error-banner">
        <i class="fas fa-exclamation-triangle"></i>
        <?= htmlspecialchars($error) ?>
    </div>
    <?php endif; ?>

    <!-- ── CANDIDATES GRID / EMPTY ── -->
    <?php if (empty($candidates)): ?>
        <div class="empty-state">
            <div class="empty-icon"><i class="fas fa-user-slash"></i></div>
            <div class="empty-title">No candidates found</div>
            <p class="empty-desc">Try adjusting your filters or check back later when more job seekers have registered.</p>
        </div>
    <?php else: ?>
        <div class="candidates-grid" id="candidatesGrid">
            <?php foreach ($candidates as $i => $candidate):
                $initials   = strtoupper(substr($candidate['full_name'], 0, 1));
                $skillsList = !empty($candidate['skills'])
                    ? array_map('trim', explode(',', $candidate['skills']))
                    : [];
                $colors = avatarColor($candidate['full_name']);
                $delay  = min($i * 0.04, 0.5);
            ?>
            <div class="candidate-card" style="animation-delay:<?= $delay ?>s; position:relative;">

                <!-- joined badge -->
                <span class="joined-badge">
                    <i class="fas fa-calendar-alt" style="font-size:0.65rem;"></i>
                    <?= date('M Y', strtotime($candidate['created_at'])) ?>
                </span>

                <!-- header -->
                <div class="candidate-header">
                    <div class="candidate-avatar"
                         style="background:<?= $colors['bg'] ?>;color:<?= $colors['color'] ?>;">
                        <?= htmlspecialchars($initials) ?>
                    </div>
                    <div class="candidate-info">
                        <div class="candidate-name"><?= htmlspecialchars($candidate['full_name']) ?></div>
                        <div class="candidate-email"><?= htmlspecialchars($candidate['email']) ?></div>
                        <div class="candidate-meta">
                            <?php if ($candidate['location']): ?>
                            <div class="candidate-meta-item">
                                <i class="fas fa-map-marker-alt"></i>
                                <?= htmlspecialchars($candidate['location']) ?>
                            </div>
                            <?php endif; ?>
                            <?php if ((int)$candidate['experience_years'] > 0): ?>
                            <div class="candidate-meta-item">
                                <i class="fas fa-briefcase"></i>
                                <?= (int)$candidate['experience_years'] ?> yr<?= $candidate['experience_years'] > 1 ? 's' : '' ?> experience
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- skills -->
                <div class="skills-area">
                    <?php if (!empty($skillsList)): ?>
                    <div class="skills-list">
                        <?php foreach (array_slice($skillsList, 0, 4) as $skill): ?>
                            <span class="skill-chip"><?= htmlspecialchars($skill) ?></span>
                        <?php endforeach; ?>
                        <?php if (count($skillsList) > 4): ?>
                            <span class="skill-chip more">+<?= count($skillsList) - 4 ?> more</span>
                        <?php endif; ?>
                    </div>
                    <?php else: ?>
                        <p style="font-size:0.78rem;color:var(--ink-muted);margin-top:8px;">No skills listed</p>
                    <?php endif; ?>
                </div>

               
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</main>

<footer class="site-footer">
    &copy; <?= date('Y') ?> JobPortal. All rights reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* Submit form on Enter in any text input */
document.querySelectorAll('#filterForm input[type="text"]').forEach(el => {
    el.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); document.getElementById('filterForm').submit(); }
    });
});
</script>

</body>
</html>