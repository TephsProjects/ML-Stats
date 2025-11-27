<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Register - ML Talent Hub</title>
  <link rel="stylesheet" href="css/register.css">
  <script>
    function toggleForm() {
      const role = document.getElementById('role').value;
      document.getElementById('player-fields').style.display = role === 'player' ? 'block' : 'none';
    }
  </script>
</head>
<body>
  <header>
    <div class="logo">ML Talent Hub</div>
    <a href="index.php" class="go-home-btn">🏠 Go Home</a>
  </header>

  <div class="form-container">
    <h2>Register</h2>
    <form action="register_process.php" method="post" enctype="multipart/form-data">
      
      <label for="role">Select Role:</label>
      <select id="role" name="role" onchange="toggleForm()" required>
        <option value="">-- Select Role --</option>
        <option value="player">Player</option>
        <option value="recruiter">Recruiter</option>
      </select>

      <hr>

      <label for="username">Username</label>
      <input type="text" name="username" placeholder="Enter your username" required>

      <label for="email">Email</label>
      <input type="email" name="email" placeholder="Enter your email" required>

      <label for="password">Password</label>
      <input type="password" name="password" placeholder="Enter your password" required>

      <div id="player-fields" style="display:none;">
        <hr>
        <h3>Player Info</h3>
        
        <label for="server_id">Server ID</label>
        <input type="text" name="server_id" placeholder="Enter your server ID">

        <label for="player_id">Player ID</label>
        <input type="text" name="player_id" placeholder="Enter your player ID">

        <label for="profile_status">Upload Profile Image:</label>
        <input type="file" name="profile_status" accept="image/*">
      </div>

      <button type="submit">Register</button>
    </form>
  </div>
</body>
</html>
