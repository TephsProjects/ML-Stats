<?php
session_start();
require 'config.php';

$user_id = $_SESSION['user_id'] ?? 0;
$message = trim($_POST['message'] ?? '');

if ($user_id && $message !== '') {
    // Get recruiter_id based on current user's membership in the team
    $stmt = $pdo->prepare("SELECT recruiter_id FROM team_members WHERE player_id = ? OR recruiter_id = ? LIMIT 1");
    $stmt->execute([$user_id, $user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $team_id = $row['recruiter_id'] ?? 0;

    if ($team_id) {
        $insert = $pdo->prepare("INSERT INTO team_chats (team_id, user_id, message) VALUES (?, ?, ?)");
        $insert->execute([$team_id, $user_id, $message]);
    }
}
?>
