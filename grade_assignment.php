<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'faculty') {
    header("Location: login.php");
    exit;
}

$id = (int)$_GET['id'];

// Fetch submission details for display
$stmt = $pdo->prepare("
    SELECT s.*, u.name AS student_name, u.email AS student_email,
           a.title AS assignment_title, a.points AS max_points, a.due_date
    FROM submissions s
    LEFT JOIN users u ON s.student_id = u.id
    LEFT JOIN assignments a ON s.assignment_id = a.id
    WHERE s.id = ?
");
$stmt->execute([$id]);
$submission = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$submission) {
    header("Location: faculty_dashboard.php");
    exit;
}

if (isset($_POST['grade'])) {
    $grade    = $_POST['grade'];
    $feedback = $_POST['feedback'];

    $stmt = $pdo->prepare("UPDATE submissions SET grade = ?, feedback = ? WHERE id = ?");
    $stmt->execute([$grade, $feedback, $id]);

    header("Location: faculty_dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Grade Submission — ADBU</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        /* ─── LIGHT THEME ─── */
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
            --shadow: 0 4px 24px rgba(14,125,171,0.10);
            --card-bg: rgba(255,255,255,0.90);
            --input-bg: #F7FBFF;
            --input-border: #C8E8F5;
            --bg-orb1: rgba(184,230,248,0.35);
            --bg-orb2: rgba(214,241,251,0.4);
            --orb1-grad: radial-gradient(circle at 40% 35%, #ffffff 0%, #B8E6F8 35%, #E0F4FC 60%, transparent 80%);
            --orb2-grad: radial-gradient(circle at 35% 30%, #ffffff 0%, #D6F1FB 45%, transparent 75%);
            --success-bg: #F0FFF4;
            --success-text: #276749;
            --success-border: #C6F6D5;
        }

        /* ─── DARK THEME ─── */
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
            --shadow: 0 4px 24px rgba(0,0,0,0.40);
            --card-bg: rgba(13,34,51,0.90);
            --input-bg: rgba(7,21,32,0.6);
            --input-border: #1A3D56;
            --bg-orb1: rgba(27,100,140,0.20);
            --bg-orb2: rgba(14,60,90,0.25);
            --orb1-grad: radial-gradient(circle at 40% 35%, rgba(56,190,232,0.18) 0%, rgba(26,74,106,0.4) 45%, transparent 75%);
            --orb2-grad: radial-gradient(circle at 35% 30%, rgba(56,190,232,0.10) 0%, rgba(16,45,69,0.5) 55%, transparent 80%);
            --success-bg: rgba(39,103,73,0.15);
            --success-text: #9AE6B4;
            --success-border: rgba(154,230,180,0.2);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background-color: var(--bg);
            color: var(--ink);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background-image:
                radial-gradient(ellipse 80% 60% at 80% 20%, var(--bg-orb1) 0%, transparent 65%),
                radial-gradient(ellipse 50% 40% at 10% 90%, var(--bg-orb2) 0%, transparent 60%);
            transition: background-color 0.35s ease, color 0.35s ease;
            position: relative;
            overflow: hidden;
        }

        /* ─── BACKGROUND ORBS ─── */
        .bg-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(2px);
            pointer-events: none;
            transition: background 0.35s ease;
            z-index: 0;
        }
        .bg-orb-1 { width: 280px; height: 280px; top: -40px; right: 40px;  background: var(--orb1-grad); opacity: 0.65; }
        .bg-orb-2 { width: 160px; height: 160px; top:  80px; right: 180px; background: var(--orb2-grad); opacity: 0.50; }
        .bg-orb-3 { width: 100px; height: 100px; bottom: 60px; left: 8%;   background: var(--orb1-grad); opacity: 0.40; }

        .bg-ring {
            position: fixed;
            border-radius: 50%;
            border: 1px solid var(--border);
            pointer-events: none;
            transition: border-color 0.35s ease;
            z-index: 0;
        }
        .bg-ring-1 { width: 320px; height: 320px; top: -30px; right: 10px; opacity: 0.45; }
        .bg-ring-2 { width: 210px; height: 210px; top:  50px; right: 70px; opacity: 0.35; }

        /* ─── CARD ─── */
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-soft);
            border-radius: 18px;
            padding: 40px 36px;
            width: 100%;
            max-width: 500px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            position: relative;
            z-index: 1;
            animation: fadeUp 0.55s ease both;
            transition: background 0.35s ease, border-color 0.35s ease;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            border-radius: 18px 18px 0 0;
            background: linear-gradient(90deg, var(--crystal-1), var(--accent), var(--crystal-1));
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(22px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* ─── CARD HEADER ─── */
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
        }

        .card-logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
        }

        .card-logo img {
            width: 34px;
            height: 34px;
            object-fit: contain;
        }

        .card-logo-text {
            font-family: 'Playfair Display', serif;
            font-size: 17px;
            font-weight: 700;
            color: var(--ink);
            letter-spacing: -0.3px;
            transition: color 0.35s ease;
        }

        .card-logo-text span { color: var(--accent); }

        /* ─── THEME TOGGLE ─── */
        .theme-toggle {
            font-size: 17px;
            background: var(--accent-light);
            border: 1.5px solid var(--border);
            border-radius: 8px;
            width: 38px;
            height: 34px;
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

        /* ─── TITLE ─── */
        .card-title {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 6px;
            letter-spacing: -0.4px;
            transition: color 0.35s ease;
        }

        .card-sub {
            font-size: 13px;
            color: var(--ink-soft);
            font-weight: 300;
            margin-bottom: 24px;
            transition: color 0.35s ease;
        }

        /* ─── SUBMISSION INFO BOX ─── */
        .info-box {
            background: var(--accent-light);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 24px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            transition: background 0.35s ease, border-color 0.35s ease;
        }

        .info-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }

        .info-row .info-icon { font-size: 14px; flex-shrink: 0; }

        .info-row .info-label {
            color: var(--ink-soft);
            font-weight: 500;
            min-width: 80px;
            transition: color 0.35s ease;
        }

        .info-row .info-value {
            color: var(--ink);
            font-weight: 400;
            transition: color 0.35s ease;
        }

        .info-row .info-value strong {
            font-weight: 600;
            color: var(--accent);
        }

        /* ─── EXISTING GRADE BADGE ─── */
        .graded-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: var(--success-bg);
            color: var(--success-text);
            border: 1px solid var(--success-border);
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 20px;
            transition: background 0.35s ease, color 0.35s ease;
        }

        /* ─── DIVIDER ─── */
        .divider {
            height: 1px;
            background: var(--border-soft);
            margin: 22px 0;
            transition: background 0.35s ease;
        }

        /* ─── LABELS ─── */
        label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 0.5px;
            color: var(--ink-soft);
            margin-bottom: 6px;
            text-transform: uppercase;
            transition: color 0.35s ease;
        }

        /* ─── INPUTS ─── */
        input[type="text"],
        input[type="number"],
        textarea {
            width: 100%;
            padding: 11px 14px;
            margin-bottom: 16px;
            border-radius: 8px;
            border: 1.5px solid var(--input-border);
            background: var(--input-bg);
            color: var(--ink);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 400;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.35s ease, color 0.35s ease;
            outline: none;
            resize: vertical;
        }

        input:focus, textarea:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(27,158,204,0.15);
        }

        textarea { min-height: 110px; }

        /* ─── POINTS HINT ─── */
        .points-hint {
            font-size: 11px;
            color: var(--ink-soft);
            margin-top: -12px;
            margin-bottom: 16px;
            transition: color 0.35s ease;
        }

        /* ─── SUBMIT BUTTON ─── */
        .btn-submit {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-mid) 100%);
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 15px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 12px rgba(27,158,204,0.30);
            margin-top: 4px;
        }

        .btn-submit:hover {
            background: linear-gradient(135deg, #22AADB 0%, var(--accent) 100%);
            box-shadow: 0 4px 18px rgba(27,158,204,0.40);
            transform: translateY(-1px);
        }

        /* ─── BACK LINK ─── */
        .back-link {
            text-align: center;
            font-size: 13px;
            color: var(--ink-soft);
            transition: color 0.35s ease;
        }

        .back-link a {
            color: var(--accent);
            font-weight: 500;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .back-link a:hover {
            color: var(--accent-mid);
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .card { padding: 30px 22px; }
        }
    </style>
</head>
<body>


<div class="bg-orb bg-orb-1"></div>
<div class="bg-orb bg-orb-2"></div>
<div class="bg-orb bg-orb-3"></div>
<div class="bg-ring bg-ring-1"></div>
<div class="bg-ring bg-ring-2"></div>

<div class="card">

    
    <div class="card-header">
        <a class="card-logo">
            <img src="assets/images/adbu.png" alt="Classroom Banner" style="width:50%; max-width:60px; display:block; margin:10px auto;">
            <span class="card-logo-text">ADBU Online Assignment Submission System</span>
        </a>
        <button class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle theme">🌙</button>
    </div>

    <h2 class="card-title">Grade Submission</h2>
    <p class="card-sub">Review and assign a grade with feedback</p>

   
    <?php if ($submission): ?>
    <div class="info-box">
        <div class="info-row">
            <span class="info-icon">📋</span>
            <span class="info-label">Assignment</span>
            <span class="info-value"><strong><?= htmlspecialchars($submission['assignment_title'] ?? '—') ?></strong></span>
        </div>
        <div class="info-row">
            <span class="info-icon">👤</span>
            <span class="info-label">Student</span>
            <span class="info-value"><?= htmlspecialchars($submission['student_name'] ?? '—') ?></span>
        </div>
        <div class="info-row">
            <span class="info-icon">📅</span>
            <span class="info-label">Due Date</span>
            <span class="info-value"><?= htmlspecialchars($submission['due_date'] ?? '—') ?></span>
        </div>
        <?php if (!empty($submission['max_points'])): ?>
        <div class="info-row">
            <span class="info-icon">🏆</span>
            <span class="info-label">Max Points</span>
            <span class="info-value"><?= (int)$submission['max_points'] ?> pts</span>
        </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($submission['grade'])): ?>
    <div class="graded-badge">
        ✅ Already graded: <strong><?= htmlspecialchars($submission['grade']) ?></strong>
        <?php if (!empty($submission['max_points'])): ?>/ <?= (int)$submission['max_points'] ?>
        <?php endif; ?>
        — updating will overwrite
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <!-- Grading form -->
    <form method="POST">

        <label for="grade">Grade / Score</label>
        <input
            type="text"
            name="grade"
            id="grade"
            placeholder="e.g. 85 or A+"
            value="<?= htmlspecialchars($submission['grade'] ?? '') ?>"
            required>
        <?php if (!empty($submission['max_points'])): ?>
        <p class="points-hint">Out of <?= (int)$submission['max_points'] ?> points</p>
        <?php endif; ?>

        <label for="feedback">Feedback</label>
        <textarea
            name="feedback"
            id="feedback"
            placeholder="Write your comments or feedback for the student…"><?= htmlspecialchars($submission['feedback'] ?? '') ?></textarea>

        <button type="submit" name="grade" class="btn-submit">Submit Grade →</button>

    </form>

    <div class="divider"></div>

    <div class="back-link">
        <a href="faculty_dashboard.php">← Back to Dashboard</a>
    </div>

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
