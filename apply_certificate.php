<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['number'])) {
    header('Location: user/user_page.php');
    exit();
}

require_once __DIR__ . '/config/db_connect.php';
$conn = getConnection();

$number = $_SESSION['number'];

// Check if already applied
$query = "SELECT applied_for_certificate FROM users WHERE number=?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $number);
$stmt->execute();
$stmt->bind_result($applied);
$stmt->fetch();
$stmt->close();

if ($applied) {
    // Already applied, redirect back
    $_SESSION['applied_for_certificate'] = true;
    header('Location: home2.php');
    exit();
}

// Mark as applied
$update = $conn->prepare("UPDATE users SET applied_for_certificate=1 WHERE number=?");
$update->bind_param("s", $number);
$update->execute();
$update->close();

$_SESSION['applied_for_certificate'] = true;
header('Location: home2.php');
exit();
