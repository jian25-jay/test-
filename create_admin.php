<?php
session_start();
require_once 'db.php';

// Check if admin already exists
$admin_check = $mysqli->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1");
if ($admin_check->num_rows > 0) {
    header('Location: index.php');
    exit;
}

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_username = trim($_POST['admin_username'] ?? '');
    $admin_email = trim($_POST['admin_email'] ?? '');
    $admin_password = $_POST['admin_password'] ?? '';
    $admin_password_confirm = $_POST['admin_password_confirm'] ?? '';

    $errors = [];

    // Validation
    if (empty($admin_username)) {
        $errors[] = 'Username is required';
    } elseif (strlen($admin_username) < 3) {
        $errors[] = 'Username must be at least 3 characters';
    }

    if (empty($admin_email)) {
        $errors[] = 'Email is required';
    } elseif (!filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }

    if (empty($admin_password)) {
        $errors[] = 'Password is required';
    } elseif (strlen($admin_password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }

    if ($admin_password !== $admin_password_confirm) {
        $errors[] = 'Passwords do not match';
    }

    // Check if username or email already exists
    if (empty($errors)) {
        $stmt = $mysqli->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->bind_param('s', $admin_username);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Username already exists';
        }

        $stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->bind_param('s', $admin_email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Email already exists';
        }
    }

    if (empty($errors)) {
        // Create admin user
        $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
        $stmt = $mysqli->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
        $role = 'admin';
        $stmt->bind_param('ssss', $admin_username, $admin_email, $hashed_password, $role);
        
        if ($stmt->execute()) {
            $success = true;
            $message = 'Admin account created successfully! You can now login.';
        } else {
            $errors[] = 'Failed to create admin account. Please try again.';
        }
    }

    if (!empty($errors)) {
        $message = implode('<br>', $errors);
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Create Admin Account</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1>Create Admin Account</h1>
        <p>Set up the administrator account for your event reservation system</p>
        
        <?php if ($success): ?>
            <div class="notice">✓ <?php echo htmlspecialchars($message); ?></div>
            <p style="text-align: center; margin-top: 30px;">
                <a class="btn" href="login.php">Go to Login</a>
            </p>
        <?php elseif ($message): ?>
            <div class="errors">
                <p><?php echo $message; ?></p>
            </div>
        <?php endif; ?>

        <?php if (!$success): ?>
            <form method="POST" style="max-width: 400px;">
                <div style="margin-bottom: 20px;">
                    <label for="admin_username">Username:</label>
                    <input 
                        type="text" 
                        id="admin_username" 
                        name="admin_username" 
                        value="<?php echo htmlspecialchars($_POST['admin_username'] ?? ''); ?>" 
                        required 
                        minlength="3"
                    >
                </div>

                <div style="margin-bottom: 20px;">
                    <label for="admin_email">Email:</label>
                    <input 
                        type="email" 
                        id="admin_email" 
                        name="admin_email" 
                        value="<?php echo htmlspecialchars($_POST['admin_email'] ?? ''); ?>" 
                        required
                    >
                </div>

                <div style="margin-bottom: 20px;">
                    <label for="admin_password">Password:</label>
                    <input 
                        type="password" 
                        id="admin_password" 
                        name="admin_password" 
                        required 
                        minlength="6"
                    >
                </div>

                <div style="margin-bottom: 20px;">
                    <label for="admin_password_confirm">Confirm Password:</label>
                    <input 
                        type="password" 
                        id="admin_password_confirm" 
                        name="admin_password_confirm" 
                        required 
                        minlength="6"
                    >
                </div>

                <button type="submit" class="btn" style="width: 100%;">Create Admin Account</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
