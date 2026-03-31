<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'faculty') {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Assignment ID missing.");
}

$assignment_id = $_GET['id'];

/* ══════════════════════════════════════════════════════════════
   AJAX ENDPOINT — called by fetch(), returns JSON, then exits
   ══════════════════════════════════════════════════════════════ */
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
) {
    header('Content-Type: application/json');

    $submission_id = (int)($_POST['submission_id'] ?? 0);
    $grade_raw     = $_POST['grade'] ?? '';

    if (!$submission_id || $grade_raw === '') {
        echo json_encode(['success' => false, 'error' => 'Missing data.']);
        exit;
    }

    /* fetch max points for clamping */
    $a = $pdo->prepare("SELECT points FROM assignments WHERE id = ?");
    $a->execute([$assignment_id]);
    $aRow    = $a->fetch(PDO::FETCH_ASSOC);
    $max_pts = (int)($aRow['points'] ?? 100);

    $grade_int = max(0, min((int)$grade_raw, $max_pts));

    $upd = $pdo->prepare("UPDATE submissions SET grade = ? WHERE id = ?");
    $upd->execute([$grade_int, $submission_id]);

    echo json_encode(['success' => true, 'grade' => $grade_int]);
    exit;
}

/* ══════════════════════════════════════════════════════════════
   NORMAL PAGE LOAD
   ══════════════════════════════════════════════════════════════ */

/* ── Fetch assignment ── */
$stmt = $pdo->prepare("SELECT * FROM assignments WHERE id = ?");
$stmt->execute([$assignment_id]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$assignment) die("Assignment not found.");

/* ── Fetch submissions ── */
$stmt = $pdo->prepare("
    SELECT s.*, u.name
    FROM submissions s
    JOIN users u ON s.student_id = u.id
    WHERE s.assignment_id = ?
    ORDER BY s.submitted_at ASC
");
$stmt->execute([$assignment_id]);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$graded_count  = count(array_filter($submissions, fn($s) => $s['grade'] !== null && $s['grade'] !== ''));
$pending_count = count($submissions) - $graded_count;
$max_points    = (int)($assignment['points'] ?? 100);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Submissions — ADBU</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>

/* ============================================================
   0. RESET
   ============================================================ */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }


/* ============================================================
   1. THEME VARIABLES
   ============================================================ */

