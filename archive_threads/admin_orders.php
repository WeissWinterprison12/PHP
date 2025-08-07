<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$limit = 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';

$where = [];
$params = [];
$types = '';

if (!empty($search)) {
    $where[] = "(u.full_name LIKE ? OR u.email LIKE ? OR o.reference_code LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= 'sss';
}

if (!empty($status_filter)) {
    $where[] = "o.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$count_sql = "
    SELECT COUNT(*) as total
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    $where_clause
";
$count_stmt = $conn->prepare($count_sql);
if (!$count_stmt) {
    die("Prepare failed for count_stmt: " . $conn->error);
}

if (!empty($params)) $count_stmt->bind_param($types, ...$params);
$count_stmt->execute();
$total = $count_stmt->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total / $limit);

$sql = "
    SELECT o.order_id, o.reference_code, o.status, o.total_amount, o.placed_at, 
           u.full_name, u.email,
           (SELECT status FROM refund_requests r WHERE r.order_id = o.order_id LIMIT 1) as refund_status
    FROM orders o
    JOIN users u ON o.user_id = u.user_id
    $where_clause
    ORDER BY o.placed_at DESC
    LIMIT $limit OFFSET $offset
";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Prepare failed: " . $conn->error . "<br>SQL: $sql");
}

if (!empty($params)) $stmt->bind_param($types, ...$params);
$stmt->execute();

