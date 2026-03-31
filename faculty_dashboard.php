<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'faculty') {
    header("Location: login.php");
    exit;
}

$faculty_id = $_SESSION['user']['id'];

$stmt = $pdo->prepare("
    SELECT a.*, s.name AS subject_name, s.code AS subject_code, s.color AS subject_color
    FROM assignments a
    LEFT JOIN subjects s ON a.subject_id = s.id
    WHERE a.faculty_id = ?
    ORDER BY a.due_date ASC
");
$stmt->execute([$faculty_id]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt2 = $pdo->prepare("SELECT * FROM subjects WHERE faculty_id = ? ORDER BY name ASC");
$stmt2->execute([$faculty_id]);
$subjects = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Faculty Dashboard — ADBU</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        /*LIGHT THEME */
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
            --sidebar-bg: rgba(255,255,255,0.95);
            --card-bg: #FFFFFF;
            --input-bg: #F7FBFF;
            --danger: #E53E3E;
            --danger-light: #FFF5F5;
            --overlay: rgba(13,31,45,0.45);
        }

        /*DARK THEME*/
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
            --sidebar-bg: rgba(10,28,44,0.98);
            --card-bg: rgba(13,34,51,0.90);
            --input-bg: rgba(7,21,32,0.6);
            --danger: #FC8181;
            --danger-light: rgba(252,129,129,0.10);
            --overlay: rgba(0,0,0,0.6);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--ink);
            min-height: 100vh;
            transition: background 0.35s ease, color 0.35s ease;
        }

        /*NAVBAR*/
        .navbar {
            background: var(--nav-bg);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            padding: 14px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 100;
            transition: background 0.35s ease, border-color 0.35s ease;
        }

        .left-nav { display: flex; align-items: center; gap: 14px; }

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

        .menu-btn {
            font-size: 20px;
            cursor: pointer;
            display: none;
            background: none;
            border: none;
            color: var(--ink);
            padding: 4px;
        }

        .nav-actions { display: flex; align-items: center; gap: 10px; }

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

    
        .container { display: flex; }

        /*SIDEBAR*/
        .sidebar {
            width: 230px;
            background: var(--sidebar-bg);
            min-height: calc(100vh - 57px);
            padding: 20px 14px;
            border-right: 1px solid var(--border);
            flex-shrink: 0;
            transition: background 0.35s ease, border-color 0.35s ease, left 0.3s ease;
        }

        .sidebar-section {
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: var(--ink-soft);
            padding: 10px 10px 4px;
            margin-top: 8px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 9px 12px;
            text-decoration: none;
            color: var(--ink);
            border-radius: 8px;
            margin-bottom: 2px;
            font-size: 0.88rem;
            font-weight: 500;
            transition: background 0.2s ease, color 0.2s ease;
        }

        .sidebar a:hover, .sidebar a.active {
            background: var(--accent-light);
            color: var(--accent);
        }

        .sidebar-subject-link {
            border-left: 3px solid transparent;
            padding-left: 10px !important;
            font-size: 0.82rem !important;
        }

        .sidebar-add {
            color: var(--accent) !important;
            font-weight: 600 !important;
        }

        /*MAIN*/
        .main { flex: 1; padding: 28px; overflow-x: hidden; }

       
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 26px;
            gap: 14px;
            flex-wrap: wrap;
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

        .header-actions { display: flex; gap: 10px; flex-wrap: wrap; }

         
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 18px;
            border-radius: 8px;
            font-size: 0.86rem;
            font-weight: 500;
            font-family: 'DM Sans', sans-serif;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-mid) 100%);
            color: #fff;
            box-shadow: 0 2px 10px rgba(27,158,204,0.28);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #22AADB 0%, var(--accent) 100%);
            box-shadow: 0 4px 16px rgba(27,158,204,0.38);
            transform: translateY(-1px);
        }

        .btn-outline {
            background: transparent;
            color: var(--accent);
            border: 1.5px solid var(--border);
        }

        .btn-outline:hover {
            background: var(--accent-light);
            border-color: var(--accent);
        }

       
        .filter-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }

        .filter-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--ink-soft);
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        .filter-chip {
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 0.79rem;
            font-weight: 500;
            cursor: pointer;
            border: 1.5px solid var(--border);
            background: var(--card-bg);
            color: var(--ink-soft);
            transition: all 0.2s ease;
        }

        .filter-chip:hover, .filter-chip.active {
            border-color: var(--accent);
            background: var(--accent-light);
            color: var(--accent);
        }

       
        .subjects-overview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
            gap: 14px;
            margin-bottom: 28px;
        }

        .subject-strip {
            background: var(--card-bg);
            border-radius: 10px;
            padding: 14px 16px;
            border-left: 4px solid #ccc;
            display: flex;
            flex-direction: column;
            gap: 4px;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-soft);
            border-left-width: 4px;
        }

        .subject-strip:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow);
        }

        .subject-strip .s-code {
            font-size: 0.70rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.6;
        }

        .subject-strip .s-name {
            font-weight: 600;
            font-size: 0.90rem;
        }

        .subject-strip .s-count {
            font-size: 0.76rem;
            color: var(--ink-soft);
        }

     
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--ink);
            transition: color 0.35s ease;
        }

     
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(270px, 1fr));
            gap: 18px;
        }

        .card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 14px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-soft);
            border-top-width: 3px;
            transition: transform 0.22s ease, box-shadow 0.22s ease, background 0.35s ease;
            position: relative;
            overflow: hidden;
        }

        
        .card::after {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--crystal-1), var(--accent), var(--crystal-1));
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .card:hover { transform: translateY(-4px); box-shadow: var(--shadow); }
        .card:hover::after { opacity: 1; }

        .card-subject-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.70rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 10px;
        }

        .card h4 {
            font-weight: 600;
            font-size: 0.95rem;
            margin-bottom: 6px;
            line-height: 1.4;
            color: var(--ink);
            transition: color 0.35s ease;
        }

        .card .due {
            font-size: 0.78rem;
            color: var(--ink-soft);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .card .due.overdue { color: var(--danger); }

        .card-actions {
            margin-top: 14px;
            display: flex;
            gap: 8px;
        }

        .card-actions a {
            font-size: 0.76rem;
            font-weight: 500;
            padding: 5px 12px;
            border-radius: 6px;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }

        .btn-view {
            background: var(--accent-light);
            color: var(--accent);
            border-color: var(--border);
        }

        .btn-view:hover {
            background: var(--accent);
            color: #fff;
            border-color: var(--accent);
        }

        .btn-edit {
            background: transparent;
            color: var(--ink-soft);
            border-color: var(--border);
        }

        .btn-edit:hover {
            background: var(--border-soft);
            color: var(--ink);
        }

        .btn-del {
            background: var(--danger-light);
            color: var(--danger);
            border-color: rgba(229,62,62,0.15);
        }

        .btn-del:hover {
            background: var(--danger);
            color: #fff;
        }

        
        .empty {
            text-align: center;
            padding: 50px 20px;
            color: var(--ink-soft);
        }

        .empty .icon { font-size: 3rem; margin-bottom: 12px; }

      
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: var(--overlay);
            z-index: 200;
            align-items: center;
            justify-content: center;
            padding: 20px;
            backdrop-filter: blur(4px);
        }

        .modal-overlay.open { display: flex; }

        .modal {
            background: var(--surface);
            border: 1px solid var(--border-soft);
            border-radius: 18px;
            padding: 32px;
            width: 100%;
            max-width: 460px;
            box-shadow: 0 24px 64px rgba(0,0,0,0.18);
            animation: slideUp 0.25s ease;
            position: relative;
            transition: background 0.35s ease, border-color 0.35s ease;
        }

       
        .modal::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            border-radius: 18px 18px 0 0;
            background: linear-gradient(90deg, var(--crystal-1), var(--accent), var(--crystal-1));
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .modal h3 {
            font-family: 'Playfair Display', serif;
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--ink);
            letter-spacing: -0.3px;
        }

        .form-group { margin-bottom: 15px; }

        .form-group label {
            display: block;
            font-size: 0.75rem;
            font-weight: 500;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 6px;
            color: var(--ink-soft);
            transition: color 0.35s ease;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 10px 14px;
            border-radius: 8px;
            border: 1.5px solid var(--border);
            background: var(--input-bg);
            color: var(--ink);
            font-size: 0.88rem;
            font-family: 'DM Sans', sans-serif;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.35s ease, color 0.35s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(27,158,204,0.15);
        }

        .color-row { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 4px; }

        .color-swatch {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            cursor: pointer;
            border: 2px solid transparent;
            transition: transform 0.15s ease, border-color 0.15s ease;
        }

        .color-swatch.selected, .color-swatch:hover {
            border-color: var(--ink);
            transform: scale(1.18);
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 22px;
        }

        .btn-cancel {
            background: transparent;
            color: var(--ink-soft);
            border: 1.5px solid var(--border);
        }

        .btn-cancel:hover {
            background: var(--border-soft);
            color: var(--ink);
        }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 768px) {
            .menu-btn { display: block; }

            .sidebar {
                position: fixed;
                left: -250px;
                top: 0;
                height: 100%;
                z-index: 150;
                padding-top: 70px;
                width: 240px;
                box-shadow: 4px 0 20px rgba(0,0,0,0.15);
            }

            .sidebar.active { left: 0; }
            .container { flex-direction: column; }
            .main { padding: 18px; }
        }
        .banner-img {
    width: 50px;        
    height: 60px;        
    object-fit: contain; 
    display: block;
    margin: 10px auto;    
}
    </style>