/* -- Light (default) -- */
:root {
    --bg:           #F0F8FF;
    --surface:      #FFFFFF;
    --card-bg:      rgba(255,255,255,0.90);
    --nav-bg:       rgba(255,255,255,0.92);
    --input-bg:     #F7FBFF;

    --ink:          #0D1F2D;
    --ink-soft:     #4A6B82;

    --accent:       #1B9ECC;
    --accent-mid:   #0E7DAB;
    --accent-light: #E0F4FC;
    --crystal-1:    #B8E6F8;
    --crystal-2:    #D6F1FB;

    --border:       #C8E8F5;
    --border-soft:  #E0F2FA;
    --input-border: #C8E8F5;
    --shadow-sm:    0 2px 10px rgba(14,125,171,0.07);
    --shadow:       0 4px 24px rgba(14,125,171,0.10);

    --orb1-grad:    radial-gradient(circle at 40% 35%, #ffffff 0%, #B8E6F8 35%, #E0F4FC 60%, transparent 80%);
    --orb2-grad:    radial-gradient(circle at 35% 30%, #ffffff 0%, #D6F1FB 45%, transparent 75%);
    --bg-orb1:      rgba(184,230,248,0.35);
    --bg-orb2:      rgba(214,241,251,0.40);

    --danger:           #E53E3E;
    --danger-light:     #FFF5F5;
    --success-bg:       #F0FFF4;
    --success-text:     #276749;
    --success-border:   #C6F6D5;
    --pending-bg:       #FFF5F5;
    --pending-text:     #C53030;
    --pending-border:   #FED7D7;
    --error-bg:         #FFF5F5;
    --error-text:       #C53030;
    --error-border:     #FED7D7;
}

/* -- Dark -- */
body.dark-theme {
    --bg:           #071520;
    --surface:      #0D2233;
    --card-bg:      rgba(13,34,51,0.90);
    --nav-bg:       rgba(7,21,32,0.95);
    --input-bg:     rgba(7,21,32,0.60);

    --ink:          #E4F4FC;
    --ink-soft:     #7BBCD9;

    --accent:       #38BEE8;
    --accent-mid:   #1B9ECC;
    --accent-light: rgba(56,190,232,0.12);
    --crystal-1:    #1A4A6A;
    --crystal-2:    #102D45;

    --border:       #1A3D56;
    --border-soft:  #163347;
    --input-border: #1A3D56;
    --shadow-sm:    0 2px 10px rgba(0,0,0,0.25);
    --shadow:       0 4px 24px rgba(0,0,0,0.35);

    --orb1-grad:    radial-gradient(circle at 40% 35%, rgba(56,190,232,0.18) 0%, rgba(26,74,106,0.4) 45%, transparent 75%);
    --orb2-grad:    radial-gradient(circle at 35% 30%, rgba(56,190,232,0.10) 0%, rgba(16,45,69,0.5) 55%, transparent 80%);
    --bg-orb1:      rgba(27,100,140,0.20);
    --bg-orb2:      rgba(14,60,90,0.25);

    --danger:           #FC8181;
    --danger-light:     rgba(252,129,129,0.10);
    --success-bg:       rgba(39,103,73,0.15);
    --success-text:     #9AE6B4;
    --success-border:   rgba(154,230,180,0.20);
    --pending-bg:       rgba(197,48,48,0.15);
    --pending-text:     #FEB2B2;
    --pending-border:   rgba(254,178,178,0.20);
    --error-bg:         rgba(197,48,48,0.15);
    --error-text:       #FEB2B2;
    --error-border:     rgba(254,178,178,0.20);
}


/* ============================================================
   2. BASE / BODY
   ============================================================ */
body {
    font-family: 'DM Sans', sans-serif;
    background-color: var(--bg);
    background-image:
        radial-gradient(ellipse 80% 60% at 80% 20%, var(--bg-orb1) 0%, transparent 65%),
        radial-gradient(ellipse 50% 40% at 10% 90%, var(--bg-orb2) 0%, transparent 60%);
    color: var(--ink);
    min-height: 100vh;
    padding: 24px 20px 40px;
    transition: background-color 0.35s ease, color 0.35s ease;
    position: relative;
    overflow-x: hidden;
}


/* ============================================================
   3. BACKGROUND ORBS & RINGS
   ============================================================ */
.bg-orb {
    position: fixed;
    border-radius: 50%;
    filter: blur(2px);
    pointer-events: none;
    z-index: 0;
    transition: background 0.35s ease;
}
.bg-orb-1 { width: 280px; height: 280px; top: -40px;   right: 40px;  background: var(--orb1-grad); opacity: 0.65; }
.bg-orb-2 { width: 160px; height: 160px; top:  80px;   right: 180px; background: var(--orb2-grad); opacity: 0.50; }
.bg-orb-3 { width: 100px; height: 100px; bottom: 60px; left: 8%;     background: var(--orb1-grad); opacity: 0.40; }

.bg-ring {
    position: fixed;
    border-radius: 50%;
    border: 1px solid var(--border);
    pointer-events: none;
    z-index: 0;
    transition: border-color 0.35s ease;
}
.bg-ring-1 { width: 320px; height: 320px; top: -30px; right: 10px; opacity: 0.45; }
.bg-ring-2 { width: 210px; height: 210px; top:  50px; right: 70px; opacity: 0.35; }


/* ============================================================
   4. PAGE WRAPPER
   ============================================================ */
.page-wrap {
    position: relative;
    z-index: 1;
    max-width: 680px;
    margin: 0 auto;
}


/* ============================================================
   5. TOP BAR
   ============================================================ */
.top-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 28px;
}

.logo-link {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
}
.logo-link img   { width: 34px; height: 34px; object-fit: contain; }
.logo-text {
    font-family: 'Playfair Display', serif;
    font-size: 17px;
    font-weight: 700;
    letter-spacing: -0.3px;
    color: var(--ink);
    transition: color 0.35s ease;
}
.logo-text span  { color: var(--accent); }

.theme-toggle {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 34px;
    padding: 0;
    font-size: 17px;
    background: var(--accent-light);
    border: 1.5px solid var(--border);
    border-radius: 8px;
    cursor: pointer;
    transition: background 0.25s ease, border-color 0.25s ease, transform 0.15s ease;
}
.theme-toggle:hover {
    background: var(--crystal-1);
    border-color: var(--accent);
    transform: scale(1.08);
}


/* ============================================================
   6. PAGE TITLE
   ============================================================ */
.page-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.55rem;
    font-weight: 700;
    letter-spacing: -0.4px;
    color: var(--ink);
    margin-bottom: 5px;
    transition: color 0.35s ease;
}
.page-sub {
    font-size: 13px;
    font-weight: 300;
    color: var(--ink-soft);
    margin-bottom: 22px;
    transition: color 0.35s ease;
}


