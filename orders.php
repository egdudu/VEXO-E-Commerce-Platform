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

// Handle Cancel Order
if (isset($_GET['cancel']) && !empty($_GET['cancel'])) {
    $order_id = mysqli_real_escape_string($conn, $_GET['cancel']);
    
    $check_sql = "SELECT status FROM orders WHERE order_id = '$order_id' AND user_id = $user_id";
    $check_result = mysqli_query($conn, $check_sql);
    $order_data = mysqli_fetch_assoc($check_result);
    
    if ($order_data) {
        if ($order_data['status'] == 'pending' || $order_data['status'] == 'processing') {
            $update_sql = "UPDATE orders SET status = 'cancelled' WHERE order_id = '$order_id' AND user_id = $user_id";
            if (mysqli_query($conn, $update_sql)) {
                $success_msg = "Order #$order_id has been cancelled successfully!";
            } else {
                $error_msg = "Failed to cancel order.";
            }
        } elseif ($order_data['status'] == 'shipped') {
            $error_msg = "Cannot cancel order that has already been shipped.";
        } elseif ($order_data['status'] == 'delivered') {
            $error_msg = "Cannot cancel order that has already been delivered.";
        } else {
            $error_msg = "This order cannot be cancelled.";
        }
    } else {
        $error_msg = "Order not found.";
    }
}

// Handle Delete Order (Remove from history)
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $order_id = mysqli_real_escape_string($conn, $_GET['delete']);
    
    $check_sql = "SELECT status FROM orders WHERE order_id = '$order_id' AND user_id = $user_id";
    $check_result = mysqli_query($conn, $check_sql);
    $order_data = mysqli_fetch_assoc($check_result);
    
    if ($order_data && ($order_data['status'] == 'delivered' || $order_data['status'] == 'cancelled')) {
        $delete_items = "DELETE FROM order_items WHERE order_id = '$order_id'";
        mysqli_query($conn, $delete_items);
        
        $delete_order = "DELETE FROM orders WHERE order_id = '$order_id' AND user_id = $user_id";
        if (mysqli_query($conn, $delete_order)) {
            $success_msg = "Order removed from history!";
        } else {
            $error_msg = "Failed to remove order.";
        }
    } else {
        $error_msg = "Only delivered or cancelled orders can be removed.";
    }
}

