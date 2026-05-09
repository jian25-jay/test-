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

$message = '';
$success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_username = trim($_POST['new_username'] ?? '');
    $new_email = trim($_POST['new_email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $new_password_confirm = $_POST['new_password_confirm'] ?? '';

    // Validation
    if (empty($new_username)) {
        $errors[] = 'Username is required';
    } elseif (strlen($new_username) < 3) {
        $errors[] = 'Username must be at least 3 characters';
    }

    if (empty($new_email)) {
        $errors[] = 'Email is required';
    } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }

    if (empty($new_password)) {
        $errors[] = 'Password is required';
    } elseif (strlen($new_password) < 6) {
        $errors[] = 'Password must be at least 6 characters';
    }

    if ($new_password !== $new_password_confirm) {
        $errors[] = 'Passwords do not match';
    }

    // Check if username or email already exists (including pending registrations)
    if (empty($errors)) {
        $stmt = $mysqli->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->bind_param('ss', $new_username, $new_email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Username or email already exists in system';
        }

        // Check pending registrations
        $stmt = $mysqli->prepare('SELECT id FROM pending_admin_registrations WHERE username = ? OR email = ? AND status IN ("pending", "confirmed")');
        $stmt->bind_param('ss', $new_username, $new_email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Username or email already has a pending registration';
        }
    }

    if (empty($errors)) {
        // Generate confirmation token
        $confirmation_token = bin2hex(random_bytes(32));
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $admin_id = $_SESSION['user_id'];

        // Insert pending admin registration
        $stmt = $mysqli->prepare('INSERT INTO pending_admin_registrations (username, email, password, confirmation_token, registered_by, status) VALUES (?, ?, ?, ?, ?, "pending")');
        $stmt->bind_param('ssssi', $new_username, $new_email, $hashed_password, $confirmation_token, $admin_id);
        
        if ($stmt->execute()) {
            $success = true;
            $confirmation_link = "confirm_admin.php?token=" . urlencode($confirmation_token);
            $message = "Admin registration created! Send this confirmation link to the new admin:<br><br>";
            $message .= "<strong>Confirmation Link:</strong><br>";
            $message .= "<code style='background: #f3f4f6; padding: 10px; display: block; margin: 10px 0; word-break: break-all;'>";
            $message .= htmlspecialchars($confirmation_link);
            $message .= "</code><br>";
            $message .= "They will need to click this link and confirm their email to activate their admin account.";
        } else {
            $errors[] = 'Failed to create registration. Please try again.';
        }
    }

    if (!empty($errors)) {
        $message = implode('<br>', $errors);
    }
}