$result = $stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['new_status'];

    $update = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
    $update->bind_param("si", $new_status, $order_id);
    $update->execute();
    header("Location: admin_orders.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Admin - Manage Orders</title>
    <link rel="stylesheet" href="css/style.css" />
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            margin: 40px;
            background-color: #f9f9f9;
        }

        h1 {
            font-size: 32px;
            margin-bottom: 20px;
            color: #333;
        }

        nav {
            margin-bottom: 25px;
        }

        nav a {
            text-decoration: none;
            color: #fff;
            background-color: #6c757d; 
            padding: 10px 18px;
            border-radius: 6px;
            margin-right: 10px;
            transition: background-color 0.2s;
        }

        nav a:hover {
            background-color: #5a6268; 
        }

        form.filter-form {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            align-items: center;
            background: white;
            padding: 10px 15px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            max-width: 700px;
        }

        form.filter-form input[type="text"],
        form.filter-form select {
            padding: 8px 10px;
            font-size: 16px;
            border: 1px solid #ced4da;
            border-radius: 6px;
            outline-offset: 2px;
            transition: border-color 0.2s;
            flex-grow: 1;
        }

        form.filter-form input[type="text"]:focus,
        form.filter-form select:focus {
            border-color: #6c757d;
            outline: none;
        }

        form.filter-form button {
            background-color: #6c757d;
            border: none;
            color: white;
            padding: 9px 18px;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        form.filter-form button:hover {
            background-color: #5a6268;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border-radius: 8px;
            overflow: hidden;
            margin-top: 20px;
            font-size: 16px;
        }

        thead {
            background-color: #343a40;
            color: #fff;
        }

        th, td {
            padding: 14px 16px;
            text-align: left;
        }

        tbody tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        form.status-update-form {
            margin: 0;
            display: flex;
            gap: 6px;
            align-items: center;
        }

        form.status-update-form select {
            padding: 6px 10px;
            border-radius: 6px;
            border: 1px solid #ced4da;
            font-size: 14px;
            outline-offset: 2px;
            transition: border-color 0.2s;
        }

        form.status-update-form select:focus {
            border-color: #6c757d;
            outline: none;
        }

        form.status-update-form button {
            background-color: #6c757d;
            border: none;
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        form.status-update-form button:hover {
            background-color: #5a6268;
        }

        a.action-link {
            display: inline-block;
            margin-top: 6px;
            font-size: 14px;
            color: #6c757d;
            text-decoration: none;
            padding: 4px 8px;
            border-radius: 6px;
            transition: background-color 0.2s, color 0.2s;
        }

        a.action-link:hover {
            color: white;
            background-color: #6c757d;
        }

        a.refund-check {
            display: inline-block;
            margin-top: 6px;
            font-size: 14px;
            color: #6c757d;
            text-decoration: none;
            padding: 4px 8px;
            border-radius: 6px;
            transition: background-color 0.2s, color 0.2s;
        }

        a.refund-check:hover {
            color: white;
            background-color: #6c757d;
        }

        .pagination {
            margin-top: 20px;
            text-align: center;
            font-weight: bold;
        }

        .pagination a {
            margin: 0 5px;
            text-decoration: none;
            font-weight: bold;
            color: #6c757d;
            padding: 6px 12px;
            border-radius: 6px;
            transition: background-color 0.2s;
        }

        .pagination a.active,
        .pagination a:hover {
            color: white;
            background-color: #6c757d;
        }

        p.no-results {
            margin-top: 30px;
            font-size: 18px;
            color: #777;
            font-style: italic;
        }
    </style>
</head>
<body>
    <h1>Manage Orders</h1>
    <nav>
        <a href="admin.php">← Dashboard</a>
    </nav>

    <form method="GET" class="filter-form" autocomplete="off">
        <input type="text" name="search" placeholder="Search customer or reference" value="<?= htmlspecialchars($search) ?>">
        <select name="status">
            <option value="">All Status</option>
            <option value="placed" <?= $status_filter == 'placed' ? 'selected' : '' ?>>Placed</option>
            <option value="shipped" <?= $status_filter == 'shipped' ? 'selected' : '' ?>>Shipped</option>
            <option value="out_for_delivery" <?= $status_filter == 'out_for_delivery' ? 'selected' : '' ?>>Out for Delivery</option>
            <option value="completed" <?= $status_filter == 'completed' ? 'selected' : '' ?>>Completed</option>
            <option value="cancelled" <?= $status_filter == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            <option value="refunded" <?= $status_filter == 'refunded' ? 'selected' : '' ?>>Refunded</option>
        </select>
        <button type="submit">Search</button>
    </form>

    <?php if ($result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Reference</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($order = $result->fetch_assoc()):
                    $refund_status = null;

                    $refund_check = $conn->prepare("SELECT status FROM refund_requests WHERE order_id = ?");
                    $refund_check->bind_param("i", $order['order_id']);
                    $refund_check->execute();
                    $refund_result = $refund_check->get_result();
                    if ($refund_row = $refund_result->fetch_assoc()) {
                        $refund_status = $refund_row['status'];
                    }
                ?>
                    <tr>
                        <td><?= $order['order_id'] ?></td>
                        <td><?= htmlspecialchars($order['reference_code']) ?></td>
                        <td>
                            <?= htmlspecialchars($order['full_name']) ?><br />
                            <small><?= htmlspecialchars($order['email']) ?></small>
                        </td>
                        <td>₱<?= number_format($order['total_amount'], 2) ?></td>
                        <td><?= ucfirst($order['status']) ?></td>
                        <td><?= date("M j, Y", strtotime($order['placed_at'])) ?></td>
                        <td>
                            <form method="POST" class="status-update-form" onsubmit="return confirm('Are you sure you want to update the order status?');">
                                <input type="hidden" name="update_status" value="1" />
                                <input type="hidden" name="order_id" value="<?= $order['order_id']; ?>" />
                                <select name="new_status">
                                    <option value="placed" <?= $order['status'] == 'placed' ? 'selected' : '' ?>>Placed</option>
                                    <option value="shipped" <?= $order['status'] == 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                    <option value="out_for_delivery" <?= $order['status'] == 'out_for_delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                                    <option value="completed" <?= $order['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                                    <option value="cancelled" <?= $order['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    <option value="refunded" <?= $order['status'] == 'refunded' ? 'selected' : '' ?>>Refunded</option>
                                </select>
                                <button type="submit">Update</button>
                            </form>
                            <a href="admin_order_view.php?id=<?= $order['order_id']; ?>" class="action-link">View</a><br />
                            <?php if ($order['refund_status'] === 'pending'): ?>
                                <a href="admin_refund_review.php?order_id=<?= $order['order_id']; ?>" class="refund-check">Check Request</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">← Prev</a>
            <?php endif; ?>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next →</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <p class="no-results">No orders found for this filter/search.</p>
    <?php endif; ?>
</body>
</html>
