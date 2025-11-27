<?php
require_once 'config.php';
session_start();

// Replace this with your actual admin session check
//if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
  //  header('Location: login.php');
   // exit;
//}

$stmt = $pdo->prepare("
    SELECT u.*, ps.kills, ps.assists, ps.deaths 
    FROM users u
    LEFT JOIN player_stats ps ON u.id = ps.user_id
    WHERE u.role = 'player'
");
$stmt->execute();
$players = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compute scores for leaderboard
$leaderboard = [];

foreach ($players as $player) {
    $kills = (int)($player['kills'] ?? 0);
    $assists = (int)($player['assists'] ?? 0);
    $deaths = max((int)($player['deaths'] ?? 1), 1); // avoid division by zero
    $score = (($kills + $assists) / $deaths) * 10;

    $leaderboard[] = [
        'username' => $player['username'],
        'server_id' => $player['server_id'],
        'score' => round($score, 2)
    ];
}

// Sort leaderboard by score descending
usort($leaderboard, fn($a, $b) => $b['score'] <=> $a['score']);

// Fetch recruiters
$recruiterStmt = $pdo->prepare("SELECT * FROM users WHERE role = 'recruiter'");
$recruiterStmt->execute();
$recruiters = $recruiterStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch admin accounts
$adminStmt = $pdo->prepare("SELECT * FROM users WHERE role = 'admin'");
$adminStmt->execute();
$admins = $adminStmt->fetchAll(PDO::FETCH_ASSOC);

?>
<?php if (isset($_GET['message'])): ?>
    <div style="background: #2d662d; color: white; padding: 10px; margin: 10px; border-radius: 5px;">
        <?= htmlspecialchars($_GET['message']) ?>
    </div>
<?php endif; ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="css/admin.css">
</head>
<body>

  <h1>Admin Dashboard</h1>
  <div class="top-bar">
  <button onclick="location.href='logout.php'" class="logout-btn">🚪 Logout</button>
</div>

  <h2>🏆 Leaderboard - Top 10 Players</h2>
<table>
  <thead>
    <tr>
      <th>Rank</th>
      <th>Username</th>
      <th>Server ID</th>
      <th>Score</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $leaderboard = [];

    foreach ($players as $player) {
        $kills = (int)($player['kills'] ?? 0);
        $assists = (int)($player['assists'] ?? 0);
        $deaths = (int)($player['deaths'] ?? 1); // Prevent divide by zero
        $score = round((($kills + $assists) / $deaths) * 10, 2);

        $leaderboard[] = [
            'username' => $player['username'],
            'server_id' => $player['server_id'],
            'score' => $score
        ];
    }

    usort($leaderboard, fn($a, $b) => $b['score'] <=> $a['score']);

    $topPlayers = array_slice($leaderboard, 0, 10);

    foreach ($topPlayers as $index => $player) {
        $rank = $index + 1;
        $badge = '';
        if ($rank === 1) $badge = '🥇';
        elseif ($rank === 2) $badge = '🥈';
        elseif ($rank === 3) $badge = '🥉';
    ?>
        <tr>
            <td><?= $badge ? "$badge Top $rank" : $rank ?></td>
            <td><?= htmlspecialchars($player['username']) ?></td>
            <td><?= htmlspecialchars($player['server_id']) ?></td>
            <td><?= $player['score'] ?></td>
        </tr>
    <?php } ?>
  </tbody>
</table>

  <h2>Players</h2>
  <table>
  <thead>
    <tr>
      <th>Username</th>
      <th>Email</th>
      <th>Server ID</th>
      <th>Player ID</th>
      <th>Profile Status</th>
      <th>Kills</th>
      <th>Assists</th>
      <th>Deaths</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($players as $player): ?>
      <tr>
        <td><?= htmlspecialchars($player['username']) ?></td>
        <td><?= htmlspecialchars($player['email']) ?></td>
        <td><?= htmlspecialchars($player['server_id']) ?></td>
        <td><?= htmlspecialchars($player['player_id']) ?></td>
        <td>
        <?php if ($player['profile_image']): ?>
            <img src="data:image/jpeg;base64,<?= base64_encode($player['profile_image']) ?>" 
                alt="Profile" 
                width="50" 
                height="50" 
                style="border-radius: 50%; cursor: pointer;" 
                onclick="showModal('<?= base64_encode($player['profile_image']) ?>')">
        <?php else: ?>
            N/A
        <?php endif; ?>
        </td>
        <td><?= $player['kills'] ?? 0 ?></td>
        <td><?= $player['assists'] ?? 0 ?></td>
        <td><?= $player['deaths'] ?? 0 ?></td>
        <td>
          <a href="edit_player.php?id=<?= $player['id'] ?>" class="btn">Edit</a>
          <a href="delete_user.php?id=<?= $player['id'] ?>&role=player" class="btn" onclick="return confirm('Are you sure you want to delete this player?')">Delete</a>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>


  <h2>Recruiters</h2>
  <table>
    <thead>
      <tr>
        <th>Username</th>
        <th>Email</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($recruiters as $recruiter): ?>
        <tr>
          <td><?= htmlspecialchars($recruiter['username']) ?></td>
          <td><?= htmlspecialchars($recruiter['email']) ?></td>
          <td>
            <a href="edit_recruiter.php?id=<?= $recruiter['id'] ?>" class="btn">Edit</a>
            <a href="delete_user.php?id=<?= $recruiter['id'] ?>&role=recruiter" class="btn" onclick="return confirm('Are you sure you want to delete this recruiter?')">Delete</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <h2>Admins</h2>
<table>
  <thead>
    <tr>
      <th>Username</th>
      <th>Email</th>
      <th>Actions</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($admins as $admin): ?>
      <tr>
        <td><?= htmlspecialchars($admin['username']) ?></td>
        <td><?= htmlspecialchars($admin['email']) ?></td>
        <td>
          <a href="edit_admin.php?id=<?= $admin['id'] ?>" class="btn">Edit</a>
          <a href="delete_user.php?id=<?= $admin['id'] ?>&role=admin" class="btn" onclick="return confirm('Are you sure you want to delete this admin?')">Delete</a>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<!-- Add Admin Button -->
<p>
  <a href="add_admin.php" class="btn">➕ Add Admin</a>
</p>


<!-- Modal for image preview -->
<div id="imageModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; 
     background-color:rgba(0,0,0,0.8); justify-content:center; align-items:center; z-index:9999;">
  <img id="modalImage" src="" alt="Profile Preview" style="max-width:90%; max-height:90%;">
</div>

<script>
  function showModal(imageBase64) {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    modalImg.src = 'data:image/jpeg;base64,' + imageBase64;
    modal.style.display = 'flex';
  }

  document.getElementById('imageModal').addEventListener('click', function () {
    this.style.display = 'none';
  });
</script>
</body>
</html>
