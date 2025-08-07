<?php
include 'includes/db.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user']['user_id'] ?? null;
    $order_id = intval($_POST['order_id']);
    $reason = trim($_POST['reason']);

    if (!$user_id) {
        header("Location: login.php");
        exit();
    }

    if (empty($reason)) {
        die("Please provide a reason for refund/return.");
    }

    $stmt = $conn->prepare("SELECT * FROM refund_requests WHERE order_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        die("Refund/return request already submitted.");
    }

    $stmt = $conn->prepare("INSERT INTO refund_requests (order_id, user_id, reason) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $order_id, $user_id, $reason);

    if ($stmt->execute()) {
        header("Location: orders.php?refund_submitted=1");
        exit();
    } else {
        die("Error submitting request.");
    }
}
?>
