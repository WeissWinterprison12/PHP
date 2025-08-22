<?php
session_start();
include 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $user_id = $_SESSION['user']['user_id'] ?? null;
    $ref = $_POST['reference_code'] ?? '';

    $stmt = $conn->prepare("
        SELECT o.order_id 
        FROM orders o
        WHERE o.user_id = ? AND o.reference_code = ? AND o.status = 'placed'
    ");
    $stmt->bind_param("is", $user_id, $ref);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        die("You cannot cancel this order.");
    }
    $order_id = $row['order_id'];

    $conn->begin_transaction();

    try {
        $u1 = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE order_id = ?");
        $u1->bind_param("i", $order_id);
        $u1->execute();

        $q = $conn->prepare("
            SELECT product_id, quantity 
            FROM order_items 
            WHERE order_id = ?
        ");
        $q->bind_param("i", $order_id);
        $q->execute();
        $items = $q->get_result();

        $upd = $conn->prepare("
            UPDATE products 
            SET stock = stock + ? 
            WHERE product_id = ?
        ");

        while ($item = $items->fetch_assoc()) {
            $upd->bind_param("ii", $item['quantity'], $item['product_id']);
            $upd->execute();
        }

        $conn->commit();
        header("Location: orders.php?cancelled=1");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        die("Error cancelling order: " . $e->getMessage());
    }
}
?>
