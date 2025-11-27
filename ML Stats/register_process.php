<?php
require_once 'config.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $role = $_POST['role'] ?? '';
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $server_id = $_POST['server_id'] ?? null;
    $player_id = $_POST['player_id'] ?? null;
    $profile_img = null;

    if (empty($role) || empty($username) || empty($email) || empty($_POST['password'])) {
        $_SESSION['error'] = "Please fill in all required fields.";
        header("Location: register.php");
        exit;
    }

    // Check for existing email
    $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $check->execute([$email]);
    if ($check->rowCount() > 0) {
        $_SESSION['error'] = "Email is already registered.";
        header("Location: register.php");
        exit;
    }

    // Handle image upload for players only
    if ($role === 'player' && isset($_FILES['profile_status']['tmp_name']) && $_FILES['profile_status']['tmp_name']) {
        $imageData = file_get_contents($_FILES['profile_status']['tmp_name']);
        $profile_img = $imageData;
    }

    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role, server_id, player_id, profile_image) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $username,
        $email,
        $password,
        $role,
        $role === 'player' ? $server_id : null,
        $role === 'player' ? $player_id : null,
        $role === 'player' ? $profile_img : null
    ]);

    $_SESSION['success'] = "Registration successful. Please login.";
    header("Location: login.php");
    exit;
} else {
    header("Location: register.php");
    exit;
}
