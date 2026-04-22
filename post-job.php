<?php
// post-job.php - Post a New Job (Employer Only)
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 🔐 Access Control: Only employers can post jobs
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'employer') {
    header("Location: login.php?access_denied=1");
    exit;
}

// 🔑 Database Config
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

$errors = [];
$success = '';
$form = $_POST ?? [];

// 🔄 Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 📥 Sanitize & Validate Inputs
    $title = trim($form['title'] ?? '');
    $company_name = trim($form['company_name'] ?? '');
    $location = trim($form['location'] ?? '');
    $job_type = $form['job_type'] ?? 'full-time';
    $experience_level = $form['experience_level'] ?? 'mid';
    $salary_min = !empty($form['salary_min']) ? floatval($form['salary_min']) : null;
    $salary_max = !empty($form['salary_max']) ? floatval($form['salary_max']) : null;
    $salary_currency = $form['salary_currency'] ?? 'USD';
    $description = trim($form['description'] ?? '');
    $requirements = trim($form['requirements'] ?? '');
    $benefits = trim($form['benefits'] ?? '');
    $application_deadline = !empty($form['application_deadline']) ? $form['application_deadline'] : null;
    $skills_input = trim($form['skills'] ?? '');
    
    // ✅ Validation Rules
    if (empty($title)) $errors[] = "Job title is required.";
    if (empty($company_name)) $errors[] = "Company name is required.";
    if (empty($location)) $errors[] = "Location is required.";
    if (empty($description) || strlen($description) < 50) $errors[] = "Description must be at least 50 characters.";
    if ($salary_min !== null && $salary_max !== null && $salary_min > $salary_max) {
        $errors[] = "Minimum salary cannot be greater than maximum salary.";
    }
    if ($application_deadline && strtotime($application_deadline) < time()) {
        $errors[] = "Application deadline cannot be in the past.";
    }
    
    // 🚀 If no errors, insert into database
    if (empty($errors)) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER, DB_PASS
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Start transaction
            $pdo->beginTransaction();
            
            // 📝 Insert job
            $stmt = $pdo->prepare("
                INSERT INTO jobs (
                    employer_id, title, company_name, location, job_type, experience_level,
                    salary_min, salary_max, salary_currency, description, requirements,
                    benefits, application_deadline, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
            ");
            $stmt->execute([
                $_SESSION['user_id'], $title, $company_name, $location, $job_type, $experience_level,
                $salary_min, $salary_max, $salary_currency, $description, $requirements,
                $benefits, $application_deadline
            ]);
            
            $job_id = $pdo->lastInsertId();
            
            // 🏷️ Insert skills (comma-separated)
            if (!empty($skills_input)) {
                $skills = array_map('trim', array_filter(explode(',', $skills_input)));
                $skillStmt = $pdo->prepare("INSERT INTO job_skills (job_id, skill_name) VALUES (?, ?)");
                foreach ($skills as $skill) {
                    if (!empty($skill)) {
                        $skillStmt->execute([$job_id, strtolower($skill)]);
                    }
                }
            }
            
            $pdo->commit();
            
            // ✅ Success: Redirect to my-jobs.php with success message
            header("Location: my-jobs.php?posted=1&job_id=" . $job_id);
            exit;
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Failed to post job. Please try again.";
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
    <title>Post a Job | JobPortal</title>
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
            --danger: #dc2626;
            --danger-light: #fee2e2;
            --warning: #d97706;
            --border: #e2e5ed;
            --radius: 14px;
            --radius-sm: 8px;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.06), 0 1px 2px rgba(0,0,0,0.04);
            --shadow-md: 0 4px 16px rgba(0,0,0,0.08), 0 2px 6px rgba(0,0,0,0.05);
            --shadow-lg: 0 12px 40px rgba(0,0,0,0.1), 0 4px 12px rgba(0,0,0,0.06);
            --transition: 0.2s cubic-bezier(0.4,0,0.2,1);
        }

        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: var(--surface-2);
            font-family: 'DM Sans', sans-serif;
            color: var(--ink);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* ── PAGE HEADER BAR ── */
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
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 18px;
            border-radius: var(--radius-sm);
            border: 1.5px solid var(--border);
            background: var(--surface);
            color: var(--ink-soft);
            font-size: 0.85rem;
            font-weight: 500;
            text-decoration: none;
            transition: all var(--transition);
        }
        .btn-back:hover {
            border-color: var(--accent);
            color: var(--accent);
            background: var(--accent-light);
        }

        /* ── PROGRESS TRACKER ── */
        .progress-track {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 0;
        }
        .progress-steps {
            display: flex;
            list-style: none;
            overflow-x: auto;
            scrollbar-width: none;
        }
        .progress-steps::-webkit-scrollbar { display: none; }
        .step-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px 20px 14px 0;
            cursor: pointer;
            transition: all var(--transition);
            white-space: nowrap;
            position: relative;
        }
        .step-item:first-child { padding-left: 0; }
        .step-item + .step-item::before {
            content: '';
            width: 24px;
            height: 1px;
            background: var(--border);
            margin-right: 10px;
            flex-shrink: 0;
        }
        .step-num {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            background: var(--surface-3);
            color: var(--ink-muted);
            border: 2px solid var(--border);
            transition: all var(--transition);
            flex-shrink: 0;
        }
        .step-label {
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--ink-muted);
            transition: color var(--transition);
        }
        .step-item.active .step-num {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
            box-shadow: 0 3px 10px rgba(37,99,235,0.4);
        }
        .step-item.active .step-label { color: var(--accent); font-weight: 600; }
        .step-item.done .step-num {
            background: var(--success);
            border-color: var(--success);
            color: #fff;
        }
        .step-item.done .step-label { color: var(--success); }

        /* ── MAIN LAYOUT ── */
        .main-layout {
            max-width: 960px;
            margin: 0 auto;
            padding: 32px 16px 60px;
            display: flex;
            flex-direction: column;
            gap: 0;
        }

        /* ── ERROR ALERT ── */
        .error-alert {
            background: var(--danger-light);
            border: 1.5px solid #fca5a5;
            border-radius: var(--radius);
            padding: 16px 20px;
            margin-bottom: 24px;
            display: flex;
            gap: 12px;
            align-items: flex-start;
            animation: slideDown 0.3s ease;
        }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .error-alert-icon {
            width: 32px;
            height: 32px;
            background: var(--danger);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 0.85rem;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .error-alert-title {
            font-weight: 600;
            color: var(--danger);
            font-size: 0.9rem;
            margin-bottom: 6px;
        }
        .error-alert ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .error-alert ul li {
            font-size: 0.85rem;
            color: #991b1b;
            padding: 2px 0;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .error-alert ul li::before {
            content: '→';
            font-weight: 700;
        }

        /* ── FORM CARD ── */
        .form-card {
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            animation: fadeUp 0.4s ease both;
        }
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ── SECTION ── */
        .form-section {
            padding: 28px 32px;
            border-bottom: 1px solid var(--border);
        }
        .form-section:last-of-type { border-bottom: none; }
        .section-head {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 22px;
        }
        .section-icon {
            width: 36px;
            height: 36px;
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        .si-blue { background: var(--accent-light); color: var(--accent); }
        .si-green { background: #d1fae5; color: #065f46; }
        .si-amber { background: #fef3c7; color: #92400e; }
        .si-purple { background: #ede9fe; color: #5b21b6; }
        .section-title {
            font-family: 'Syne', sans-serif;
            font-size: 1rem;
            font-weight: 700;
            color: var(--ink);
        }
        .section-desc {
            font-size: 0.78rem;
            color: var(--ink-muted);
            margin-top: 1px;
        }

        /* ── FIELD GROUPS ── */
        .field-row {
            display: grid;
            gap: 18px;
        }
        .field-row.cols-2 { grid-template-columns: 1fr 1fr; }
        .field-row.cols-3 { grid-template-columns: 1fr 1fr 1fr; }
        .field-row.cols-1 { grid-template-columns: 1fr; }

        .field-group { display: flex; flex-direction: column; gap: 6px; }

        .field-label {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--ink-soft);
            letter-spacing: 0.01em;
        }
        .field-label .req {
            color: var(--danger);
            margin-left: 2px;
        }

        .form-control, .form-select {
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            color: var(--ink);
            background: var(--surface);
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            padding: 10px 14px;
            transition: all var(--transition);
            outline: none;
            width: 100%;
            -webkit-appearance: none;
        }
        .form-control::placeholder { color: #b0b4c1; }
        .form-control:hover, .form-select:hover { border-color: #b0b8d0; }
        .form-control:focus, .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px var(--accent-glow);
            background: var(--surface);
        }
        textarea.form-control {
            resize: none;
            min-height: 110px;
            line-height: 1.65;
        }
        .form-select {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%237c7f8e' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 36px;
            cursor: pointer;
        }

        .field-hint {
            font-size: 0.76rem;
            color: var(--ink-muted);
            line-height: 1.5;
        }

        /* ── SALARY ROW ── */
        .salary-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .salary-row .form-control { flex: 1; }
        .salary-sep {
            font-size: 0.8rem;
            color: var(--ink-muted);
            font-weight: 500;
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* ── SKILLS TAG PREVIEW ── */
        .skills-preview {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-top: 8px;
            min-height: 0;
        }
        .skill-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 11px;
            background: var(--accent-light);
            color: var(--accent);
            border-radius: 100px;
            font-size: 0.78rem;
            font-weight: 600;
            animation: popIn 0.18s ease;
        }
        @keyframes popIn {
            from { opacity: 0; transform: scale(0.8); }
            to { opacity: 1; transform: scale(1); }
        }

        /* ── CHARACTER COUNTER ── */
        .char-counter {
            font-size: 0.75rem;
            color: var(--ink-muted);
            text-align: right;
            margin-top: 4px;
        }
        .char-counter.warn { color: var(--warning); }
        .char-counter.ok { color: var(--success); }

        /* ── SUBMIT FOOTER ── */
        .form-footer {
            padding: 22px 32px;
            background: var(--surface-2);
            border-top: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .footer-note {
            font-size: 0.8rem;
            color: var(--ink-muted);
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .footer-note i { color: var(--success); }
        .footer-actions {
            display: flex;
            gap: 10px;
        }
        .btn-draft {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 20px;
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
        .btn-draft:hover {
            border-color: var(--ink-soft);
            background: var(--surface-3);
            color: var(--ink);
        }
        .btn-publish {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 28px;
            border-radius: var(--radius-sm);
            border: none;
            background: var(--accent);
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition);
            box-shadow: 0 4px 14px rgba(37,99,235,0.35);
            position: relative;
            overflow: hidden;
        }
        .btn-publish::before {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(255,255,255,0);
            transition: background var(--transition);
        }
        .btn-publish:hover {
            background: #1d4ed8;
            box-shadow: 0 6px 20px rgba(37,99,235,0.45);
            transform: translateY(-1px);
        }
        .btn-publish:hover::before { background: rgba(255,255,255,0.08); }
        .btn-publish:active { transform: translateY(0); }

        /* ── FOOTER ── */
        .site-footer {
            background: var(--ink);
            color: #9ca3af;
            text-align: center;
            padding: 18px;
            font-size: 0.8rem;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 768px) {
            .form-section { padding: 22px 18px; }
            .form-footer { padding: 18px; }
            .field-row.cols-2 { grid-template-columns: 1fr; }
            .field-row.cols-3 { grid-template-columns: 1fr 1fr; }
            .salary-row { flex-wrap: wrap; }
            .footer-note { display: none; }
        }
        @media (max-width: 480px) {
            .field-row.cols-3 { grid-template-columns: 1fr; }
            .footer-actions { width: 100%; }
            .btn-draft, .btn-publish { flex: 1; justify-content: center; }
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
                <div class="page-title">Post a New Job</div>
                <div class="page-subtitle">Attract top talent with a compelling listing</div>
            </div>
        </div>
        <a href="my-jobs.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> My Jobs
        </a>
    </div>
</div>

<!-- ── STEP TRACKER ── -->
<div class="progress-track">
    <div class="container">
        <ul class="progress-steps" id="stepTracker">
            <li class="step-item active" data-section="basics">
                <span class="step-num">1</span>
                <span class="step-label">Basic Info</span>
            </li>
            <li class="step-item" data-section="salary">
                <span class="step-num">2</span>
                <span class="step-label">Salary</span>
            </li>
            <li class="step-item" data-section="description">
                <span class="step-num">3</span>
                <span class="step-label">Description</span>
            </li>
            <li class="step-item" data-section="requirements">
                <span class="step-num">4</span>
                <span class="step-label">Requirements</span>
            </li>
        </ul>
    </div>
</div>

<main class="main-layout">

    <!-- Error Alert -->
    <?php if (!empty($errors)): ?>
    <div class="error-alert">
        <div class="error-alert-icon"><i class="fas fa-times"></i></div>
        <div>
            <div class="error-alert-title">Please fix the following errors before publishing:</div>
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php endif; ?>

    <form method="POST" action="" id="jobForm">
        <div class="form-card">

            <!-- ── SECTION 1: BASIC INFO ── -->
            <div class="form-section" id="section-basics">
                <div class="section-head">
                    <div class="section-icon si-blue"><i class="fas fa-layer-group"></i></div>
                    <div>
                        <div class="section-title">Basic Information</div>
                        <div class="section-desc">Core details about the position</div>
                    </div>
                </div>

                <div class="field-row cols-2" style="margin-bottom:18px;">
                    <div class="field-group">
                        <label class="field-label">Job Title <span class="req">*</span></label>
                        <input type="text" name="title" class="form-control"
                               placeholder="e.g., Senior Full Stack Developer"
                               value="<?= htmlspecialchars($form['title'] ?? '') ?>" required>
                    </div>
                    <div class="field-group">
                        <label class="field-label">Company Name <span class="req">*</span></label>
                        <input type="text" name="company_name" class="form-control"
                               placeholder="Your company name"
                               value="<?= htmlspecialchars($form['company_name'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="field-row cols-3">
                    <div class="field-group">
                        <label class="field-label">Location <span class="req">*</span></label>
                        <input type="text" name="location" class="form-control"
                               placeholder="e.g., New York, NY or Remote"
                               value="<?= htmlspecialchars($form['location'] ?? '') ?>" required>
                    </div>
                    <div class="field-group">
                        <label class="field-label">Job Type <span class="req">*</span></label>
                        <select name="job_type" class="form-select" required>
                            <option value="full-time" <?= ($form['job_type'] ?? '') === 'full-time' ? 'selected' : '' ?>>Full-time</option>
                            <option value="part-time" <?= ($form['job_type'] ?? '') === 'part-time' ? 'selected' : '' ?>>Part-time</option>
                            <option value="contract" <?= ($form['job_type'] ?? '') === 'contract' ? 'selected' : '' ?>>Contract</option>
                            <option value="internship" <?= ($form['job_type'] ?? '') === 'internship' ? 'selected' : '' ?>>Internship</option>
                            <option value="remote" <?= ($form['job_type'] ?? '') === 'remote' ? 'selected' : '' ?>>Remote</option>
                        </select>
                    </div>
                    <div class="field-group">
                        <label class="field-label">Experience Level <span class="req">*</span></label>
                        <select name="experience_level" class="form-select" required>
                            <option value="entry" <?= ($form['experience_level'] ?? '') === 'entry' ? 'selected' : '' ?>>Entry Level</option>
                            <option value="mid" <?= ($form['experience_level'] ?? '') === 'mid' ? 'selected' : '' ?>>Mid Level</option>
                            <option value="senior" <?= ($form['experience_level'] ?? '') === 'senior' ? 'selected' : '' ?>>Senior Level</option>
                            <option value="lead" <?= ($form['experience_level'] ?? '') === 'lead' ? 'selected' : '' ?>>Lead / Manager</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- ── SECTION 2: SALARY ── -->
            <div class="form-section" id="section-salary">
                <div class="section-head">
                    <div class="section-icon si-green"><i class="fas fa-coins"></i></div>
                    <div>
                        <div class="section-title">Salary & Compensation</div>
                        <div class="section-desc">Transparent pay attracts better candidates</div>
                    </div>
                </div>

                <div class="field-row cols-2">
                    <div class="field-group">
                        <label class="field-label">Salary Range <span style="font-weight:400;color:var(--ink-muted)">(optional)</span></label>
                        <div class="salary-row">
                            <input type="number" name="salary_min" class="form-control"
                                   placeholder="Min" min="0" step="1000"
                                   value="<?= htmlspecialchars($form['salary_min'] ?? '') ?>">
                            <span class="salary-sep">to</span>
                            <input type="number" name="salary_max" class="form-control"
                                   placeholder="Max" min="0" step="1000"
                                   value="<?= htmlspecialchars($form['salary_max'] ?? '') ?>">
                        </div>
                        <div class="field-hint">Leave blank to show "Competitive" or "Negotiable"</div>
                    </div>
                    <div class="field-row cols-2" style="align-self:start;">
                        <div class="field-group">
                            <label class="field-label">Currency</label>
                            <select name="salary_currency" class="form-select">
                                <option value="USD" <?= ($form['salary_currency'] ?? '') === 'USD' ? 'selected' : '' ?>>USD ($)</option>
                                <option value="EUR" <?= ($form['salary_currency'] ?? '') === 'EUR' ? 'selected' : '' ?>>EUR (€)</option>
                                <option value="GBP" <?= ($form['salary_currency'] ?? '') === 'GBP' ? 'selected' : '' ?>>GBP (£)</option>
                                <option value="INR" <?= ($form['salary_currency'] ?? '') === 'INR' ? 'selected' : '' ?>>INR (₹)</option>
                            </select>
                        </div>
                        <div class="field-group">
                            <label class="field-label">Deadline <span style="font-weight:400;color:var(--ink-muted)">(optional)</span></label>
                            <input type="date" name="application_deadline" class="form-control"
                                   value="<?= htmlspecialchars($form['application_deadline'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── SECTION 3: DESCRIPTION ── -->
            <div class="form-section" id="section-description">
                <div class="section-head">
                    <div class="section-icon si-amber"><i class="fas fa-align-left"></i></div>
                    <div>
                        <div class="section-title">Job Description</div>
                        <div class="section-desc">Sell the role — what makes it exciting?</div>
                    </div>
                </div>
                <div class="field-group">
                    <label class="field-label">Description <span class="req">*</span></label>
                    <textarea name="description" class="form-control" rows="6" id="descField"
                              placeholder="Describe the role, key responsibilities, what a typical day looks like, and why someone would love working here..."
                              required><?= htmlspecialchars($form['description'] ?? '') ?></textarea>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:6px;">
                        <span class="field-hint">Minimum 50 characters. Be specific and engaging.</span>
                        <span class="char-counter" id="descCount">0 chars</span>
                    </div>
                </div>
            </div>

            <!-- ── SECTION 4: REQUIREMENTS ── -->
            <div class="form-section" id="section-requirements" style="border-bottom:1px solid var(--border);">
                <div class="section-head">
                    <div class="section-icon si-purple"><i class="fas fa-star"></i></div>
                    <div>
                        <div class="section-title">Requirements & Benefits</div>
                        <div class="section-desc">What candidates need — and what they'll get</div>
                    </div>
                </div>

                <div class="field-row cols-2" style="margin-bottom:18px;">
                    <div class="field-group">
                        <label class="field-label">Requirements <span style="font-weight:400;color:var(--ink-muted)">(optional)</span></label>
                        <textarea name="requirements" class="form-control" rows="4"
                                  placeholder="• Required skills&#10;• Years of experience&#10;• Education or certifications"><?= htmlspecialchars($form['requirements'] ?? '') ?></textarea>
                    </div>
                    <div class="field-group">
                        <label class="field-label">Benefits <span style="font-weight:400;color:var(--ink-muted)">(optional)</span></label>
                        <textarea name="benefits" class="form-control" rows="4"
                                  placeholder="• Health insurance&#10;• Flexible / remote work&#10;• Learning & development budget"><?= htmlspecialchars($form['benefits'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="field-group">
                    <label class="field-label">Required Skills <span style="font-weight:400;color:var(--ink-muted)">(optional)</span></label>
                    <input type="text" name="skills" class="form-control" id="skillsInput"
                           placeholder="e.g., PHP, React, MySQL, Docker — separate with commas"
                           value="<?= htmlspecialchars($form['skills'] ?? '') ?>">
                    <div class="field-hint" style="margin-top:4px;">Helps match your listing with the right candidates</div>
                    <div class="skills-preview" id="skillsPreview"></div>
                </div>
            </div>

            <!-- ── FOOTER ── -->
            <div class="form-footer">
                <div class="footer-note">
                    <i class="fas fa-shield-alt"></i>
                    Your listing will be reviewed and go live immediately
                </div>
                <div class="footer-actions">
                    <button type="submit" name="save_draft" value="1" class="btn-draft">
                        <i class="fas fa-save"></i> Save as Draft
                    </button>
                    <button type="submit" class="btn-publish">
                        <i class="fas fa-paper-plane"></i> Publish Job
                    </button>
                </div>
            </div>

        </div>
    </form>
</main>

<footer class="site-footer">
    &copy; <?= date('Y') ?> JobPortal. All rights reserved.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ── SKILLS CHIP PREVIEW ── */
const skillsInput = document.getElementById('skillsInput');
const skillsPreview = document.getElementById('skillsPreview');
function renderSkills() {
    const val = skillsInput.value;
    const items = val.split(',').map(s => s.trim()).filter(Boolean);
    skillsPreview.innerHTML = items.map(s =>
        `<span class="skill-chip"><i class="fas fa-tag" style="font-size:0.65rem;opacity:0.7;"></i>${s}</span>`
    ).join('');
}
skillsInput.addEventListener('input', renderSkills);
renderSkills();

/* ── DESCRIPTION CHARACTER COUNTER ── */
const descField = document.getElementById('descField');
const descCount = document.getElementById('descCount');
function updateCount() {
    const len = descField.value.length;
    descCount.textContent = len + ' chars';
    descCount.className = 'char-counter' + (len >= 50 ? ' ok' : len > 30 ? ' warn' : '');
}
descField.addEventListener('input', updateCount);
updateCount();

/* ── AUTO-RESIZE TEXTAREAS ── */
document.querySelectorAll('textarea').forEach(el => {
    el.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });
});

/* ── STEP TRACKER (scroll-based) ── */
const sections = ['basics','salary','description','requirements'];
const stepItems = document.querySelectorAll('.step-item');
function getActiveSection() {
    let active = 0;
    sections.forEach((id, i) => {
        const el = document.getElementById('section-' + id);
        if (el) {
            const rect = el.getBoundingClientRect();
            if (rect.top <= 140) active = i;
        }
    });
    return active;
}
function updateSteps() {
    const active = getActiveSection();
    stepItems.forEach((item, i) => {
        item.classList.remove('active','done');
        if (i < active) item.classList.add('done');
        else if (i === active) item.classList.add('active');
    });
}
window.addEventListener('scroll', updateSteps, { passive: true });
stepItems.forEach((item, i) => {
    item.addEventListener('click', () => {
        const el = document.getElementById('section-' + sections[i]);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
});
</script>

</body>
</html>