</head>
<body>

<div class="navbar">
    <div class="left-nav">
        <button class="menu-btn" onclick="toggleMenu()">☰</button>
         <a class="card-logo">
            <img src="assets/images/adbu.png" alt="Classroom Banner" style="width:50%; max-width:60px; display:block; margin:10px auto;">
            <span class="card-logo-text">ADBU Online Assignment Submission System</span>
        </a>
    </div>
    <div class="nav-actions">
        <button class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle theme">🌙</button>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<div class="container">


<div class="sidebar" id="sidebar">
    <div class="sidebar-section">Menu</div>
    <a href="#" class="active">🏠 Dashboard</a>
     <a href="#">👨‍🎓 Students</a>

    <div class="sidebar-section">Subjects</div>
    <?php foreach($subjects as $sub): ?>
    <a href="#"
       class="sidebar-subject-link"
       style="border-left-color:<?= htmlspecialchars($sub['color'] ?? '#1B9ECC') ?>"
       onclick="filterBySubject(<?= $sub['id'] ?>)">
        <?= htmlspecialchars($sub['code']) ?> — <?= htmlspecialchars($sub['name']) ?>
    </a>
    <?php endforeach; ?>
    </div>


<div class="main">

 
    <div class="page-header">
        <div>
            <h2>Your Dashboard</h2>
            <p>Manage your subjects and assignments</p>
        </div>
        <div class="header-actions">
            <a href="#" class="btn btn-outline" onclick="openSubjectModal()">＋ New Subject</a>
            <a href="create_assignment.php" class="btn btn-primary">＋ Create Assignment</a>
        </div>
    </div>

    
    <?php if ($subjects): ?>
    <div class="section-title">📚 Your Subjects</div>
    <div class="subjects-overview">
        <?php foreach($subjects as $sub):
            $count = 0;
            foreach($assignments as $a) if($a['subject_id'] == $sub['id']) $count++;
        ?>
        <div class="subject-strip"
             style="border-left-color:<?= htmlspecialchars($sub['color'] ?? '#1B9ECC') ?>"
             onclick="filterBySubject(<?= $sub['id'] ?>)">
            <span class="s-code"><?= htmlspecialchars($sub['code']) ?></span>
            <span class="s-name"><?= htmlspecialchars($sub['name']) ?></span>
            <span class="s-count"><?= $count ?> assignment<?= $count !== 1 ? 's' : '' ?></span>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    
    <div class="filter-bar">
        <span class="filter-label">Filter:</span>
        <span class="filter-chip active" onclick="filterBySubject(0)" id="chip-0">All</span>
        <?php foreach($subjects as $sub): ?>
        <span class="filter-chip" onclick="filterBySubject(<?= $sub['id'] ?>)" id="chip-<?= $sub['id'] ?>">
            <?= htmlspecialchars($sub['code']) ?>
        </span>
        <?php endforeach; ?>
    </div>

   
    <div class="section-title">🗂 Assignments</div>
    <div class="grid" id="assignmentGrid">
        <?php if ($assignments): ?>
        <?php foreach($assignments as $assignment):
            $color   = $assignment['subject_color'] ?? '#1B9ECC';
            $subName = $assignment['subject_name'] ?? 'No Subject';
            $subCode = $assignment['subject_code'] ?? '—';
            $isOverdue = strtotime($assignment['due_date']) < time();
        ?>
        <div class="card"
             style="border-top-color:<?= htmlspecialchars($color) ?>"
             data-subject="<?= (int)($assignment['subject_id'] ?? 0) ?>">

            <div class="card-subject-badge"
                 style="background:<?= htmlspecialchars($color) ?>22; color:<?= htmlspecialchars($color) ?>">
                📘 <?= htmlspecialchars($subCode) ?> · <?= htmlspecialchars($subName) ?>
            </div>

            <h4><?= htmlspecialchars($assignment['title']) ?></h4>

            <p class="due <?= $isOverdue ? 'overdue' : '' ?>">
                📅 Due: <?= htmlspecialchars($assignment['due_date']) ?>
                <?= $isOverdue ? ' · Overdue' : '' ?>
            </p>

            <div class="card-actions">
                <a href="view_submission.php?id=<?= $assignment['id'] ?>" class="btn-view">View</a>
                <a href="/online_assignment_system/edit_assignment.php?id=<?= $assignment['id'] ?>" class="btn-edit">Edit</a>
                <a href="delete_assignment.php?id=<?= $assignment['id'] ?>"
                   class="btn-del"
                   onclick="return confirm('Delete this assignment?')">Delete</a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php else: ?>
        <div class="empty" style="grid-column:1/-1">
            <div class="icon">📭</div>
            <p>No assignments yet. Create one to get started!</p>
        </div>
        <?php endif; ?>
    </div>

