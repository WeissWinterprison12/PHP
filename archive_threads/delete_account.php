<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user']['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_account'])) {
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    session_unset();
    session_destroy();

    header("Location: index.php?account_deleted=1");
    exit();
} else {
    header("Location: user_profile.php");
    exit();
}
