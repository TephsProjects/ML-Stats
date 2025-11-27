<?php
session_start();
require 'config.php';

$user_id = $_SESSION['user_id'] ?? 0;

if ($user_id) {
    $stmt = $pdo->prepare("SELECT recruiter_id FROM team_members WHERE player_id = ? OR recruiter_id = ? LIMIT 1");
    $stmt->execute([$user_id, $user_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $team_id = $row['recruiter_id'] ?? 0;

    if ($team_id) {
        $stmt = $pdo->prepare("
            SELECT tc.message, tc.sent_at, u.username
            FROM team_chats tc
            JOIN users u ON tc.user_id = u.id
            WHERE tc.team_id = ?
            ORDER BY tc.sent_at ASC
        ");
        $stmt->execute([$team_id]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($messages as $msg) {
            echo "<p><strong>{$msg['username']}:</strong> " . htmlspecialchars($msg['message']) . "</p>";
        }
    }
}

?>
