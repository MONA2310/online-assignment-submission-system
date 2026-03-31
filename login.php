<?php
session_start();
require_once "config/db.php";

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $role     = $_POST['role'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = ?");
    $stmt->execute([$email, $role]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user'] = $user;
        header("Location: " . ($role === 'faculty' ? "faculty_dashboard.php" : "student_dashboard.php"));
        exit;
    } else {
        $error = "Invalid email or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Login — ADBU</title>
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
            --shadow: 0 4px 24px rgba(14,125,171,0.10);
            --card-bg: rgba(255,255,255,0.90);
            --input-bg: #F7FBFF;
            --input-border: #C8E8F5;
            --bg-orb1: rgba(184,230,248,0.35);
            --bg-orb2: rgba(214,241,251,0.4);
            --orb1-grad: radial-gradient(circle at 40% 35%, #ffffff 0%, #B8E6F8 35%, #E0F4FC 60%, transparent 80%);
            --orb2-grad: radial-gradient(circle at 35% 30%, #ffffff 0%, #D6F1FB 45%, transparent 75%);
            --error-bg: #FEE2E2;
            --error-text: #B91C1C;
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
            --shadow: 0 4px 24px rgba(0,0,0,0.40);
            --card-bg: rgba(13,34,51,0.90);
            --input-bg: rgba(7,21,32,0.6);
            --input-border: #1A3D56;
            --bg-orb1: rgba(27,100,140,0.20);
            --bg-orb2: rgba(14,60,90,0.25);
            --orb1-grad: radial-gradient(circle at 40% 35%, rgba(56,190,232,0.18) 0%, rgba(26,74,106,0.4) 45%, transparent 75%);
            --orb2-grad: radial-gradient(circle at 35% 30%, rgba(56,190,232,0.10) 0%, rgba(16,45,69,0.5) 55%, transparent 80%);
            --error-bg: rgba(185,28,28,0.15);
            --error-text: #FCA5A5;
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
            background-image:
                radial-gradient(ellipse 80% 60% at 80% 20%, var(--bg-orb1) 0%, transparent 65%),
                radial-gradient(ellipse 50% 40% at 10% 90%, var(--bg-orb2) 0%, transparent 60%);
            transition: background-color 0.35s ease, color 0.35s ease;
            padding: 20px;
            position: relative;
            overflow: hidden;
        }

       
        .bg-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(2px);
            pointer-events: none;
            transition: background 0.35s ease;
            z-index: 0;
        }
        .bg-orb-1 {
            width: 280px; height: 280px;
            top: -40px; right: 40px;
            background: var(--orb1-grad);
            opacity: 0.65;
        }
        .bg-orb-2 {
            width: 160px; height: 160px;
            top: 80px; right: 180px;
            background: var(--orb2-grad);
            opacity: 0.5;
        }
        .bg-orb-3 {
            width: 100px; height: 100px;
            bottom: 60px; left: 8%;
            background: var(--orb1-grad);
            opacity: 0.4;
        }
        .bg-ring {
            position: fixed;
            border-radius: 50%;
            border: 1px solid var(--border);
            pointer-events: none;
            transition: border-color 0.35s ease;
            z-index: 0;
        }
        .bg-ring-1 { width: 320px; height: 320px; top: -30px; right: 10px; opacity: 0.45; }
        .bg-ring-2 { width: 210px; height: 210px; top: 50px; right: 70px; opacity: 0.35; }

        
        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-soft);
            border-radius: 18px;
            padding: 40px 36px;
            width: 100%;
            max-width: 400px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            position: relative;
            z-index: 1;
            animation: fadeUp 0.55s ease both;
            transition: background 0.35s ease, border-color 0.35s ease, box-shadow 0.35s ease;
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
            width: 36px;
            height: 36px;
            object-fit: contain;
        }

        .card-logo-text {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            font-weight: 700;
            color: var(--ink);
            letter-spacing: -0.3px;
            transition: color 0.35s ease;
        }

        .card-logo-text span { color: var(--accent); }

       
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
            flex-shrink: 0;
        }

        .theme-toggle:hover {
            background: var(--crystal-1);
            border-color: var(--accent);
            transform: scale(1.08);
        }

        .theme-toggle:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }

        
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

      
        .error {
            background: var(--error-bg);
            color: var(--error-text);
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 13px;
            font-weight: 400;
            border: 1px solid rgba(185,28,28,0.15);
            transition: background 0.35s ease, color 0.35s ease;
        }

       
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

       
        select, input[type="email"], input[type="password"], input[type="text"] {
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
        }

        select:focus, input:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(27,158,204,0.15);
        }

        select option {
            background: var(--surface);
            color: var(--ink);
        }

       
        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 60px;
            margin-bottom: 16px;
        }

        .show-pass {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-calc(50% + 8px));
            cursor: pointer;
            font-size: 12px;
            font-weight: 500;
            color: var(--accent);
            background: none;
            border: none;
            padding: 0;
            width: auto;
            transition: color 0.2s ease;
            top: 13px;
            transform: none;
        }

        .show-pass:hover { color: var(--accent-mid); }

     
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

       
        .register-link {
            text-align: center;
            margin-top: 20px;
            font-size: 13px;
            color: var(--ink-soft);
            transition: color 0.35s ease;
        }

        .register-link a {
            color: var(--accent);
            font-weight: 500;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .register-link a:hover { color: var(--accent-mid); text-decoration: underline; }

       
        .divider {
            height: 1px;
            background: var(--border-soft);
            margin: 22px 0;
            transition: background 0.35s ease;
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

    <h2 class="card-title">Welcome back</h2>
    <p class="card-sub">Sign in to your ADBU account</p>

    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">

        <label for="role">Role</label>
        <select name="role" id="role" required>
            <option value="student">Student</option>
            <option value="faculty">Faculty</option>
        </select>

        <label for="email">Email</label>
        <input type="email" name="email" id="email" placeholder="you@adbu.ac.in" required>

        <label for="password">Password</label>
        <div class="password-wrapper">
            <input type="password" name="password" id="password" placeholder="Enter password" required>
            <button type="button" class="show-pass" onclick="togglePassword(this)">Show</button>
        </div>

        <button type="submit" class="btn-submit">Sign In →</button>

    </form>

    <div class="divider"></div>

    <div class="register-link">
        Don't have an account? <a href="register.php">Register</a>
    </div>
    <div class="register-link">
       <a href="index.php" class="btn-ghost">Home</a>
    </div>

</div>

<script>
    function togglePassword(btn) {
        const pass = document.getElementById("password");
        const isHidden = pass.type === "password";
        pass.type = isHidden ? "text" : "password";
        btn.textContent = isHidden ? "Hide" : "Show";
    }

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
