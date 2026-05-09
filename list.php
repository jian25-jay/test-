<?php
session_start();
require_once 'db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$res = $mysqli->query("SELECT * FROM reservations WHERE user_id = $user_id ORDER BY created_at DESC");
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Your Reservations</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <h1>Your Reservations</h1>
    <p>View and manage all your event reservations</p>
    
    <?php if (isset($_GET['created'])): ?>
      <div class="notice">✓ Reservation created successfully!</div>
    <?php endif; ?>
    
    <?php if (isset($_GET['deleted'])): ?>
      <div class="notice">✓ Reservation deleted successfully!</div>
    <?php endif; ?>
    
    <?php if (isset($_GET['updated'])): ?>
      <div class="notice">✓ Reservation updated successfully!</div>
    <?php endif; ?>
    
    <?php if ($res->num_rows > 0): ?>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Date</th>
            <th>Seats</th>
            <th>Created</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($row = $res->fetch_assoc()): ?>
            <tr>
              <td>#<?php echo htmlspecialchars($row['id']); ?></td>
              <td><?php echo htmlspecialchars($row['name']); ?></td>
              <td><?php echo htmlspecialchars($row['email']); ?></td>
              <td><?php echo htmlspecialchars($row['event_date']); ?></td>
              <td><?php echo htmlspecialchars($row['seats']); ?></td>
              <td><?php echo htmlspecialchars(date('M d, Y', strtotime($row['created_at']))); ?></td>
              <td>
                <a class="btn small" href="update.php?id=<?php echo urlencode($row['id']); ?>">Edit</a>
                <a class="btn small" href="delete.php?id=<?php echo urlencode($row['id']); ?>" onclick="return confirm('Are you sure you want to delete this reservation?')">Delete</a>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    <?php else: ?>
      <p style="text-align: center; padding: 40px 0; color: #64748b;">No reservations yet. <a href="reserve.php">Make your first reservation</a></p>
    <?php endif; ?>
    
    <div class="actions">
      <a class="btn" href="reserve.php">Make a Reservation</a>
      <a class="btn secondary" href="index.php">Home</a>
    </div>
  </div>
</body>
</html>
