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

// Get all users with their reservation counts
$users_res = $mysqli->query("
    SELECT u.id, u.username, u.email, u.created_at, COUNT(r.id) as reservation_count
    FROM users u
    LEFT JOIN reservations r ON u.id = r.user_id
    WHERE u.role = 'user'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");

// Get all reservations with user info
$reservations_res = $mysqli->query("
    SELECT r.id, r.user_id, r.name, r.email, r.event_date, r.seats, r.created_at, u.username
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC
");
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .tabs {
      display: flex;
      gap: 10px;
      margin-bottom: 20px;
      border-bottom: 1px solid #e0e7ff;
    }
    .tab-btn {
      padding: 10px 20px;
      background: none;
      border: none;
      cursor: pointer;
      font-size: 16px;
      border-bottom: 3px solid transparent;
      transition: all 0.3s ease;
    }
    .tab-btn.active {
      border-bottom-color: #3b82f6;
      color: #3b82f6;
      font-weight: bold;
    }
    .tab-content {
      display: none;
    }
    .tab-content.active {
      display: block;
    }
    .stats {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }
    .stat-card {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 20px;
      border-radius: 8px;
      text-align: center;
    }
    .stat-card h3 {
      margin: 0;
      font-size: 14px;
      opacity: 0.9;
    }
    .stat-card .number {
      font-size: 32px;
      font-weight: bold;
      margin-top: 10px;
    }
    .admin-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 20px;
    }
    .admin-table thead {
      background-color: #f3f4f6;
    }
    .admin-table th {
      padding: 12px;
      text-align: left;
      font-weight: bold;
      border-bottom: 2px solid #e5e7eb;
    }
    .admin-table td {
      padding: 12px;
      border-bottom: 1px solid #e5e7eb;
    }
    .admin-table tbody tr:hover {
      background-color: #f9fafb;
    }
    .action-buttons {
      display: flex;
      gap: 8px;
    }
    .action-btn {
      padding: 6px 12px;
      font-size: 12px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
      transition: all 0.3s ease;
    }
    .edit-btn {
      background-color: #3b82f6;
      color: white;
    }
    .edit-btn:hover {
      background-color: #2563eb;
    }
    .delete-btn {
      background-color: #ef4444;
      color: white;
    }
    .delete-btn:hover {
      background-color: #dc2626;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="header">
      <div>
        <h1>Admin Dashboard</h1>
        <p>View all users and their reservations</p>
      </div>
      <div class="header-info">
        <div class="user-greeting">
          Welcome, <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong> (Admin)
        </div>
        <a class="btn small" href="logout.php">Logout</a>
      </div>
    </div>

    <!-- Statistics -->
    <div class="stats">
      <div class="stat-card">
        <h3>Total Users</h3>
        <div class="number"><?php echo $mysqli->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count']; ?></div>
      </div>
      <div class="stat-card">
        <h3>Total Reservations</h3>
        <div class="number"><?php echo $mysqli->query("SELECT COUNT(*) as count FROM reservations")->fetch_assoc()['count']; ?></div>
      </div>
      <div class="stat-card">
        <h3>Total Seats Reserved</h3>
        <div class="number"><?php echo $mysqli->query("SELECT SUM(seats) as total FROM reservations")->fetch_assoc()['total'] ?? 0; ?></div>
      </div>
    </div>

    <!-- Tabs -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
      <div class="tabs">
        <button class="tab-btn active" onclick="switchTab(event, 'users-tab')">👥 All Users</button>
        <button class="tab-btn" onclick="switchTab(event, 'reservations-tab')">📋 All Reservations</button>
      </div>
      <a class="btn small" href="register_admin.php">🔐 Register New Admin</a>
    </div>

    <!-- Users Tab -->
    <div id="users-tab" class="tab-content active">
      <h2>Registered Users</h2>
      <?php if ($users_res->num_rows > 0): ?>
        <table class="admin-table">
          <thead>
            <tr>
              <th>User ID</th>
              <th>Username</th>
              <th>Email</th>
              <th>Reservations</th>
              <th>Joined</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($user = $users_res->fetch_assoc()): ?>
              <tr>
                <td>#<?php echo htmlspecialchars($user['id']); ?></td>
                <td><?php echo htmlspecialchars($user['username']); ?></td>
                <td><?php echo htmlspecialchars($user['email']); ?></td>
                <td><?php echo htmlspecialchars($user['reservation_count']); ?></td>
                <td><?php echo htmlspecialchars(date('M d, Y', strtotime($user['created_at']))); ?></td>
                <td>
                  <div class="action-buttons">
                    <a href="admin_edit_user.php?id=<?php echo htmlspecialchars($user['id']); ?>" class="action-btn edit-btn">✎ Edit</a>
                    <a href="admin_delete_user.php?id=<?php echo htmlspecialchars($user['id']); ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure you want to delete this user? All their reservations will also be deleted.');">✕ Delete</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p style="text-align: center; padding: 40px 0; color: #64748b;">No users yet.</p>
      <?php endif; ?>
    </div>

    <!-- Reservations Tab -->
    <div id="reservations-tab" class="tab-content">
      <h2>All Reservations</h2>
      <?php if ($reservations_res->num_rows > 0): ?>
        <table class="admin-table">
          <thead>
            <tr>
              <th>Reservation ID</th>
              <th>User</th>
              <th>Name</th>
              <th>Email</th>
              <th>Event Date</th>
              <th>Seats</th>
              <th>Created</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($reservation = $reservations_res->fetch_assoc()): ?>
              <tr>
                <td>#<?php echo htmlspecialchars($reservation['id']); ?></td>
                <td><?php echo htmlspecialchars($reservation['username']); ?></td>
                <td><?php echo htmlspecialchars($reservation['name']); ?></td>
                <td><?php echo htmlspecialchars($reservation['email']); ?></td>
                <td><?php echo htmlspecialchars($reservation['event_date']); ?></td>
                <td><?php echo htmlspecialchars($reservation['seats']); ?></td>
                <td><?php echo htmlspecialchars(date('M d, Y', strtotime($reservation['created_at']))); ?></td>
                <td>
                  <div class="action-buttons">
                    <a href="admin_edit.php?id=<?php echo htmlspecialchars($reservation['id']); ?>" class="action-btn edit-btn">✎ Edit</a>
                    <a href="admin_delete.php?id=<?php echo htmlspecialchars($reservation['id']); ?>" class="action-btn delete-btn" onclick="return confirm('Are you sure you want to delete this reservation?');">✕ Delete</a>
                  </div>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p style="text-align: center; padding: 40px 0; color: #64748b;">No reservations yet.</p>
      <?php endif; ?>
    </div>

    <div class="actions">
      <a class="btn secondary" href="index.php">← Back to Home</a>
    </div>
  </div>

  <script>
    function switchTab(event, tabName) {
      // Hide all tabs
      const tabs = document.querySelectorAll('.tab-content');
      tabs.forEach(tab => tab.classList.remove('active'));

      // Remove active class from all buttons
      const buttons = document.querySelectorAll('.tab-btn');
      buttons.forEach(btn => btn.classList.remove('active'));

      // Show selected tab
      document.getElementById(tabName).classList.add('active');

      // Add active class to clicked button
      event.target.classList.add('active');
    }
  </script>
</body>
</html>
