<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Check POST data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $invitation_id = $_POST['invitation_id'] ?? null;
    $action = $_POST['action'] ?? null;

    if (!$invitation_id || !in_array($action, ['accept', 'decline'])) {
        die('Invalid request.');
    }

    // Fetch the invitation to verify ownership and current status
    $stmt = $pdo->prepare("SELECT * FROM invitations WHERE id = ? AND player_id = ?");
    $stmt->execute([$invitation_id, $user_id]);
    $invitation = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$invitation) {
        die('Invitation not found or unauthorized.');
    }

    if ($invitation['status'] !== 'pending') {
        die('Invitation already responded.');
    }

    if ($action === 'accept') {
        // Update invitation status to accepted
        $updateStmt = $pdo->prepare("UPDATE invitations SET status = 'accepted' WHERE id = ?");
        $updateStmt->execute([$invitation_id]);

        // Add player to recruiter's team
        // Assuming you have a table team_members (id, recruiter_id, player_id, joined_at)
        $insertStmt = $pdo->prepare("
            INSERT INTO team_members (recruiter_id, player_id, joined_at) 
            VALUES (?, ?, NOW())
        ");
        $insertStmt->execute([$invitation['recruiter_id'], $user_id]);

        $_SESSION['message'] = "Invitation accepted and added to the team.";
    } else {
        // Decline invitation
        $updateStmt = $pdo->prepare("UPDATE invitations SET status = 'declined' WHERE id = ?");
        $updateStmt->execute([$invitation_id]);

        $_SESSION['message'] = "Invitation declined.";
    }

    header('Location: player_dashboard.php');
    exit;
} else {
    die('Invalid request method.');
}
