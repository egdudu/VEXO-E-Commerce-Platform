<?php
$host = "localhost";
$user = "root";
$password = "";

// CONNECT TO MYSQL
$conn = new mysqli($host, $user, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// CREATE DATABASE
$sql = "CREATE DATABASE IF NOT EXISTS shope";
if ($conn->query($sql) === TRUE) {
    echo "Database 'shope' created successfully<br>";
} else {
    die("Error creating database: " . $conn->error);
}

// SELECT DATABASE
$conn->select_db("shope");

// USERS TABLE - Updated to default as 'seller'
$sql1 = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user','seller','admin') DEFAULT 'seller',
    is_verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$conn->query($sql1);
// PRODUCTS TABLE - Updated for Add New Product
$sql2 = "CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE SET NULL
)";
$conn->query($sql2);

// CART TABLE - UPDATED with new columns: state, zip, email
$sql3 = "CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    zip VARCHAR(20),
    phone VARCHAR(20),
    email VARCHAR(100),
    payment_method VARCHAR(50),
    notes TEXT,
    payment_receipt VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
)";
$conn->query($sql3);

// ORDERS TABLE
$sql4 = "CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";
$conn->query($sql4);

// ORDER ITEMS TABLE
$sql5 = "CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
)";
$conn->query($sql5);

// LOGIN SESSIONS TABLE
$sql6 = "CREATE TABLE IF NOT EXISTS login_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) NOT NULL,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    logout_time TIMESTAMP NULL,
    ip_address VARCHAR(100),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";
$conn->query($sql6);

// LOGIN HISTORY TABLE
$sql7 = "CREATE TABLE IF NOT EXISTS user_logins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    logout_time TIMESTAMP NULL,
    ip_address VARCHAR(100),
    user_agent TEXT,
    status ENUM('success','failed') DEFAULT 'success',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";
$conn->query($sql7);

// ALTER existing cart table to add new columns if they don't exist (for existing databases)
$alterQueries = [
    "ALTER TABLE cart ADD COLUMN IF NOT EXISTS state VARCHAR(100) AFTER city",
    "ALTER TABLE cart ADD COLUMN IF NOT EXISTS zip VARCHAR(20) AFTER state",
    "ALTER TABLE cart ADD COLUMN IF NOT EXISTS email VARCHAR(100) AFTER phone"
];

foreach ($alterQueries as $alterSql) {
    if ($conn->query($alterSql) === TRUE) {
        echo "Column added/verified successfully<br>";
    }
    // Note: "IF NOT EXISTS" might not work in all MySQL versions, but it's safe
}

// REGISTER USER FROM FORM
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['full_name'])) {
    
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $user_password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($user_password != $confirm_password) {
        die("Passwords do not match!");
    }
    
    // Hash password for security
    $hashed_password = password_hash($user_password, PASSWORD_DEFAULT);

    $insert = "INSERT INTO users (full_name, email, password)
               VALUES ('$full_name', '$email', '$hashed_password')";

    if ($conn->query($insert) === TRUE) {
        // Auto login after registration
        session_start();
        $_SESSION['user_id'] = $conn->insert_id;
        $_SESSION['user_name'] = $full_name;
        $_SESSION['user_email'] = $email;
        header("Location: index.php");
        exit();
    } else {
        echo "Insert Error: " . $conn->error;
    }
}

echo "<br><b>All tables created successfully!</b><br>";
echo "Database: <b>shope</b><br>";
echo "✅ Products table is ready for sellers to add products<br>";
echo "✅ Cart table includes: address, city, state, zip, phone, email, payment_method, notes, payment_receipt<br>";
echo "✅ New columns added: State, ZIP Code, Email Address<br>";

$conn->close();
?>