// Get list of pending registrations
$pending_res = $mysqli->query("
    SELECT par.id, par.username, par.email, par.status, par.created_at, u.username as registered_by 
    FROM pending_admin_registrations par
    JOIN users u ON par.registered_by = u.id
    WHERE par.status IN ('pending', 'confirmed')
    ORDER BY par.created_at DESC
");

// Get list of confirmed admins
$admins_res = $mysqli->query("
    SELECT id, username, email, created_at 
    FROM users 
    WHERE role = 'admin'
    ORDER BY created_at DESC
");
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Register New Admin</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-form-container {
            max-width: 600px;
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 40px;
        }
        .form-section {
            margin-bottom: 30px;
        }
        .form-section h3 {
            color: #1e293b;
            margin-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 10px;
        }
        .admin-list {
            background: #f8fafc;
            border-radius: 8px;
            overflow: hidden;
        }
        .admin-list-item {
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .admin-list-item:last-child {
            border-bottom: none;
        }
        .admin-info {
            flex: 1;
        }
        .admin-name {
            font-weight: bold;
            color: #1e293b;
        }
        .admin-email {
            color: #64748b;
            font-size: 14px;
        }
        .admin-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        .status-confirmed {
            background: #dcfce7;
            color: #166534;
        }
        .notice {
            background: #dbeafe;
            color: #0c4a6e;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #0284c7;
        }
        .errors {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #dc2626;
        }
        code {
            background: #f3f4f6;
            padding: 10px;
            display: block;
            margin: 10px 0;
            word-break: break-all;
            border-radius: 4px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>Register New Admin</h1>
                <p>Create a new admin account with email confirmation</p>
            </div>
            <div class="header-info">
                <a class="btn small" href="admin_dashboard.php">← Back to Dashboard</a>
            </div>
        </div>

        <div class="admin-form-container">
            <?php if ($success): ?>
                <div class="notice">
                    <strong>✓ Registration Created Successfully!</strong><br><br>
                    <?php echo $message; ?>
                </div>
                <p style="text-align: center; margin-top: 30px;">
                    <a class="btn" href="register_admin.php">Register Another Admin</a>
                    <a class="btn" href="admin_dashboard.php" style="margin-left: 10px;">Back to Dashboard</a>
                </p>
            <?php elseif ($message): ?>
                <div class="errors">
                    <strong>✗ Error:</strong><br>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if (!$success): ?>
                <div class="form-section">
                    <h3>Register New Admin Account</h3>
                    <form method="POST">
                        <div style="margin-bottom: 20px;">
                            <label for="new_username">New Admin Username:</label>
                            <input 
                                type="text" 
                                id="new_username" 
                                name="new_username" 
                                value="<?php echo htmlspecialchars($_POST['new_username'] ?? ''); ?>" 
                                required 
                                minlength="3"
                                placeholder="Enter username (min 3 characters)"
                            >
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label for="new_email">New Admin Email:</label>
                            <input 
                                type="email" 
                                id="new_email" 
                                name="new_email" 
                                value="<?php echo htmlspecialchars($_POST['new_email'] ?? ''); ?>" 
                                required
                                placeholder="Enter email address"
                            >
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label for="new_password">Password:</label>
                            <input 
                                type="password" 
                                id="new_password" 
                                name="new_password" 
                                required 
                                minlength="6"
                                placeholder="Enter password (min 6 characters)"
                            >
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label for="new_password_confirm">Confirm Password:</label>
                            <input 
                                type="password" 
                                id="new_password_confirm" 
                                name="new_password_confirm" 
                                required 
                                minlength="6"
                                placeholder="Confirm password"
                            >
                        </div>

                        <button type="submit" class="btn" style="width: 100%;">Create Admin Registration</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <!-- Current Admins Section -->
        <div class="admin-form-container">
            <div class="form-section">
                <h3>Current Admin Accounts (<?php echo $admins_res->num_rows; ?>)</h3>
                <?php if ($admins_res->num_rows > 0): ?>
                    <div class="admin-list">
                        <?php while ($admin = $admins_res->fetch_assoc()): ?>
                            <div class="admin-list-item">
                                <div class="admin-info">
                                    <div class="admin-name">👤 <?php echo htmlspecialchars($admin['username']); ?></div>
                                    <div class="admin-email">📧 <?php echo htmlspecialchars($admin['email']); ?></div>
                                    <div style="color: #94a3b8; font-size: 12px; margin-top: 5px;">
                                        Created: <?php echo htmlspecialchars(date('M d, Y', strtotime($admin['created_at']))); ?>
                                    </div>
                                </div>
                                <div class="admin-status" style="background: #dcfce7; color: #166534;">
                                    ✓ Active
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; padding: 20px; color: #64748b;">No admin accounts yet.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pending Registrations Section -->
        <div class="admin-form-container">
            <div class="form-section">
                <h3>Pending Admin Registrations (<?php echo $pending_res->num_rows; ?>)</h3>
                <?php if ($pending_res->num_rows > 0): ?>
                    <div class="admin-list">
                        <?php while ($pending = $pending_res->fetch_assoc()): ?>
                            <div class="admin-list-item">
                                <div class="admin-info">
                                    <div class="admin-name">👤 <?php echo htmlspecialchars($pending['username']); ?></div>
                                    <div class="admin-email">📧 <?php echo htmlspecialchars($pending['email']); ?></div>
                                    <div style="color: #94a3b8; font-size: 12px; margin-top: 5px;">
                                        Registered by: <?php echo htmlspecialchars($pending['registered_by']); ?> on 
                                        <?php echo htmlspecialchars(date('M d, Y', strtotime($pending['created_at']))); ?>
                                    </div>
                                </div>
                                <div class="admin-status <?php echo 'status-' . strtolower($pending['status']); ?>">
                                    <?php echo ucfirst($pending['status']); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; padding: 20px; color: #64748b;">No pending registrations.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
