<?php
require 'config.php';

if (!isset($_GET['id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

$id = $_GET['id'];
$result = $conn->query("SELECT * FROM users WHERE role = 'admin'");
$admin = $result->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $role = $_POST['role'];

    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username=?, email=?, password=?, role=? WHERE id=?");
        $stmt->bind_param("ssssi", $username, $email, $password, $role, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username=?, email=?, role=? WHERE id=?");
        $stmt->bind_param("sssi", $username, $email, $role, $id);
    }

    $stmt->execute();
    header("Location: admin_dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Admin</title>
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
        input[type="password"],
        input[type="email"],
        select {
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
            animation: fadeIn 1.2s ease-in-out;
        }

        .btn:hover {
            background-color: #43a047;
        }

        .form-actions {
            margin-top: 20px;
            text-align: center;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <h2>Edit Admin</h2>
    <form method="post" action="edit_admin.php?id=<?php echo $id; ?>" onsubmit="return confirm('Save changes?');">
        <label>Username:
            <input type="text" name="username" value="<?php echo htmlspecialchars($admin['username']); ?>" required>
        </label>

        <label>Email:
            <input type="email" name="email" value="<?php echo htmlspecialchars($admin['email']); ?>" required>
        </label>

        <label>New Password:
            <input type="password" name="password" placeholder="Leave blank to keep current">
        </label>

        <label>Role:
            <select name="role" required>
                <option value="admin" <?php if ($admin['role'] === 'admin') echo 'selected'; ?>>Admin</option>
            </select>
        </label>

        <div class="form-actions">
            <button class="btn" type="submit">💾 Save Changes</button>
            <a class="btn" href="admin_dashboard.php">🔙 Back</a>
        </div>
    </form>
</body>
</html>
