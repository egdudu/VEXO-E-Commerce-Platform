<?php
session_start();
require_once 'data.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';

// Check if user is seller or admin
$user_check = "SELECT role FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_check);
$user = mysqli_fetch_assoc($user_result);
$user_role = $user['role'] ?? 'user';

// If user is not seller or admin, redirect
if ($user_role != 'seller' && $user_role != 'admin') {
    header("Location: index.php");
    exit();
}

// Handle Mark as Delivered
if (isset($_POST['mark_delivered']) && isset($_POST['order_id'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    $update_sql = "UPDATE orders SET status = 'delivered' WHERE order_id = '$order_id'";
    if (mysqli_query($conn, $update_sql)) {
        $success_msg = "✅ Order #$order_id has been marked as Delivered!";
    } else {
        $error_msg = "❌ Failed to update order status";
    }
}

// Handle Mark as Processing
if (isset($_POST['mark_processing']) && isset($_POST['order_id'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    $update_sql = "UPDATE orders SET status = 'processing' WHERE order_id = '$order_id'";
    if (mysqli_query($conn, $update_sql)) {
        $success_msg = "✅ Order #$order_id has been marked as Processing!";
    } else {
        $error_msg = "❌ Failed to update order status";
    }
}

// Handle Mark as Shipped
if (isset($_POST['mark_shipped']) && isset($_POST['order_id'])) {
    $order_id = mysqli_real_escape_string($conn, $_POST['order_id']);
    $update_sql = "UPDATE orders SET status = 'shipped' WHERE order_id = '$order_id'";
    if (mysqli_query($conn, $update_sql)) {
        $success_msg = "✅ Order #$order_id has been marked as Shipped!";
    } else {
        $error_msg = "❌ Failed to update order status";
    }
}

// Get seller's product IDs
$seller_products_sql = "SELECT id, name FROM products WHERE seller_id = $user_id";
$seller_products_result = mysqli_query($conn, $seller_products_sql);

$seller_product_ids = [];
$seller_products_list = [];

if ($seller_products_result) {
    while ($prod = mysqli_fetch_assoc($seller_products_result)) {
        $seller_product_ids[] = $prod['id'];
        $seller_products_list[] = $prod['name'];
    }
}

// Get orders containing seller's products
$orders_to_show = [];

if (!empty($seller_product_ids)) {
    $product_ids_str = implode(',', $seller_product_ids);
    
    $order_items_sql = "SELECT DISTINCT order_id FROM order_items WHERE product_id IN ($product_ids_str)";
    $order_items_result = mysqli_query($conn, $order_items_sql);
    
    $matching_order_ids = [];
    if ($order_items_result) {
        while ($row = mysqli_fetch_assoc($order_items_result)) {
            $matching_order_ids[] = "'" . $row['order_id'] . "'";
        }
    }
    
    if (!empty($matching_order_ids)) {
        $order_ids_str = implode(',', $matching_order_ids);
        $orders_sql = "SELECT * FROM orders WHERE order_id IN ($order_ids_str) ORDER BY created_at DESC";
        $orders_result = mysqli_query($conn, $orders_sql);
        
        if ($orders_result) {
            while ($order = mysqli_fetch_assoc($orders_result)) {
                $items_sql = "SELECT product_name, quantity, price FROM order_items 
                              WHERE order_id = '" . $order['order_id'] . "' 
                              AND product_id IN ($product_ids_str)";
                $items_result = mysqli_query($conn, $items_sql);
                
                $products = [];
                $total_items = 0;
                if ($items_result) {
                    while ($item = mysqli_fetch_assoc($items_result)) {
                        $products[] = $item['product_name'] . ' (x' . $item['quantity'] . ')';
                        $total_items += $item['quantity'];
                    }
                }
                $order['product_list'] = implode(', ', $products);
                $order['total_items'] = $total_items;
                $orders_to_show[] = $order;
            }
        }
    }
}

// Get seller rating
$seller_rating_sql = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_ratings 
                      FROM ratings WHERE seller_id = $user_id";
$seller_rating_result = mysqli_query($conn, $seller_rating_sql);
$seller_rating = mysqli_fetch_assoc($seller_rating_result);

// Calculate statistics
$total_orders = count($orders_to_show);
$total_revenue = 0;
$pending_orders = 0;
$processing_orders = 0;
$shipped_orders = 0;
$delivered_orders = 0;

foreach ($orders_to_show as $order) {
    $total_revenue += $order['total_amount'];
    switch ($order['status']) {
        case 'pending': $pending_orders++; break;
        case 'processing': $processing_orders++; break;
        case 'shipped': $shipped_orders++; break;
        case 'delivered': $delivered_orders++; break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Seller Dashboard - VEXO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%);
            min-height: 100vh;
            padding: 30px 15px;
        }
        .container { max-width: 1400px; margin: 0 auto; }
        .dashboard-card {
            background: white;
            border-radius: 24px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.25);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #131921, #232f3e);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }
        .header h1 { font-size: 36px; font-weight: 700; }
        .stats {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .stat-box {
            background: rgba(255,255,255,0.2);
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 14px;
        }
        .content { padding: 35px; }
        .alert-success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 16px;
            text-align: center;
        }
        .stat-card h3 { font-size: 14px; opacity: 0.9; margin-bottom: 10px; }
        .stat-card .number { font-size: 32px; font-weight: 700; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 16px 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #131921; font-weight: 600; }
        tr:hover { background: #fff9f0; }
        .status-badge {
            padding: 6px 15px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        .status-pending { background: #ffc107; color: #856404; }
        .status-processing { background: #17a2b8; color: white; }
        .status-shipped { background: #007bff; color: white; }
        .status-delivered { background: #28a745; color: white; }
        .status-cancelled { background: #dc3545; color: white; }
        .action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn-processing, .btn-shipped, .btn-delivered {
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-processing { background: #17a2b8; color: white; }
        .btn-shipped { background: #007bff; color: white; }
        .btn-delivered { background: #28a745; color: white; }
        .btn-processing:hover, .btn-shipped:hover, .btn-delivered:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .receipt-img { max-width: 60px; max-height: 60px; border-radius: 8px; cursor: pointer; }
        .back-link { text-align: center; margin-top: 40px; }
        .back-link a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            margin: 0 12px;
            padding: 12px 28px;
            background: rgba(255,255,255,0.15);
            border-radius: 50px;
            display: inline-block;
        }
        .back-link a:hover { background: #ff9900; color: black; }
        .empty-products, .no-orders {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        .rating-stars {
            color: #ffc107;
            font-size: 14px;
        }
        @media (max-width: 768px) {
            table { font-size: 12px; display: block; overflow-x: auto; }
            th, td { padding: 10px 8px; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="dashboard-card">
        <div class="header">
            <h1><i class="fas fa-chalkboard-user"></i> My Seller Dashboard</h1>
            <p>Welcome, <?= htmlspecialchars($user_name) ?>! Manage your products and orders</p>
            <div class="stats">
                <div class="stat-box"><i class="fas fa-box"></i> Your Products: <strong><?= count($seller_products_list) ?></strong></div>
                <div class="stat-box"><i class="fas fa-truck"></i> Total Orders: <strong><?= $total_orders ?></strong></div>
                <div class="stat-box"><i class="fas fa-dollar-sign"></i> Revenue: <strong>$<?= number_format($total_revenue, 2) ?></strong></div>
                <div class="stat-box"><i class="fas fa-star"></i> Rating: <strong><?= number_format($seller_rating['avg_rating'] ?? 0, 1) ?>/5</strong> (<?= $seller_rating['total_ratings'] ?? 0 ?> reviews)</div>
            </div>
        </div>

        <div class="content">
            <?php if (isset($success_msg)): ?>
                <div class="alert-success"><?= $success_msg ?></div>
            <?php endif; ?>

            <?php if (isset($error_msg)): ?>
                <div class="alert-error"><?= $error_msg ?></div>
            <?php endif; ?>

            <?php if (empty($seller_products_list)): ?>
                <div class="empty-products">
                    <i class="fas fa-box-open" style="font-size: 48px; color: #999; margin-bottom: 15px;"></i>
                    <h3>You haven't added any products yet!</h3>
                    <p>Add your first product to start selling.</p>
                    <a href="add_product.php" style="display: inline-block; margin-top: 15px; background: #ff9900; color: white; padding: 10px 25px; border-radius: 50px; text-decoration: none;">
                        <i class="fas fa-plus-circle"></i> Add Your First Product
                    </a>
                </div>
            <?php elseif (empty($orders_to_show)): ?>
                <div class="no-orders">
                    <i class="fas fa-shopping-cart" style="font-size: 80px; color: #ddd; margin-bottom: 20px;"></i>
                    <h2>No Orders Yet 😔</h2>
                    <p>When customers buy your products, orders will appear here.</p>
                    <a href="index.php" style="display: inline-block; margin-top: 20px; background: #ff9900; color: white; padding: 12px 30px; border-radius: 50px; text-decoration: none;">
                        <i class="fas fa-store"></i> Go to Store
                    </a>
                </div>
            <?php else: ?>
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Pending Orders</h3>
                        <div class="number"><?= $pending_orders ?></div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        <h3>Processing Orders</h3>
                        <div class="number"><?= $processing_orders ?></div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                        <h3>Shipped Orders</h3>
                        <div class="number"><?= $shipped_orders ?></div>
                    </div>
                    <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                        <h3>Delivered Orders</h3>
                        <div class="number"><?= $delivered_orders ?></div>
                    </div>
                </div>

                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Products</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Address</th>
                                <th>Phone</th>
                                <th>Receipt</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($orders_to_show as $order): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($order['order_id']) ?></strong></td>
                                    <td><?= date('M d, Y H:i', strtotime($order['created_at'])) ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($order['full_name']) ?></strong><br>
                                        <small><?= htmlspecialchars($order['email']) ?></small>
                                    </td>
                                    <td><small><?= htmlspecialchars(substr($order['product_list'] ?? '', 0, 60)) ?></small></td>
                                    <td><?= $order['total_items'] ?? 0 ?></td>
                                    <td><strong>$<?= number_format($order['total_amount'], 2) ?></strong></td>
                                    <td><?= ucfirst(str_replace('_', ' ', $order['payment_method'])) ?></td>
                                    <td><small><?= htmlspecialchars($order['address']) ?><br><?= htmlspecialchars($order['city']) ?></small></td>
                                    <td><?= htmlspecialchars($order['phone']) ?></td>
                                    <td>
                                        <?php if (!empty($order['payment_receipt'])): ?>
                                            <a href="uploads/receipts/<?= htmlspecialchars($order['payment_receipt']) ?>" target="_blank">
                                                <img src="uploads/receipts/<?= htmlspecialchars($order['payment_receipt']) ?>" class="receipt-img">
                                            </a>
                                        <?php else: ?>
                                            <span style="color:#999;">No receipt</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $order['status'] ?>">
                                            <?= ucfirst($order['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($order['status'] == 'pending'): ?>
                                                <form method="POST">
                                                    <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                                    <button type="submit" name="mark_processing" class="btn-processing"><i class="fas fa-cogs"></i> Process</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($order['status'] == 'processing'): ?>
                                                <form method="POST">
                                                    <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                                    <button type="submit" name="mark_shipped" class="btn-shipped"><i class="fas fa-shipping-fast"></i> Ship</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($order['status'] == 'shipped'): ?>
                                                <form method="POST">
                                                    <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                                    <button type="submit" name="mark_delivered" class="btn-delivered"><i class="fas fa-check-circle"></i> Deliver</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="back-link">
        <a href="index.php"><i class="fas fa-home"></i> Home</a>
        <a href="add_product.php"><i class="fas fa-plus-circle"></i> Add Product</a>
        <a href="cart.php"><i class="fas fa-shopping-cart"></i> Cart</a>
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

</body>
</html>