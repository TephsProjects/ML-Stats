<?php
require_once 'config.php';
session_start();

$id = $_GET['id'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $id) {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $player_id = $_POST['player_id'];
    $server_id = $_POST['server_id'];
    $kills = $_POST['kills'];
    $assists = $_POST['assists'];
    $deaths = $_POST['deaths'];

    // Update users table
    $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, player_id = ?, server_id = ? WHERE id = ?");
    $stmt->execute([$username, $email, $player_id, $server_id, $id]);

    // Update or insert into player_stats table
    $check = $pdo->prepare("SELECT id FROM player_stats WHERE user_id = ?");
    $check->execute([$id]);
    if ($check->fetch()) {
        $statUpdate = $pdo->prepare("UPDATE player_stats SET kills = ?, assists = ?, deaths = ? WHERE user_id = ?");
        $statUpdate->execute([$kills, $assists, $deaths, $id]);
    } else {
        $statInsert = $pdo->prepare("INSERT INTO player_stats (user_id, kills, assists, deaths) VALUES (?, ?, ?, ?)");
        $statInsert->execute([$id, $kills, $assists, $deaths]);
    }

    header("Location: admin_dashboard.php");
    exit;
}

// Fetch player and stats info for the form
$stmt = $pdo->prepare("
    SELECT u.*, ps.kills, ps.assists, ps.deaths
    FROM users u
    LEFT JOIN player_stats ps ON u.id = ps.user_id
    WHERE u.id = ?
");
$stmt->execute([$id]);
$player = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Player</title>
    <link rel="stylesheet" href="css/edit_player.css">
</head>
<body>
<div class="card" style="position: relative;">
    
    <div class="header-with-back">
        <h2>Edit Player - <?= htmlspecialchars($player['username']) ?></h2>
        <a href="admin_dashboard.php" class="btn-back" title="Back to Dashboard">&larr;</a>
    </div>

    <form action="process_edit_player.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= $player['id'] ?>">

        <label>Username</label>
        <input type="text" name="username" value="<?= htmlspecialchars($player['username']) ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($player['email']) ?>" required>

        <label>Server ID</label>
        <input type="text" name="server_id" value="<?= htmlspecialchars($player['server_id']) ?>">

        <label>Player ID</label>
        <input type="text" name="player_id" value="<?= htmlspecialchars($player['player_id']) ?>">

        <label>Profile Status (Image)</label>
        <?php if (!empty($player['profile_image'])): ?>
            <div style="margin-bottom:10px;">
                <img src="data:image/jpeg;base64,<?= base64_encode($player['profile_image']) ?>" width="80" height="80" style="border-radius: 50%;">
            </div>
        <?php endif; ?>
        <input type="file" name="profile_status" accept="image/*">

        <h3>Player Stats</h3>

        <label>Kills</label>
        <input type="number" name="kills" value="<?= $stats['kills'] ?? 0 ?>" min="0">

        <label>Assists</label>
        <input type="number" name="assists" value="<?= $stats['assists'] ?? 0 ?>" min="0">

        <label>Deaths</label>
        <input type="number" name="deaths" value="<?= $stats['deaths'] ?? 0 ?>" min="0">

        <br><br>
        <button type="submit">Update Player</button>
    </form>
</div>
</body>

</html>
