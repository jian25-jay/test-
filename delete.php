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

// Delete only if the reservation belongs to the current user
$stmt = $mysqli->prepare('DELETE FROM reservations WHERE id = ? AND user_id = ?');
$stmt->bind_param('ii', $id, $user_id);
$stmt->execute();

header('Location: list.php?deleted=1');
exit;