// Fetch user's orders
$orders_sql = "SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC";
$orders_result = mysqli_query($conn, $orders_sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - VEXO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(145deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container { max-width: 1000px; margin: 0 auto; }
        .page-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .page-header h1 {
            font-size: 42px;
            background: linear-gradient(135deg, #FFE6F0, #FFD166, #A0E7FF);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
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
        .orders-grid {
            display: grid;
            gap: 25px;
        }
        .order-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        .order-card:hover {
            transform: translateY(-5px);
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .order-id {
            font-weight: 700;
            font-size: 18px;
            color: #1e2a3e;
        }
        .order-date {
            color: #666;
            font-size: 14px;
        }
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-pending { background: #ffc107; color: #856404; }
        .status-processing { background: #17a2b8; color: white; }
        .status-shipped { background: #007bff; color: white; }
        .status-delivered { background: #28a745; color: white; }
        .status-cancelled { background: #dc3545; color: white; }
        .order-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        .order-total {
            font-size: 24px;
            font-weight: 700;
            color: #e67e22;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .view-btn, .cancel-btn, .delete-btn, .rate-btn {
            padding: 8px 20px;
            border-radius: 25px;
            text-decoration: none;
            font-size: 14px;
            transition: 0.3s;
            display: inline-block;
            border: none;
            cursor: pointer;
        }
        .view-btn { background: #6c5ce7; color: white; }
        .view-btn:hover { background: #5a4ad1; transform: scale(1.05); }
        .cancel-btn { background: #ffc107; color: #856404; }
        .cancel-btn:hover { background: #e0a800; transform: scale(1.05); }
        .delete-btn { background: #dc3545; color: white; }
        .delete-btn:hover { background: #c82333; transform: scale(1.05); }
        .rate-btn { background: #ff9900; color: white; }
        .rate-btn:hover { background: #e68a00; transform: scale(1.05); }
        .btn-disabled {
            padding: 8px 20px;
            border-radius: 25px;
            background: #6c757d;
            color: white;
            opacity: 0.6;
            cursor: not-allowed;
            font-size: 14px;
        }
        .products-list {
            margin: 15px 0;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 12px;
        }
        .product-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .product-item:last-child { border-bottom: none; }
        .empty-orders {
            text-align: center;
            padding: 80px 20px;
            background: rgba(255,255,255,0.1);
            border-radius: 24px;
            color: white;
        }
        .back-link {
            text-align: center;
            margin-top: 30px;
        }
        .back-link a {
            color: white;
            text-decoration: none;
            padding: 10px 25px;
            background: rgba(255,255,255,0.2);
            border-radius: 50px;
            display: inline-block;
        }
        .info-text {
            font-size: 12px;
            color: #666;
            margin-top: 10px;
            text-align: right;
        }
        .rating-stars {
            color: #ffc107;
            font-size: 12px;
            margin-top: 5px;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="page-header">
        <h1><i class="fas fa-receipt"></i> My Orders</h1>
        <p>View and manage your order history</p>
    </div>

    <?php if (isset($success_msg)): ?>
        <div class="alert-success"><i class="fas fa-check-circle"></i> <?= $success_msg ?></div>
    <?php endif; ?>

    <?php if (isset($error_msg)): ?>
        <div class="alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error_msg ?></div>
    <?php endif; ?>

    <?php if (mysqli_num_rows($orders_result) > 0): ?>
        <div class="orders-grid">
            <?php while($order = mysqli_fetch_assoc($orders_result)): 
                // Get products in this order
                $items_sql = "SELECT * FROM order_items WHERE order_id = '{$order['order_id']}'";
                $items_result = mysqli_query($conn, $items_sql);
                $items_count = mysqli_num_rows($items_result);
                
                // Check if all products are rated
                $rated_count_sql = "SELECT COUNT(*) as rated FROM ratings WHERE order_id = '{$order['order_id']}' AND user_id = $user_id";
                $rated_count_result = mysqli_query($conn, $rated_count_sql);
                $rated_data = mysqli_fetch_assoc($rated_count_result);
                $rated_count = $rated_data['rated'];
                $all_rated = ($rated_count >= $items_count);
            ?>
                <div class="order-card">
                    <div class="order-header">
                        <div>
                            <span class="order-id">Order #<?= htmlspecialchars($order['order_id']) ?></span>
                            <div class="order-date"><?= date('F d, Y h:i A', strtotime($order['created_at'])) ?></div>
                        </div>
                        <span class="status-badge status-<?= $order['status'] ?>">
                            <?= ucfirst($order['status']) ?>
                        </span>
                    </div>
                    
                    <div class="products-list">
                        <?php 
                        $items_result = mysqli_query($conn, $items_sql);
                        while($item = mysqli_fetch_assoc($items_result)): 
                            // Check if this specific product is rated
                            $product_rated_sql = "SELECT * FROM ratings WHERE order_id = '{$order['order_id']}' AND product_id = {$item['product_id']} AND user_id = $user_id";
                            $product_rated_result = mysqli_query($conn, $product_rated_sql);
                            $product_rated = mysqli_fetch_assoc($product_rated_result);
                        ?>
                            <div class="product-item">
                                <div>
                                    <strong><?= htmlspecialchars($item['product_name']) ?></strong>
                                    <div>Quantity: <?= $item['quantity'] ?> × $<?= number_format($item['price'], 2) ?></div>
                                    <?php if($product_rated): ?>
                                        <div class="rating-stars">
                                            <?php for($i=0; $i<$product_rated['rating']; $i++) echo '<i class="fas fa-star"></i>'; ?>
                                            <?php for($i=$product_rated['rating']; $i<5; $i++) echo '<i class="far fa-star"></i>'; ?>
                                            <span style="color:#666; margin-left:5px;">Rated</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div><strong>$<?= number_format($item['price'] * $item['quantity'], 2) ?></strong></div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    
                    <div class="order-details">
                        <div>
                            <div style="color: #666; font-size: 14px;">Total Amount</div>
                            <div class="order-total">$<?= number_format($order['total_amount'], 2) ?></div>
                        </div>
                        <div>
                            <div style="color: #666; font-size: 14px;">Payment Method</div>
                            <div><?= ucfirst(str_replace('_', ' ', $order['payment_method'])) ?></div>
                        </div>
                        <div class="action-buttons">
                            <a href="order_details.php?order_id=<?= $order['order_id'] ?>" class="view-btn">
                                <i class="fas fa-eye"></i> Details
                            </a>
                            
                            <?php if ($order['status'] == 'pending' || $order['status'] == 'processing'): ?>
                                <a href="orders.php?cancel=<?= $order['order_id'] ?>" class="cancel-btn" 
                                   onclick="return confirm('Cancel this order? This cannot be undone.')">
                                    <i class="fas fa-times-circle"></i> Cancel
                                </a>
                            <?php elseif ($order['status'] == 'shipped'): ?>
                                <span class="btn-disabled" title="Order already shipped">
                                    <i class="fas fa-ban"></i> Cannot Cancel
                                </span>
                            <?php elseif ($order['status'] == 'delivered' && !$all_rated): ?>
                                <a href="rate_product.php?order_id=<?= $order['order_id'] ?>" class="rate-btn">
                                    <i class="fas fa-star"></i> Rate Products
                                </a>
                                <a href="orders.php?delete=<?= $order['order_id'] ?>" class="delete-btn" 
                                   onclick="return confirm('Remove from history?')">
                                    <i class="fas fa-trash-alt"></i> Remove
                                </a>
                            <?php elseif ($order['status'] == 'delivered' && $all_rated): ?>
                                <a href="orders.php?delete=<?= $order['order_id'] ?>" class="delete-btn" 
                                   onclick="return confirm('Remove from history?')">
                                    <i class="fas fa-trash-alt"></i> Remove
                                </a>
                            <?php elseif ($order['status'] == 'cancelled'): ?>
                                <a href="orders.php?delete=<?= $order['order_id'] ?>" class="delete-btn" 
                                   onclick="return confirm('Remove cancelled order from history?')">
                                    <i class="fas fa-trash-alt"></i> Remove
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if ($order['status'] == 'shipped'): ?>
                        <div class="info-text">
                            <i class="fas fa-truck"></i> Your order is on the way!
                        </div>
                    <?php elseif ($order['status'] == 'delivered' && !$all_rated): ?>
                        <div class="info-text">
                            <i class="fas fa-star" style="color: #ff9900;"></i> Please rate your products to help other buyers!
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-orders">
            <i class="fas fa-shopping-cart" style="font-size: 64px; margin-bottom: 20px;"></i>
            <h2>No Orders Yet</h2>
            <p>You haven't placed any orders yet.</p>
            <a href="index.php" style="display: inline-block; margin-top: 20px; background: #ff9900; color: white; padding: 12px 30px; border-radius: 50px; text-decoration: none;">
                Start Shopping
            </a>
        </div>
    <?php endif; ?>

    <div class="back-link">
        <a href="index.php"><i class="fas fa-home"></i> Back to Home</a>
        <a href="cart.php"><i class="fas fa-shopping-cart"></i> View Cart</a>
    </div>
</div>
</body>
</html>