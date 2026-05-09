<?php
session_start();
require_once 'db.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: list.php');
    exit;
}

$id = (int) $_GET['id'];
$user_id = $_SESSION['user_id'];
$errors = [];
$reservation = null;

// Fetch the reservation to verify it belongs to the current user
$stmt = $mysqli->prepare('SELECT * FROM reservations WHERE id = ? AND user_id = ?');
$stmt->bind_param('ii', $id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$reservation = $result->fetch_assoc();

// Redirect if reservation doesn't exist or doesn't belong to user
if (!$reservation) {
    header('Location: list.php');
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
        $stmt = $mysqli->prepare('UPDATE reservations SET name = ?, email = ?, event_date = ?, seats = ? WHERE id = ? AND user_id = ?');
        $stmt->bind_param('sssiii', $name, $email, $event_date, $seats, $id, $user_id);
        if ($stmt->execute()) {
            header('Location: list.php?updated=1');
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
  <title>Update Reservation</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <h1>Update Reservation</h1>
    <p>Edit the details of your reservation</p>
    
    <?php if ($errors): ?>
      <div class="errors">
        <?php foreach ($errors as $e): ?>
          <p><?php echo htmlspecialchars($e); ?></p>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="update.php?id=<?php echo urlencode($id); ?>">
      <div class="form-group">
        <label for="name">Full Name</label>
        <input type="text" id="name" name="name" required placeholder="Enter your full name" value="<?php echo htmlspecialchars($_POST['name'] ?? $reservation['name']); ?>">
      </div>

      <div class="form-group">
        <label for="email">Email Address</label>
        <input type="email" id="email" name="email" required placeholder="Enter your email" value="<?php echo htmlspecialchars($_POST['email'] ?? $reservation['email']); ?>">
      </div>

      <div class="form-group">
        <label for="event_date">Event Date</label>
        <input type="date" id="event_date" name="event_date" required value="<?php echo htmlspecialchars($_POST['event_date'] ?? $reservation['event_date']); ?>">
      </div>

      <div class="form-group">
        <label for="seats">Number of Seats</label>
        <input type="number" id="seats" name="seats" min="1" value="<?php echo htmlspecialchars($_POST['seats'] ?? $reservation['seats']); ?>">
      </div>

      <div class="actions">
        <button class="btn" type="submit">Update Reservation</button>
        <a class="btn secondary" href="list.php">Cancel</a>
      </div>
    </form>
  </div>
</body>
</html>
