<?php
// index.php - Job Portal Home Page
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

/*
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_type'] = 'job_seeker';
    $_SESSION['user_name'] = 'Test User';
}
*/
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JobPortal - Find Your Dream Job</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #07090f;
            --bg-2: #0d1120;
            --bg-3: #111827;
            --accent: #4f8ef7;
            --accent-glow: rgba(79,142,247,0.2);
            --accent-warm: #f7b24f;
            --accent-warm-glow: rgba(247,178,79,0.2);
            --success: #3dd68c;
            --text: #eef2ff;
            --text-muted: #7a849c;
            --border: rgba(255,255,255,0.07);
            --card-bg: rgba(255,255,255,0.03);
            --radius: 14px;
            --radius-lg: 24px;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        html { scroll-behavior: smooth; }
        body { font-family: 'DM Sans', sans-serif; background: var(--bg); color: var(--text); overflow-x: hidden; }

        /* ─ Shared ─ */
        .section-label {
            display: inline-flex; align-items: center; gap: 8px;
            font-size: 0.72rem; font-weight: 600; letter-spacing: 0.14em; text-transform: uppercase;
            color: var(--accent); background: rgba(79,142,247,0.1); border: 1px solid rgba(79,142,247,0.2);
            padding: 5px 14px; border-radius: 20px; margin-bottom: 18px;
        }
        .section-label.warm { color: var(--accent-warm); background: rgba(247,178,79,0.1); border-color: rgba(247,178,79,0.2); }
        .section-label.green { color: var(--success); background: rgba(61,214,140,0.1); border-color: rgba(61,214,140,0.2); }
        .section-title {
            font-family: 'Syne', sans-serif; font-weight: 800;
            font-size: clamp(2rem, 5vw, 3.2rem); line-height: 1.1; letter-spacing: -0.03em; color: var(--text);
        }
        .section-title em {
            font-style: normal;
            background: linear-gradient(90deg, var(--accent), #a78bfa);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
        }
        .section-title .warm-em {
            background: linear-gradient(90deg, var(--accent-warm), #f97316);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
        }
        .section-body { font-size: 1.05rem; color: var(--text-muted); line-height: 1.75; max-width: 540px; }

        /* ─ HERO ─ */
        .hero {
            position: relative; min-height: 92vh; display: flex; align-items: center;
            overflow: hidden; padding: 100px 0 80px;
        }
        .hero::before {
            content: ''; position: absolute; width: 700px; height: 700px;
            background: radial-gradient(circle, rgba(79,142,247,0.12) 0%, transparent 65%);
            top: -150px; left: -200px; pointer-events: none;
        }
        .hero::after {
            content: ''; position: absolute; width: 500px; height: 500px;
            background: radial-gradient(circle, rgba(123,94,248,0.1) 0%, transparent 65%);
            bottom: -100px; right: -100px; pointer-events: none;
        }
        .hero-grid {
            position: absolute; inset: 0;
            background-image: linear-gradient(var(--border) 1px, transparent 1px), linear-gradient(90deg, var(--border) 1px, transparent 1px);
            background-size: 64px 64px;
            mask-image: radial-gradient(ellipse 80% 60% at 50% 0%, black 30%, transparent 100%);
            opacity: 0.4;
        }
        .hero-content { position: relative; z-index: 2; }
        .hero-eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            background: rgba(79,142,247,0.08); border: 1px solid rgba(79,142,247,0.18);
            padding: 6px 16px; border-radius: 30px; font-size: 0.82rem; font-weight: 500;
            color: var(--accent); margin-bottom: 24px; animation: fadeSlideDown 0.6s ease both;
        }
        .hero-eyebrow .dot {
            width: 6px; height: 6px; border-radius: 50%; background: var(--success); animation: pulse 2s infinite;
        }
        @keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.4)} }
        .hero-title {
            font-family: 'Syne', sans-serif; font-size: clamp(2.8rem, 7vw, 5rem);
            font-weight: 800; line-height: 1.05; letter-spacing: -0.04em; color: var(--text);
            margin-bottom: 24px; animation: fadeSlideDown 0.6s 0.1s ease both;
        }
        .hero-title .line2 {
            display: block;
            background: linear-gradient(100deg, var(--accent) 0%, #a78bfa 60%, var(--accent-warm) 100%);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
        }
        .hero-subtitle {
            font-size: 1.1rem; color: var(--text-muted); line-height: 1.7;
            max-width: 500px; margin-bottom: 36px; animation: fadeSlideDown 0.6s 0.2s ease both;
        }
        .search-bar {
            display: flex; background: rgba(255,255,255,0.05); border: 1px solid var(--border);
            border-radius: var(--radius); overflow: hidden; max-width: 580px;
            margin-bottom: 20px; transition: border-color .2s, box-shadow .2s;
            animation: fadeSlideDown 0.6s 0.3s ease both;
        }
        .search-bar:focus-within { border-color: rgba(79,142,247,0.4); box-shadow: 0 0 0 3px var(--accent-glow); }
        .search-bar .search-icon { display: flex; align-items: center; padding: 0 16px; color: var(--text-muted); font-size: .9rem; flex-shrink: 0; }
        .search-bar input { flex: 1; background: transparent; border: none; outline: none; color: var(--text); font-family: 'DM Sans', sans-serif; font-size: .95rem; padding: 14px 0; }
        .search-bar input::placeholder { color: var(--text-muted); }
        .search-bar .sep { width: 1px; background: var(--border); margin: 10px 0; flex-shrink: 0; }
        .search-bar .loc-input { width: 160px; padding-left: 14px; flex-shrink: 0; }
        .search-bar .btn-search {
            background: var(--accent); border: none; color: white; font-family: 'DM Sans', sans-serif;
            font-weight: 600; font-size: .875rem; padding: 0 22px; cursor: pointer;
            transition: background .2s; display: flex; align-items: center; gap: 6px; flex-shrink: 0;
        }
        .search-bar .btn-search:hover { background: #6aa0f9; }
        .hero-tags { display: flex; gap: 8px; flex-wrap: wrap; animation: fadeSlideDown 0.6s 0.4s ease both; }
        .hero-tag {
            font-size: .78rem; color: var(--text-muted); background: var(--card-bg);
            border: 1px solid var(--border); padding: 5px 12px; border-radius: 20px;
            cursor: pointer; transition: all .15s; text-decoration: none;
        }
        .hero-tag:hover { color: var(--accent); border-color: rgba(79,142,247,0.3); background: var(--accent-glow); }
        .hero-visual { position: relative; animation: fadeSlideUp 0.8s 0.2s ease both; }
        .hero-card { background: var(--bg-2); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; }
        .hero-card-header { display: flex; align-items: center; gap: 12px; margin-bottom: 16px; }
        .company-logo { width: 40px; height: 40px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
        .job-list-item {
            display: flex; align-items: center; gap: 12px; padding: 12px;
            border-radius: 10px; background: var(--card-bg); border: 1px solid var(--border);
            margin-bottom: 8px; cursor: pointer; transition: all .2s;
        }
        .job-list-item:hover { border-color: rgba(79,142,247,0.3); background: rgba(79,142,247,0.05); }
        .job-list-item:last-child { margin-bottom: 0; }
        .job-info { flex: 1; min-width: 0; }
        .job-info .j-title { font-size: .85rem; font-weight: 600; color: var(--text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .job-info .j-company { font-size: .75rem; color: var(--text-muted); margin-top: 1px; }
        .job-badge { font-size: .68rem; font-weight: 600; padding: 3px 9px; border-radius: 20px; flex-shrink: 0; }
        .badge-remote  { background: rgba(61,214,140,0.12); color: var(--success); }
        .badge-fulltime{ background: rgba(79,142,247,0.12); color: var(--accent); }
        .badge-hybrid  { background: rgba(247,178,79,0.12); color: var(--accent-warm); }
        .float-pill {
            position: absolute; background: var(--bg-2); border: 1px solid var(--border);
            border-radius: 40px; padding: 8px 16px; display: flex; align-items: center;
            gap: 8px; font-size: .8rem; font-weight: 500; color: var(--text);
            box-shadow: 0 8px 24px rgba(0,0,0,0.3); animation: float 4s ease-in-out infinite;
        }
        .float-pill .pill-icon { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: .75rem; }
        .float-pill-1 { top: -20px; right: 20px; animation-delay: 0s; }
        .float-pill-2 { bottom: 10px; left: -30px; animation-delay: 2s; }
        @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-8px)} }

        /* ─ STATS ─ */
        .stats-strip { background: var(--bg-2); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); padding: 48px 0; }
        .stat-card { text-align: center; padding: 0 20px; position: relative; }
        .stat-card + .stat-card::before { content: ''; position: absolute; left: 0; top: 20%; height: 60%; width: 1px; background: var(--border); }
        .stat-number {
            font-family: 'Syne', sans-serif; font-size: 2.6rem; font-weight: 800; letter-spacing: -0.04em;
            background: linear-gradient(90deg, var(--text), var(--text-muted));
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
            line-height: 1; margin-bottom: 6px;
        }
        .stat-label { font-size: .85rem; color: var(--text-muted); }
        .stat-icon { width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: .95rem; margin: 0 auto 12px; }

        /* ─ HOW IT WORKS ─ */
        .how-section { padding: 110px 0; background: var(--bg); position: relative; overflow: hidden; }
        .how-section::before {
            content: ''; position: absolute; width: 600px; height: 600px;
            background: radial-gradient(circle, rgba(247,178,79,0.06) 0%, transparent 70%);
            right: -200px; top: 50%; transform: translateY(-50%);
        }
        .steps-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 2px; background: var(--border); border-radius: var(--radius-lg); overflow: hidden; border: 1px solid var(--border); }
        .step-card { background: var(--bg-2); padding: 40px 32px; position: relative; transition: background .2s; }
        .step-card:hover { background: var(--bg-3); }
        .step-number { font-family: 'Syne', sans-serif; font-size: 3.5rem; font-weight: 800; color: rgba(255,255,255,0.04); line-height: 1; margin-bottom: 20px; letter-spacing: -0.05em; }
        .step-icon-wrap { width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; margin-bottom: 20px; }
        .step-title { font-family: 'Syne', sans-serif; font-size: 1.1rem; font-weight: 700; color: var(--text); margin-bottom: 10px; }
        .step-desc { font-size: .875rem; color: var(--text-muted); line-height: 1.7; }

        /* ─ FEATURES BENTO ─ */
        .features-section { padding: 110px 0; background: var(--bg-2); }
        .bento-grid { display: grid; grid-template-columns: repeat(12, 1fr); grid-auto-rows: minmax(180px, auto); gap: 16px; }
        .bento-card {
            background: var(--bg); border: 1px solid var(--border); border-radius: var(--radius-lg);
            padding: 32px; position: relative; overflow: hidden; transition: border-color .2s, transform .2s;
        }
        .bento-card:hover { border-color: rgba(255,255,255,0.12); transform: translateY(-2px); }
        .bento-1 { grid-column: span 7; }
        .bento-2 { grid-column: span 5; }
        .bento-3 { grid-column: span 4; }
        .bento-4 { grid-column: span 4; }
        .bento-5 { grid-column: span 4; }
        .bento-6 { grid-column: span 5; }
        .bento-7 { grid-column: span 7; }
        .bento-card .b-icon { width: 52px; height: 52px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; margin-bottom: 20px; }
        .bento-card .b-title { font-family: 'Syne', sans-serif; font-size: 1.2rem; font-weight: 700; color: var(--text); margin-bottom: 10px; }
        .bento-card .b-desc { font-size: .875rem; color: var(--text-muted); line-height: 1.7; }
        .bento-blob { position: absolute; border-radius: 50%; opacity: .12; pointer-events: none; }
        .mini-bars { display: flex; align-items: flex-end; gap: 5px; height: 60px; margin-top: 20px; }
        .mini-bar { flex: 1; border-radius: 4px 4px 0 0; background: var(--accent); opacity: .6; transition: opacity .2s; }
        .bento-card:hover .mini-bar { opacity: .9; }
        .cat-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 16px; }
        .cat-chip { font-size: .78rem; font-weight: 500; padding: 5px 12px; border-radius: 20px; background: var(--card-bg); border: 1px solid var(--border); color: var(--text-muted); display: flex; align-items: center; gap: 6px; }
        .cat-chip .chip-dot { width: 6px; height: 6px; border-radius: 50%; }
        .alert-demo { background: rgba(79,142,247,0.08); border: 1px solid rgba(79,142,247,0.2); border-radius: 10px; padding: 12px 16px; display: flex; align-items: center; gap: 12px; margin-top: 16px; }
        .alert-demo .a-icon { width: 32px; height: 32px; border-radius: 50%; background: var(--accent-glow); display: flex; align-items: center; justify-content: center; color: var(--accent); font-size: .8rem; flex-shrink: 0; }
        .alert-demo .a-text { font-size: .82rem; color: var(--text-muted); line-height: 1.5; }
        .alert-demo .a-text strong { color: var(--text); display: block; font-size: .88rem; }

        /* ─ TESTIMONIALS / CTA ─ */
        .cta-section { padding: 120px 0; background: var(--bg); position: relative; overflow: hidden; }
        .cta-section::before {
            content: ''; position: absolute; inset: 0;
            background: radial-gradient(ellipse 60% 40% at 30% 60%, rgba(79,142,247,0.07) 0%, transparent 70%),
                        radial-gradient(ellipse 40% 50% at 80% 30%, rgba(123,94,248,0.06) 0%, transparent 70%);
        }
        .testimonials-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 80px; }
        .testi-card { background: var(--bg-2); border: 1px solid var(--border); border-radius: var(--radius); padding: 28px; transition: border-color .2s; }
        .testi-card:hover { border-color: rgba(255,255,255,0.12); }
        .testi-stars { display: flex; gap: 3px; margin-bottom: 14px; color: var(--accent-warm); font-size: .8rem; }
        .testi-text { font-size: .9rem; color: var(--text-muted); line-height: 1.7; margin-bottom: 20px; font-style: italic; }
        .testi-author { display: flex; align-items: center; gap: 12px; }
        .testi-avatar { width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-family: 'Syne', sans-serif; font-weight: 700; font-size: .8rem; color: white; flex-shrink: 0; }
        .testi-name { font-size: .875rem; font-weight: 600; color: var(--text); }
        .testi-role { font-size: .75rem; color: var(--text-muted); }
        .cta-box {
            position: relative; background: linear-gradient(135deg, rgba(79,142,247,0.12), rgba(123,94,248,0.08));
            border: 1px solid rgba(79,142,247,0.2); border-radius: var(--radius-lg);
            padding: 72px; text-align: center; overflow: hidden;
        }
        .cta-box::before {
            content: ''; position: absolute; width: 400px; height: 400px;
            background: radial-gradient(circle, rgba(79,142,247,0.15) 0%, transparent 70%);
            top: -150px; left: 50%; transform: translateX(-50%); pointer-events: none;
        }
        .cta-box .cta-title { font-family: 'Syne', sans-serif; font-size: clamp(1.8rem, 4vw, 3rem); font-weight: 800; color: var(--text); letter-spacing: -0.03em; margin-bottom: 16px; }
        .cta-box .cta-sub { font-size: 1.05rem; color: var(--text-muted); max-width: 480px; margin: 0 auto 40px; line-height: 1.7; }
        .cta-btns { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; }
        .btn-primary-cta {
            background: var(--accent); color: white; font-family: 'DM Sans', sans-serif;
            font-weight: 700; font-size: .95rem; padding: 14px 32px; border-radius: 10px;
            border: none; text-decoration: none; display: inline-flex; align-items: center;
            gap: 8px; transition: all .2s; box-shadow: 0 4px 20px var(--accent-glow);
        }
        .btn-primary-cta:hover { background: #6aa0f9; color: white; transform: translateY(-2px); box-shadow: 0 8px 28px var(--accent-glow); }
        .btn-outline-cta {
            background: transparent; color: var(--text-muted); font-family: 'DM Sans', sans-serif;
            font-weight: 600; font-size: .95rem; padding: 14px 32px; border-radius: 10px;
            border: 1px solid var(--border); text-decoration: none; display: inline-flex;
            align-items: center; gap: 8px; transition: all .2s;
        }
        .btn-outline-cta:hover { color: var(--text); border-color: rgba(255,255,255,0.2); background: var(--card-bg); }

        /* ─ FOOTER ─ */
        footer { background: var(--bg-2); border-top: 1px solid var(--border); padding: 40px 0; }
        .footer-brand { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 1.1rem; color: var(--text); text-decoration: none; display: flex; align-items: center; gap: 8px; }
        .footer-links a { font-size: .85rem; color: var(--text-muted); text-decoration: none; margin-left: 24px; transition: color .15s; }
        .footer-links a:hover { color: var(--text); }
        .footer-copy { font-size: .82rem; color: var(--text-muted); margin-top: 20px; }

        /* ─ ANIMATIONS ─ */
        @keyframes fadeSlideDown { from{opacity:0;transform:translateY(-16px)} to{opacity:1;transform:translateY(0)} }
        @keyframes fadeSlideUp   { from{opacity:0;transform:translateY(20px)}  to{opacity:1;transform:translateY(0)} }
        .reveal { opacity: 0; transform: translateY(28px); transition: opacity .6s ease, transform .6s ease; }
        .reveal.visible { opacity: 1; transform: translateY(0); }

        /* ─ RESPONSIVE ─ */
        @media (max-width: 991px) {
            .bento-1,.bento-2,.bento-3,.bento-4,.bento-5,.bento-6,.bento-7 { grid-column: span 12; }
            .testimonials-row { grid-template-columns: 1fr; }
            .cta-box { padding: 48px 28px; }
            .steps-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 575px) {
            .search-bar { flex-direction: column; border-radius: 12px; }
            .search-bar .sep { display: none; }
            .search-bar .loc-input { width: 100%; padding: 12px 16px; border-top: 1px solid var(--border); }
            .search-bar .btn-search { padding: 14px; justify-content: center; width: 100%; }
            .steps-grid { grid-template-columns: 1fr; }
            .stat-card + .stat-card::before { display: none; }
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<!-- ══ § 1  HERO ══ -->
<section class="hero">
    <div class="hero-grid"></div>
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 hero-content">
                <div class="hero-eyebrow"><span class="dot"></span> 10,000+ jobs added this week</div>
                <h1 class="hero-title">Land the job<span class="line2">you actually want.</span></h1>
                <p class="hero-subtitle">JobPortal connects ambitious professionals with verified employers. Search smarter, apply faster, get hired.</p>
                <form action="jobs.php" method="GET">
                    <div class="search-bar">
                        <span class="search-icon"><i class="fas fa-search"></i></span>
                        <input type="text" name="keyword" placeholder="Job title, skill, or company">
                        <span class="sep"></span>
                        <input class="loc-input" type="text" name="location" placeholder="Location">
                        <button type="submit" class="btn-search"><i class="fas fa-arrow-right"></i> Search</button>
                    </div>
                </form>
                <div class="hero-tags">
                    <span class="text-muted me-2" style="font-size:.8rem;line-height:30px;">Trending:</span>
                    <a href="jobs.php?k=ui+designer" class="hero-tag">UI Designer</a>
                    <a href="jobs.php?k=backend+engineer" class="hero-tag">Backend Engineer</a>
                    <a href="jobs.php?k=product+manager" class="hero-tag">Product Manager</a>
                    <a href="jobs.php?k=remote" class="hero-tag">Remote</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="hero-visual">
                    <div class="float-pill float-pill-1">
                        <div class="pill-icon" style="background:rgba(61,214,140,0.15);color:var(--success);"><i class="fas fa-check"></i></div>
                        <span>247 hired today</span>
                    </div>
                    <div class="float-pill float-pill-2">
                        <div class="pill-icon" style="background:rgba(247,178,79,0.15);color:var(--accent-warm);"><i class="fas fa-star"></i></div>
                        <span>4.9 avg rating</span>
                    </div>
                    <div class="hero-card">
                        <div class="hero-card-header">
                            <div class="company-logo" style="background:rgba(79,142,247,0.15);color:var(--accent);"><i class="fas fa-building"></i></div>
                            <div>
                                <div style="font-family:'Syne',sans-serif;font-weight:700;font-size:.95rem;color:var(--text);">Latest Openings</div>
                                <div style="font-size:.75rem;color:var(--text-muted);">Updated just now</div>
                            </div>
                            <span class="badge-remote job-badge ms-auto">● Live</span>
                        </div>
                        <div class="job-list-item">
                            <div class="company-logo" style="background:rgba(79,142,247,0.12);color:var(--accent);font-size:.8rem;">N</div>
                            <div class="job-info"><div class="j-title">Senior Frontend Engineer</div><div class="j-company">Notion · San Francisco</div></div>
                            <span class="job-badge badge-remote">Remote</span>
                        </div>
                        <div class="job-list-item">
                            <div class="company-logo" style="background:rgba(247,178,79,0.12);color:var(--accent-warm);font-size:.8rem;">S</div>
                            <div class="job-info"><div class="j-title">Product Designer</div><div class="j-company">Stripe · New York</div></div>
                            <span class="job-badge badge-hybrid">Hybrid</span>
                        </div>
                        <div class="job-list-item">
                            <div class="company-logo" style="background:rgba(61,214,140,0.12);color:var(--success);font-size:.8rem;">L</div>
                            <div class="job-info"><div class="j-title">Data Scientist</div><div class="j-company">Linear · Remote</div></div>
                            <span class="job-badge badge-fulltime">Full-time</span>
                        </div>
                        <div class="job-list-item">
                            <div class="company-logo" style="background:rgba(168,85,247,0.12);color:#a855f7;font-size:.8rem;">V</div>
                            <div class="job-info"><div class="j-title">Growth Marketing Lead</div><div class="j-company">Vercel · Austin</div></div>
                            <span class="job-badge badge-hybrid">Hybrid</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- ══ § 2  STATS ══ -->
<section class="stats-strip reveal">
    <div class="container">
        <div class="row g-0 justify-content-center">
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background:rgba(79,142,247,0.12);color:var(--accent);"><i class="fas fa-briefcase"></i></div>
                    <div class="stat-number">10K<span style="color:var(--accent);">+</span></div>
                    <div class="stat-label">Active job listings</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background:rgba(247,178,79,0.12);color:var(--accent-warm);"><i class="fas fa-building"></i></div>
                    <div class="stat-number">5K<span style="color:var(--accent-warm);">+</span></div>
                    <div class="stat-label">Verified companies</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background:rgba(61,214,140,0.12);color:var(--success);"><i class="fas fa-users"></i></div>
                    <div class="stat-number">50K<span style="color:var(--success);">+</span></div>
                    <div class="stat-label">Registered job seekers</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background:rgba(168,85,247,0.12);color:#a855f7;"><i class="fas fa-trophy"></i></div>
                    <div class="stat-number">95<span style="color:#a855f7;">%</span></div>
                    <div class="stat-label">Placement success rate</div>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- ══ § 3  HOW IT WORKS ══ -->
<section class="how-section">
    <div class="container">
        <div class="row justify-content-center mb-5 reveal">
            <div class="col-lg-7 text-center">
                <div class="section-label warm mx-auto"><i class="fas fa-map-signs me-1"></i> How it works</div>
                <h2 class="section-title">From search to <span class="warm-em">hired</span> in 4 steps</h2>
                <p class="section-body mx-auto mt-3">Our streamlined process removes the friction from your job search — so you spend less time applying and more time interviewing.</p>
            </div>
        </div>
        <div class="steps-grid reveal">
            <div class="step-card">
                <div class="step-number">01</div>
                <div class="step-icon-wrap" style="background:rgba(79,142,247,0.12);color:var(--accent);"><i class="fas fa-user-plus"></i></div>
                <div class="step-title">Create your profile</div>
                <div class="step-desc">Build a rich profile with your skills, experience and resume in under 5 minutes. It auto-fills your future applications.</div>
            </div>
            <div class="step-card">
                <div class="step-number">02</div>
                <div class="step-icon-wrap" style="background:rgba(247,178,79,0.12);color:var(--accent-warm);"><i class="fas fa-search"></i></div>
                <div class="step-title">Discover opportunities</div>
                <div class="step-desc">Browse 10,000+ verified listings filtered by role, location, salary, and work style. Smart matching surfaces the best fits first.</div>
            </div>
            <div class="step-card">
                <div class="step-number">03</div>
                <div class="step-icon-wrap" style="background:rgba(61,214,140,0.12);color:var(--success);"><i class="fas fa-paper-plane"></i></div>
                <div class="step-title">Apply in one click</div>
                <div class="step-desc">Send polished applications instantly using your saved profile. No more filling out the same form again and again.</div>
            </div>
            <div class="step-card">
                <div class="step-number">04</div>
                <div class="step-icon-wrap" style="background:rgba(168,85,247,0.12);color:#a855f7;"><i class="fas fa-handshake"></i></div>
                <div class="step-title">Get hired</div>
                <div class="step-desc">Track every application in your dashboard, chat with employers, and accept your offer — all in one place.</div>
            </div>
        </div>
    </div>
</section>


<!-- ══ § 4  FEATURES BENTO ══ -->
<section class="features-section">
    <div class="container">
        <div class="row justify-content-center mb-5 reveal">
            <div class="col-lg-7 text-center">
                <div class="section-label mx-auto"><i class="fas fa-star me-1"></i> Platform features</div>
                <h2 class="section-title">Everything you need to <em>succeed</em></h2>
                <p class="section-body mx-auto mt-3">Built for both job seekers and employers — powerful tools, clean design, zero fluff.</p>
            </div>
        </div>
        <div class="bento-grid reveal">
            <div class="bento-card bento-1">
                <div class="bento-blob" style="width:300px;height:300px;background:var(--accent);top:-100px;right:-80px;"></div>
                <div class="b-icon" style="background:rgba(79,142,247,0.12);color:var(--accent);"><i class="fas fa-bolt"></i></div>
                <div class="b-title">AI-Powered Job Matching</div>
                <div class="b-desc">Our algorithm analyzes your profile and automatically ranks listings by how well they fit your skills, experience, and preferences — so the best roles always surface first.</div>
                <div class="mini-bars">
                    <div class="mini-bar" style="height:30%;"></div>
                    <div class="mini-bar" style="height:55%;"></div>
                    <div class="mini-bar" style="height:45%;"></div>
                    <div class="mini-bar" style="height:80%;"></div>
                    <div class="mini-bar" style="height:65%;"></div>
                    <div class="mini-bar" style="height:95%;background:var(--accent);opacity:1;"></div>
                    <div class="mini-bar" style="height:70%;"></div>
                </div>
            </div>
            <div class="bento-card bento-2">
                <div class="b-icon" style="background:rgba(247,178,79,0.12);color:var(--accent-warm);"><i class="fas fa-paper-plane"></i></div>
                <div class="b-title">One-Click Apply</div>
                <div class="b-desc">Your saved profile pre-fills every application. Apply to a dozen roles in the time it used to take to do one.</div>
            </div>
            <div class="bento-card bento-3">
                <div class="b-icon" style="background:rgba(61,214,140,0.12);color:var(--success);"><i class="fas fa-th"></i></div>
                <div class="b-title">50+ Job Categories</div>
                <div class="b-desc">Every industry, every role.</div>
                <div class="cat-chips">
                    <span class="cat-chip"><span class="chip-dot" style="background:var(--accent);"></span>Engineering</span>
                    <span class="cat-chip"><span class="chip-dot" style="background:var(--accent-warm);"></span>Design</span>
                    <span class="cat-chip"><span class="chip-dot" style="background:var(--success);"></span>Marketing</span>
                    <span class="cat-chip"><span class="chip-dot" style="background:#a855f7;"></span>Finance</span>
                    <span class="cat-chip"><span class="chip-dot" style="background:#ec4899;"></span>Operations</span>
                </div>
            </div>
            <div class="bento-card bento-4">
                <div class="b-icon" style="background:rgba(168,85,247,0.12);color:#a855f7;"><i class="fas fa-bell"></i></div>
                <div class="b-title">Smart Job Alerts</div>
                <div class="b-desc">Get notified the moment a role matching your saved criteria goes live — before the crowd.</div>
                <div class="alert-demo">
                    <div class="a-icon"><i class="fas fa-bell"></i></div>
                    <div class="a-text"><strong>New match found!</strong>Senior React Developer · Remote · $140k</div>
                </div>
            </div>
            <div class="bento-card bento-5">
                <div class="b-icon" style="background:rgba(61,214,140,0.12);color:var(--success);"><i class="fas fa-shield-alt"></i></div>
                <div class="b-title">Verified Employers</div>
                <div class="b-desc">Every company on JobPortal is manually reviewed. No scams, no ghost jobs — only legitimate opportunities from real teams.</div>
            </div>
            <div class="bento-card bento-7">
                <div class="bento-blob" style="width:250px;height:250px;background:var(--success);bottom:-80px;left:-60px;"></div>
                <div class="b-icon" style="background:rgba(247,178,79,0.12);color:var(--accent-warm);"><i class="fas fa-chart-line"></i></div>
                <div class="b-title">Application Dashboard</div>
                <div class="b-desc">Track every application from sent → viewed → interview → offer in a single timeline view. Know exactly where you stand at all times.</div>
            </div>
            <div class="bento-card bento-6">
                <div class="b-icon" style="background:rgba(79,142,247,0.12);color:var(--accent);"><i class="fas fa-dollar-sign"></i></div>
                <div class="b-title">Salary Insights</div>
                <div class="b-desc">See real salary ranges for every role before you apply. Negotiate confidently with market data on your side.</div>
            </div>
        </div>
    </div>
</section>


<!-- ══ § 5  TESTIMONIALS + CTA ══ -->
<section class="cta-section">
    <div class="container" style="position:relative;z-index:2;">
        <div class="row justify-content-center mb-5 reveal">
            <div class="col-lg-6 text-center">
                <div class="section-label green mx-auto"><i class="fas fa-quote-left me-1"></i> Success stories</div>
                <h2 class="section-title">Loved by <em>thousands</em></h2>
            </div>
        </div>
        <div class="testimonials-row reveal">
            <div class="testi-card">
                <div class="testi-stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                <p class="testi-text">"I had been job searching for 3 months with no luck. Within two weeks of joining JobPortal I had four interviews and one offer. The matching is genuinely impressive."</p>
                <div class="testi-author">
                    <div class="testi-avatar" style="background:linear-gradient(135deg,var(--accent),#7b5ef8);">PR</div>
                    <div><div class="testi-name">Priya Rajan</div><div class="testi-role">Frontend Engineer · hired at Notion</div></div>
                </div>
            </div>
            <div class="testi-card">
                <div class="testi-stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                <p class="testi-text">"As an employer, the quality of candidates we see here is miles ahead of other platforms. The verification process means we only talk to serious applicants."</p>
                <div class="testi-author">
                    <div class="testi-avatar" style="background:linear-gradient(135deg,var(--accent-warm),#f97316);">MK</div>
                    <div><div class="testi-name">Marcus Kwon</div><div class="testi-role">Head of Talent · Stripe</div></div>
                </div>
            </div>
            <div class="testi-card">
                <div class="testi-stars"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                <p class="testi-text">"The one-click apply is a game changer. I applied to 20 jobs in an afternoon. Got 7 responses. Accepted an offer with a 40% salary bump. Couldn't be happier."</p>
                <div class="testi-author">
                    <div class="testi-avatar" style="background:linear-gradient(135deg,var(--success),#0ea5e9);">AL</div>
                    <div><div class="testi-name">Aisha Laurent</div><div class="testi-role">Product Designer · hired at Linear</div></div>
                </div>
            </div>
        </div>

        <?php if (!isset($_SESSION['user_id'])): ?>
        <div class="cta-box reveal">
            <h2 class="cta-title">Your next role is waiting.</h2>
            <p class="cta-sub">Join 50,000+ professionals who found meaningful work through JobPortal. Free to sign up, always.</p>
            <div class="cta-btns">
                <a href="register.php?type=job_seeker" class="btn-primary-cta"><i class="fas fa-user-plus"></i> Create Free Account</a>
                <a href="login.php" class="btn-outline-cta"><i class="fas fa-sign-in-alt"></i> I already have an account</a>
            </div>
        </div>
        <?php else: ?>
        <div class="cta-box reveal">
            <h2 class="cta-title">Ready to keep going?</h2>
            <p class="cta-sub">Your next opportunity might be posted right now. Don't miss it.</p>
            <div class="cta-btns">
                <a href="jobs.php" class="btn-primary-cta"><i class="fas fa-search"></i> Browse Jobs</a>
                <a href="applications.php" class="btn-outline-cta"><i class="fas fa-paper-plane"></i> My Applications</a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>


<!-- ══ FOOTER ══ -->
<footer>
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
            <a href="index.php" class="footer-brand">
                <span style="width:28px;height:28px;background:linear-gradient(135deg,var(--accent),#7b5ef8);border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:.75rem;color:white;">
                    <i class="fas fa-briefcase"></i>
                </span>
                JobPortal
            </a>
            <div class="footer-links">
                <a href="privacy.php">Privacy</a>
                <a href="terms.php">Terms</a>
                <a href="contact.php">Contact</a>
                <a href="jobs.php">Browse Jobs</a>
            </div>
        </div>
        <p class="footer-copy">&copy; <?php echo date('Y'); ?> JobPortal. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry, i) => {
            if (entry.isIntersecting) {
                entry.target.style.transitionDelay = `${i * 0.05}s`;
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
</script>

<?php if (isset($_GET['debug']) && $_GET['debug'] == 1): ?>
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:11">
    <div class="toast show bg-dark text-white">
        <div class="toast-header bg-secondary text-white">
            <strong class="me-auto">Debug Info</strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
        </div>
        <div class="toast-body" style="font-size:.85rem;">
            user_id: <?php echo $_SESSION['user_id'] ?? 'not set'; ?><br>
            user_type: <?php echo $_SESSION['user_type'] ?? 'not set'; ?><br>
            user_name: <?php echo $_SESSION['user_name'] ?? 'not set'; ?><br>
            navbar: <?php echo file_exists('navbar.php') ? '✅' : '❌'; ?>
        </div>
    </div>
</div>
<?php endif; ?>

</body>
</html>