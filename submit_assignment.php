<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$student_id = $_SESSION['user']['id'];

$stmt = $pdo->prepare("
    SELECT a.title, a.points AS max_points, a.due_date,
           s.grade, s.feedback, s.submitted_at
    FROM submissions s
    JOIN assignments a ON s.assignment_id = a.id
    WHERE s.student_id = ?
    ORDER BY s.submitted_at DESC
");
$stmt->execute([$student_id]);
$feedbacks = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>My Feedback — ADBU</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

       
        :root {
            --bg: #F0F8FF;
            --surface: #FFFFFF;
            --ink: #0D1F2D;
            --ink-soft: #4A6B82;
            --accent: #1B9ECC;
            --accent-mid: #0E7DAB;
            --accent-light: #E0F4FC;
            --crystal-1: #B8E6F8;
            --crystal-2: #D6F1FB;
            --border: #C8E8F5;
            --border-soft: #E0F2FA;
            --shadow-sm: 0 2px 10px rgba(14,125,171,0.07);
            --shadow: 0 4px 24px rgba(14,125,171,0.10);
            --nav-bg: rgba(255,255,255,0.92);
            --card-bg: #FFFFFF;
            --bg-orb1: rgba(184,230,248,0.35);
            --bg-orb2: rgba(214,241,251,0.4);
            --danger: #E53E3E;
            --danger-light: #FFF5F5;
            --success-bg: #F0FFF4;
            --success-text: #276749;
            --success-border: #C6F6D5;
            --pending-bg: #FFFBEB;
            --pending-text: #92600A;
            --pending-border: #FDE68A;
        }

       
        body.dark-theme {
            --bg: #071520;
            --surface: #0D2233;
            --ink: #E4F4FC;
            --ink-soft: #7BBCD9;
            --accent: #38BEE8;
            --accent-mid: #1B9ECC;
            --accent-light: rgba(56,190,232,0.12);
            --crystal-1: #1A4A6A;
            --crystal-2: #102D45;
            --border: #1A3D56;
            --border-soft: #163347;
            --shadow-sm: 0 2px 10px rgba(0,0,0,0.25);
            --shadow: 0 4px 24px rgba(0,0,0,0.35);
            --nav-bg: rgba(7,21,32,0.95);
            --card-bg: rgba(13,34,51,0.90);
            --bg-orb1: rgba(27,100,140,0.20);
            --bg-orb2: rgba(14,60,90,0.25);
            --danger: #FC8181;
            --danger-light: rgba(252,129,129,0.10);
            --success-bg: rgba(39,103,73,0.15);
            --success-text: #9AE6B4;
            --success-border: rgba(154,230,180,0.2);
            --pending-bg: rgba(146,96,10,0.15);
            --pending-text: #FBD38D;
            --pending-border: rgba(251,211,141,0.2);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background-color: var(--bg);
            color: var(--ink);
            min-height: 100vh;
            background-image:
                radial-gradient(ellipse 80% 60% at 80% 20%, var(--bg-orb1) 0%, transparent 65%),
                radial-gradient(ellipse 50% 40% at 10% 90%, var(--bg-orb2) 0%, transparent 60%);
            transition: background-color 0.35s ease, color 0.35s ease;
        }

        .navbar {
            background: var(--nav-bg);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            padding: 14px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 100;
            transition: background 0.35s ease, border-color 0.35s ease;
        }

        .nav-brand {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--ink);
            text-decoration: none;
            letter-spacing: -0.3px;
            transition: color 0.35s ease;
        }

        .nav-brand span { color: var(--accent); }

        .nav-right { display: flex; align-items: center; gap: 10px; }

        .theme-toggle {
            font-size: 16px;
            background: var(--accent-light);
            border: 1.5px solid var(--border);
            border-radius: 8px;
            width: 36px;
            height: 33px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.25s ease, border-color 0.25s ease, transform 0.15s ease;
            padding: 0;
        }

        .theme-toggle:hover {
            background: var(--crystal-1);
            border-color: var(--accent);
            transform: scale(1.08);
        }

        .btn-logout {
            background: var(--danger-light);
            color: var(--danger);
            border: 1.5px solid rgba(229,62,62,0.2);
            padding: 7px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.84rem;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-logout:hover {
            background: var(--danger);
            color: #fff;
            border-color: var(--danger);
        }

      
        .main {
            padding: 32px;
            max-width: 820px;
            margin: 0 auto;
        }

       
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 28px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .page-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--ink);
            letter-spacing: -0.4px;
            transition: color 0.35s ease;
        }

        .page-header p {
            color: var(--ink-soft);
            font-size: 0.87rem;
            margin-top: 4px;
            font-weight: 300;
            transition: color 0.35s ease;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.86rem;
            font-weight: 500;
            text-decoration: none;
            color: var(--accent);
            border: 1.5px solid var(--border);
            background: transparent;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .btn-back:hover {
            background: var(--accent-light);
            border-color: var(--accent);
        }

        
        .summary-bar {
            display: flex;
            gap: 14px;
            margin-bottom: 26px;
            flex-wrap: wrap;
        }

        .summary-pill {
            display: flex;
            align-items: center;
            gap: 7px;
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            background: var(--card-bg);
            border: 1px solid var(--border-soft);
            color: var(--ink-soft);
            box-shadow: var(--shadow-sm);
            transition: background 0.35s ease, border-color 0.35s ease, color 0.35s ease;
        }

        .summary-pill strong {
            color: var(--accent);
            font-weight: 700;
            font-size: 15px;
        }

      
        .feedback-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .feedback-card {
            background: var(--card-bg);
            border: 1px solid var(--border-soft);
            border-radius: 14px;
            padding: 22px 24px;
            box-shadow: var(--shadow-sm);
            transition: transform 0.22s ease, box-shadow 0.22s ease, background 0.35s ease;
            position: relative;
            overflow: hidden;
            animation: fadeUp 0.4s ease both;
        }

        .feedback-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow);
        }

        .feedback-card::before {
            content: '';
            position: absolute;
            left: 0; top: 0; bottom: 0;
            width: 4px;
            background: linear-gradient(180deg, var(--crystal-1), var(--accent));
            border-radius: 14px 0 0 14px;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .feedback-card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 14px;
        }

        .assignment-title {
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
            font-weight: 700;
            color: var(--ink);
            letter-spacing: -0.2px;
            transition: color 0.35s ease;
        }

        .assignment-meta {
            font-size: 12px;
            color: var(--ink-soft);
            margin-top: 3px;
            font-weight: 300;
            transition: color 0.35s ease;
        }

     
        .grade-badge {
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 64px;
            padding: 8px 14px;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 700;
            font-family: 'Playfair Display', serif;
            border: 1.5px solid;
        }

        .grade-badge.graded {
            background: var(--success-bg);
            color: var(--success-text);
            border-color: var(--success-border);
        }

        .grade-badge.pending {
            background: var(--pending-bg);
            color: var(--pending-text);
            border-color: var(--pending-border);
            font-size: 0.75rem;
            font-family: 'DM Sans', sans-serif;
            font-weight: 600;
        }

        .grade-badge .grade-label {
            font-size: 10px;
            font-family: 'DM Sans', sans-serif;
            font-weight: 500;
            opacity: 0.7;
            margin-top: 2px;
            letter-spacing: 0.3px;
        }

        
        .feedback-divider {
            height: 1px;
            background: var(--border-soft);
            margin: 14px 0;
            transition: background 0.35s ease;
        }

        .feedback-label {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: var(--ink-soft);
            margin-bottom: 6px;
            transition: color 0.35s ease;
        }

        .feedback-text {
            font-size: 14px;
            color: var(--ink);
            line-height: 1.65;
            font-weight: 300;
            transition: color 0.35s ease;
        }

        .feedback-text.no-feedback {
            color: var(--ink-soft);
            font-style: italic;
        }

     
        .empty {
            text-align: center;
            padding: 60px 20px;
            color: var(--ink-soft);
            background: var(--card-bg);
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            transition: background 0.35s ease, color 0.35s ease;
        }

        .empty .icon { font-size: 3rem; margin-bottom: 14px; }
        .empty p { font-size: 14px; font-weight: 300; line-height: 1.6; }

        @media (max-width: 600px) {
            .navbar { padding: 14px 18px; }
            .main { padding: 20px 16px; }
            .feedback-card-header { flex-direction: column; }
            .grade-badge { align-self: flex-start; flex-direction: row; gap: 6px; }
        }
    </style>
