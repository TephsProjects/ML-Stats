<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'recruiter') {
    header('Location: login.php');
    exit;
}

require 'config.php';

$recruiter_id = $_SESSION['user_id'];

// 🥇 Fetch players for leaderboard (joined with stats)
$stmt = $pdo->prepare("
    SELECT ps.*, u.username, u.server_id 
    FROM player_stats ps
    JOIN users u ON ps.user_id = u.id
    WHERE u.role = 'player'
");
$stmt->execute();
$stats_players = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 📋 Fetch all players for cards
$stmt = $pdo->prepare("SELECT id, username, profile_image, player_id, server_id FROM users WHERE role = 'player'");
$stmt->execute();
$players = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 👥 Fetch team members and stats
$stmt = $pdo->prepare("
    SELECT u.id, u.username, u.server_id, u.player_id, ps.kills, ps.assists, ps.deaths
    FROM team_members tm
    JOIN users u ON tm.player_id = u.id
    LEFT JOIN player_stats ps ON u.id = ps.user_id
    WHERE tm.recruiter_id = :recruiter_id
");
$stmt->execute(['recruiter_id' => $recruiter_id]);
$team = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 🏷 Fetch team name
$stmt = $pdo->prepare("SELECT team_name FROM recruiters WHERE id = :id");
$stmt->execute(['id' => $recruiter_id]);
$team_name = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Recruiter Dashboard</title>
    <link rel="stylesheet" href="css/recruiter_dashboard.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>
<body>

<div class="navbar">
    <h1>Welcome, Recruiter <?php echo htmlspecialchars($_SESSION['username']); ?></h1>
    <a href="#" class="logout-btn" onclick="openLogoutModal()">🔓 Logout</a>
</div>

<!-- Team Name Editable Form -->
<div class="card">
    <form method="POST" action="update_team_name.php">
        <label for="team_name"><strong>Team Name:</strong></label>
        <input type="text" id="team_name" name="team_name" value="<?php echo htmlspecialchars($team_name); ?>" required>
        <button type="submit">Update</button>
    </form>
</div>

<!-- 🏆 Leaderboard Section -->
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

        foreach ($stats_players as $p) {
            $kills = (int)($p['kills'] ?? 0);
            $assists = (int)($p['assists'] ?? 0);
            $deaths = (int)($p['deaths'] ?? 0);
            $deaths = $deaths === 0 ? 1 : $deaths; // Avoid divide by zero
            $score = round((($kills + $assists) / $deaths) * 10, 2);

            $leaderboard[] = [
                'username' => $p['username'],
                'server_id' => $p['server_id'],
                'score' => $score
            ];
        }

        usort($leaderboard, fn($a, $b) => $b['score'] <=> $a['score']);
        $top10 = array_slice($leaderboard, 0, 10);

        foreach ($top10 as $index => $player):
            $rank = $index + 1;
            $badge = $rank === 1 ? '🥇' : ($rank === 2 ? '🥈' : ($rank === 3 ? '🥉' : ''));
        ?>
        <tr>
            <td><?= $badge ? "$badge Top $rank" : $rank ?></td>
            <td><?= htmlspecialchars($player['username']) ?></td>
            <td><?= htmlspecialchars($player['server_id']) ?></td>
            <td><?= $player['score'] ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<!-- Player Cards -->
<h2>All Players</h2>
<div class="player-card-container">
    <?php foreach ($players as $player): 
        if ($player['id'] == $recruiter_id) continue;

        // Check invite status
        $stmt = $pdo->prepare("SELECT status FROM invitations WHERE recruiter_id = :rid AND player_id = :pid");
        $stmt->execute(['rid' => $recruiter_id, 'pid' => $player['id']]);
        $invite_status = $stmt->fetchColumn();

        // Fetch stats
        $stmt = $pdo->prepare("SELECT kills, deaths, assists FROM player_stats WHERE user_id = :pid");
        $stmt->execute(['pid' => $player['id']]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        $kills = $stats['kills'] ?? 0;
        $deaths = ($stats && isset($stats['deaths']) && $stats['deaths'] > 0)
    ? (int)$stats['deaths']
    : 1;

        $assists = $stats['assists'] ?? 0;
        $score = round((($kills + $assists) / $deaths) * 10, 2);
    ?>
    <div class="player-card">
        <img src="data:image/jpeg;base64,<?= base64_encode($player['profile_image']) ?>" 
            alt="Profile" 
            class="profile-img"
            onclick="showModal(
            '<?= base64_encode($player['profile_image']) ?>',
            '<?= htmlspecialchars($player['username']) ?>',
            '<?= htmlspecialchars($player['player_id']) ?>',
            '<?= htmlspecialchars($player['server_id']) ?>',
            <?= $kills ?>,
            <?= $deaths ?>,
            <?= $assists ?>,
            <?= $score ?>
        )"
        >

        <div class="player-info">
            <h3><?= htmlspecialchars($player['username']) ?></h3>
            <p><strong>Player ID:</strong> <?= htmlspecialchars($player['player_id']) ?></p>
            <p><strong>Server ID:</strong> <?= htmlspecialchars($player['server_id']) ?></p>
            <p><strong>KDA:</strong> <?= "$kills / $deaths / $assists" ?></p>
            <p><strong>Score:</strong> <?= $score ?></p>
        </div>

        <div class="invite-section">
            <?php if ($invite_status === 'pending'): ?>
                <button class="invite-btn" disabled>Pending</button>
            <?php elseif ($invite_status === 'accepted'): ?>
                <button class="invite-btn" disabled>Accepted</button>
            <?php elseif ($invite_status === 'declined'): ?>
                <form method="POST" action="send_invite.php">
                    <input type="hidden" name="player_id" value="<?= $player['id'] ?>">
                    <button class="invite-btn" type="submit">Re-Invite</button>
                </form>
            <?php else: ?>
                <form method="POST" action="send_invite.php">
                    <input type="hidden" name="player_id" value="<?= $player['id'] ?>">
                    <button class="invite-btn" type="submit">Invite</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Modal -->
<div id="playerModal" class="modal">
  <div class="modal-content">
    <span class="close">&times;</span>

    <div class="modal-body">
      <img id="modalProfileImg" class="modal-img" alt="Player Image">
      <div class="modal-details">
        <h2 id="modalUsername"></h2>
        <p><strong>Player ID:</strong> <span id="modalPlayerID"></span></p>
        <p><strong>Server ID:</strong> <span id="modalServerID"></span></p>
        <p><strong>KDA:</strong> <span id="modalKDA"></span></p>
        <p><strong>Score:</strong> <span id="modalScore"></span></p>
      </div>
      <canvas id="kdaChart" width="100" height="100"></canvas>
    </div>
  </div>
</div>

<!-- Team Members Table -->
<div class="card">
    <h2>Your Team: <?php echo htmlspecialchars($team_name ?: 'Unnamed Team'); ?></h2>
    <?php if (count($team) === 0): ?>
        <p>No players have joined your team yet.</p>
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
                    <th>Kills</th>
                    <th>Assists</th>
                    <th>Deaths</th>
                    <th>Score</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($team as $member): 
                    $kills = (int)$member['kills'];
                    $assists = (int)$member['assists'];
                    $deaths = (int)$member['deaths'] ?: 1;
                    $score = (($kills + $assists) / $deaths) * 10;
                ?>
                <tr>
                    <td><?= htmlspecialchars($member['username']); ?></td>
                    <td><?= htmlspecialchars($member['player_id']); ?></td>
                    <td><?= htmlspecialchars($member['server_id']); ?></td>
                    <td><?= $kills; ?></td>
                    <td><?= $assists; ?></td>
                    <td><?= $deaths; ?></td>
                    <td><?= round($score, 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- Image Modal -->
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

document.getElementById('chatForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const message = document.getElementById('chatMessage').value;

    fetch('send_chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `message=${encodeURIComponent(message)}`
    })
    .then(res => res.text())
    .then(data => {
        document.getElementById('chatMessage').value = '';
        fetchChatLogs();
    });
});

// Optional: refresh every 5 seconds
setInterval(() => {
  const teamId = document.getElementById('chatTeamId').value;
  if (teamId) loadChat(teamId);
}, 5000);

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

    let kdaChart;

function showModal(imageBase64, username, playerId, serverId, kills, deaths, assists, score) {
    const modal = document.getElementById("playerModal");
    modal.style.display = "block";

    document.getElementById("modalProfileImg").src = "data:image/jpeg;base64," + imageBase64;
    document.getElementById("modalUsername").textContent = username;
    document.getElementById("modalPlayerID").textContent = playerId;
    document.getElementById("modalServerID").textContent = serverId;
    document.getElementById("modalKDA").textContent = `${kills} / ${deaths} / ${assists}`;
    document.getElementById("modalScore").textContent = score;

    // Render chart
    const ctx = document.getElementById("kdaChart").getContext("2d");
    if (kdaChart) kdaChart.destroy(); // Prevent duplicates
    kdaChart = new Chart(ctx, {
        type: 'pie',
        data: {
            labels: ['Kills', 'Deaths', 'Assists'],
            datasets: [{
                label: 'KDA Breakdown',
                data: [kills, deaths, assists],
                backgroundColor: ['#4caf50', '#f44336', '#2196f3'],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    labels: { color: '#fff' }
                }
            }
        }
    });
}

// Close modal
document.querySelector(".close").onclick = function () {
    document.getElementById("playerModal").style.display = "none";
};

// Close modal when clicking outside
window.onclick = function (event) {
    const modal = document.getElementById("playerModal");
    if (event.target === modal) {
        modal.style.display = "none";
    }
};
</script>
</body>
</html>
