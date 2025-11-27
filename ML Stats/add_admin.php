<?php
require 'config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = 'admin';

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $emailExists = $stmt->fetchColumn();

    if ($emailExists) {
        $message = "Email already exists. Please use a different one.";
    } else {
        // Insert new admin
        $stmt = $pdo->prepare("INSERT INTO users (email, username, password, role) VALUES (:email, :username, :password, :role)");
        $stmt->execute([
            ':email' => $email,
            ':username' => $username,
            ':password' => $password,
            ':role' => $role
        ]);

        header("Location: admin_dashboard.php?message=Admin added successfully");
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Admin</title>
    <style>
        body {
            background: #1a1a1a;
            color: #e0e0e0;
            font-family: 'Segoe UI', sans-serif;
            padding: 20px;
            animation: fadeIn 0.6s ease-in-out;
        }

        h2 {
            color: #90ee90;
            margin-top: 30px;
            animation: fadeIn 0.8s ease-in-out;
        }

        form {
            max-width: 400px;
            margin: 40px auto;
            background-color: #222;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px #000;
            animation: fadeIn 0.9s ease-in-out;
        }

        label {
            display: block;
            margin-bottom: 15px;
            font-size: 15px;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #444;
            border-radius: 5px;
            background-color: #2a2a2a;
            color: #fff;
            font-size: 14px;
        }

        .btn {
            background-color: #4CAF50;
            color: white;
            border: none;
            padding: 10px 16px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            margin-right: 5px;
            transition: background-color 0.3s ease;
        }

        .btn:hover {
            background-color: #43a047;
        }

        .form-actions {
            margin-top: 20px;
            text-align: center;
        }

        .error-message {
            color: #ff8080;
            margin-bottom: 15px;
            font-size: 14px;
            text-align: center;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <h2>Add New Admin</h2>

    <?php if (!empty($message)) : ?>
        <div class="error-message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="post" action="add_admin.php" onsubmit="return confirm('Add new admin?');">
        <label>Email:
            <input type="email" name="email" required>
        </label>

        <label>Username:
            <input type="text" name="username" required>
        </label>

        <label>Password:
            <input type="password" name="password" required>
        </label>

        <div class="form-actions">
            <button class="btn" type="submit">✅ Add Admin</button>
            <a class="btn" href="admin_dashboard.php">🔙 Back</a>
        </div>
    </form>
</body>
</html>
