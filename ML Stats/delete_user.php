<?php
require_once 'config.php';
session_start();

if (!isset($_GET['id']) || !isset($_GET['role'])) {
    die("Invalid request.");
}

$id = $_GET['id'];
$role = $_GET['role'];

// Delete user
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$id]);

// Delete player stats if player
if ($role === 'player') {
    $pdo->prepare("DELETE FROM player_stats WHERE user_id = ?")->execute([$id]);
}

$_SESSION['success'] = "User deleted.";
header("Location: admin_dashboard.php");
exit;
