<?php
session_start();
require_once 'data.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch cart items with seller_id
$sql = "SELECT c.*, p.name, p.price, p.image, p.seller_id 
        FROM cart c
        LEFT JOIN products p ON c.product_id = p.id
        WHERE c.user_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$cart_items = [];
$total_amount = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $item_total = ($row['price'] ?? 0) * $row['quantity'];
    $total_amount += $item_total;
    $cart_items[] = $row;
}

// Check if cart is empty
if (empty($cart_items)) {
    header("Location: cart.php");
    exit();
}

// Get shipping info from first cart item
$shipping_info = $cart_items[0];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $zip = trim($_POST['zip'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'cod';
    $notes = trim($_POST['notes'] ?? '');
    
    // Handle receipt upload
    $receipt_path = null;
    if (($payment_method == 'telebirr' || $payment_method == 'bank_transfer') && isset($_FILES['payment_receipt']) && $_FILES['payment_receipt']['error'] == 0) {
        $upload_dir = 'uploads/receipts/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $receipt_name = time() . '_' . $user_id . '_' . basename($_FILES['payment_receipt']['name']);
        $receipt_path = $receipt_name;
        move_uploaded_file($_FILES['payment_receipt']['tmp_name'], $upload_dir . $receipt_name);
    }
    
    // Validation
    $errors = [];
    if (empty($full_name)) $errors[] = "Full name is required";
    if (empty($address)) $errors[] = "Address is required";
    if (empty($city)) $errors[] = "City is required";
    if (empty($phone)) $errors[] = "Phone number is required";
    if (empty($email)) $errors[] = "Email is required";
    
    if (($payment_method == 'telebirr' || $payment_method == 'bank_transfer') && !$receipt_path) {
        $errors[] = "Payment receipt is required";
    }
    
    if (empty($errors)) {
        // Generate unique order ID
        $order_id = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
        
        // FIXED: Count the placeholders in VALUES - 16 fields including created_at
        // order_id, user_id, full_name, address, city, state, zip, phone, email, 
        // payment_method, payment_receipt, total_amount, status, notes, created_at
        $order_sql = "INSERT INTO orders (order_id, user_id, full_name, address, city, state, zip, phone, email, payment_method, payment_receipt, total_amount, status, notes, created_at) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())";
        
        $order_stmt = mysqli_prepare($conn, $order_sql);
        
        // 14 parameters (not including status and created_at which are set directly)
        mysqli_stmt_bind_param($order_stmt, "sisssssssssds", 
            $order_id,      // 1 - s
            $user_id,       // 2 - i
            $full_name,     // 3 - s
            $address,       // 4 - s
            $city,          // 5 - s
            $state,         // 6 - s
            $zip,           // 7 - s
            $phone,         // 8 - s
            $email,         // 9 - s
            $payment_method,// 10 - s
            $receipt_path,  // 11 - s
            $total_amount,  // 12 - d
            $notes          // 13 - s
        );
        
        if (mysqli_stmt_execute($order_stmt)) {
            // Save order items with seller information
            foreach ($cart_items as $item) {
                $item_sql = "INSERT INTO order_items (order_id, product_id, product_name, quantity, price, seller_id) 
                             VALUES (?, ?, ?, ?, ?, ?)";
                $item_stmt = mysqli_prepare($conn, $item_sql);
                mysqli_stmt_bind_param($item_stmt, "sisidi", 
                    $order_id, 
                    $item['product_id'], 
                    $item['name'], 
                    $item['quantity'], 
                    $item['price'], 
                    $item['seller_id']
                );
                mysqli_stmt_execute($item_stmt);
            }
            
            // Clear the cart
            $clear_sql = "DELETE FROM cart WHERE user_id = ?";
            $clear_stmt = mysqli_prepare($conn, $clear_sql);
            mysqli_stmt_bind_param($clear_stmt, "i", $user_id);
            mysqli_stmt_execute($clear_stmt);
            
            $_SESSION['last_order_id'] = $order_id;
            header("Location: order_confirmation.php");
            exit();
        } else {
            $error = "Failed to place order: " . mysqli_error($conn);
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - VEXO</title>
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
        .checkout-container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1fr 380px; gap: 30px; }
        .card { background: white; border-radius: 24px; padding: 30px; box-shadow: 0 20px 35px -12px rgba(0,0,0,0.2); }
        .card h2 { font-size: 24px; font-weight: 700; color: #1e2a3e; margin-bottom: 25px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0; display: flex; align-items: center; gap: 10px; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group.full-width { grid-column: span 2; }
        .form-group label { display: block; font-weight: 600; color: #2c3e66; margin-bottom: 8px; font-size: 14px; }
        .form-group label i { margin-right: 8px; color: #6c5ce7; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 14px 16px; border: 2px solid #e2e8f0; border-radius: 16px; font-size: 14px; font-family: 'Poppins', sans-serif;
        }
        .form-group input:focus { outline: none; border-color: #6c5ce7; }
        .payment-info { background: linear-gradient(135deg, #f8f0ff, #f0e6ff); border: 2px solid #a855f7; border-radius: 16px; padding: 20px; margin-top: 15px; display: none; }
        .payment-account { background: white; padding: 12px 15px; border-radius: 12px; margin: 12px 0; font-family: monospace; font-size: 18px; font-weight: bold; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; border: 1px solid #e0d4ff; }
        .copy-btn { background: #8b00ff; color: white; border: none; padding: 6px 15px; border-radius: 8px; cursor: pointer; font-size: 12px; }
        .receipt-upload { margin-top: 15px; padding: 20px; background: #f8f0ff; border: 2px dashed #8b00ff; border-radius: 16px; display: none; }
        .receipt-upload.show { display: block; }
        .info-note { background: #e8f5e9; padding: 10px; border-radius: 8px; margin-top: 10px; font-size: 12px; color: #2e7d32; }
        .order-summary { background: white; border-radius: 24px; padding: 30px; height: fit-content; position: sticky; top: 20px; }
        .summary-items { max-height: 300px; overflow-y: auto; margin-bottom: 20px; }
        .summary-item { display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f0f0f0; }
        .summary-item-img { width: 60px; height: 60px; object-fit: contain; background: #f8f9fa; border-radius: 12px; padding: 5px; }
        .summary-total { border-top: 2px solid #e2e8f0; padding-top: 20px; margin-top: 10px; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 12px; font-size: 14px; }
        .summary-row.total { font-size: 20px; font-weight: 800; margin-top: 15px; padding-top: 15px; border-top: 2px dashed #e2e8f0; }
        .btn-place-order { width: 100%; background: linear-gradient(95deg, #28a745, #20c997); color: white; border: none; padding: 16px; border-radius: 50px; font-size: 16px; font-weight: 700; cursor: pointer; margin-top: 20px; }
        .back-link { display: inline-flex; align-items: center; gap: 8px; color: #6c5ce7; text-decoration: none; margin-bottom: 20px; }
        .error-message { background: #fee2e2; color: #dc2626; padding: 12px 16px; border-radius: 16px; margin-bottom: 20px; font-size: 14px; }
        @media (max-width: 900px) { .checkout-container { grid-template-columns: 1fr; } .form-grid { grid-template-columns: 1fr; } .form-group.full-width { grid-column: span 1; } }
    </style>
</head>
<body>
<div class="checkout-container">
    <div>
        <a href="cart.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Cart</a>
        
        <div class="card">
            <h2><i class="fas fa-truck"></i> Shipping Information</h2>
            
            <?php if ($error): ?>
                <div class="error-message"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label><i class="fas fa-user"></i> Full Name *</label>
                        <input type="text" name="full_name" required value="<?= htmlspecialchars($_POST['full_name'] ?? ($_SESSION['user_name'] ?? '')) ?>">
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-map-marker-alt"></i> Street Address *</label>
                        <input type="text" name="address" required value="<?= htmlspecialchars($_POST['address'] ?? ($shipping_info['address'] ?? '')) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-city"></i> City *</label>
                        <input type="text" name="city" required value="<?= htmlspecialchars($_POST['city'] ?? ($shipping_info['city'] ?? '')) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-map-pin"></i> State</label>
                        <input type="text" name="state" value="<?= htmlspecialchars($_POST['state'] ?? ($shipping_info['state'] ?? '')) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-mail-bulk"></i> ZIP Code</label>
                        <input type="text" name="zip" value="<?= htmlspecialchars($_POST['zip'] ?? ($shipping_info['zip'] ?? '')) ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-phone-alt"></i> Phone Number *</label>
                        <input type="tel" name="phone" required value="<?= htmlspecialchars($_POST['phone'] ?? ($shipping_info['phone'] ?? '')) ?>">
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-envelope"></i> Email Address *</label>
                        <input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? ($shipping_info['email'] ?? '')) ?>">
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-credit-card"></i> Payment Method *</label>
                        <select name="payment_method" id="payment_method" required onchange="updatePaymentInfo()">
                            <option value="cod" <?= ($_POST['payment_method'] ?? '') == 'cod' ? 'selected' : '' ?>>💵 Cash on Delivery</option>
                            <option value="telebirr" <?= ($_POST['payment_method'] ?? '') == 'telebirr' ? 'selected' : '' ?>>📱 Telebirr</option>
                            <option value="bank_transfer" <?= ($_POST['payment_method'] ?? '') == 'bank_transfer' ? 'selected' : '' ?>>🏦 Bank Transfer (Dashen Bank)</option>
                        </select>
                    </div>
                    
                    <div class="form-group full-width">
                        <label><i class="fas fa-note"></i> Order Notes</label>
                        <textarea name="notes" rows="3"><?= htmlspecialchars($_POST['notes'] ?? ($shipping_info['notes'] ?? '')) ?></textarea>
                    </div>
                </div>
                
                <div id="payment_info" class="payment-info"></div>
                <div id="receipt_field" class="receipt-upload">
                    <label><i class="fas fa-receipt"></i> Payment Receipt *</label>
                    <input type="file" name="payment_receipt" accept="image/*">
                    <small style="color: #666; display: block; margin-top: 8px;">Upload screenshot of payment (JPG, PNG)</small>
                </div>
                
                <button type="submit" name="place_order" class="btn-place-order">
                    <i class="fas fa-check-circle"></i> Place Order
                </button>
            </form>
        </div>
    </div>
    
    <div class="order-summary">
        <h3><i class="fas fa-shopping-bag"></i> Order Summary</h3>
        <div class="summary-items">
            <?php foreach ($cart_items as $item): ?>
                <div class="summary-item">
                    <img src="<?= !empty($item['image']) ? 'uploads/' . $item['image'] : 'https://via.placeholder.com/60' ?>" class="summary-item-img">
                    <div style="flex:1">
                        <div><strong><?= htmlspecialchars($item['name'] ?? 'Product') ?></strong></div>
                        <div>$<?= number_format($item['price'] ?? 0, 2) ?> x <?= $item['quantity'] ?></div>
                    </div>
                    <div><strong>$<?= number_format(($item['price'] ?? 0) * $item['quantity'], 2) ?></strong></div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="summary-total">
            <div class="summary-row"><span>Subtotal</span><span>$<?= number_format($total_amount, 2) ?></span></div>
            <div class="summary-row"><span>Shipping</span><span>Free</span></div>
            <div class="summary-row total"><span><strong>Total</strong></span><span><strong>$<?= number_format($total_amount, 2) ?></strong></span></div>
        </div>
    </div>
</div>

<script>
function updatePaymentInfo() {
    const method = document.getElementById('payment_method').value;
    const infoDiv = document.getElementById('payment_info');
    const receiptField = document.getElementById('receipt_field');
    const totalAmount = <?= $total_amount ?>;
    
    if (method === 'telebirr') {
        infoDiv.innerHTML = `
            <div class="payment-details">
                <strong>📱 Telebirr Payment</strong>
                <div class="payment-account">
                    <span>Pay to: <strong>0968037499</strong></span>
                    <button type="button" class="copy-btn" onclick="copyToClipboard('0968037499')">Copy</button>
                </div>
                <div class="info-note">Amount to pay: $${totalAmount.toFixed(2)}</div>
            </div>
        `;
        infoDiv.style.display = 'block';
        receiptField.classList.add('show');
    } else if (method === 'bank_transfer') {
        infoDiv.innerHTML = `
            <div class="payment-details">
                <strong>🏦 Dashen Bank Transfer</strong>
                <div class="payment-account">
                    <span>Account: <strong>5050752089011</strong></span>
                    <button type="button" class="copy-btn" onclick="copyToClipboard('5050752089011')">Copy</button>
                </div>
                <div class="info-note">Amount to transfer: $${totalAmount.toFixed(2)}</div>
            </div>
        `;
        infoDiv.style.display = 'block';
        receiptField.classList.add('show');
    } else {
        infoDiv.style.display = 'none';
        receiptField.classList.remove('show');
    }
}

function copyToClipboard(text) {
    navigator.clipboard.writeText(text);
    alert('Copied: ' + text);
}

document.addEventListener('DOMContentLoaded', function() {
    updatePaymentInfo();
});
</script>
</body>
</html>