/* ============================================================
   7. SUMMARY BAR
   ============================================================ */
.summary-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 26px;
}
.summary-pill {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 7px 14px;
    font-size: 13px;
    font-weight: 500;
    color: var(--ink-soft);
    background: var(--card-bg);
    border: 1px solid var(--border-soft);
    border-radius: 10px;
    box-shadow: var(--shadow-sm);
    backdrop-filter: blur(8px);
    transition: background 0.35s ease, color 0.35s ease;
}
.summary-pill strong {
    font-size: 15px;
    font-weight: 700;
    color: var(--accent);
}


/* ============================================================
   8. SUBMISSION CARDS
   ============================================================ */
.submissions-list {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.card {
    position: relative;
    overflow: hidden;
    padding: 24px 26px;
    background: var(--card-bg);
    border: 1px solid var(--border-soft);
    border-radius: 18px;
    box-shadow: var(--shadow);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    animation: fadeUp 0.45s ease both;
    transition: transform 0.22s ease, box-shadow 0.22s ease, background 0.35s ease;
}

/* crystal top line */
.card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    border-radius: 18px 18px 0 0;
    background: linear-gradient(90deg, var(--crystal-1), var(--accent), var(--crystal-1));
}

.card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 32px rgba(14,125,171,0.15);
}

@keyframes fadeUp {
    from { opacity: 0; transform: translateY(16px); }
    to   { opacity: 1; transform: translateY(0); }
}


/* ============================================================
   9. CARD INTERNALS
   ============================================================ */

/* top row */
.card-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 14px;
}

.student-name {
    font-family: 'Playfair Display', serif;
    font-size: 1.05rem;
    font-weight: 700;
    letter-spacing: -0.2px;
    color: var(--ink);
    transition: color 0.35s ease;
}
.submitted-at {
    margin-top: 3px;
    font-size: 12px;
    font-weight: 300;
    color: var(--ink-soft);
    transition: color 0.35s ease;
}

/* grade badge (top-right) */
.grade-badge {
    flex-shrink: 0;
    padding: 5px 13px;
    font-family: 'DM Sans', sans-serif;
    font-size: 0.82rem;
    font-weight: 600;
    border: 1.5px solid transparent;
    border-radius: 20px;
    white-space: nowrap;
    transition: background 0.3s ease, color 0.3s ease, border-color 0.3s ease;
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
}

/* divider */
.card-divider {
    height: 1px;
    background: var(--border-soft);
    margin: 14px 0;
    transition: background 0.35s ease;
}

/* file link */
.file-link {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 14px;
    font-size: 0.88rem;
    font-weight: 500;
    color: var(--accent);
    background: var(--accent-light);
    border: 1.5px solid var(--border);
    border-radius: 8px;
    text-decoration: none;
    margin-bottom: 16px;
    transition: background 0.2s ease, color 0.2s ease, border-color 0.2s ease;
}
.file-link:hover {
    background: var(--accent);
    color: #fff;
    border-color: var(--accent);
}

/* grade form row */
.grade-section-label {
    margin-bottom: 8px;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.6px;
    text-transform: uppercase;
    color: var(--ink-soft);
    transition: color 0.35s ease;
}

