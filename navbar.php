<?php
// navbar.php - Role-Indicated Navigation with Profile Link on Name Click
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']);
$userType = $_SESSION['user_type'] ?? '';
$userName = $_SESSION['user_name'] ?? '';

// 🎯 Role display labels
$roleLabels = [
    'job_seeker' => 'Job Seeker',
    'employer' => 'Employer',
    'admin' => 'Administrator'
];
$userRoleLabel = $roleLabels[$userType] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Job Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --nav-bg: #0a0f1e;
            --nav-border: rgba(255,255,255,0.06);
            --accent: #4f8ef7;
            --accent-glow: rgba(79,142,247,0.25);
            --accent-warm: #f7b24f;
            --text-primary: #f0f4ff;
            --text-muted: #8892aa;
            --glass: rgba(255,255,255,0.04);
            --glass-border: rgba(255,255,255,0.08);
            --danger: #ff5566;
            --success: #3dd68c;
            --radius: 10px;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f0f4f8;
        }

        /* ─── NAVBAR BASE ─── */
        .navbar {
            background: var(--nav-bg) !important;
            border-bottom: 1px solid var(--nav-border);
            padding: 0;
            height: 64px;
            position: sticky;
            top: 0;
            z-index: 1030;
            backdrop-filter: blur(12px);
            box-shadow: 0 4px 32px rgba(0,0,0,0.35);
        }

        .navbar > .container {
            height: 100%;
            display: flex;
            align-items: center;
        }

        /* ─── BRAND ─── */
        .navbar-brand {
            font-family: 'Syne', sans-serif;
            font-weight: 800;
            font-size: 1.3rem;
            letter-spacing: -0.02em;
            color: var(--text-primary) !important;
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            padding: 0;
            margin-right: 2.5rem;
        }

        .brand-icon {
            width: 34px;
            height: 34px;
            background: linear-gradient(135deg, var(--accent) 0%, #7b5ef8 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            color: white;
            flex-shrink: 0;
            box-shadow: 0 2px 10px var(--accent-glow);
        }

        .brand-text span {
            display: block;
            line-height: 1;
        }

        .brand-text .brand-sub {
            font-size: 0.6rem;
            font-family: 'DM Sans', sans-serif;
            font-weight: 300;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-top: 2px;
        }

        /* ─── NAV LINKS ─── */
        .navbar-nav .nav-item {
            display: flex;
            align-items: center;
        }

        .navbar-nav .nav-link {
            font-family: 'DM Sans', sans-serif;
            font-weight: 500;
            font-size: 0.875rem;
            color: var(--text-muted) !important;
            padding: 6px 14px !important;
            border-radius: var(--radius);
            transition: all 0.18s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            letter-spacing: 0.01em;
        }

        .navbar-nav .nav-link i {
            font-size: 0.8rem;
            opacity: 0.7;
        }

        .navbar-nav .nav-link:hover {
            color: var(--text-primary) !important;
            background: var(--glass);
        }

        /* Active state */
        .navbar-nav .nav-link.active {
            color: var(--accent) !important;
        }

        /* ─── POST JOB BUTTON ─── */
        .btn-post-job {
            background: linear-gradient(135deg, var(--accent-warm), #f77b4f) !important;
            color: #0a0f1e !important;
            font-weight: 700 !important;
            font-size: 0.82rem !important;
            padding: 7px 16px !important;
            border-radius: 8px !important;
            letter-spacing: 0.02em;
            box-shadow: 0 2px 12px rgba(247,178,79,0.3);
            transition: all 0.2s ease !important;
        }

        .btn-post-job:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 20px rgba(247,178,79,0.45) !important;
            color: #0a0f1e !important;
            background: linear-gradient(135deg, #ffc45e, #f88a60) !important;
        }

        /* ─── DIVIDER ─── */
        .nav-divider {
            width: 1px;
            height: 20px;
            background: var(--nav-border);
            margin: 0 12px;
        }

        /* ─── USER AREA ─── */
        .user-area {
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* ─── PROFILE LINK ─── */
        .profile-link {
            color: var(--text-primary) !important;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 5px 10px;
            border-radius: var(--radius);
            transition: background 0.18s;
        }

        .profile-link:hover {
            background: var(--glass);
            color: var(--text-primary) !important;
        }

        .avatar-circle {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent) 0%, #7b5ef8 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Syne', sans-serif;
            font-weight: 700;
            font-size: 0.8rem;
            color: white;
            flex-shrink: 0;
            letter-spacing: 0.03em;
            box-shadow: 0 2px 8px var(--accent-glow);
        }

        .user-name {
            font-family: 'DM Sans', sans-serif;
            font-weight: 600;
            font-size: 0.875rem;
            color: var(--text-primary);
            line-height: 1.2;
        }

        /* ─── ROLE BADGE ─── */
        .user-role-badge {
            font-size: 0.65rem;
            font-weight: 500;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 1px 7px;
            border-radius: 20px;
            display: inline-block;
            margin-top: 2px;
            line-height: 1.5;
        }

        .role-job_seeker { background: rgba(79,142,247,0.15); color: var(--accent); border: 1px solid rgba(79,142,247,0.25); }
        .role-employer   { background: rgba(247,178,79,0.15); color: var(--accent-warm); border: 1px solid rgba(247,178,79,0.25); }
        .role-admin      { background: rgba(61,214,140,0.12); color: var(--success); border: 1px solid rgba(61,214,140,0.25); }

        /* ─── DROPDOWN TOGGLE CARET ─── */
        .dropdown-toggle-caret {
            color: var(--text-muted) !important;
            padding: 4px 8px !important;
            border-radius: 6px;
            transition: all 0.15s;
            font-size: 0.75rem;
        }

        .dropdown-toggle-caret:hover {
            color: var(--text-primary) !important;
            background: var(--glass);
        }

        /* ─── DROPDOWN MENU ─── */
        .dropdown-menu {
            background: #141929;
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 6px;
            min-width: 210px;
            margin-top: 8px !important;
            box-shadow: 0 16px 48px rgba(0,0,0,0.5);
        }

        .dropdown-item {
            font-size: 0.875rem;
            color: var(--text-muted);
            padding: 8px 12px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.15s;
            font-family: 'DM Sans', sans-serif;
        }

        .dropdown-item i {
            width: 16px;
            font-size: 0.8rem;
            opacity: 0.7;
            text-align: center;
        }

        .dropdown-item:hover {
            background: var(--glass);
            color: var(--text-primary);
        }

        .dropdown-item.text-danger {
            color: var(--danger) !important;
        }

        .dropdown-item.text-danger:hover {
            background: rgba(255,85,102,0.1);
        }

        .dropdown-divider {
            border-color: var(--glass-border);
            margin: 4px 0;
        }

        /* Dropdown header (mobile) */
        .dropdown-header-block {
            padding: 10px 12px 8px;
            border-bottom: 1px solid var(--glass-border);
            margin-bottom: 4px;
        }

        .dropdown-role-label {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 2px;
        }

        /* ─── LOGOUT BUTTON ─── */
        .btn-logout {
            display: flex;
            align-items: center;
            gap: 6px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--text-muted) !important;
            background: transparent;
            border: 1px solid var(--glass-border);
            padding: 6px 14px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.18s;
            white-space: nowrap;
            letter-spacing: 0.01em;
        }

        .btn-logout:hover {
            color: var(--danger) !important;
            border-color: rgba(255,85,102,0.35);
            background: rgba(255,85,102,0.07);
        }

        .btn-logout i { font-size: 0.8rem; }

        /* ─── AUTH BUTTONS (GUEST) ─── */
        .btn-login {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-muted) !important;
            padding: 6px 16px;
            border-radius: 8px;
            transition: all 0.18s;
        }

        .btn-login:hover {
            color: var(--text-primary) !important;
            background: var(--glass);
        }

        .btn-register {
            font-size: 0.875rem;
            font-weight: 600;
            color: white !important;
            background: var(--accent);
            padding: 6px 18px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.18s;
            box-shadow: 0 2px 10px var(--accent-glow);
        }

        .btn-register:hover {
            background: #6aa0f9;
            color: white !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 16px var(--accent-glow);
        }

        /* ─── MOBILE TOGGLER ─── */
        .navbar-toggler {
            border: 1px solid var(--glass-border) !important;
            padding: 6px 10px;
            border-radius: 8px;
        }

        .navbar-toggler:focus { box-shadow: none !important; }

        .navbar-toggler-icon {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(170,180,200,0.9)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e") !important;
        }

        /* ─── MOBILE COLLAPSE ─── */
        @media (max-width: 991px) {
            .navbar {
                height: auto;
                min-height: 58px;
            }

            .navbar-collapse {
                background: #0d1222;
                border-top: 1px solid var(--nav-border);
                padding: 12px 0 16px;
                margin-top: 0;
            }

            .navbar-nav .nav-link {
                padding: 10px 16px !important;
                border-radius: 8px;
                margin: 2px 0;
            }

            .btn-post-job {
                margin: 4px 0 !important;
            }

            .user-area {
                flex-wrap: wrap;
                padding: 8px 0;
            }

            .btn-logout {
                width: 100%;
                justify-content: center;
                margin-top: 6px;
            }

            .profile-link {
                padding: 8px 0;
            }

            .nav-divider { display: none; }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <!-- Logo -->
        <a class="navbar-brand" href="index.php">
            <div class="brand-icon"><i class="fas fa-briefcase"></i></div>
            <div class="brand-text">
                <span>JobPortal</span>
                <span class="brand-sub">Find your future</span>
            </div>
        </a>

        <!-- Mobile Toggle -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Nav Links -->
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">

                <!-- ✅ HOME (Always Visible) -->
                <li class="nav-item">
                    <a class="nav-link" href="index.php"><i class="fas fa-home me-1"></i>Home</a>
                </li>

                <!-- 👤 JOB SEEKER MENU -->
                <?php if ($isLoggedIn && $userType === 'job_seeker'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="jobs.php"><i class="fas fa-search me-1"></i>Browse Jobs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="applications.php"><i class="fas fa-paper-plane me-1"></i>My Applications</a>
                    </li>

                <!-- 💼 EMPLOYER MENU -->
                <?php elseif ($isLoggedIn && $userType === 'employer'): ?>
                    <li class="nav-item">
                        <a class="nav-link btn-post-job px-3 rounded" href="post-job.php">
                            <i class="fas fa-plus me-1"></i>Post a Job
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my-jobs.php"><i class="fas fa-list me-1"></i>My Jobs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="candidates.php"><i class="fas fa-users me-1"></i>Candidates</a>
                    </li>
                <?php endif; ?>

            </ul>

            <!-- 🔐 RIGHT SIDE: User Menu + Role + LOGOUT BUTTON -->
            <ul class="navbar-nav align-items-center">
                <?php if ($isLoggedIn): ?>
                    
                    <!-- 👤 User Area: Name/Avatar CLICK → profile.php | Caret CLICK → Dropdown -->
                    <li class="nav-item dropdown me-2">
                        <div class="d-flex align-items-center user-area">
                            <!-- ✅ CLICKABLE PROFILE LINK (Name + Avatar) -->
                            <a href="profile.php" class="profile-link" title="View Profile">
                                <div class="avatar-circle">
                                    <?php echo strtoupper(substr($userName, 0, 2)); ?>
                                </div>
                                <div class="d-flex flex-column d-none d-lg-flex">
                                    <span class="user-name"><?php echo htmlspecialchars($userName); ?></span>
                                    <?php if ($userRoleLabel): ?>
                                    <span class="user-role-badge role-<?php echo htmlspecialchars($userType); ?>">
                                        <?php echo htmlspecialchars($userRoleLabel); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </a>
                            
                            <!-- ✅ DROPDOWN TOGGLE (Caret only) -->
                            <a class="nav-link dropdown-toggle-caret px-2" href="#" 
                               role="button" data-bs-toggle="dropdown" aria-expanded="false"
                               title="Menu">
                                <i class="fas fa-caret-down"></i>
                            </a>
                        </div>
                        
                        <!-- Dropdown Menu -->
                        <ul class="dropdown-menu dropdown-menu-end mt-2">
                            <!-- Role shown inside dropdown (mobile friendly) -->
                            <li class="d-lg-none">
                                <div class="dropdown-header-block">
                                    <small class="text-muted d-block" style="font-size:0.7rem;text-transform:uppercase;letter-spacing:0.08em;">Signed in as</small>
                                    <strong style="color:var(--text-primary);font-size:0.9rem;"><?php echo htmlspecialchars($userName); ?></strong>
                                    <?php if ($userRoleLabel): ?>
                                    <div class="dropdown-role-label"><?php echo htmlspecialchars($userRoleLabel); ?></div>
                                    <?php endif; ?>
                                </div>
                            </li>
                            
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user"></i>Profile
                            </a></li>
                            <li><a class="dropdown-item" href="settings.php">
                                <i class="fas fa-cog"></i>Settings
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i>Logout
                            </a></li>
                        </ul>
                    </li>
                    
                    <!-- 🔴 STANDALONE LOGOUT BUTTON (Visible for ALL logged-in users) -->
                    <li class="nav-item">
                        <a href="logout.php" class="btn-logout" title="Logout">
                            <i class="fas fa-sign-out-alt"></i><span class="d-none d-lg-inline">Logout</span>
                        </a>
                    </li>
                    
                <?php else: ?>
                    <!-- Guest View -->
                    <li class="nav-item">
                        <a class="nav-link btn-login" href="login.php"><i class="fas fa-sign-in-alt me-1"></i>Login</a>
                    </li>
                    <li class="nav-item ms-2">
                        <a class="btn-register" href="register.php"><i class="fas fa-user-plus me-1"></i>Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>