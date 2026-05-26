<?php
session_start();
require_once 'data.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle remove product from cart
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $remove_id = intval($_GET['remove']);
    $delete_sql = "DELETE FROM cart WHERE id = ? AND user_id = ?";
    $delete_stmt = mysqli_prepare($conn, $delete_sql);
    mysqli_stmt_bind_param($delete_stmt, "ii", $remove_id, $user_id);
    mysqli_stmt_execute($delete_stmt);
    header("Location: cart.php");
    exit();
}

// Handle update quantity
if (isset($_POST['update_quantity']) && isset($_POST['cart_id']) && isset($_POST['quantity'])) {
    $cart_id = intval($_POST['cart_id']);
    $quantity = intval($_POST['quantity']);
    if ($quantity < 1) $quantity = 1;
    
    $update_sql = "UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?";
    $update_stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($update_stmt, "iii", $quantity, $cart_id, $user_id);
    mysqli_stmt_execute($update_stmt);
    header("Location: cart.php");
    exit();
}

// Handle save shipping info
if (isset($_POST['save_shipping'])) {
    $cart_id = intval($_POST['cart_id']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $city = mysqli_real_escape_string($conn, $_POST['city']);
    $state = mysqli_real_escape_string($conn, $_POST['state']);
    $zip = mysqli_real_escape_string($conn, $_POST['zip']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);
    
    $update_sql = "UPDATE cart SET address=?, city=?, state=?, zip=?, phone=?, email=?, notes=? WHERE id=? AND user_id=?";
    $update_stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($update_stmt, "sssssssii", $address, $city, $state, $zip, $phone, $email, $notes, $cart_id, $user_id);
    mysqli_stmt_execute($update_stmt);
    
    $_SESSION['message'] = "Shipping information saved!";
    header("Location: cart.php");
    exit();
}

// Fetch cart items
$sql = "SELECT c.*, p.name, p.price, p.image 
        FROM cart c
        LEFT JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$total_items = 0;
$grand_total = 0;
$cart_items = [];

while ($row = mysqli_fetch_assoc($result)) {
    $total_items += $row['quantity'];
    $grand_total += ($row['price'] ?? 0) * $row['quantity'];
    $cart_items[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - VEXO</title>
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
        .container { max-width: 1400px; margin: 0 auto; }
        .cart-header { text-align: center; margin-bottom: 50px; }
        .cart-header h1 {
            font-size: 56px;
            background: linear-gradient(135deg, #FFE6F0, #FFD166, #A0E7FF);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        .stats-bar {
            background: rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 60px;
            padding: 12px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
            gap: 12px;
            border: 1px solid rgba(255,255,255,0.2);
        }
        .total-items { display: flex; align-items: center; gap: 12px; color: white; font-weight: 500; }
        .total-items i { font-size: 24px; color: #FFD966; }
        .action-buttons { display: flex; gap: 15px; }
        .btn-checkout, .btn-shop {
            padding: 10px 28px;
            border-radius: 40px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .btn-checkout {
            background: linear-gradient(95deg, #28a745, #20c997);
            color: white;
        }
        .btn-checkout:hover { transform: translateY(-3px); box-shadow: 0 12px 25px rgba(40,167,69,0.4); }
        .btn-shop {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.4);
        }
        .btn-shop:hover { background: white; color: #302b63; transform: translateY(-3px); }
        .alert-success {
            background: #28a745;
            color: white;
            padding: 12px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
        }
        .cart-grid { display: grid; grid-template-columns: 1fr 400px; gap: 30px; }
        .cart-items { background: white; border-radius: 24px; padding: 20px; }
        .cart-item {
            display: flex;
            gap: 20px;
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
            align-items: center;
        }
        .cart-item-img {
            width: 100px;
            height: 100px;
            object-fit: contain;
            background: #f8f9fa;
            border-radius: 12px;
            padding: 8px;
        }
        .cart-item-details { flex: 1; }
        .cart-item-title { font-size: 18px; font-weight: 600; margin-bottom: 8px; }
        .cart-item-price { color: #27ae60; font-weight: 700; font-size: 18px; }
        .quantity-form { display: flex; align-items: center; gap: 10px; margin-top: 10px; }
        .quantity-input { width: 60px; padding: 8px; text-align: center; border: 2px solid #e2e8f0; border-radius: 8px; }
        .update-btn, .remove-btn { padding: 6px 12px; border-radius: 8px; border: none; cursor: pointer; font-size: 12px; }
        .update-btn { background: #6c5ce7; color: white; }
        .remove-btn { background: #ff4757; color: white; text-decoration: none; }
        .shipping-form {
            background: white;
            border-radius: 24px;
            padding: 25px;
            position: sticky;
            top: 20px;
        }
        .shipping-form h3 { margin-bottom: 20px; font-size: 20px; }
        .shipping-form input, .shipping-form textarea, .shipping-form select {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
        }
        .shipping-form input:focus { outline: none; border-color: #6c5ce7; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .cart-summary {
            background: white;
            border-radius: 24px;
            padding: 25px;
            margin-top: 20px;
        }
        .grand-total { font-size: 28px; font-weight: 800; color: #e67e22; }
        .empty-state {
            text-align: center;
            color: white;
            padding: 80px 30px;
            background: rgba(0,0,0,0.25);
            backdrop-filter: blur(10px);
            border-radius: 65px;
        }
        .btn-large {
            background: linear-gradient(45deg, #f9a826, #ff6b4a);
            padding: 15px 40px;
            border-radius: 50px;
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 12px;
        }
        @media (max-width: 900px) { .cart-grid { grid-template-columns: 1fr; } .stats-bar { flex-direction: column; text-align: center; } }
    </style>
</head>
<body>
<div class="container">
    <div class="cart-header">
        <h1><i class="fas fa-shopping-cart"></i> Your Cart</h1>
        <p>Review your items and complete shipping information</p>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert-success"><i class="fas fa-check-circle"></i> <?= $_SESSION['message'] ?></div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <div class="stats-bar">
        <div class="total-items">
            <i class="fas fa-box-open"></i>
            <span><strong><?= $total_items ?></strong> <?= ($total_items == 1) ? 'item' : 'items' ?> in cart</span>
        </div>
        <div class="action-buttons">
            <a href="index.php" class="btn-shop"><i class="fas fa-store"></i> Continue Shopping</a>
        </div>
    </div>

    <?php if ($total_items > 0): ?>
        <div class="cart-grid">
            <div class="cart-items">
                <?php 
                $result_data = mysqli_query($conn, $sql);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                while($row = mysqli_fetch_assoc($result)): 
                    $image_path = !empty($row['image']) ? 'uploads/' . $row['image'] : '';
                ?>
                    <div class="cart-item">
                        <img src="<?= $image_path ?: 'https://via.placeholder.com/100' ?>" class="cart-item-img" alt="">
                        <div class="cart-item-details">
                            <div class="cart-item-title"><?= htmlspecialchars($row['name'] ?? 'Product') ?></div>
                            <div class="cart-item-price">$<?= number_format($row['price'] ?? 0, 2) ?></div>
                            <form method="POST" action="" class="quantity-form">
                                <input type="hidden" name="cart_id" value="<?= $row['id'] ?>">
                                <input type="number" name="quantity" value="<?= $row['quantity'] ?>" min="1" class="quantity-input">
                                <button type="submit" name="update_quantity" class="update-btn"><i class="fas fa-sync-alt"></i> Update</button>
                                <a href="cart.php?remove=<?= $row['id'] ?>" class="remove-btn" onclick="return confirm('Remove item?')"><i class="fas fa-trash-alt"></i> Remove</a>
                            </form>
                        </div>
                        <div style="font-weight: 700; font-size: 20px;">$<?= number_format(($row['price'] ?? 0) * $row['quantity'], 2) ?></div>
                    </div>
                <?php endwhile; ?>
            </div>

            <div>
                <!-- Save Shipping Info Form - This is important! -->
                <form method="POST" action="" class="shipping-form">
                    <h3><i class="fas fa-truck"></i> Shipping Information</h3>
                    <textarea name="address" rows="2" placeholder="Street Address" required></textarea>
                    <input type="text" name="city" placeholder="City" required>
                    <div class="form-row">
                        <input type="text" name="state" placeholder="State">
                        <input type="text" name="zip" placeholder="ZIP Code">
                    </div>
                    <input type="tel" name="phone" placeholder="Phone Number" required>
                    <input type="email" name="email" placeholder="Email Address" required>
                    <textarea name="notes" rows="2" placeholder="Order Notes (Optional)"></textarea>
                    
                    <?php if (!empty($cart_items)): ?>
                        <input type="hidden" name="cart_id" value="<?= $cart_items[0]['id'] ?>">
                    <?php endif; ?>
                    
                    <button type="submit" name="save_shipping" class="btn-checkout" style="width: 100%; justify-content: center; margin-bottom: 15px;">
                        <i class="fas fa-save"></i> Save Shipping Info
                    </button>
                    
                    <a href="checkout.php" class="btn-checkout" style="width: 100%; justify-content: center; background: linear-gradient(95deg, #ff9900, #ffb733);">
                        <i class="fas fa-arrow-right"></i> Proceed to Checkout
                    </a>
                </form>

                <div class="cart-summary">
                    <h3>Order Summary</h3>
                    <p>Subtotal (<strong><?= $total_items ?></strong> items): $<?= number_format($grand_total, 2) ?></p>
                    <p>Shipping: <strong>Free</strong></p>
                    <hr style="margin: 15px 0;">
                    <p style="font-size: 24px; font-weight: 700;">Total: <span class="grand-total">$<?= number_format($grand_total, 2) ?></span></p>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-shopping-basket"></i>
            <h2>Your cart is empty</h2>
            <a href="index.php" class="btn-large"><i class="fas fa-arrow-right"></i> Start Shopping</a>
        </div>
    <?php endif; ?>
</div>
</body>
</html>