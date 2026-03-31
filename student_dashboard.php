<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];
$student_name = $_SESSION['user']['name'] ?? 'Student';

$join_error   = "";
$join_success = "";
if (isset($_POST['join_class'])) {
    $course_code = trim($_POST['course_code']);

    $find = $pdo->prepare("SELECT * FROM subjects WHERE LOWER(code) = LOWER(?)");
    $find->execute([$course_code]);
    $subject = $find->fetch(PDO::FETCH_ASSOC);

    if (!$subject) {
        $join_error = "Invalid course code. Please check and try again.";
    } else {
        $check = $pdo->prepare("SELECT * FROM enrollments WHERE student_id = ? AND subject_id = ?");
        $check->execute([$student_id, $subject['id']]);

        if ($check->fetch()) {
            $join_error = "You are already enrolled in this class.";
        } else {
            $insert = $pdo->prepare("INSERT INTO enrollments (student_id, subject_id) VALUES (?, ?)");
            $insert->execute([$student_id, $subject['id']]);
            $join_success = "Successfully joined <strong>" . htmlspecialchars($subject['name']) . "</strong>!";
        }
    }
}


$getClasses = $pdo->prepare("
    SELECT s.*, u.name AS teacher_name
    FROM enrollments e
    JOIN subjects s ON e.subject_id = s.id
    JOIN users u ON s.faculty_id = u.id
    WHERE e.student_id = ?
");
$getClasses->execute([$student_id]);
$classes = $getClasses->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Student Dashboard — ADBU</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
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
            --input-bg: #F7FBFF;
            --input-border: #C8E8F5;
            --bg-orb1: rgba(184,230,248,0.35);
            --bg-orb2: rgba(214,241,251,0.4);
            --danger: #E53E3E;
            --danger-light: #FFF5F5;
            --success-bg: #F0FFF4;
            --success-text: #276749;
            --success-border: #C6F6D5;
            --error-bg: #FFF5F5;
            --error-text: #C53030;
            --error-border: #FED7D7;
            --warning-bg: #FFFBEB;
            --warning-text: #92600A;
            --warning-border: #FDE68A;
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
            --input-bg: rgba(7,21,32,0.6);
            --input-border: #1A3D56;
            --bg-orb1: rgba(27,100,140,0.20);
            --bg-orb2: rgba(14,60,90,0.25);
            --danger: #FC8181;
            --danger-light: rgba(252,129,129,0.10);
            --success-bg: rgba(39,103,73,0.15);
            --success-text: #9AE6B4;
            --success-border: rgba(154,230,180,0.2);
            --error-bg: rgba(197,48,48,0.15);
            --error-text: #FEB2B2;
            --error-border: rgba(254,178,178,0.2);
            --warning-bg: rgba(146,96,10,0.15);
            --warning-text: #FBD38D;
            --warning-border: rgba(251,211,141,0.2);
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

        .nav-greeting {
            font-size: 13px;
            color: var(--ink-soft);
            font-weight: 400;
            transition: color 0.35s ease;
        }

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

       
        .main { padding: 32px; max-width: 1100px; margin: 0 auto; }

       
        .page-header {
            margin-bottom: 28px;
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

     
        .join-panel {
            background: var(--card-bg);
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            padding: 26px 28px;
            margin-bottom: 32px;
            box-shadow: var(--shadow-sm);
            position: relative;
            overflow: hidden;
            transition: background 0.35s ease, border-color 0.35s ease;
        }

     
        .join-panel::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--crystal-1), var(--accent), var(--crystal-1));
        }

        .join-panel-title {
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 4px;
            transition: color 0.35s ease;
        }

        .join-panel-sub {
            font-size: 12px;
            color: var(--ink-soft);
            font-weight: 300;
            margin-bottom: 16px;
            transition: color 0.35s ease;
        }

        .join-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        .join-form input[type="text"] {
            flex: 1;
            min-width: 160px;
            padding: 10px 14px;
            border-radius: 8px;
            border: 1.5px solid var(--input-border);
            background: var(--input-bg);
            color: var(--ink);
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 500;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.35s ease, color 0.35s ease;
        }

        .join-form input[type="text"]::placeholder {
            letter-spacing: 0.5px;
            text-transform: none;
            font-weight: 300;
            opacity: 0.6;
        }

        .join-form input[type="text"]:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(27,158,204,0.15);
        }

        .btn-join {
            padding: 10px 22px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-mid) 100%);
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 10px rgba(27,158,204,0.28);
            white-space: nowrap;
        }

        .btn-join:hover {
            background: linear-gradient(135deg, #22AADB 0%, var(--accent) 100%);
            box-shadow: 0 4px 16px rgba(27,158,204,0.38);
            transform: translateY(-1px);
        }

        
        .msg {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 9px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-top: 12px;
            border: 1px solid transparent;
            transition: background 0.35s ease, color 0.35s ease;
        }

        .msg.success { background: var(--success-bg); color: var(--success-text); border-color: var(--success-border); }
        .msg.error   { background: var(--error-bg);   color: var(--error-text);   border-color: var(--error-border); }
        .msg.warning { background: var(--warning-bg); color: var(--warning-text); border-color: var(--warning-border); }

       
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: color 0.35s ease;
        }

        .section-count {
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
            font-weight: 500;
            background: var(--accent-light);
            color: var(--accent);
            border: 1px solid var(--border);
            padding: 2px 8px;
            border-radius: 20px;
        }

      
        .class-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 18px;
        }

        .class-card {
            background: var(--card-bg);
            border: 1px solid var(--border-soft);
            border-radius: 14px;
            padding: 22px 20px;
            box-shadow: var(--shadow-sm);
            transition: transform 0.22s ease, box-shadow 0.22s ease, background 0.35s ease;
            position: relative;
            overflow: hidden;
            border-top: 3px solid #ccc;
        }

       
        .class-card::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--crystal-1), var(--accent), var(--crystal-1));
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .class-card:hover { transform: translateY(-4px); box-shadow: var(--shadow); }
        .class-card:hover::after { opacity: 1; }

        .class-code-badge {
            display: inline-block;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            padding: 3px 9px;
            border-radius: 20px;
            margin-bottom: 10px;
            background: var(--accent-light);
            color: var(--accent);
            border: 1px solid var(--border);
        }

        .class-name {
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 5px;
            letter-spacing: -0.2px;
            transition: color 0.35s ease;
        }

        .class-teacher {
            font-size: 13px;
            color: var(--ink-soft);
            font-weight: 400;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: color 0.35s ease;
        }

        .btn-enter {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 18px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-mid) 100%);
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(27,158,204,0.25);
        }

        .btn-enter:hover {
            background: linear-gradient(135deg, #22AADB 0%, var(--accent) 100%);
            box-shadow: 0 4px 14px rgba(27,158,204,0.35);
            transform: translateY(-1px);
        }

      
        .empty {
            text-align: center;
            padding: 50px 20px;
            color: var(--ink-soft);
            grid-column: 1 / -1;
            transition: color 0.35s ease;
        }

        .empty .icon { font-size: 3rem; margin-bottom: 12px; }
        .empty p { font-size: 14px; font-weight: 300; }
 
        @media (max-width: 600px) {
            .navbar { padding: 14px 18px; }
            .main { padding: 20px 16px; }
            .join-panel { padding: 22px 18px; }
            .nav-greeting { display: none; }
        }
    </style>
</head>
<body>


<nav class="navbar"><a class="card-logo">
            <img src="assets/images/adbu.png" alt="Classroom Banner" style="width:50%; max-width:60px; display:block; margin:10px auto;">
            <span class="card-logo-text">ADBU Online Assignment Submission System</span>
        </a>
        <span class="nav-greeting">👋 <?= htmlspecialchars($student_name) ?></span>
        <button class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle theme">🌙</button>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</nav>


<div class="main">

    
    <div class="page-header">
        <h2>My Classes</h2>
        <p>View your enrolled classes and join new ones using a course code</p>
    </div>

    
    <div class="join-panel">
        <div class="join-panel-title"> Join a Class</div>
        <div class="join-panel-sub">Enter the course code provided by your faculty</div>

        <form method="POST" class="join-form">
            <input type="text" name="course_code" placeholder="e.g. CS201"
                   maxlength="10" autocomplete="off" required>
            <button type="submit" name="join_class" class="btn-join">Join Class →</button>
        </form>

        <?php if ($join_error): ?>
        <div class="msg <?= $join_error === 'You are already enrolled in this class.' ? 'warning' : 'error' ?>">
            <span><?= $join_error === 'You are already enrolled in this class.' ? '⚠️' : '❌' ?></span>
            <span><?= htmlspecialchars($join_error) ?></span>
        </div>
        <?php endif; ?>

        <?php if ($join_success): ?>
        <div class="msg success">
            <span>✅</span>
            <span><?= $join_success ?></span>
        </div>
        <?php endif; ?>
    </div>

  
    <div class="section-title">
    Enrolled Classes
        <span class="section-count"><?= count($classes) ?></span>
    </div>

    <div class="class-grid">
        <?php if ($classes): ?>
            <?php foreach ($classes as $class):
                $color = $class['color'] ?? '#1B9ECC';
            ?>
            <div class="class-card" style="border-top-color: <?= htmlspecialchars($color) ?>">
                <div class="class-code-badge"
                     style="background:<?= htmlspecialchars($color) ?>22; color:<?= htmlspecialchars($color) ?>; border-color:<?= htmlspecialchars($color) ?>44">
                    <?= htmlspecialchars($class['code'] ?? '—') ?>
                </div>
                <div class="class-name"><?= htmlspecialchars($class['name']) ?></div>
                <div class="class-teacher">
                    🧔‍♂️ <?= htmlspecialchars($class['teacher_name']) ?>
                </div>
                <a href="/online_assignment_system/student_classroom.php?id=<?= $class['id'] ?>" class="btn-enter">
                    Enter Class →
                </a>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty">
                <div class="icon">📭</div>
                <p>You haven't joined any classes yet.<br>Use the code above to get started!</p>
            </div>
        <?php endif; ?>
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

       
        const input = document.querySelector('input[name="course_code"]');
        if (input) {
            input.addEventListener('input', () => {
                const pos = input.selectionStart;
                input.value = input.value.toUpperCase();
                input.setSelectionRange(pos, pos);
            });
        }
    });
</script>
</body>
</html>
