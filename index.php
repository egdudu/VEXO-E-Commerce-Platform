<?php
session_start();
include 'data.php';

// ================= SEARCH FUNCTIONALITY =================
$search_term = "";
$where = "";

if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search_term = mysqli_real_escape_string($conn, trim($_GET['search']));
    $where = " WHERE name LIKE '%$search_term%' OR description LIKE '%$search_term%' ";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VEXO Marketplace</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body{
    font-family:'Poppins',sans-serif;
    background:#eaeded;
    overflow-x:hidden;
    color:#333;
}

/* ================= ANIMATED BACKGROUND ================= */
.bg-animation{
    position:fixed;
    width:100%;
    height:100%;
    top:0;
    left:0;
    overflow:hidden;
    z-index:-1;
    pointer-events:none;
}

.bg-animation span{
    position:absolute;
    display:block;
    background:rgba(255,153,0,0.18);
    animation:animate 25s linear infinite;
    bottom:-150px;
    border-radius:50%;
    filter: blur(1px);
}

.bg-animation span:nth-child(1){ left:10%; width:40px; height:40px; animation-duration:18s; }
.bg-animation span:nth-child(2){ left:20%; width:30px; height:30px; animation-duration:25s; }
.bg-animation span:nth-child(3){ left:35%; width:60px; height:60px; animation-duration:17s; }
.bg-animation span:nth-child(4){ left:50%; width:25px; height:25px; animation-duration:22s; }
.bg-animation span:nth-child(5){ left:65%; width:50px; height:50px; animation-duration:15s; }
.bg-animation span:nth-child(6){ left:80%; width:35px; height:35px; animation-duration:20s; }
.bg-animation span:nth-child(7){ left:90%; width:70px; height:70px; animation-duration:30s; }

@keyframes animate{
    0%{ transform:translateY(0) rotate(0deg) scale(1); opacity:0.7; }
    100%{ transform:translateY(-1500px) rotate(720deg) scale(0.6); opacity:0; }
}

