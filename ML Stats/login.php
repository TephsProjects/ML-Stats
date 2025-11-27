<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Login - ML Talent Hub</title>
  <link rel="stylesheet" href="css/login.css" />
</head>
<body>
  <header>
  <div class="logo">ML Talent Hub</div>
  <a href="index.php" class="go-home-btn">🏠 Go Home</a>
</header>

  <div class="form-container">
    <h2>Login</h2>

    <!-- Example error message container, show dynamically if needed -->
    <div id="error-message" class="error-message" style="display:none;"></div>

    <form action="login_process.php" method="post" novalidate>
      <label for="email">Email</label>
      <input type="email" id="email" name="email" placeholder="Email" required autocomplete="email" />

      <label for="password">Password</label>
      <input type="password" id="password" name="password" placeholder="Password" required autocomplete="current-password" />

      <div class="show-password-container">
        <input type="checkbox" id="show-password" />
        <label for="show-password">Show Password</label>
      </div>

      <button type="submit">Login</button>
    </form>

    <a href="forgot_password.php" class="forgot-password">Forgot Password?</a>
  </div>

  <script>
    const showPasswordCheckbox = document.getElementById('show-password');
    const passwordInput = document.getElementById('password');

    showPasswordCheckbox.addEventListener('change', () => {
      passwordInput.type = showPasswordCheckbox.checked ? 'text' : 'password';
    });
  </script>
</body>
</html>