</head>
<body>

<nav class="navbar">
    <a class="card-logo">
            <img src="assets/images/adbu.png" alt="Classroom Banner" style="width:50%; max-width:60px; display:block; margin:10px auto;">
            <span class="card-logo-text">ADBU Online Assignment Submission System</span>
        </a>
    <div class="nav-right">
        <button class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle theme">🌙</button>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</nav>

<div class="main">

    <div class="page-header">
        <div>
            <h2>My Feedback</h2>
            <p>Grades and comments from your faculty</p>
        </div>
        <a href="student_dashboard.php" class="btn-back">← Back to Dashboard</a>
    </div>

    <?php if ($feedbacks): ?>

    <?php
        $graded  = array_filter($feedbacks, fn($f) => !empty($f['grade']));
        $pending = count($feedbacks) - count($graded);
    ?>
    <div class="summary-bar">
        <div class="summary-pill">📋 Total <strong><?= count($feedbacks) ?></strong></div>
        <div class="summary-pill">✅ Graded <strong><?= count($graded) ?></strong></div>
        <?php if ($pending > 0): ?>
        <div class="summary-pill">⏳ Awaiting <strong><?= $pending ?></strong></div>
        <?php endif; ?>
    </div>

    <div class="feedback-list">
        <?php foreach ($feedbacks as $i => $row): ?>
        <div class="feedback-card" style="animation-delay: <?= $i * 0.06 ?>s">

            <div class="feedback-card-header">
                <div>
                    <div class="assignment-title"><?= htmlspecialchars($row['title']) ?></div>
                    <div class="assignment-meta">
                        <?php if (!empty($row['due_date'])): ?>
                            📅 Due <?= htmlspecialchars($row['due_date']) ?>
                        <?php endif; ?>
                        <?php if (!empty($row['submitted_at'])): ?>
                            &nbsp;·&nbsp; Submitted <?= htmlspecialchars(date('M j, Y', strtotime($row['submitted_at']))) ?>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($row['grade'])): ?>
                <div class="grade-badge graded">
                    <?= htmlspecialchars($row['grade']) ?>
                    <?php if (!empty($row['max_points'])): ?>
                    <span class="grade-label">/ <?= (int)$row['max_points'] ?> pts</span>
                    <?php else: ?>
                    <span class="grade-label">Grade</span>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="grade-badge pending">⏳ Pending</div>
                <?php endif; ?>
            </div>

            <?php if (!empty($row['feedback']) || !empty($row['grade'])): ?>
            <div class="feedback-divider"></div>
            <div class="feedback-label">Faculty Feedback</div>
            <div class="feedback-text <?= empty($row['feedback']) ? 'no-feedback' : '' ?>">
                <?= !empty($row['feedback'])
                    ? nl2br(htmlspecialchars($row['feedback']))
                    : 'No written feedback provided.' ?>
            </div>
            <?php endif; ?>

        </div>
        <?php endforeach; ?>
    </div>

    <?php else: ?>

    <div class="empty">
        <div class="icon">📭</div>
        <p>No feedback yet.<br>Check back after your faculty reviews your submissions.</p>
    </div>

    <?php endif; ?>

</div>

<script>
    function toggleTheme() {
        const body = document.body;
        const button = document.querySelector('.theme-toggle');
        body.classList.toggle('dark-theme');
        if (body.classList.contains('dark-theme')) {
            button.textContent = '☀️';
            localStorage.setItem('theme', 'dark');
        } else {
            button.textContent = '🌙';
            localStorage.setItem('theme', 'light');
        }
    }

    window.addEventListener('DOMContentLoaded', () => {
        const savedTheme = localStorage.getItem('theme');
        const button = document.querySelector('.theme-toggle');
        if (savedTheme === 'dark') {
            document.body.classList.add('dark-theme');
            button.textContent = '☀️';
        } else {
            button.textContent = '🌙';
        }
    });
</script>
</body>
</html>
