   <?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'faculty') {
    header("Location: login.php");
    exit;
}

if(isset($_POST['name'], $_POST['code'], $_POST['color'])){

    $name = trim($_POST['name']);
    $code = strtoupper(trim($_POST['code'])); 
    $color = $_POST['color'];
    $section = !empty($_POST['section']) ? trim($_POST['section']) : null;
    $faculty_id = $_SESSION['user']['id'];

    
    $check = $pdo->prepare("SELECT id FROM subjects WHERE code = ? AND faculty_id = ?");
    $check->execute([$code, $faculty_id]);

    if(!$check->fetch()){
        $stmt = $pdo->prepare("
            INSERT INTO subjects (name, code, color, section, faculty_id)
            VALUES (?, ?, ?, ?, ?)
        ");

        $stmt->execute([$name, $code, $color, $section, $faculty_id]);
    }
}

header("Location: faculty_dashboard.php");
exit;