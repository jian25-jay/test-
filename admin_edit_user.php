<?php
session_start();
require_once 'db.php';

// Redirect if not logged in or not admin
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: admin_dashboard.php');
    exit;
}

$id = (int) $_GET['id'];
$errors = [];
$user = null;

// Fetch the user
$stmt = $mysqli->prepare('SELECT id, username, email FROM users WHERE id = ? AND role = ?');
$role = 'user';
$stmt->bind_param('is', $id, $role);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Redirect if user doesn't exist
if (!$user) {
    header('Location: admin_dashboard.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($username === '') $errors[] = 'Username is required.';
    elseif (strlen($username) < 3) $errors[] = 'Username must be at least 3 characters.';

    if ($email === '') $errors[] = 'Email is required.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';

    // Check if username already exists (excluding current user)
    if (empty($errors)) {
        $stmt = $mysqli->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
        $stmt->bind_param('si', $username, $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Username already exists.';
        }
    }

    // Check if email already exists (excluding current user)
    if (empty($errors)) {
        $stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $stmt->bind_param('si', $email, $id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Email already exists.';
        }
    }

    if (empty($errors)) {
        $stmt = $mysqli->prepare('UPDATE users SET username = ?, email = ? WHERE id = ?');
        $stmt->bind_param('ssi', $username, $email, $id);
        if ($stmt->execute()) {
            header('Location: admin_dashboard.php?updated=1');
            exit;
        } else {
            $errors[] = 'Failed to update user.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Edit User</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Edit User</h1>
      <p>Modify user information (Admin)</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div style="background-color: #fee2e2; color: #991b1b; padding: 12px; border-radius: 4px; margin-bottom: 20px;">
        <strong>Errors:</strong>
        <ul style="margin: 10px 0 0 20px;">
          <?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="POST" style="max-width: 500px;">
      <div class="form-group">
        <label for="username">Username:</label>
        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
      </div>

      <div class="form-group">
        <label for="email">Email:</label>
        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
      </div>

      <div class="actions">
        <button type="submit" class="btn">💾 Save Changes</button>
        <a href="admin_dashboard.php" class="btn secondary">← Cancel</a>
      </div>
    </form>
  </div>
</body>
</html>
