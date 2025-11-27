<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'recruiter') {
    header('Location: login.php');
    exit;
}

require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['team_name'])) {
    $team_name = trim($_POST['team_name']);

    $stmt = $pdo->prepare("UPDATE recruiters SET team_name = :team_name WHERE id = :id");
    $stmt->execute([
        'team_name' => $team_name,
        'id' => $_SESSION['user_id']
    ]);
}

header('Location: recruiter_dashboard.php');
exit;
