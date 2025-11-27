<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch player info
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$player = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch player stats for the logged-in player
$stmt = $pdo->prepare("SELECT kills, deaths, assists FROM player_stats WHERE user_id = ?");
$stmt->execute([$user_id]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$stats) {
    $stats = ['kills' => 0, 'deaths' => 0, 'assists' => 0];
}

$kills = (int)$stats['kills'];
$deaths = (int)$stats['deaths'];
$assists = (int)$stats['assists'];

$score = ($deaths === 0) ? ($kills + $assists) * 10 : (($kills + $assists) / $deaths) * 10;
$score = round($score, 2);

// Fetch leaderboard data
$leaderboard = $pdo->query("
    SELECT u.username, ps.kills, ps.assists, ps.deaths
    FROM users u
    LEFT JOIN player_stats ps ON u.id = ps.user_id
    ORDER BY ps.kills DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Join users and player_stats using user_id
$stmt = $pdo->prepare("
    SELECT u.id, u.username, u.server_id, ps.kills, ps.assists, ps.deaths
    FROM users u
    INNER JOIN player_stats ps ON u.id = ps.user_id
    WHERE u.role = 'player'
");
$stmt->execute();
$players = $stmt->fetchAll(PDO::FETCH_ASSOC);
$_SESSION['username'] = $player['username'];

// Fetch invitations for this player
$invStmt = $pdo->prepare("
    SELECT i.id, i.message, i.status, r.username AS recruiter_name
    FROM invitations i
    INNER JOIN users r ON i.recruiter_id = r.id
    WHERE i.player_id = ? AND i.status = 'pending'
");
$invStmt->execute([$user_id]);
$invitations = $invStmt->fetchAll(PDO::FETCH_ASSOC);

// ✅ Fetch team members (accepted invitations)
$teamStmt = $pdo->prepare("
    SELECT u.username, u.player_id, u.server_id
    FROM invitations i
    INNER JOIN users u ON i.player_id = u.id
    WHERE i.recruiter_id = (
        SELECT recruiter_id FROM invitations WHERE player_id = ? AND status = 'accepted' LIMIT 1
    ) AND i.status = 'accepted'
");
$teamStmt->execute([$user_id]);
$teamMembers = $teamStmt->fetchAll(PDO::FETCH_ASSOC);

// 🏷 Fetch team name
// Get the recruiter's ID if the player is part of a team
$stmt = $pdo->prepare("SELECT recruiter_id FROM invitations WHERE player_id = ? AND status = 'accepted' LIMIT 1");
$stmt->execute([$user_id]);
$recruiter_id = $stmt->fetchColumn();

// Then fetch team name if recruiter_id exists
$team_name = null;
if ($recruiter_id) {
    $stmt = $pdo->prepare("SELECT team_name FROM recruiters WHERE id = ?");
    $stmt->execute([$recruiter_id]);
    $team_name = $stmt->fetchColumn();
}

?>
<?php if (isset($_SESSION['message'])): ?>
    <div class="alert-message" style="
        background-color: #4caf50; 
        color: white; 
        padding: 10px; 
        margin: 10px auto; 
        width: 90%; 
        border-radius: 5px;
        text-align: center;
        font-weight: bold;
    ">
        <?= htmlspecialchars($_SESSION['message']) ?>
    </div>
<?php 
    unset($_SESSION['message']); 
endif; 
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Player Dashboard</title>
<link rel="stylesheet" href="css/player_dashboard.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="navbar">
    <span>Player Dashboard</span>
    <a href="#" class="logout-btn" onclick="openLogoutModal()">🔓 Logout</a>
</div>

<div class="top-cards">
    <div class="card">
        <h2>📋 Your Account Info</h2>
        <p><strong>Username:</strong> <?= htmlspecialchars($player['username']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($player['email']) ?></p>
        <p><strong>Player ID:</strong> <?= htmlspecialchars($player['player_id']) ?></p>
        <p><strong>Server ID:</strong> <?= htmlspecialchars($player['server_id']) ?></p>
    </div>

    <div class="card">
    <h2>🔔 Notifications</h2>
    <?php if (count($invitations) === 0): ?>
        <p>No new notifications.</p>
    <?php else: ?>
        <?php foreach ($invitations as $invite): ?>
            <div class="invite">
                <p><strong>From:</strong> <?= htmlspecialchars($invite['recruiter_name']) ?></p>
                <p><strong>Message:</strong> <?= htmlspecialchars($invite['message']) ?></p>
                <form method="post" action="handle_invitation.php" style="display:inline-block; margin-right:10px;">
                    <input type="hidden" name="invitation_id" value="<?= $invite['id'] ?>">
                    <input type="hidden" name="action" value="accept">
                    <button type="submit" class="accept-btn">Accept</button>
                </form>
                <form method="post" action="handle_invitation.php" style="display:inline-block;">
                    <input type="hidden" name="invitation_id" value="<?= $invite['id'] ?>">
                    <input type="hidden" name="action" value="decline">
                    <button type="submit" class="decline-btn">Decline</button>
                </form>
            </div>
            <hr>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</div>

<div class="bottom-cards">
    <div class="card">
        <h2>👤 Player Status</h2>
        <img src="data:image/jpeg;base64,<?= base64_encode($player['profile_image']) ?>" 
                alt="Profile" 
                width="50" 
                height="50" 
                style="border-radius: 50%; cursor: pointer;" 
                onclick="showModal('<?= base64_encode($player['profile_image']) ?>')">
        
        <ul class="stats-list">
            <li><strong>Kills:</strong> <?= $kills ?></li>
            <li><strong>Deaths:</strong> <?= $deaths ?></li>
            <li><strong>Assists:</strong> <?= $assists ?></li>
            <li><strong>Score:</strong> <?= $score ?></li>
        </ul>

        <canvas id="kdastatsChart" width="300" height="300"></canvas>
    </div>

<div class="card">
    <h2>🏆 Leaderboard - Top 10 Players</h2>
    <table>
        <thead>
            <tr>
                <th>Rank</th>
                <th>Username</th>
                <th>Server ID</th>
                <th>Score</th>
                <th>Certificate</th> <!-- New column -->
            </tr>
        </thead>
        <tbody>
            <?php
            $leaderboard = [];

            foreach ($players as $player) {
                $kills = (int)($player['kills'] ?? 0);
                $assists = (int)($player['assists'] ?? 0);
                $deaths = (int)($player['deaths'] ?? 1); // Avoid division by zero

                $score = round((($kills + $assists) / $deaths) * 10, 2);

                $leaderboard[] = [
                    'id' => $player['id'],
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

                $isCurrentUser = isset($_SESSION['username']) && $_SESSION['username'] === $player['username'];
                ?>
                <tr>
                    <td><?= $badge ? "$badge Top $rank" : $rank ?></td>
                    <td><?= htmlspecialchars($player['username']) ?></td>
                    <td><?= htmlspecialchars($player['server_id']) ?></td>
                    <td><?= $player['score'] ?></td>
                    <td>
                        <?php if ($isCurrentUser): ?>
                            <form action="view_certificate.php" method="post" target="_blank">
    <input type="hidden" name="user_id" value="<?= $player['id'] ?>">
    <button type="submit">🎖️ View Certificate</button>
</form>

                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
    <!-- ✅ My Team Section -->
    <div class="card">
        <h2>👥 My Team: <?php echo htmlspecialchars($team_name ?: 'Unnamed Team'); ?></h2>
        <?php if (count($teamMembers) === 0): ?>
            <p>You are not part of any team yet.</p>
        <?php else: ?>
            <table>
                <thead>
                    <button class="chat-btn" onclick="openChatModal()" style="
                        background: #4a69ff;
                        color: white;
                        padding: 10px 20px;
                        border: none;
                        border-radius: 8px;
                        font-size: 15px;
                        font-weight: 600;
                        margin-bottom:5px;
                        cursor: pointer;
                        box-shadow: 0 4px 12px rgba(74, 105, 255, 0.3);
                        transition: background 0.2s ease, transform 0.2s ease;
                    " onmouseover="this.style.background='#3751e0'" onmouseout="this.style.background='#4a69ff'">
                        💬 Chat with Team
                    </button>

                    <tr>
                        <th>Username</th>
                        <th>Player ID</th>
                        <th>Server ID</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($teamMembers as $member): ?>
                        <tr>
                            <td><?= htmlspecialchars($member['username']) ?></td>
                            <td><?= htmlspecialchars($member['player_id']) ?></td>
                            <td><?= htmlspecialchars($member['server_id']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<div id="imageModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; 
     background-color:rgba(0,0,0,0.8); justify-content:center; align-items:center; z-index:9999;">
  <img id="modalImage" src="" alt="Profile Preview" style="max-width:90%; max-height:90%;">
</div>

<!-- Logout Confirmation Modal -->
<div id="logoutModal" class="modal-overlay">
    <div class="modal-card">
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to log out?</p>
        <div class="modal-buttons">
            <button onclick="closeLogoutModal()" class="cancel-btn">Cancel</button>
            <button onclick="logout()" class="logout-confirm-btn">Log Out</button>
        </div>
    </div>
</div>

<!-- Chat Modal -->
<div id="chatModal" style="
    display:none;
    position:fixed;
    top:10%;
    left:50%;
    transform:translateX(-50%);
    width:420px;
    background:#1e1e2f;
    border-radius:12px;
    box-shadow:0 8px 24px rgba(0,0,0,0.4);
    z-index:1000;
    font-family: 'Segoe UI', sans-serif;
    color: #f0f0f0;
    overflow: hidden;
">

    <!-- Header -->
    <div style="
        padding:14px 16px;
        background:#2b2b3d;
        border-bottom:1px solid #444;
        display:flex;
        justify-content:space-between;
        align-items:center;
    ">
        <strong style="color:#f5f5f5;">🗨️ Team Chat</strong>
        <button onclick="closeChatModal()" style="
            background:none;
            border:none;
            color:#f5f5f5;
            font-size:18px;
            cursor:pointer;
        ">✖</button>
    </div>

    <!-- Chat Logs -->
    <div id="chatLogs" style="
        height:320px;
        overflow-y:auto;
        padding:12px 16px;
        background:#252537;
        font-size:14px;
        border-bottom:1px solid #444;
    "></div>

    <!-- Chat Input -->
    <div style="
        padding:12px 16px;
        background:#2b2b3d;
        display:flex;
        gap:8px;
    ">
        <form id="chatForm" style="display:flex; width:100%;">
            <input type="text" id="chatMessage" placeholder="Type your message..." required style="
                flex:1;
                padding:10px 12px;
                border-radius:6px;
                border:1px solid #444;
                background:#1c1c2a;
                color:#fff;
                outline:none;
                font-size:14px;
            ">
            <button type="submit" style="
                background:#4a69ff;
                border:none;
                color:white;
                padding:10px 16px;
                border-radius:6px;
                cursor:pointer;
                font-weight:bold;
                transition: background 0.2s ease;
            " onmouseover="this.style.background='#3751e0'" onmouseout="this.style.background='#4a69ff'">
                Send
            </button>
        </form>
    </div>
</div>

<script>

    function openChatModal() {
    document.getElementById('chatModal').style.display = 'block';
    fetchChatLogs();
}

function closeChatModal() {
    document.getElementById('chatModal').style.display = 'none';
}

function fetchChatLogs() {
    fetch('get_chat.php')
        .then(res => res.text())
        .then(data => {
            document.getElementById('chatLogs').innerHTML = data;
            const logBox = document.getElementById('chatLogs');
            logBox.scrollTop = logBox.scrollHeight;
        });
}

document.getElementById('chatForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const message = document.getElementById('chatMessage').value.trim();
    if (!message) return; // Prevent empty messages

    try {
        const response = await fetch('send_chat.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `message=${encodeURIComponent(message)}`
        });

        if (!response.ok) {
            throw new Error(`Server responded with status ${response.status}`);
        }

        const data = await response.text();
        document.getElementById('chatMessage').value = '';
        fetchChatLogs();
    } catch (error) {
        console.error('Error sending chat message:', error);
        alert('Failed to send message. Please check your login or try again later.');
    }
});


    function openLogoutModal() {
    document.getElementById('logoutModal').style.display = 'flex';
}

function closeLogoutModal() {
    document.getElementById('logoutModal').style.display = 'none';
}

function logout() {
    window.location.href = 'logout.php';
}

  function showModal(imageBase64) {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    modalImg.src = 'data:image/jpeg;base64,' + imageBase64;
    modal.style.display = 'flex';
  }

  document.getElementById('imageModal').addEventListener('click', function () {
    this.style.display = 'none';
  });

const ctx = document.getElementById('kdastatsChart').getContext('2d');
const data = {
    labels: ['Kills', 'Deaths', 'Assists'],
    datasets: [{
        label: 'K/D/A Distribution',
        data: [<?= $kills ?>, <?= $deaths ?>, <?= $assists ?>],
        backgroundColor: [
            '#4caf50',  // Green for kills
            '#f44336',  // Red for deaths
            '#2196f3'   // Blue for assists
        ],
        hoverOffset: 30
    }]
};

const config = {
    type: 'pie',
    data: data,
    options: {
        responsive: true,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    color: '#e0e0e0',
                    font: { size: 14 }
                }
            }
        }
    }
};

new Chart(ctx, config);
</script>

</body>
</html>
