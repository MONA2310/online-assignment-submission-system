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

// First delete submissions linked to this assignment
$stmt = $pdo->prepare("DELETE FROM submissions WHERE assignment_id = ?");
$stmt->execute([$assignment_id]);

// Then delete the assignment
$stmt = $pdo->prepare("DELETE FROM assignments WHERE id = ?");
$stmt->execute([$assignment_id]);

header("Location: faculty_dashboard.php");
exit;