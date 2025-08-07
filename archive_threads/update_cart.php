<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user']['user_id'];

    if (!empty($_POST['remove'])) {
        foreach ($_POST['remove'] as $cart_id) {
            $cart_id = intval($cart_id);
            $deleteQuery = "DELETE FROM cart WHERE cart_id = $cart_id AND user_id = $user_id";
            mysqli_query($conn, $deleteQuery);
        }
    }

    if (!empty($_POST['quantities'])) {
        foreach ($_POST['quantities'] as $cart_id => $quantity) {
            $cart_id = intval($cart_id);
            $quantity = intval($quantity);
            if ($quantity < 1) $quantity = 1;

            $updateQuery = "UPDATE cart SET quantity = $quantity WHERE cart_id = $cart_id AND user_id = $user_id";
            mysqli_query($conn, $updateQuery);
        }
    }

    header('Location: cart.php');
    exit;
} else {
    header('Location: index.php');
    exit;
}