/* ================= HEADER ================= */
.top-header{
    background:linear-gradient(135deg, #131921 0%, #0f1624 100%);
    color:white;
    display:flex;
    align-items:center;
    justify-content:space-between;
    padding:14px 25px;
    position:sticky;
    top:0;
    z-index:1000;
    box-shadow:0 8px 25px rgba(0,0,0,0.25);
    transition: all 0.4s ease;
}

.logo{
    font-size:42px;
    font-weight:900;
    background:linear-gradient(90deg, #ff9900, #ffd814);
    -webkit-background-clip:text;
    -webkit-text-fill-color:transparent;
    letter-spacing:-2px;
    transition: transform 0.4s ease;
}

.logo:hover{
    transform:scale(1.08) rotate(8deg);
}

.search-box{
    flex:1;
    display:flex;
    margin:0 30px;
    max-width:850px;
    box-shadow:0 4px 15px rgba(0,0,0,0.2);
    border-radius:8px;
    overflow:hidden;
    transition: all 0.3s ease;
}

.search-box:focus-within{
    transform:scale(1.02);
    box-shadow:0 8px 25px rgba(255,153,0,0.3);
}

.search-box select{
    width:80px;
    background:#f8f9fa;
    padding:12px;
    font-weight:500;
    border:none;
}

.search-box input{
    flex:1;
    padding:12px 15px;
    font-size:16px;
    border:none;
    outline:none;
    background:white;
}

.search-btn{
    width:65px;
    background:linear-gradient(135deg, #ff9900, #ffb733);
    color:white;
    font-size:20px;
    border:none;
    cursor:pointer;
    transition: all 0.4s ease;
}

.search-btn:hover{
    background:linear-gradient(135deg, #e68a00, #ff9900);
    transform:scale(1.1) rotate(12deg);
}

.header-right{
    display:flex;
    gap:18px;
    align-items:center;
}

.menu-item{
    font-size:14px;
    cursor:pointer;
    transition:0.3s;
    text-decoration:none;
    color:white;
    display:inline-block;
}

.menu-item:hover{
    transform:translateY(-3px);
    color:#ff9900;
}

/* Cart Badge */
.cart-badge {
    position: relative;
}

.cart-count {
    position: absolute;
    top: -8px;
    right: -12px;
    background: #ff5722;
    color: white;
    border-radius: 50%;
    padding: 2px 6px;
    font-size: 11px;
    font-weight: bold;
    min-width: 18px;
    text-align: center;
}

/* ================= NAVBAR ================= */
.navbar{
    background:#232f3e;
    padding:14px 25px;
    display:flex;
    gap:28px;
    overflow-x:auto;
    white-space:nowrap;
    box-shadow:0 4px 15px rgba(0,0,0,0.1);
}

.navbar a{
    color:white;
    text-decoration:none;
    font-size:15.5px;
    font-weight:500;
    position:relative;
    padding-bottom:6px;
    transition: all 0.3s ease;
}

.navbar a::after{
    content:'';
    position:absolute;
    left:50%;
    bottom:0;
    width:0;
    height:3px;
    background:#ff9900;
    transition: all 0.4s ease;
    border-radius:3px;
}

.navbar a:hover{
    color:#ff9900;
    transform:translateY(-2px);
}

.navbar a:hover::after{
    left:0;
    width:100%;
}

/* ================= HERO ================= */
.hero{
    height:520px;
    background:linear-gradient(rgba(0,0,0,0.65), rgba(0,0,0,0.55)), 
                url('https://images.unsplash.com/photo-1511556820780-d912e42b4980?q=80&w=2000') center/cover;
    position:relative;
    display:flex;
    align-items:center;
    padding-left:80px;
    overflow:hidden;
}

.hero::before{
    content:'';
    position:absolute;
    inset:0;
    background:linear-gradient(to right, rgba(19,25,33,0.85), transparent 60%);
}

.hero-content{
    position:relative;
    color:white;
    max-width:620px;
    animation: fadeInUp 1s ease forwards;
}

.hero h1{
    font-size:78px;
    line-height:1.05;
    font-weight:800;
    margin-bottom:18px;
    text-shadow:0 4px 20px rgba(0,0,0,0.6);
}

.hero p{
    font-size:23px;
    margin-bottom:35px;
    opacity:0.95;
}

.hero-btn{
    padding:16px 40px;
    border:none;
    background:linear-gradient(135deg, #ff9900, #ffd814);
    color:#111;
    border-radius:50px;
    font-size:17px;
    font-weight:700;
    cursor:pointer;
    transition: all 0.4s ease;
    box-shadow:0 8px 25px rgba(255,153,0,0.4);
}

.hero-btn:hover{
    transform:translateY(-8px) scale(1.08);
    box-shadow:0 15px 35px rgba(255,153,0,0.5);
}

/* ================= PRODUCTS ================= */
.products{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(290px,1fr));
    gap:32px;
    padding:40px;
    margin-top:-100px;
    position:relative;
    z-index:2;
}

.card{
    background:white;
    border-radius:22px;
    overflow:hidden;
    box-shadow:0 10px 30px rgba(0,0,0,0.12);
    transition: all 0.5s cubic-bezier(0.4,0,0.2,1);
}

.card:hover{
    transform: translateY(-18px) scale(1.03);
    box-shadow:0 25px 50px rgba(0,0,0,0.22);
}

.card .image-container{
    width: 100%;
    height: 280px;           
    background: #f8f9fa;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-bottom: 1px solid #eee;
    position: relative;
}

.card img{
    width: 100%;
    height: 100%;
    object-fit: contain;     
    padding: 8px;
    transition: all 0.6s ease;
}

.card:hover img{
    transform: scale(1.08);
}

/* Arrows */
.card .slider-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(0,0,0,0.5);
    color: white;
    border: none;
    width: 30px;
    height: 40px;
    font-size: 20px;
    cursor: pointer;
    z-index: 5;
    opacity: 0;
    transition: 0.3s;
}

.card .slider-arrow.left { left: 8px; }
.card .slider-arrow.right { right: 8px; }

.card:hover .slider-arrow {
    opacity: 1;
}

.card-content{
    padding:22px;
    text-align:center;
}

.card h2{
    font-size:18.5px;
    margin-bottom:10px;
    font-weight:600;
    line-height:1.3;
}

.price{
    color:#b12704;
    font-size:26px;
    font-weight:800;
    margin:12px 0;
}

.buy-btn{
    width:100%;
    padding:14px;
    border:none;
    background:linear-gradient(135deg, #ffd814, #ff9900);
    border-radius:30px;
    font-size:16px;
    font-weight:700;
    cursor:pointer;
    transition: all 0.4s ease;
    text-decoration:none;
    display:inline-block;
    text-align:center;
    color:#111;
}

.buy-btn:hover{
    background:linear-gradient(135deg, #ff9900, #e68a00);
    color:white;
    transform:scale(1.05);
}

/* Toast Message */
.toast-message {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: #28a745;
    color: white;
    padding: 15px 25px;
    border-radius: 50px;
    z-index: 2001;
    animation: slideInRight 0.3s ease;
    font-weight: 500;
}

.toast-message.error {
    background: #dc3545;
}

@keyframes slideInRight {
    from { transform: translateX(100%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}

/* Features */
.features{
    display:flex;
    justify-content:center;
    gap:40px;
    padding:60px 20px;
    background:linear-gradient(135deg, #131921, #232f3e);
    flex-wrap:wrap;
}

.feature-box{
    background:rgba(255,255,255,0.1);
    color:white;
    padding:20px 35px;
    border-radius:15px;
    font-weight:600;
    font-size:18px;
    backdrop-filter:blur(10px);
    transition: all 0.4s ease;
    border:1px solid rgba(255,153,0,0.2);
}

.feature-box:hover{
    transform:translateY(-10px);
    background:rgba(255,153,0,0.2);
    border-color:#ff9900;
}

/* Footer */
footer{
    text-align:center;
    padding:35px;
    background:#131921;
    color:#aaa;
    font-size:15px;
}

/* Animations */
@keyframes fadeInUp{
    from{ opacity:0; transform:translateY(40px); }
    to{ opacity:1; transform:translateY(0); }
}

@media (max-width: 768px){
    .hero h1{font-size:55px;}
    .hero p{font-size:18px;}
    .search-box{margin:0 15px;}
    .card .image-container { height: 240px; }
}
</style>
</head>

<body>

<!-- BACKGROUND -->
<div class="bg-animation">
    <span></span><span></span><span></span>
    <span></span><span></span><span></span><span></span>
</div>

<!-- HEADER -->
<div class="top-header">
    <div class="logo">VEXO</div>

    <form action="" method="GET" class="search-box">
        <select>
            <option>All</option>
            <option>Electronics</option>
            <option>Fashion</option>
        </select>
        <input type="text" name="search" value="<?= htmlspecialchars($search_term) ?>" placeholder="Search VEXO products">
        <button type="submit" class="search-btn">🔍</button>
    </form>

    <div class="header-right">
        <?php if(isset($_SESSION['user_id'])): ?>
            <span class="menu-item">Hello, <?= htmlspecialchars($_SESSION['user_name'] ?? 'User') ?></span>
            <a href="orders.php" class="menu-item">Orders</a>
            <a href="cart.php" class="menu-item cart-badge">
                🛒 Cart
                <span class="cart-count" id="cart-count">0</span>
            </a>
            <a href="admin_orders.php" class="menu-item" style="background:#ff9900; color:black; padding:8px 16px; border-radius:30px; font-weight:600;">👨‍💼 Seller Dashboard</a>
            <a href="logout.php" class="menu-item" style="color:#ff4444; font-weight:500;">Logout</a>
        <?php else: ?>
            <a href="login.php" class="menu-item">Hello, Sign In</a>
        <?php endif; ?>

        <a href="add_product.php" class="menu-item" style="background:#28a745; color:white; padding:8px 16px; border-radius:30px; font-weight:600;">+ Add Product</a>
    </div>
</div>

<!-- NAVBAR -->
<div class="navbar">
    <a href="#">Home</a>
    <a href="#">Today's Deals</a>
    <a href="#">Electronics</a>
    <a href="#">Fashion</a>
    <a href="#">Gaming</a>
    <a href="#">Mobiles</a>
</div>

<!-- HERO -->
<section class="hero">
    <div class="hero-content">
        <h1>Discover Amazing Deals</h1>
        <p>Shop millions of products with fast delivery and secure payments.</p>
        <button class="hero-btn" onclick="window.location.href='#products'">Shop Now</button>
    </div>
</section>

<!-- PRODUCTS -->
<section class="products" id="products">

<?php
$query = "SELECT id, name, price, image, description FROM products $where ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);

if($result && mysqli_num_rows($result) > 0){
    while($p = mysqli_fetch_assoc($result)){
        $price = is_numeric($p['price']) ? '$' . number_format($p['price'], 2) : $p['price'];
        
        $images = !empty($p['image']) ? explode(',', $p['image']) : [];
        $main_image = !empty($images[0]) ? "uploads/" . trim($images[0]) : "";
        
        echo '
        <div class="card" data-images="' . htmlspecialchars(implode(',', $images)) . '">
            <div class="image-container">
                <img src="' . htmlspecialchars($main_image) . '" 
                     class="main-image"
                     alt="' . htmlspecialchars($p['name']) . '"
                     onerror="this.onerror=null; this.src=\'https://via.placeholder.com/400x300?text=No+Image\';">
                
                ' . (count($images) > 1 ? '
                <button class="slider-arrow left" onclick="prevImage(this)">‹</button>
                <button class="slider-arrow right" onclick="nextImage(this)">›</button>
                ' : '') .'
            </div>
            <div class="card-content">
                <h2>' . htmlspecialchars($p['name']) . '</h2>
                <div class="price">' . $price . '</div>
                
                <a href="add_to_cart_simple.php?product_id=' . $p['id'] . '&quantity=1" class="buy-btn">
                    🛒 Add To Cart
                </a>
            </div>
        </div>';
    }
} else {
    if(!empty($search_term)){
        echo '<p style="grid-column:1/-1; text-align:center; padding:50px; font-size:18px;">No products found for "<strong>' . htmlspecialchars($search_term) . '</strong>". <a href="index.php">Clear Search</a></p>';
    } else {
        echo '<p style="grid-column:1/-1; text-align:center; padding:50px; font-size:18px;">No products available yet.</p>';
    }
}
?>

</section>

<!-- FEATURES -->
<section class="features">
    <div class="feature-box">🚀 Fast Delivery</div>
    <div class="feature-box">🔒 Secure Payment</div>
    <div class="feature-box">🛟 24/7 Support</div>
</section>

<!-- FOOTER -->
<footer>
    © 2026 VEXO Marketplace. All Rights Reserved.
</footer>

<script>
// Image slider functions
function prevImage(btn) {
    let card = btn.closest('.card');
    let imagesAttr = card.getAttribute('data-images');
    if (!imagesAttr || imagesAttr === '') return;
    
    let images = imagesAttr.split(',');
    let img = card.querySelector('.main-image');
    let currentSrc = img.src;
    let currentIndex = 0;
    
    for(let i = 0; i < images.length; i++) {
        if(currentSrc.includes(images[i].trim())) {
            currentIndex = i;
            break;
        }
    }
    
    let newIndex = (currentIndex - 1 + images.length) % images.length;
    if(images[newIndex]) {
        img.src = "uploads/" + images[newIndex].trim();
    }
}

function nextImage(btn) {
    let card = btn.closest('.card');
    let imagesAttr = card.getAttribute('data-images');
    if (!imagesAttr || imagesAttr === '') return;
    
    let images = imagesAttr.split(',');
    let img = card.querySelector('.main-image');
    let currentSrc = img.src;
    let currentIndex = 0;
    
    for(let i = 0; i < images.length; i++) {
        if(currentSrc.includes(images[i].trim())) {
            currentIndex = i;
            break;
        }
    }
    
    let newIndex = (currentIndex + 1) % images.length;
    if(images[newIndex]) {
        img.src = "uploads/" + images[newIndex].trim();
    }
}

// Update cart count on load
function updateCartCount() {
    fetch('get_cart_count.php')
        .then(response => response.json())
        .then(data => {
            document.getElementById('cart-count').innerText = data.count;
        })
        .catch(error => console.log('Error fetching cart count'));
}

// Load cart count when page loads
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
});
</script>

</body>
</html>