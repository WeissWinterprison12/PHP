<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user']['user_id'];
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    $selected_size = mysqli_real_escape_string($conn, $_POST['selected_size']);

    $checkQuery = "SELECT * FROM cart WHERE user_id = $user_id AND product_id = $product_id AND selected_size = '$selected_size'";
    $result = mysqli_query($conn, $checkQuery);

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $new_quantity = $row['quantity'] + $quantity;

        $updateQuery = "UPDATE cart SET quantity = $new_quantity WHERE cart_id = " . $row['cart_id'];
        mysqli_query($conn, $updateQuery);
    } else {

        $insertQuery = "INSERT INTO cart (user_id, product_id, quantity, selected_size) VALUES ($user_id, $product_id, $quantity, '$selected_size')";
        mysqli_query($conn, $insertQuery);
    }

    header('Location: cart.php');
    exit;
} else {
    header('Location: index.php');
    exit;
}
