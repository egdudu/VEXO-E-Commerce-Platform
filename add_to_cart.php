<?php
session_start();
require_once 'data.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ==================== FORM SUBMITTED ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'], $_POST['address'])) {

    $product_id     = intval($_POST['product_id']);
    $address        = trim($_POST['address']);
    $city           = trim($_POST['city']);
    $phone          = trim($_POST['phone']);
    $payment_method = trim($_POST['payment_method']);
    $notes          = trim($_POST['notes'] ?? '');

    if (empty($address) || empty($city) || empty($phone)) {
        die("<h3 style='color:red'>❌ Please fill all required fields!</h3>");
    }

    // Insert into cart with extra information
    $stmt = $conn->prepare("INSERT INTO cart 
        (user_id, product_id, quantity, address, city, phone, payment_method, notes) 
        VALUES (?, ?, 1, ?, ?, ?, ?, ?)");

    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("iisssss", $user_id, $product_id, $address, $city, $phone, $payment_method, $notes);

    if ($stmt->execute()) {
        echo "<h3 style='color:green'>✅ Product added to cart successfully!</h3>";
    } else {
        echo "<h3 style='color:red'>❌ Insert failed: " . $conn->error . "</h3>";
    }

    echo '<br><a href="cart.php">Go to Cart</a> | <a href="index.php">Continue Shopping</a>';
    exit();
}

// ==================== SHOW FORM ====================
if (!isset($_GET['product_id'])) {
    header("Location: index.php");
    exit();
}

$product_id = intval($_GET['product_id']);

// Get product name for display
$stmt = $conn->prepare("SELECT p_name FROM products WHERE id = ?");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

$product_name = $product['p_name'] ?? 'Unknown Product';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add to Cart - <?php echo htmlspecialchars($product_name); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            padding: 20px;
        }
        .form-container {
            max-width: 600px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        h2 { color: #333; }
        label {
            display: block;
            margin: 15px 0 5px;
            font-weight: bold;
        }
        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
        }
        button {
            margin-top: 20px;
            padding: 12px 25px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .debug { background: #fff3cd; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
    </style>
</head>
<body>

<div class="form-container">
    <h2>Add to Cart</h2>
    <p><strong>Product:</strong> <?php echo htmlspecialchars($product_name); ?> (ID: <?php echo $product_id; ?>)</p>

    <form method="POST" action="add_to_cart.php">
        <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">

        <label>Shipping Address *</label>
        <textarea name="address" rows="3" required placeholder="Enter your full delivery address"></textarea>

        <label>City / Region *</label>
        <input type="text" name="city" required>

        <label>Phone Number *</label>
        <input type="text" name="phone" required placeholder="e.g. 0912345678">

        <label>Payment Method</label>
        <select name="payment_method" required>
            <option value="cash_on_delivery">Cash on Delivery</option>
            <option value="telebirr">Telebirr</option>
            <option value="bank_transfer">Bank Transfer</option>
        </select>

        <label>Additional Notes (Optional)</label>
        <textarea name="notes" rows="2" placeholder="Special instructions for delivery..."></textarea>

        <button type="submit">✅ Confirm & Add to Cart</button>
    </form>

    <br>
    <a href="index.php">← Cancel</a>
</div>

</body>
</html>