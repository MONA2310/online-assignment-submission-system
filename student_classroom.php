<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'student') {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['user']['id'];
$class_id   = $_GET['id'] ?? null;

if (!$class_id) { echo "Class ID not specified."; exit; }

$stmt = $pdo->prepare("
    SELECT s.*, u.name AS teacher_name
    FROM subjects s
    JOIN users u ON s.faculty_id = u.id
    WHERE s.id = ?
");
$stmt->execute([$class_id]);
$class = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$class) { echo "Class not found."; exit; }

$stmt = $pdo->prepare("SELECT * FROM enrollments WHERE student_id = ? AND subject_id = ?");
$stmt->execute([$student_id, $class_id]);
if (!$stmt->fetch()) { echo "You are not enrolled in this class."; exit; }

$stmt = $pdo->prepare("SELECT * FROM assignments WHERE subject_id = ? ORDER BY due_date ASC");
$stmt->execute([$class_id]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$upload_error   = "";
$upload_success = "";
$max_files      = 10;

if (isset($_POST['submit_assignment'])) {
    if (!empty($_FILES['assignment_files']['name'][0]) && isset($_POST['assignment_id'])) {
        $assignment_id = (int)$_POST['assignment_id'];

        $stmt = $pdo->prepare("SELECT COUNT(*) as file_count FROM submissions WHERE student_id=? AND assignment_id=?");
        $stmt->execute([$student_id, $assignment_id]);
        $existing_files = (int)$stmt->fetch(PDO::FETCH_ASSOC)['file_count'];

        $files       = $_FILES['assignment_files'];
        $total_files = count($files['name']);

        if (($existing_files + $total_files) > $max_files) {
            $upload_error = "You can upload a maximum of $max_files files per assignment.";
        } else {
            $upload_dir = __DIR__ . "/uploads/";
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

            for ($i = 0; $i < $total_files; $i++) {
                $filename = basename($files['name'][$i]);
                $ext      = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg','jpeg','png','pdf','doc','docx'])) {
                    $upload_error = "Invalid file type: $filename";
                    break;
                }
                $tmp_name = $files['tmp_name'][$i];
                $new_name = time() . "_" . rand(1000,9999) . "_" . $filename;
                if (move_uploaded_file($tmp_name, $upload_dir . $new_name)) {
                    $stmt = $pdo->prepare("INSERT INTO submissions (assignment_id, student_id, file_name, submitted_at) VALUES (?, ?, ?, NOW())");
                    $stmt->execute([$assignment_id, $student_id, $new_name]);
                } else {
                    $upload_error = "Failed to upload $filename";
                    break;
                }
            }
            if (empty($upload_error)) $upload_success = "Files uploaded successfully!";
        }
    } else {
        $upload_error = "No files selected or assignment not specified.";
    }
}

$stmt = $pdo->prepare("
    SELECT sub.*, a.title AS assignment_title
    FROM submissions sub
    JOIN assignments a ON sub.assignment_id = a.id
    WHERE sub.student_id = ? AND a.subject_id = ?
    ORDER BY sub.submitted_at DESC
");
$stmt->execute([$student_id, $class_id]);
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$classColor = $class['color'] ?? '#1B9ECC';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?= htmlspecialchars($class['name']) ?> — ADBU</title>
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
            --section-bg: #F7FBFF;
            --input-bg: #F7FBFF;
            --input-border: #C8E8F5;
            --success-bg: #F0FFF4;
            --success-text: #276749;
            --success-border: #C6F6D5;
            --error-bg: #FFF5F5;
            --error-text: #C53030;
            --error-border: #FED7D7;
            --danger: #E53E3E;
            --danger-light: #FFF5F5;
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
            --section-bg: rgba(7,21,32,0.5);
            --input-bg: rgba(7,21,32,0.6);
            --input-border: #1A3D56;
            --success-bg: rgba(39,103,73,0.15);
            --success-text: #9AE6B4;
            --success-border: rgba(154,230,180,0.2);
            --error-bg: rgba(197,48,48,0.15);
            --error-text: #FEB2B2;
            --error-border: rgba(254,178,178,0.2);
            --danger: #FC8181;
            --danger-light: rgba(252,129,129,0.10);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--bg);
            color: var(--ink);
            min-height: 100vh;
            transition: background 0.35s ease, color 0.35s ease;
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
        .nav-actions { display: flex; align-items: center; gap: 10px; }

        .theme-toggle {
            font-size: 16px;
            background: var(--accent-light);
            border: 1.5px solid var(--border);
            border-radius: 8px;
            width: 36px; height: 33px;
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

        .btn-logout:hover { background: var(--danger); color: #fff; }

       
        .page-wrap {
            max-width: 860px;
            margin: 0 auto;
            padding: 32px 24px 60px;
        }

       
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 500;
            color: var(--accent);
            text-decoration: none;
            margin-bottom: 24px;
            transition: color 0.2s ease;
        }

        .back-link:hover { color: var(--accent-mid); }

        
        .class-hero {
            background: var(--card-bg);
            border: 1px solid var(--border-soft);
            border-left: 5px solid <?= htmlspecialchars($classColor) ?>;
            border-radius: 16px;
            padding: 24px 28px;
            margin-bottom: 28px;
            box-shadow: var(--shadow-sm);
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 16px;
            transition: background 0.35s ease, border-color 0.35s ease;
        }

        .class-hero h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--ink);
            letter-spacing: -0.4px;
            margin-bottom: 8px;
            transition: color 0.35s ease;
        }

        .class-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .meta-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            background: var(--accent-light);
            color: var(--ink-soft);
            border: 1px solid var(--border);
            transition: background 0.35s ease, color 0.35s ease;
        }

        .stats-row { display: flex; gap: 14px; flex-wrap: wrap; }

        .stat-box {
            text-align: center;
            padding: 10px 20px;
            background: var(--section-bg);
            border: 1px solid var(--border-soft);
            border-radius: 10px;
            transition: background 0.35s ease;
        }

        .stat-num {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--accent);
        }

        .stat-label {
            font-size: 11px;
            color: var(--ink-soft);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

       
        .msg {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            line-height: 1.5;
            margin-bottom: 22px;
            border: 1px solid transparent;
            transition: background 0.35s ease, color 0.35s ease;
        }

        .msg.success { background: var(--success-bg); color: var(--success-text); border-color: var(--success-border); }
        .msg.error   { background: var(--error-bg);   color: var(--error-text);   border-color: var(--error-border); }

       
        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--ink);
            margin: 28px 0 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: color 0.35s ease;
        }

        
        .assignment-card {
            background: var(--card-bg);
            border: 1px solid var(--border-soft);
            border-radius: 14px;
            padding: 22px 24px;
            margin-bottom: 16px;
            box-shadow: var(--shadow-sm);
            position: relative;
            overflow: hidden;
            transition: background 0.35s ease, border-color 0.35s ease, transform 0.2s ease, box-shadow 0.2s ease;
        }

        .assignment-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--crystal-1), var(--accent), var(--crystal-1));
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .assignment-card:hover { transform: translateY(-2px); box-shadow: var(--shadow); }
        .assignment-card:hover::before { opacity: 1; }

        .assignment-card h4 {
            font-weight: 600;
            font-size: 0.97rem;
            color: var(--ink);
            margin-bottom: 6px;
            transition: color 0.35s ease;
        }

        .a-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 12px;
            color: var(--ink-soft);
            margin-bottom: 12px;
            transition: color 0.35s ease;
        }

        .a-meta span { display: flex; align-items: center; gap: 4px; }
        .a-meta .overdue { color: var(--danger); font-weight: 500; }

        .a-desc {
            font-size: 13px;
            color: var(--ink-soft);
            line-height: 1.6;
            margin-bottom: 14px;
            font-weight: 300;
            transition: color 0.35s ease;
        }

        .download-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 500;
            color: var(--accent);
            text-decoration: none;
            padding: 5px 12px;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: var(--accent-light);
            margin-bottom: 14px;
            transition: all 0.2s ease;
        }

        .download-link:hover { background: var(--accent); color: #fff; }

       
        .upload-zone {
            background: var(--section-bg);
            border: 1.5px dashed var(--border);
            border-radius: 10px;
            padding: 16px 18px;
            transition: border-color 0.2s ease, background 0.35s ease;
        }

        .upload-zone:hover { border-color: var(--accent); }

        .upload-zone .zone-label {
            display: block;
            font-size: 11px;
            font-weight: 500;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: var(--ink-soft);
            margin-bottom: 10px;
            transition: color 0.35s ease;
        }

        .file-input-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        input[type="file"] {
            font-size: 13px;
            color: var(--ink-soft);
            flex: 1;
            min-width: 0;
        }

        .file-hint {
            font-size: 11px;
            color: var(--ink-soft);
            margin-top: 8px;
            transition: color 0.35s ease;
        }

        .btn-upload {
            padding: 8px 20px;
            border: none;
            border-radius: 7px;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-mid) 100%);
            color: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(27,158,204,0.28);
            white-space: nowrap;
        }

        .btn-upload:hover {
            background: linear-gradient(135deg, #22AADB 0%, var(--accent) 100%);
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(27,158,204,0.38);
        }

       
        .submission-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 16px;
            background: var(--section-bg);
            border: 1px solid var(--border-soft);
            border-radius: 10px;
            margin-bottom: 10px;
            flex-wrap: wrap;
            transition: background 0.35s ease, border-color 0.35s ease;
        }

        .sub-info { flex: 1; min-width: 0; }

        .sub-title {
            font-size: 11px;
            font-weight: 600;
            color: var(--accent);
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 3px;
        }

        .sub-file {
            font-size: 13px;
            color: var(--ink);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            transition: color 0.35s ease;
        }

        .sub-date {
            font-size: 11px;
            color: var(--ink-soft);
            margin-top: 2px;
            transition: color 0.35s ease;
        }

        .sub-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            font-weight: 500;
            color: var(--accent);
            text-decoration: none;
            padding: 5px 12px;
            border: 1px solid var(--border);
            border-radius: 6px;
            background: var(--accent-light);
            white-space: nowrap;
            flex-shrink: 0;
            transition: all 0.2s ease;
        }

        .sub-link:hover { background: var(--accent); color: #fff; }

        
        .empty-state {
            text-align: center;
            padding: 36px 20px;
            color: var(--ink-soft);
            font-size: 14px;
            font-weight: 300;
        }

        .empty-state .empty-icon { font-size: 2.4rem; margin-bottom: 10px; }
 
        @media (max-width: 600px) {
            .page-wrap { padding: 20px 16px 48px; }
            .class-hero { padding: 18px 20px; }
            .assignment-card { padding: 18px; }
            .file-input-row { flex-direction: column; align-items: flex-start; }
            .btn-upload { width: 100%; }
            .navbar { padding: 14px 18px; }
        }
    </style>
</head>
<body>

<div class="navbar">
    <a class="card-logo">
            <img src="assets/images/adbu.png" alt="Classroom Banner" style="width:50%; max-width:60px; display:block; margin:10px auto;">
            <span class="card-logo-text">ADBU Online Assignment Submission System</span>
        </a>
    <div class="nav-actions">
        <button class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle theme">🌙</button>
        <a href="logout.php" class="btn-logout">Logout</a>
    </div>
</div>

<div class="page-wrap">

    <a href="student_dashboard.php" class="back-link">← Back to Dashboard</a>

    
    <div class="class-hero">
        <div>
            <h2><?= htmlspecialchars($class['name']) ?></h2>
            <div class="class-meta">
                <span class="meta-chip"> ˚˖𓍢ִ໋❀<?= htmlspecialchars($class['code']) ?></span>
                <span class="meta-chip"> ˚˖𓍢ִ໋❀<?= htmlspecialchars($class['teacher_name']) ?></span>
                <?php if (!empty($class['section'])): ?>
                <span class="meta-chip"> ˚˖𓍢ִ໋❀<?= htmlspecialchars($class['section']) ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="stats-row">
            <div class="stat-box">
                <div class="stat-num"><?= count($assignments) ?></div>
                <div class="stat-label">Assignments</div>
            </div>
            <div class="stat-box">
                <div class="stat-num"><?= count($submissions) ?></div>
                <div class="stat-label">Submitted</div>
            </div>
        </div>
    </div>

    
    <?php if ($upload_error): ?>
    <div class="msg error">Error! <?= htmlspecialchars($upload_error) ?></div>
    <?php endif; ?>
    <?php if ($upload_success): ?>
    <div class="msg success">Success! <?= htmlspecialchars($upload_success) ?></div>
    <?php endif; ?>

   
    <div class="section-title"> Assignments</div>

    <?php if ($assignments): ?>
        <?php foreach ($assignments as $a):
            $isOverdue = strtotime($a['due_date']) < time();
        ?>
        <div class="assignment-card">
            <h4><?= htmlspecialchars($a['title']) ?></h4>

            <div class="a-meta">
                <span class="<?= $isOverdue ? 'overdue' : '' ?>">
                     <?= htmlspecialchars($a['due_date']) ?><?= $isOverdue ? ' · Overdue' : '' ?>
                *</span>
                <?php if (!empty($a['points'])): ?>
                <span> <?= (int)$a['points'] ?> pts</span>
                <?php endif; ?>
            </div>

            <?php if (!empty($a['description'])): ?>
            <p class="a-desc"><?= htmlspecialchars($a['description']) ?></p>
            <?php endif; ?>

            <?php if (!empty($a['file_name'])): ?>
            <a href="uploads/<?= htmlspecialchars($a['file_name']) ?>" target="_blank" class="download-link">
                 Download Attachment
            </a>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="assignment_id" value="<?= $a['id'] ?>">
                <div class="upload-zone">
                    <span class="zone-label">Upload your files</span>
                    <div class="file-input-row">
                        <input type="file" name="assignment_files[]" multiple required>
                        <button type="submit" name="submit_assignment" class="btn-upload">Upload →</button>
                    </div>
                    <p class="file-hint">Allowed: jpg, jpeg, png, pdf, doc, docx &nbsp;·&nbsp; Max <?= $max_files ?> files</p>
                </div>
            </form>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="empty-state">
            <p>No assignments posted yet.</p>
        </div>
    <?php endif; ?>

   
    <?php if ($submissions): ?>
    <div class="section-title"> Your Submissions</div>
    <?php foreach ($submissions as $sub): ?>
        <?php if (!empty($sub['file_name'])): ?>
        <div class="submission-item">
            <div class="sub-info">
                <div class="sub-title">𐙚‧₊˚📒<?= htmlspecialchars($sub['assignment_title']) ?></div>
                <div class="sub-file">📄 <?= htmlspecialchars($sub['file_name']) ?></div>
                <div class="sub-date">Uploaded <?= htmlspecialchars($sub['submitted_at']) ?></div>
            </div>
            <a href="uploads/<?= htmlspecialchars($sub['file_name']) ?>" target="_blank" class="sub-link">
               ‧₊ ᵎᵎ 🍒 ⋅ ˚✮ View File
            </a>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>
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
