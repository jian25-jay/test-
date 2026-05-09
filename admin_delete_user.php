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

// Prevent admin from deleting themselves
if ($id === $_SESSION['user_id']) {
    header('Location: admin_dashboard.php?error=Cannot delete your own account');
    exit;
}

// Delete all reservations for this user first (cascading delete)
$stmt = $mysqli->prepare('DELETE FROM reservations WHERE user_id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();

// Delete the user
$stmt = $mysqli->prepare('DELETE FROM users WHERE id = ? AND role = ?');
$role = 'user';
$stmt->bind_param('is', $id, $role);
$stmt->execute();

header('Location: admin_dashboard.php?deleted=1');
exit;
