<?php
// applications.php - My Applications (Job Seeker Only)
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1); // Set to 0 in production

// 🔐 Access Control: Only job seekers can view their applications
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'job_seeker') {
    header("Location: login.php?access_denied=1");
    exit;
}

// 🔑 Database Config
define('DB_HOST', 'localhost');
define('DB_NAME', 'job_portal');
define('DB_USER', 'root');
define('DB_PASS', '');

$user_id = $_SESSION['user_id'];
$status_filter = $_GET['status'] ?? '';
$valid_statuses = ['pending', 'reviewed', 'shortlisted', 'rejected', 'hired'];

$whereClause = "a.user_id = ?";
$params = [$user_id];

if (!empty($status_filter) && in_array($status_filter, $valid_statuses)) {
    $whereClause .= " AND a.status = ?";
    $params[] = $status_filter;
}

$apps = [];
$error = '';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $sql = "SELECT a.*, j.title as job_title, j.company_name, j.location, j.job_type, j.application_deadline,
                   u.full_name as employer_name
            FROM applications a
            JOIN jobs j ON a.job_id = j.id
            LEFT JOIN users u ON j.employer_id = u.id
            WHERE $whereClause
            ORDER BY a.applied_at DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error = "Failed to load applications. Please try again later.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications | JobPortal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8f9fa; }
        .app-card { border-left: 4px solid #0d6efd; border-radius: 12px; margin-bottom: 15px; }
        .status-badge { font-size: 0.8rem; padding: 5px 12px; border-radius: 20px; font-weight: 500; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-reviewed { background: #cff4fc; color: #055160; }
        .status-shortlisted { background: #d1e7dd; color: #0f5132; }
        .status-rejected { background: #f8d7da; color: #842029; }
        .status-hired { background: #cfe2ff; color: #084298; }
        .resume-link { text-decoration: none; color: #0d6efd; }
        .resume-link:hover { text-decoration: underline; }
        .cover-letter-preview { background: #f8f9fa; padding: 15px; border-radius: 8px; font-size: 0.9rem; white-space: pre-wrap; max-height: 200px; overflow-y: auto; }
        .empty-state { text-align: center; padding: 60px 20px; color: #6c757d; }
        .empty-state i { font-size: 3rem; margin-bottom: 15px; opacity: 0.5; }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<main class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2 class="mb-0"><i class="fas fa-paper-plane me-2"></i>My Applications</h2>
            <p class="text-muted mb-0">Track your submitted job applications</p>
        </div>
        <a href="jobs.php" class="btn btn-outline-primary">
            <i class="fas fa-search me-1"></i>Browse More Jobs
        </a>
    </div>

    <!-- 🔍 Status Filter -->
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body py-3">
            <form method="GET" class="d-flex align-items-center gap-3 flex-wrap">
                <label class="fw-semibold mb-0">Filter by Status:</label>
                <select name="status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                    <option value="">All Applications</option>
                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                    <option value="reviewed" <?= $status_filter === 'reviewed' ? 'selected' : '' ?>>👀 Reviewed</option>
                    <option value="shortlisted" <?= $status_filter === 'shortlisted' ? 'selected' : '' ?>>✅ Shortlisted</option>
                    <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>❌ Rejected</option>
                    <option value="hired" <?= $status_filter === 'hired' ? 'selected' : '' ?>>🎉 Hired</option>
                </select>
                <?php if ($status_filter): ?>
                <a href="applications.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-times me-1"></i>Clear</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (empty($apps)): ?>
        <div class="empty-state">
            <i class="fas fa-folder-open"></i>
            <h5>No applications found</h5>
            <p class="mb-3">You haven't applied to any jobs yet. Start exploring opportunities!</p>
            <a href="jobs.php" class="btn btn-primary"><i class="fas fa-search me-1"></i>Find Jobs</a>
        </div>
    <?php else: ?>
        <?php foreach ($apps as $app): 
            $statusClass = match($app['status']) {
                'pending' => 'status-pending',
                'reviewed' => 'status-reviewed',
                'shortlisted' => 'status-shortlisted',
                'rejected' => 'status-rejected',
                'hired' => 'status-hired',
                default => 'status-pending'
            };
            $appliedDate = date('M j, Y', strtotime($app['applied_at']));
            $resumePath = $app['resume_path'] ?? '';
            $resumeExists = !empty($resumePath) && file_exists(__DIR__ . '/' . $resumePath);
            $resumeName = $resumeExists ? basename($resumePath) : '';
        ?>
        <div class="card app-card shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                            <h5 class="mb-0 fw-semibold"><?= htmlspecialchars($app['job_title']) ?></h5>
                            <span class="status-badge <?= $statusClass ?>"><?= ucfirst($app['status']) ?></span>
                        </div>
                        <p class="text-muted mb-2">
                            <i class="fas fa-building me-1"></i><?= htmlspecialchars($app['company_name']) ?>
                            <span class="mx-2">•</span>
                            <i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($app['location']) ?>
                            <span class="mx-2">•</span>
                            <i class="fas fa-briefcase me-1"></i><?= ucfirst(str_replace('-', ' ', $app['job_type'])) ?>
                        </p>
                        <div class="small text-muted mb-2">
                            <i class="fas fa-calendar-check me-1"></i>Applied: <?= $appliedDate ?>
                            <?php if ($app['application_deadline']): ?>
                            <span class="ms-2"><i class="fas fa-hourglass-end me-1"></i>Deadline: <?= date('M j, Y', strtotime($app['application_deadline'])) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($resumeExists): ?>
                        <div class="mb-2">
                            <a href="<?= htmlspecialchars($resumePath) ?>" download class="resume-link">
                                <i class="fas fa-file-pdf me-1"></i>Download Resume (<?= htmlspecialchars($resumeName) ?>)
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <?php if (!empty($app['cover_letter'])): ?>
                        <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#coverLetterModal" 
                                data-cover="<?= htmlspecialchars($app['cover_letter'], ENT_QUOTES) ?>"
                                data-job="<?= htmlspecialchars($app['job_title']) ?>">
                            <i class="fas fa-envelope-open-text me-1"></i>View Cover Letter
                        </button>
                        <?php endif; ?>
                        <a href="jobs.php#job-<?= $app['job_id'] ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-eye me-1"></i>View Job
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<!-- 📝 Cover Letter Modal -->
<div class="modal fade" id="coverLetterModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Cover Letter for <span id="modalJobTitle"></span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="cover-letter-preview" id="modalCoverText"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('coverLetterModal');
    modal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const job = button.getAttribute('data-job');
        const cover = button.getAttribute('data-cover');
        document.getElementById('modalJobTitle').textContent = job;
        document.getElementById('modalCoverText').textContent = cover;
    });
});
</script>
</body>
</html>