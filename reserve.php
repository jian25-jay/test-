<?php
session_start();
require_once 'db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $event_date = $_POST['event_date'] ?? '';
    $seats = (int) ($_POST['seats'] ?? 1);
    $user_id = $_SESSION['user_id'];

    if ($name === '') $errors[] = 'Name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (!$event_date) $errors[] = 'Event date is required.';
    if ($seats < 1) $errors[] = 'Seats must be at least 1.';

    if (empty($errors)) {
        $stmt = $mysqli->prepare('INSERT INTO reservations (user_id, name, email, event_date, seats) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('isssi', $user_id, $name, $email, $event_date, $seats);
        if ($stmt->execute()) {
            header('Location: list.php?created=1');
            exit;
        } else {
            $errors[] = 'Failed to save reservation.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Make a Reservation</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <h1>Make a Reservation</h1>
    <p>Fill in the details below to reserve your seats</p>
    
    <?php if ($errors): ?>
      <div class="errors">
        <?php foreach ($errors as $e): ?>
          <p><?php echo htmlspecialchars($e); ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="reserve.php">
      <div class="form-group">
        <label for="name">Full Name</label>
        <input type="text" id="name" name="name" required placeholder="Enter your full name" value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>">
      </div>

      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" required placeholder="Enter your email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
      </div>

      <div class="form-group">
        <label for="event_date">Event Date</label>
        <input type="date" id="event_date" name="event_date" required value="<?php echo htmlspecialchars($_POST['event_date'] ?? ''); ?>">
      </div>

      <div class="form-group">
        <label for="seats">Number of Seats</label>
        <input type="number" id="seats" name="seats" min="1" value="<?php echo htmlspecialchars($_POST['seats'] ?? 1); ?>">
      </div>

      <div class="actions">
        <button class="btn" type="submit">Reserve Now</button>
        <a class="btn secondary" href="index.php">Cancel</a>
      </div>
    </form>
  </div>
</body>
</html>