</div>
</div>


<div class="modal-overlay" id="subjectModal">
    <div class="modal">
        <h3>➕ Add New Subject</h3>

        <form method="POST" action="add_subject.php">
            <div class="form-group">
                <label>Subject Name</label>
                <input type="text" name="name" placeholder="e.g. Data Structures" required>
            </div>

            <div class="form-group">
                <label>Subject Code</label>
                <input type="text" name="code" placeholder="e.g. CS201" maxlength="10" required>
            </div>

            <div class="form-group">
                <label>Color Tag</label>
                <div class="color-row" id="colorRow">
                    <?php
                    $colors = ['#1B9ECC','#16a34a','#dc2626','#d97706','#7c3aed','#0891b2','#db2777','#65a30d'];
                    foreach($colors as $i => $c):
                    ?>
                    <div class="color-swatch <?= $i === 0 ? 'selected' : '' ?>"
                         style="background:<?= $c ?>"
                         data-color="<?= $c ?>"
                         onclick="selectColor(this)"></div>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="color" id="colorInput" value="<?= $colors[0] ?>">
            </div>

            <div class="form-group">
                <label>Section / Group <span style="opacity:0.5; text-transform:none; letter-spacing:0">(optional)</span></label>
                <input type="text" name="section" placeholder="e.g. Section A, Block 2">
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-cancel" onclick="closeSubjectModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Subject</button>
            </div>
        </form>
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

   
    function toggleMenu() {
        document.getElementById('sidebar').classList.toggle('active');
    }

    
    function filterBySubject(id) {
        document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
        const chip = document.getElementById('chip-' + id);
        if (chip) chip.classList.add('active');

        document.querySelectorAll('#assignmentGrid .card').forEach(card => {
            card.style.display = (id === 0 || parseInt(card.dataset.subject) === id) ? '' : 'none';
        });
    }

   
    function openSubjectModal()  { document.getElementById('subjectModal').classList.add('open'); }
    function closeSubjectModal() { document.getElementById('subjectModal').classList.remove('open'); }

    document.getElementById('subjectModal').addEventListener('click', function(e) {
        if (e.target === this) closeSubjectModal();
    });

   
    function selectColor(el) {
        document.querySelectorAll('.color-swatch').forEach(s => s.classList.remove('selected'));
        el.classList.add('selected');
        document.getElementById('colorInput').value = el.dataset.color;
    }
</script>
</body>
</html>
