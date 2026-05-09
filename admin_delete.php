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

// Delete the reservation (admin can delete any reservation)
$stmt = $mysqli->prepare('DELETE FROM reservations WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();

header('Location: admin_dashboard.php?deleted=1');
exit;
