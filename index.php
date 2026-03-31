<?php
session_start();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>ADBU Online Assignment Submission System</title>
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
            --accent-glow: rgba(27,158,204,0.15);
            --crystal-1: #B8E6F8;
            --crystal-2: #D6F1FB;
            --border: #C8E8F5;
            --border-soft: #E0F2FA;
            --shadow: 0 4px 24px rgba(14,125,171,0.10);
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background-color: var(--bg);
            color: var(--ink);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-image:
                radial-gradient(ellipse 80% 60% at 80% 20%, rgba(184,230,248,0.35) 0%, transparent 65%),
                radial-gradient(ellipse 50% 40% at 10% 90%, rgba(214,241,251,0.4) 0%, transparent 60%);
        }

       
        nav {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 20px 48px;
            border-bottom: 1px solid var(--border);
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .logo {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 700;
            color: var(--ink);
            text-decoration: none;
            letter-spacing: -0.3px;
        }

        .logo span {
            color: var(--accent);
        }

        .nav-actions {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .btn-ghost {
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 500;
            color: var(--ink-soft);
            text-decoration: none;
            padding: 8px 18px;
            border-radius: 6px;
            border: 1px solid transparent;
            transition: all 0.18s ease;
        }

        .btn-ghost:hover {
            background: var(--accent-light);
            border-color: var(--border);
            color: var(--accent-mid);
        }

        .btn-primary {
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 500;
            color: #fff;
            text-decoration: none;
            padding: 9px 22px;
            border-radius: 6px;
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-mid) 100%);
            border: none;
            cursor: pointer;
            transition: all 0.18s ease;
            box-shadow: 0 2px 10px rgba(27,158,204,0.30);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #22AADB 0%, var(--accent) 100%);
            box-shadow: 0 4px 18px rgba(27,158,204,0.40);
            transform: translateY(-1px);
        }

      
        .hero {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 80px 48px 60px;
            position: relative;
            overflow: hidden;
        }

       
        .hero-bg {
            position: absolute;
            inset: 0;
            pointer-events: none;
        }

        .orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(2px);
        }

        .orb-1 {
            width: 260px; height: 260px;
            top: 30px; right: 60px;
            background: radial-gradient(circle at 40% 35%,
                #ffffff 0%,
                var(--crystal-1) 35%,
                var(--accent-light) 60%,
                transparent 80%);
            opacity: 0.7;
        }

        .orb-2 {
            width: 150px; height: 150px;
            top: 100px; right: 200px;
            background: radial-gradient(circle at 35% 30%,
                #ffffff 0%,
                var(--crystal-2) 45%,
                transparent 75%);
            opacity: 0.55;
        }

        .orb-3 {
            width: 80px; height: 80px;
            bottom: 80px; left: 10%;
            background: radial-gradient(circle at 40% 35%,
                #ffffff 0%,
                var(--crystal-1) 50%,
                transparent 75%);
            opacity: 0.45;
        }

       
        .ring {
            position: absolute;
            border-radius: 50%;
            border: 1px solid var(--border);
        }
        .ring-1 { width: 300px; height: 300px; top: 20px; right: 30px; opacity: 0.5; }
        .ring-2 { width: 200px; height: 200px; top: 70px; right: 80px; opacity: 0.4; }

        .hero-inner {
            max-width: 700px;
            text-align: center;
            position: relative;
            animation: fadeUp 0.6s ease both;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--accent);
            margin-bottom: 24px;
            padding: 6px 14px;
            border: 1px solid rgba(27,158,204,0.25);
            border-radius: 20px;
            background: var(--accent-light);
        }

        .eyebrow::before {
            content: '';
            width: 6px; height: 6px;
            border-radius: 50%;
            background: var(--accent);
            box-shadow: 0 0 6px var(--accent);
        }

        h3 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(20px, 6vw, 28px);
            line-height: 1.15;
            font-weight: 100;
            color: var(--ink);
            letter-spacing: -1px;
            margin-bottom: 20px;
        }

        .subtitle {
            font-size: 17px;
            line-height: 1.7;
            color: var(--ink-soft);
            font-weight: 300;
            max-width: 520px;
            margin: 0 auto 40px;
        }

        .hero-cta {
            display: flex;
            gap: 14px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-large {
            font-family: 'DM Sans', sans-serif;
            font-size: 15px;
            font-weight: 500;
            text-decoration: none;
            padding: 13px 32px;
            border-radius: 8px;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-large-primary {
            background: linear-gradient(135deg, var(--accent) 0%, var(--accent-mid) 100%);
            color: #fff;
            box-shadow: 0 3px 16px rgba(27,158,204,0.30);
        }

        .btn-large-primary:hover {
            background: linear-gradient(135deg, #26B5E8 0%, var(--accent) 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(27,158,204,0.38);
        }

        .btn-large-outline {
            background: rgba(255,255,255,0.7);
            color: var(--accent-mid);
            border: 1.5px solid var(--border);
            backdrop-filter: blur(6px);
        }

        .btn-large-outline:hover {
            border-color: var(--accent);
            background: var(--accent-light);
            transform: translateY(-2px);
        }

        
        .features {
            padding: 60px 48px;
            max-width: 1000px;
            margin: 0 auto;
            width: 100%;
            animation: fadeUp 0.6s 0.2s ease both;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .feature-card {
            background: rgba(255,255,255,0.80);
            border: 1px solid var(--border-soft);
            border-radius: 14px;
            padding: 28px 26px;
            transition: box-shadow 0.2s ease, transform 0.2s ease, border-color 0.2s ease;
            backdrop-filter: blur(8px);
            position: relative;
            overflow: hidden;
        }

        .feature-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--crystal-1), var(--accent), var(--crystal-1));
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .feature-card:hover {
            box-shadow: var(--shadow);
            transform: translateY(-4px);
            border-color: var(--crystal-1);
        }

        .feature-card:hover::before {
            opacity: 1;
        }

        .feature-icon {
            font-size: 26px;
            margin-bottom: 14px;
            display: block;
        }

        .feature-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 17px;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 8px;
        }

        .feature-card p {
            font-size: 14px;
            color: var(--ink-soft);
            line-height: 1.6;
            font-weight: 300;
        }

        
        footer {
            border-top: 1px solid var(--border);
            padding: 20px 48px;
            text-align: center;
            font-size: 13px;
            color: var(--ink-soft);
            background: rgba(255,255,255,0.6);
        }

       
        @media (max-width: 700px) {
            nav { padding: 16px 20px; }
            .hero { padding: 60px 20px 40px; }
            .features { padding: 40px 20px; }
            .features-grid { grid-template-columns: 1fr; }
            footer { padding: 20px; }
            .orb-1 { width: 160px; height: 160px; right: 10px; }
            .ring-1 { width: 200px; height: 200px; right: 0px; }
            .ring-2 { display: none; }
        }
                body.dark {
            --bg: #111827;
            --surface: #1f2937;
            --ink: #f9fafb;
            --ink-soft: #d1d5db;
            --accent: #6366f1;
            --accent-mid: #4f46e5;
            --accent-light: rgba(99,102,241,0.1);
            --border: #374151;
            --border-soft: #4b5563;
            --shadow: 0 4px 24px rgba(0,0,0,0.4);
}
    </style>
</head>
<body>
<section class="hero">
    <div class="hero-bg">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
        <div class="ring ring-1"></div>
        <div class="ring ring-2"></div>
    </div>
    <div class="hero-inner">
        <div class="toggle" style="text-align:right; margin-bottom:10px;">
    <button onclick="toggleTheme()">🌙</button>
</div>

      <h3> <img src="assets/images/adbu.png" alt="Classroom Banner" style="width:50%; max-width:60px; display:block; margin:10px auto;">ADBU Online Assignment Submission System</h3>
       
        <p class="subtitle">
            A calm, structured space for students and educators to manage assignments — from submission to feedback, all in one place.
        </p>

        <div class="hero-cta">
            <?php if(isset($_SESSION['user_id'])): ?>
            <?php else: ?>
                  <a href="login.php" class="btn-ghost">Login</a>
            <a href="register.php" class="btn-primary">Register</a>
            <?php endif; ?>
        </div>
    </div>
</section>
<script>
function toggleTheme(){
    document.body.classList.toggle("dark");
   
    localStorage.setItem('theme', document.body.classList.contains('dark') ? 'dark' : 'light');
}


if(localStorage.getItem('theme') === 'dark'){
    document.body.classList.add('dark');
}
</script>
</body>
</html>
