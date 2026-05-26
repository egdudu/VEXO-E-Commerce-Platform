<?php
session_start();
require_once 'data.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if there's an order ID
if (!isset($_SESSION['last_order_id'])) {
    header("Location: index.php");
    exit();
}

$order_id = $_SESSION['last_order_id'];
$user_id = $_SESSION['user_id'];

// Fetch order details from orders table
$order_sql = "SELECT * FROM orders WHERE order_id = '$order_id' AND user_id = $user_id";
$order_result = mysqli_query($conn, $order_sql);
$order = mysqli_fetch_assoc($order_result);

// If order not found, redirect
if (!$order) {
    header("Location: index.php");
    exit();
}

// Fetch order items
$items_sql = "SELECT * FROM order_items WHERE order_id = '$order_id'";
$items_result = mysqli_query($conn, $items_sql);

// Clear the session order ID
unset($_SESSION['last_order_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - VEXO</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(145deg, #0f0c29 0%, #302b63 50%, #24243e 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }
        .confirmation-card {
            background: white;
            border-radius: 32px;
            padding: 50px;
            text-align: center;
            max-width: 600px;
            width: 100%;
            animation: fadeIn 0.6s ease;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }
        .confirmation-card .success-icon {
            font-size: 80px;
            color: #28a745;
            margin-bottom: 20px;
        }
        .confirmation-card h1 {
            font-size: 28px;
            margin-bottom: 15px;
            color: #1e2a3e;
        }
        .confirmation-card p {
            color: #666;
            margin-bottom: 25px;
        }
        .order-id {
            background: #f0f0f0;
            padding: 12px;
            border-radius: 12px;
            font-family: monospace;
            font-size: 18px;
            margin: 20px 0;
        }
        .order-details {
            text-align: left;
            margin: 20px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 16px;
        }
        .order-details h3 {
            margin-bottom: 15px;
            color: #1e2a3e;
            border-bottom: 2px solid #e0e0e0;
            padding-bottom: 10px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
            padding: 8px 0;
            border-bottom: 1px solid #eee;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .items-list {
            margin: 15px 0;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 14px;
            border-bottom: 1px solid #eee;
        }
        .btn {
            display: inline-block;
            background: linear-gradient(95deg, #28a745, #20c997);
            color: white;
            padding: 14px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            margin: 10px;
            transition: all 0.3s;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .btn-secondary {
            background: #6c5ce7;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @media (max-width: 500px) {
            .confirmation-card { padding: 30px 20px; }
            .detail-row { flex-direction: column; gap: 5px; }
        }
    </style>
</head>
<body>
<div class="confirmation-card">
    <div class="success-icon">
        <i class="fas fa-check-circle"></i>
    </div>
    <h1>Order Placed Successfully! 🎉</h1>
    <p>Thank you for shopping with VEXO</p>
    
    <div class="order-id">
        <strong>Order ID:</strong> <?= htmlspecialchars($order_id) ?>
    </div>
    
    <div class="order-details">
        <h3><i class="fas fa-receipt"></i> Order Summary</h3>
        
        <div class="items-list">
            <?php 
            $subtotal = 0;
            while($item = mysqli_fetch_assoc($items_result)): 
                $item_total = $item['price'] * $item['quantity'];
                $subtotal += $item_total;
            ?>
                <div class="item-row">
                    <span><?= htmlspecialchars($item['product_name']) ?> x <?= $item['quantity'] ?></span>
                    <span><strong>$<?= number_format($item_total, 2) ?></strong></span>
                </div>
            <?php endwhile; ?>
        </div>
        
        <div class="detail-row">
            <span>Subtotal:</span>
            <span>$<?= number_format($subtotal, 2) ?></span>
        </div>
        <div class="detail-row">
            <span>Shipping:</span>
            <span>Free</span>
        </div>
        <div class="detail-row">
            <span><strong>Total Amount:</strong></span>
            <span><strong>$<?= number_format($order['total_amount'], 2) ?></strong></span>
        </div>
    </div>
    
    <div class="order-details">
        <h3><i class="fas fa-truck"></i> Shipping Information</h3>
        <div class="detail-row">
            <span>Full Name:</span>
            <span><?= htmlspecialchars($order['full_name']) ?></span>
        </div>
        <div class="detail-row">
            <span>Address:</span>
            <span><?= htmlspecialchars($order['address']) ?></span>
        </div>
        <div class="detail-row">
            <span>City:</span>
            <span><?= htmlspecialchars($order['city']) ?> <?= $order['state'] ? ', ' . htmlspecialchars($order['state']) : '' ?> <?= $order['zip'] ? ' - ' . htmlspecialchars($order['zip']) : '' ?></span>
        </div>
        <div class="detail-row">
            <span>Phone:</span>
            <span><?= htmlspecialchars($order['phone']) ?></span>
        </div>
        <div class="detail-row">
            <span>Email:</span>
            <span><?= htmlspecialchars($order['email']) ?></span>
        </div>
        <div class="detail-row">
            <span>Payment Method:</span>
            <span><?= ucfirst(str_replace('_', ' ', $order['payment_method'])) ?></span>
        </div>
        <div class="detail-row">
            <span>Order Status:</span>
            <span style="color: #f59e0b; font-weight: 600;"><?= ucfirst($order['status']) ?></span>
        </div>
    </div>
    
    <div>
        <a href="index.php" class="btn"><i class="fas fa-home"></i> Continue Shopping</a>
        <a href="orders.php" class="btn btn-secondary"><i class="fas fa-receipt"></i> View My Orders</a>
    </div>
</div>
</body>
</html>