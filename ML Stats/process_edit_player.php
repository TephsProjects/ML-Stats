<?php
require_once 'config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'];
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $server_id = $_POST['server_id'] ?? null;
    $player_id = $_POST['player_id'] ?? null;

    // Handle image (if new one uploaded)
    $imgData = null;
    if (!empty($_FILES['profile_status']['tmp_name'])) {
        $imgData = file_get_contents($_FILES['profile_status']['tmp_name']);
        $stmt = $pdo->prepare("UPDATE users SET username=?, email=?, server_id=?, player_id=?, profile_image=? WHERE id=?");
        $stmt->execute([$username, $email, $server_id, $player_id, $imgData, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET username=?, email=?, server_id=?, player_id=? WHERE id=?");
        $stmt->execute([$username, $email, $server_id, $player_id, $id]);
    }

    // Stats update or insert
    $kills = intval($_POST['kills'] ?? 0);
    $assists = intval($_POST['assists'] ?? 0);
    $deaths = intval($_POST['deaths'] ?? 0);

    // Check if stats exist
    $check = $pdo->prepare("SELECT id FROM player_stats WHERE user_id = ?");
    $check->execute([$id]);

    if ($check->rowCount() > 0) {
        $update = $pdo->prepare("UPDATE player_stats SET kills=?, assists=?, deaths=? WHERE player_id=?");
        $update->execute([$kills, $assists, $deaths, $id]);
    } else {
        $insert = $pdo->prepare("INSERT INTO player_stats (user_id, kills, assists, deaths) VALUES (?, ?, ?, ?)");
        $insert->execute([$id, $kills, $assists, $deaths]);
    }

    $_SESSION['success'] = "Player updated successfully.";
    header("Location: admin_dashboard.php");
    exit;
} else {
    header("Location: admin_dashboard.php");
    exit;
}
