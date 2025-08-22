<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);

    $stmt = $conn->prepare("DELETE FROM order_items WHERE product_id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $stmt->close();

    header("Location: admin_products.php");
    exit;
}

$products = mysqli_query($conn, "SELECT * FROM products ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin - Manage Products</title>
  <link rel="stylesheet" href="css/style.css">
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

    table {
        width: 100%;
        border-collapse: collapse;
        background-color: #fff;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        border-radius: 8px;
        overflow: hidden;
    }

    thead {
        background-color: #343a40;
        color: #fff;
    }

    th, td {
        padding: 14px 16px;
        text-align: left;
        font-size: 16px;
    }

    tr:nth-child(even) {
        background-color: #f2f2f2;
    }

    img {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 6px;
    }

    .actions a {
        text-decoration: none;
        padding: 6px 12px;
        margin: 0 3px;
        font-size: 14px;
        border-radius: 4px;
        color: #fff;
    }

    .actions .edit {
        background-color: #6c757d;
    }

    .actions .edit:hover {
        background-color: #5a6268;
    }

    .actions .delete {
        background-color: #dc3545;
    }

    .actions .delete:hover {
        background-color: #c82333;
    }
    td a:hover {
        text-decoration: underline;
        color: #0056b3;
    }
</style>

</style>

</head>
<body>

  <h1>Manage Products</h1>

  <nav>
    <a href="admin.php">← Dashboard</a>
    <a href="admin_add_product.php" style="float:right;">+ Add Product</a>
  </nav>

  <table>
    <thead>
      <tr>
        <th>Image</th>
        <th>Name</th>
        <th>Category</th>
        <th>Price</th>
        <th>Discount</th>
        <th>Stock</th>
        <th>Created</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($product = mysqli_fetch_assoc($products)) : ?>
        <tr>
          <td>
        <a href="admin_edit_product.php?id=<?= $product['product_id'] ?>">
      <img src="uploads/<?= htmlspecialchars($product['image']) ?>" alt="Product Image" style="transition: transform 0.2s;"/>
      </a>
    </td>
          <td>
        <a href="admin_edit_product.php?id=<?= $product['product_id'] ?>">
      <?= htmlspecialchars($product['name']) ?>
      </a>
    </td>
          <td><?= htmlspecialchars($product['category']) ?></td>
          <td>₱<?= number_format($product['price'], 2) ?></td>
          <td><?= $product['discount_percentage'] ?>%</td>
          <td><?= $product['stock'] ?></td>
          <td><?= date('M j, Y', strtotime($product['created_at'])) ?></td>
          <td class="actions">
            <a href="admin_edit_product.php?id=<?= $product['product_id'] ?>" class="edit">Edit</a>
            <a href="admin_products.php?delete=<?= $product['product_id'] ?>" class="delete" onclick="return confirm('Delete this product?');">Delete</a>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

</body>
</html>