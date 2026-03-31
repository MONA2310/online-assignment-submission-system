<?php
session_start();
require_once "config/db.php";

if($_SESSION['role']!="faculty"){
    header("Location: dashboard.php");
    exit();
}

$assignment_id=$_GET['id'];

$stmt=$conn->prepare("
SELECT s.id,u.name,s.file
FROM submissions s
JOIN users u ON s.student_id=u.id
WHERE s.assignment_id=?
");
$stmt->bind_param("i",$assignment_id);
$stmt->execute();
$result=$stmt->get_result();

while($row=$result->fetch_assoc()){
?>
<div>
<p><?php echo $row['name']; ?></p>
<a href="<?php echo $row['file']; ?>">Download</a>
<a href="grade_submission.php?id=<?php echo $row['id']; ?>">Grade</a>
</div>
<?php } ?>