<?php
session_start();
require_once 'db.php';

$message = '';
$success = false;
$token = $_GET['token'] ?? '';

if (empty($token)) {
    $message = 'Invalid confirmation link. No token provided.';
} else {
    // Check if token exists and is still pending
    $stmt = $mysqli->prepare('SELECT id, username, email, password, status, created_at FROM pending_admin_registrations WHERE confirmation_token = ?');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $message = 'Invalid confirmation token. Registration not found.';
    } else {
        $registration = $result->fetch_assoc();

        // Check if already confirmed
        if ($registration['status'] === 'confirmed') {
            $message = 'This registration has already been confirmed! The admin account is now active.';
            $success = true;
        } elseif ($registration['status'] === 'expired') {
            $message = 'This registration link has expired. Please contact your administrator to register again.';
        } elseif ($registration['status'] === 'rejected') {
            $message = 'This registration was rejected. Please contact your administrator.';
        } else {
            // Create the actual admin user
            $admin_username = $registration['username'];
            $admin_email = $registration['email'];
            $admin_password = $registration['password'];
            $admin_role = 'admin';

            $insert_stmt = $mysqli->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
            $insert_stmt->bind_param('ssss', $admin_username, $admin_email, $admin_password, $admin_role);

            if ($insert_stmt->execute()) {
                // Update pending registration to confirmed
                $update_stmt = $mysqli->prepare('UPDATE pending_admin_registrations SET status = "confirmed", confirmed_at = NOW() WHERE confirmation_token = ?');
                $update_stmt->bind_param('s', $token);
                $update_stmt->execute();

                $success = true;
                $message = 'Congratulations! Your admin account has been activated successfully!<br><br>';
                $message .= 'You can now <a href="login.php" style="color: #0284c7; text-decoration: underline;">login with your credentials</a>.';
            } else {
                $message = 'Failed to confirm registration. Please try again or contact your administrator.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Confirm Admin Registration</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .confirmation-container {
            max-width: 500px;
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            margin-top: 40px;
            text-align: center;
        }
        .success-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }
        .error-icon {
            font-size: 48px;
            margin-bottom: 20px;
        }
        .confirmation-message {
            background: #dbeafe;
            color: #0c4a6e;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #0284c7;
            line-height: 1.6;
        }
        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #dc2626;
            line-height: 1.6;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>Admin Registration Confirmation</h1>
                <p>Activate your admin account</p>
            </div>
        </div>

        <div class="confirmation-container">
            <?php if ($success): ?>
                <div class="success-icon">✓</div>
                <div class="confirmation-message">
                    <?php echo $message; ?>
                </div>
                <div class="action-buttons">
                    <a class="btn" href="login.php">Login</a>
                    <a class="btn" href="index.php" style="background: #6b7280;">Go to Home</a>
                </div>
            <?php else: ?>
                <div class="error-icon">✗</div>
                <div class="error-message">
                    <?php echo htmlspecialchars($message); ?>
                </div>
                <div class="action-buttons">
                    <a class="btn" href="login.php">Back to Login</a>
                    <a class="btn" href="index.php" style="background: #6b7280;">Go to Home</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