.grade-form {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.grade-form input[type="number"] {
    width: 120px;
    padding: 11px 14px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    font-weight: 400;
    color: var(--ink);
    background: var(--input-bg);
    border: 1.5px solid var(--input-border);
    border-radius: 8px;
    outline: none;
    transition: border-color 0.2s ease, box-shadow 0.2s ease,
                background 0.35s ease, color 0.35s ease;
}
.grade-form input[type="number"]:focus {
    border-color: var(--accent);
    box-shadow: 0 0 0 3px rgba(27,158,204,0.15);
}


/* ============================================================
   10. GRADE BUTTON STATES
   ============================================================ */

/* default */
.btn-grade {
    padding: 11px 22px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    font-weight: 500;
    color: #fff;
    background: linear-gradient(135deg, var(--accent) 0%, var(--accent-mid) 100%);
    border: 1.5px solid transparent;
    border-radius: 8px;
    cursor: pointer;
    white-space: nowrap;
    box-shadow: 0 2px 12px rgba(27,158,204,0.30);
    transition: background 0.2s ease, box-shadow 0.2s ease,
                transform 0.15s ease, color 0.2s ease,
                border-color 0.2s ease;
}
.btn-grade:hover:not(:disabled) {
    background: linear-gradient(135deg, #22AADB 0%, var(--accent) 100%);
    box-shadow: 0 4px 18px rgba(27,158,204,0.40);
    transform: translateY(-1px);
}

/* saving… (in-flight) */
.btn-grade.saving {
    background: var(--accent-light);
    color: var(--accent);
    border-color: var(--border);
    box-shadow: none;
    cursor: wait;
    transform: none;
}

/* graded successfully ✅ */
.btn-grade.graded-ok {
    background: var(--success-bg);
    color: var(--success-text);
    border-color: var(--success-border);
    box-shadow: none;
    cursor: default;
    transform: none;
    font-weight: 600;
}

/* error state */
.btn-grade.error {
    background: var(--error-bg);
    color: var(--error-text);
    border-color: var(--error-border);
    box-shadow: none;
    cursor: pointer;
    transform: none;
}

/* disabled while saving */
.btn-grade:disabled { pointer-events: none; }


/* ============================================================
   11. TOAST
   ============================================================ */
.toast {
    position: fixed;
    bottom: 28px;
    left: 50%;
    transform: translateX(-50%) translateY(20px);
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 22px;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    font-weight: 500;
    background: var(--success-bg);
    color: var(--success-text);
    border: 1.5px solid var(--success-border);
    border-radius: 12px;
    box-shadow: var(--shadow);
    backdrop-filter: blur(10px);
    z-index: 999;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s ease, transform 0.3s ease;
}
.toast.show {
    opacity: 1;
    transform: translateX(-50%) translateY(0);
}


/* ============================================================
   12. BACK LINK & EMPTY STATE
   ============================================================ */
.back-row {
    text-align: center;
    margin-top: 28px;
    font-size: 13px;
    color: var(--ink-soft);
    transition: color 0.35s ease;
}
.back-row a {
    color: var(--accent);
    font-weight: 500;
    text-decoration: none;
    transition: color 0.2s ease;
}
.back-row a:hover { color: var(--accent-mid); text-decoration: underline; }

.empty {
    padding: 50px 20px;
    text-align: center;
    color: var(--ink-soft);
    background: var(--card-bg);
    border: 1px solid var(--border-soft);
    border-radius: 18px;
    box-shadow: var(--shadow);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
    transition: background 0.35s ease, color 0.35s ease;
    position: relative;
    overflow: hidden;
}
.empty::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    border-radius: 18px 18px 0 0;
    background: linear-gradient(90deg, var(--crystal-1), var(--accent), var(--crystal-1));
}
.empty .icon { font-size: 2.8rem; margin-bottom: 12px; }
.empty p     { font-size: 14px; font-weight: 300; line-height: 1.6; }


/* ============================================================
   13. RESPONSIVE
   ============================================================ */
@media (max-width: 560px) {
    body         { padding: 18px 14px 32px; }
    .card        { padding: 20px 18px; }
    .card-top    { flex-direction: column; }
    .grade-badge { align-self: flex-start; }
    .bg-orb-1, .bg-orb-2 { display: none; }
}

    </style>
</head>
<body>

<!-- background -->
<div class="bg-orb bg-orb-1"></div>
<div class="bg-orb bg-orb-2"></div>
<div class="bg-orb bg-orb-3"></div>
<div class="bg-ring bg-ring-1"></div>
<div class="bg-ring bg-ring-2"></div>

<!-- toast -->
<div class="toast" id="toast">✅ Grade saved successfully!</div>

<div class="page-wrap">

    <!-- top bar -->
    <div class="top-bar">
        <a href="faculty_dashboard.php" class="logo-link">
            <img src="assets/images/adbu.png" alt="ADBU">
            <span class="logo-text">ADBU Online Assignment Submission System</span></span>
        </a>
        <button class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle theme">🌙</button>
    </div>

    <!-- title -->
    <div class="page-title">📋 <?= htmlspecialchars($assignment['title']) ?></div>
    <div class="page-sub">
        Student submissions
        <?php if ($assignment['points']): ?>
        &nbsp;·&nbsp; <?= $max_points ?> pts max
        <?php endif; ?>
    </div>

    <!-- summary bar -->
    <div class="summary-bar" id="summaryBar">
        <div class="summary-pill">📥 Total   <strong><?= count($submissions) ?></strong></div>
        <div class="summary-pill" id="gradedPill">✅ Graded  <strong id="gradedCount"><?= $graded_count ?></strong></div>
        <div class="summary-pill" id="pendingPill" <?= $pending_count === 0 ? 'style="display:none"' : '' ?>>
            ⏳ Pending <strong id="pendingCount"><?= $pending_count ?></strong>
        </div>
    </div>

    <!-- submissions -->
    <?php if ($submissions): ?>
    <div class="submissions-list">

    <?php foreach ($submissions as $i => $sub):
        $is_graded = ($sub['grade'] !== null && $sub['grade'] !== '');
    ?>
    <div class="card" style="animation-delay:<?= $i * 0.07 ?>s" id="card-<?= $sub['id'] ?>">

        <!-- student info + status badge -->
        <div class="card-top">
            <div>
                <div class="student-name">👤 <?= htmlspecialchars($sub['name']) ?></div>
                <div class="submitted-at">Submitted: <?= htmlspecialchars($sub['submitted_at']) ?></div>
            </div>
            <div class="grade-badge <?= $is_graded ? 'graded' : 'pending' ?>"
                 id="badge-<?= $sub['id'] ?>">
                <?= $is_graded
                    ? '✅ ' . $sub['grade'] . ' / ' . $max_points . ' pts'
                    : '⏳ Not graded' ?>
            </div>
        </div>

        <!-- file -->
        <a class="file-link"
           href="uploads/<?= htmlspecialchars($sub['file_name']) ?>"
           target="_blank">
            📂 View Submitted File
        </a>

        <div class="card-divider"></div>

        <!-- grade form -->
        <div class="grade-section-label">Assign Grade</div>
        <div class="grade-form">
            <input  type="number"
                    id="input-<?= $sub['id'] ?>"
                    value="<?= htmlspecialchars($sub['grade'] ?? '') ?>"
                    placeholder="0 – <?= $max_points ?>"
                    min="0"
                    max="<?= $max_points ?>"
                    step="1"
                    data-id="<?= $sub['id'] ?>">

            <button class="btn-grade <?= $is_graded ? 'graded-ok' : '' ?>"
                    id="btn-<?= $sub['id'] ?>"
                    <?= $is_graded ? 'disabled' : '' ?>
                    onclick="submitGrade(<?= $sub['id'] ?>)">
                <?= $is_graded ? '✅ Graded Successfully' : 'Save Grade →' ?>
            </button>
        </div>

    </div>
    <?php endforeach; ?>

    </div>

    <?php else: ?>
    <div class="empty">
        <div class="icon">📭</div>
        <p>No submissions yet for this assignment.</p>
    </div>
    <?php endif; ?>

    <!-- back link -->
    <div class="back-row">
        <a href="faculty_dashboard.php">← Back to Dashboard</a>
    </div>

</div><!-- /.page-wrap -->

<script>
/* ──────────────────────────────────────────────────────────
   THEME
────────────────────────────────────────────────────────── */
function toggleTheme() {
    const body   = document.body;
    const button = document.querySelector('.theme-toggle');
    body.classList.toggle('dark-theme');
    const isDark = body.classList.contains('dark-theme');
    button.textContent = isDark ? '☀️' : '🌙';
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
}

window.addEventListener('DOMContentLoaded', () => {
    const button = document.querySelector('.theme-toggle');
    if (localStorage.getItem('theme') === 'dark') {
        document.body.classList.add('dark-theme');
        button.textContent = '☀️';
    }

    /* Re-enable button when faculty edits a graded input */
    document.querySelectorAll('input[type="number"][data-id]').forEach(input => {
        input.addEventListener('input', () => {
            const id  = input.dataset.id;
            const btn = document.getElementById('btn-' + id);
            if (btn.classList.contains('graded-ok')) {
                btn.disabled = false;
                btn.classList.remove('graded-ok');
                btn.textContent = 'Save Grade →';
            }
        });
    });
});

/* ──────────────────────────────────────────────────────────
   AJAX GRADE SUBMIT
────────────────────────────────────────────────────────── */
async function submitGrade(submissionId) {
    const input = document.getElementById('input-' + submissionId);
    const btn   = document.getElementById('btn-'   + submissionId);
    const badge = document.getElementById('badge-' + submissionId);

    const gradeVal = input.value.trim();
    if (gradeVal === '') {
        input.focus();
        input.style.borderColor = 'var(--error-text)';
        setTimeout(() => input.style.borderColor = '', 1500);
        return;
    }

    /* ── saving state ── */
    btn.disabled    = true;
    btn.classList.add('saving');
    btn.textContent = '⏳ Saving…';

    const formData = new FormData();
    formData.append('submission_id', submissionId);
    formData.append('grade',         gradeVal);

    try {
        const res  = await fetch(window.location.href, {
            method:  'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body:    formData
        });
        const data = await res.json();

        if (data.success) {
            /* ── graded-ok state ── */
            btn.classList.remove('saving');
            btn.classList.add('graded-ok');
            btn.textContent = '✅ Graded Successfully';
            /* keep disabled until input changes */

            /* update badge */
            badge.className = 'grade-badge graded';
            badge.textContent = '✅ ' + data.grade + ' / <?= $max_points ?> pts';

            /* update input to clamped value */
            input.value = data.grade;

            /* update summary counters */
            updateSummary();

            /* toast */
            showToast('✅ Grade saved successfully!');

        } else {
            /* ── error state ── */
            btn.disabled = false;
            btn.classList.remove('saving');
            btn.classList.add('error');
            btn.textContent = '❌ Failed — retry';
            setTimeout(() => {
                btn.classList.remove('error');
                btn.textContent = 'Save Grade →';
            }, 2500);
        }

    } catch (err) {
        btn.disabled = false;
        btn.classList.remove('saving');
        btn.classList.add('error');
        btn.textContent = '❌ Failed — retry';
        setTimeout(() => {
            btn.classList.remove('error');
            btn.textContent = 'Save Grade →';
        }, 2500);
    }
}

/* ──────────────────────────────────────────────────────────
   UPDATE SUMMARY PILLS
────────────────────────────────────────────────────────── */
function updateSummary() {
    const graded  = document.querySelectorAll('.grade-badge.graded').length;
    const pending = document.querySelectorAll('.grade-badge.pending').length;

    document.getElementById('gradedCount').textContent  = graded;
    document.getElementById('pendingCount').textContent = pending;

    const pendingPill = document.getElementById('pendingPill');
    pendingPill.style.display = pending === 0 ? 'none' : '';
}

/* ──────────────────────────────────────────────────────────
   TOAST
────────────────────────────────────────────────────────── */
function showToast(msg) {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 3000);
}
</script>
</body>
</html>
