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
$reservation = null;

// Fetch the reservation
$stmt = $mysqli->prepare('SELECT * FROM reservations WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$reservation = $result->fetch_assoc();

// Redirect if reservation doesn't exist
if (!$reservation) {
    header('Location: admin_dashboard.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $event_date = $_POST['event_date'] ?? '';
    $seats = (int) ($_POST['seats'] ?? 1);

    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (!$event_date) $errors[] = 'Event date is required.';
    if ($seats < 1) $errors[] = 'Seats must be at least 1.';

    if (empty($errors)) {
        $stmt = $mysqli->prepare('UPDATE reservations SET name = ?, email = ?, event_date = ?, seats = ? WHERE id = ?');
        $stmt->bind_param('sssii', $name, $email, $event_date, $seats, $id);
        if ($stmt->execute()) {
            header('Location: admin_dashboard.php?updated=1');
            exit;
        } else {
            $errors[] = 'Failed to update reservation.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Edit Reservation</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>Edit Reservation</h1>
      <p>Modify reservation details (Admin)</p>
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
        <label for="name">Name:</label>
        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($reservation['name']); ?>" required>
      </div>

      <div class="form-group">
        <label for="email">Email:</label>
        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($reservation['email']); ?>" required>
      </div>

      <div class="form-group">
        <label for="event_date">Event Date:</label>
        <input type="date" id="event_date" name="event_date" value="<?php echo htmlspecialchars($reservation['event_date']); ?>" required>
      </div>

      <div class="form-group">
        <label for="seats">Number of Seats:</label>
        <input type="number" id="seats" name="seats" value="<?php echo htmlspecialchars($reservation['seats']); ?>" min="1" required>
      </div>

      <div class="actions">
        <button type="submit" class="btn">💾 Save Changes</button>
        <a href="admin_dashboard.php" class="btn secondary">← Cancel</a>
      </div>
    </form>
  </div>
</body>
</html>
