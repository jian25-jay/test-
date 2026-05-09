<?php 
session_start();
require_once 'db.php';

// Redirect to login if not authenticated
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Event Reservation</title>
  <link rel="stylesheet" href="style.css">
 </head>
<body>
  <div class="container">
    <div class="header">
      <div>
        <h1>Event Reservation</h1>
        <p>Manage your event reservations</p>
      </div>
      <div class="header-info">
        <div class="user-greeting">
          Welcome, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
        </div>
        <a class="btn small" href="logout.php">Logout</a>
      </div>
    </div>
    <div class="actions">
      <a class="btn" href="reserve.php">📅 Make a Reservation</a>
      <a class="btn" href="list.php">📋 View Reservations</a>
      <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
        <a class="btn" href="admin_dashboard.php">👨‍💼 Admin Dashboard</a>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
