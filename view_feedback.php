<?php
session_start();
require_once "config/db.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Only students can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== "student") {
    header("Location: dashboard.php");
    exit();
}

$student_id = $_SESSION['user_id'];

// Prepare the SQL statement
$stmt = $conn->prepare("SELECT a.title, s.grade, s.feedback FROM submissions s JOIN assignments a ON s.assignment_id = a.id WHERE s.student_id = ?");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}
$stmt->bind_param("i", $student_id);
$stmt->execute();
$result = $stmt->get_result();  // Returns mysqli_result object
$feedbacks = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Your Feedback</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f0f4f7;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        h2 {
            color: #0056b3;
        }
        .feedback-card {
            background: #fff;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        }
        .feedback-card h3 {
            margin: 0 0 10px;
            color: #007bff;
        }
        .feedback-card p {
            margin: 5px 0;
        }
    </style>
</head>
<body>
   <a class="card-logo">
            <img src="assets/images/adbu.png" alt="Classroom Banner" style="width:50%; max-width:60px; display:block; margin:10px auto;">
            <span class="card-logo-text">ADBU Online Assignment Submission System</span>
        </a>

<h2>Your Feedback</h2>

<?php
if (!empty($feedbacks)) {
    foreach ($feedbacks as $row) {
        ?>
        <div class="feedback-card">
            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
            <p><strong>Grade:</strong> <?php echo htmlspecialchars($row['grade']); ?></p>
            <p><strong>Feedback:</strong> <?php echo htmlspecialchars($row['feedback']); ?></p>
        </div>
        <?php
    }
} else {
    echo "<p>No feedback available yet.</p>";
}
?>

</body>
</html>