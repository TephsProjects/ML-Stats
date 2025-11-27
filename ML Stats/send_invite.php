<?php
session_start();
require 'config.php'; // PDO connection

// Check user is logged in as recruiter
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'recruiter') {
    header('Location: login.php');
    exit;
}

$recruiter_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['player_id'])) {
    $player_id = (int)$_POST['player_id'];

    // Check if invitation already exists
    $stmt = $pdo->prepare("SELECT id FROM invitations WHERE recruiter_id = :rid AND player_id = :pid");
    $stmt->execute(['rid' => $recruiter_id, 'pid' => $player_id]);
    $exists = $stmt->fetchColumn();

    if ($exists) {
        // If exists and was declined, update status to pending again (optional)
        $stmt = $pdo->prepare("UPDATE invitations SET status = 'pending', sent_at = NOW() WHERE recruiter_id = :rid AND player_id = :pid");
        $stmt->execute(['rid' => $recruiter_id, 'pid' => $player_id]);
    } else {
        // Insert new invitation
        $stmt = $pdo->prepare("INSERT INTO invitations (recruiter_id, player_id, status, sent_at) VALUES (:rid, :pid, 'pending', NOW())");
        $stmt->execute(['rid' => $recruiter_id, 'pid' => $player_id]);
    }

    $_SESSION['message'] = "Invitation sent successfully.";
    header('Location: recruiter_dashboard.php');
    exit;
}

// If no POST data or player_id, redirect back
header('Location: recruiter_dashboard.php');
exit;
?>