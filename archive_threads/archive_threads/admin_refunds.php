<?php
include 'includes/db.php';
include 'includes/auth.php';
checkAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_refund_status'])) {
    $refund_id = $_POST['refund_id'];
    $new_status = $_POST['new_status'];
    $stmt = $conn->prepare("UPDATE refund_requests SET status = ?, responded_at = NOW() WHERE refund_id = ?");
    $stmt->bind_param("si", $new_status, $refund_id);
    $stmt->execute();
}

// Fetch refund requests
$sql = "
    SELECT rr.refund_id, rr.reason, rr.status, rr.requested_at, 
           o.reference_code, u.full_name, u.email
    FROM refund_requests rr
    JOIN orders o ON rr.order_id = o.order_id
    JOIN users u ON rr.user_id = u.user_id
    ORDER BY rr.requested_at DESC
";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Refund Requests</title>
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
    <link rel="stylesheet" href="css/style.css" />
</head>
<body>

<?php include 'includes/header.php'; ?>

<main class="admin-refunds">
    <section class="refund-requests">
        <h1>Refund Requests</h1>
        <?php if ($result->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Refund ID</th>
                        <th>Order Reference</th>
                        <th>Customer</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Requested At</th>
                        <th>Update Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($refund = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $refund['refund_id']; ?></td>
                            <td><?php echo htmlspecialchars($refund['reference_code']); ?></td>
                            <td><?php echo htmlspecialchars($refund['full_name']); ?><br><small><?php echo $refund['email']; ?></small></td>
                            <td><?php echo htmlspecialchars($refund['reason']); ?></td>
                            <td><?php echo ucfirst($refund['status']); ?></td>
                            <td><?php echo date("M j, Y, g:i A", strtotime($refund['requested_at'])); ?></td>
                            <td>
                                <form method="POST">
                                    <input type="hidden" name="refund_id" value="<?php echo $refund['refund_id']; ?>">
                                    <select name="new_status">
                                        <option value="pending" <?= $refund['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="approved" <?= $refund['status'] == 'approved' ? 'selected' : '' ?>>Approved</option>
                                        <option value="denied" <?= $refund['status'] == 'denied' ? 'selected' : '' ?>>Denied</option>
                                    </select>
                                    <button type="submit" name="update_refund_status">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No refund requests at this time.</p>
        <?php endif; ?>
    </section>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
