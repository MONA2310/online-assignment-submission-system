<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'faculty') {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("Assignment ID missing.");
}

$assignment_id = $_GET['id'];
$faculty_id = $_SESSION['user']['id'];

/* Fetch assignment (only if it belongs to this faculty) */
$stmt = $pdo->prepare("SELECT * FROM assignments WHERE id = ? AND faculty_id = ?");
$stmt->execute([$assignment_id, $faculty_id]);
$assignment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$assignment) {
    die("Assignment not found or access denied.");
}

/* Fetch subjects for dropdown */
$stmt2 = $pdo->prepare("SELECT * FROM subjects WHERE faculty_id = ?");
$stmt2->execute([$faculty_id]);
$subjects = $stmt2->fetchAll(PDO::FETCH_ASSOC);

/* Handle update */
if (isset($_POST['update_assignment'])) {

    $title = $_POST['title'];
    $description = $_POST['description'];
    $due_date = $_POST['due_date'];
    $points = $_POST['points'];
    $subject_id = $_POST['subject_id'];

    $update = $pdo->prepare("
        UPDATE assignments
        SET title = ?, description = ?, due_date = ?, points = ?, subject_id = ?
        WHERE id = ? AND faculty_id = ?
    ");

    $update->execute([
        $title,
        $description,
        $due_date,
        $points,
        $subject_id,
        $assignment_id,
        $faculty_id
    ]);

    header("Location: faculty_dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Assignment</title>

<style>
body{
    font-family:'Segoe UI';
    background:#f1f3f4;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}

.card{
    background:white;
    padding:30px;
    width:400px;
    border-radius:10px;
    box-shadow:0 4px 12px rgba(0,0,0,0.1);
}

input, textarea, select, button{
    width:100%;
    padding:10px;
    margin-top:10px;
}

button{
    background:#1a73e8;
    color:white;
    border:none;
    border-radius:6px;
}
</style>
</head>
<body>

<div class="card">
<h2>Edit Assignment</h2>

<form method="POST">

<input type="text" name="title"
       value="<?= htmlspecialchars($assignment['title']) ?>"
       required>

<textarea name="description" rows="4"><?= htmlspecialchars($assignment['description']) ?></textarea>

<input type="date" name="due_date"
       value="<?= htmlspecialchars($assignment['due_date']) ?>"
       required>

<input type="number" name="points"
       value="<?= htmlspecialchars($assignment['points']) ?>"
       required>

<select name="subject_id" required>
    <?php foreach($subjects as $sub): ?>
        <option value="<?= $sub['id'] ?>"
            <?= $sub['id'] == $assignment['subject_id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($sub['name']) ?>
        </option>
    <?php endforeach; ?>
</select>

<button name="update_assignment">Update Assignment</button>

</form>
</div>

</body>
</html>