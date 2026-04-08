<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'user') {
    header("Location: ../Auth/login.php");
    exit;
}

// Create Tables if Not Exists
mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS products (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        stock INT DEFAULT 0,
        category_id INT,
        image VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS cart (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity INT DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
    )
");

mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        payment_method VARCHAR(50),
        shipping_address TEXT,
        status ENUM('pending', 'paid', 'shipped', 'completed') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

// Handle Add to Cart
if (isset($_POST['add_to_cart'])) {
    $user_id = $_SESSION['user_id'];
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
    $quantity = mysqli_real_escape_string($conn, $_POST['quantity']);
    
    // Check if product already in cart
    $check = mysqli_query($conn, "SELECT * FROM cart WHERE user_id='$user_id' AND product_id='$product_id'");
    
    if (mysqli_num_rows($check) > 0) {
        mysqli_query($conn, "UPDATE cart SET quantity=quantity+$quantity WHERE user_id='$user_id' AND product_id='$product_id'");
    } else {
        mysqli_query($conn, "INSERT INTO cart (user_id, product_id, quantity) VALUES ('$user_id', '$product_id', '$quantity')");
    }
    
    header("Location: user_dashboard.php");
    exit;
}

// Get All Products
$products = mysqli_query($conn, "SELECT * FROM products WHERE stock > 0 ORDER BY created_at DESC");

// Get Cart Count
$cart_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM cart WHERE user_id='".$_SESSION['user_id']."'"))['count'] ?? 0;

// Get Categories
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard User - E-Commerce</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Spinnaker:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Serif+Pro:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tilt+Warp:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400&display=swap" />
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Tajawal', sans-serif;
            height: 100vh;
            width: 100vw;
            overflow: hidden;
            display: flex;
            background-color: #ffffff;
        }

        /* ========== SIDEBAR - ORANGE COLOR ========== */
        .sidebar {
            width: 300px;
            background-color: #e67e22;
            height: 100vh;
            overflow-y: auto;
            position: relative;
            flex-shrink: 0;
        }

        .sidebar-header {
            padding: 30px 20px;
            border-bottom: 1px solid #f39c12;
        }

        .user-title {
            font-family: 'Spinnaker', sans-serif;
            font-size: 2.5rem;
            color: #ffffff;
            letter-spacing: 3px;
        }

        .dashboard-menu {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            padding: 20px;
            margin: 20px;
            border-radius: 10px;
        }

        .dashboard-menu h3 {
            font-family: 'Source Serif Pro', sans-serif;
            font-size: 2rem;
            color: #fff5e6;
            letter-spacing: 3px;
        }

        .menu-section { padding: 15px 20px; }
        .menu-title {
            font-family: 'Spinnaker', sans-serif;
            font-size: 1.8rem;
            color: #ffffff;
            letter-spacing: 2px;
            margin-bottom: 15px;
        }
        .menu-item { margin-bottom: 10px; }
        .menu-link {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: #ffffff;
            text-decoration: none;
            font-family: 'Tajawal', sans-serif;
            font-size: 1rem;
            border-radius: 8px;
            transition: 0.3s;
            cursor: pointer;
            justify-content: space-between;
        }
        .menu-link:hover { background-color: #f39c12; }
        .menu-link.active { background-color: #d35400; }
        .logout-btn {
            position: absolute;
            bottom: 30px;
            left: 20px;
            right: 20px;
            padding: 15px;
            background-color: #d35400;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 10px;
            font-family: 'Tajawal', sans-serif;
            font-size: 1.2rem;
            transition: 0.3s;
        }
        .logout-btn:hover { background-color: #ba4a00; }

        /* ========== MAIN CONTENT ========== */
        .main-content {
            flex: 1;
            padding: 30px 50px;
            overflow-y: auto;
            background-color: #f9f9f9;
        }
        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #e67e22;
        }
        .welcome-title {
            font-family: 'Tilt Warp', sans-serif;
            font-size: 2.5rem;
            color: #e67e22;
            letter-spacing: 2px;
        }
        .cart-icon {
            position: relative;
            display: inline-block;
            padding: 10px 20px;
            background-color: #e67e22;
            color: white;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
        }
        .cart-count {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #d35400;
            color: white;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .user-avatar {
            width: 50px;
            height: 50px;
            background-color: #e67e22;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
        }
        .user-name {
            font-family: 'Tajawal', sans-serif;
            color: #e67e22;
            font-size: 1rem;
        }
        
        /* ========== PRODUCT GRID ========== */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }
        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(230, 126, 34, 0.2);
            transition: 0.3s;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(230, 126, 34, 0.3);
        }
        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background-color: #f0f0f0;
        }
        .product-info {
            padding: 20px;
        }
        .product-name {
            font-family: 'Source Serif Pro', sans-serif;
            font-size: 1.3rem;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .product-price {
            font-family: 'Tilt Neon', sans-serif;
            font-size: 1.5rem;
            color: #e67e22;
            font-weight: bold;
            margin-bottom: 15px;
        }
        .product-stock {
            font-size: 0.9rem;
            color: #7f8c8d;
            margin-bottom: 15px;
        }
        .btn-view {
            display: block;
            width: 100%;
            padding: 12px;
            background-color: #e67e22;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 10px;
            transition: 0.3s;
            border: none;
            cursor: pointer;
            font-family: 'Tajawal', sans-serif;
            font-size: 1rem;
        }
        .btn-view:hover { background-color: #d35400; }
        .btn-cart {
            display: block;
            width: 100%;
            padding: 12px;
            background-color: #2c3e50;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 8px;
            transition: 0.3s;
            border: none;
            cursor: pointer;
            font-family: 'Tajawal', sans-serif;
            font-size: 1rem;
        }
        .btn-cart:hover { background-color: #34495e; }
        .category-filter {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        .category-btn {
            padding: 10px 20px;
            background-color: white;
            border: 2px solid #e67e22;
            color: #e67e22;
            border-radius: 25px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }
        .category-btn:hover, .category-btn.active {
            background-color: #e67e22;
            color: white;
        }
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        .alert-success { background-color: #ddffdd; color: #4f8a10; border: 1px solid #4f8a10; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="user-title">User Panel</div>
        </div>
        <div class="dashboard-menu">
            <h3>Shopping</h3>
        </div>
        <div class="menu-section">
            <div class="menu-title">Menu</div>
            <div class="menu-item">
                <a href="user_dashboard.php" class="menu-link active">
                    <span>🏠 Dashboard</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="user_cart.php" class="menu-link">
                    <span>🛒 Keranjang</span>
                    <span class="cart-count" style="position:relative;top:0;right:0;width:20px;height:20px;font-size:0.7rem;"><?php echo $cart_count; ?></span>
                </a>
            </div>
            <div class="menu-item">
                <a href="user_transaksi.php" class="menu-link">
                    <span>📋 Riwayat Transaksi</span>
                </a>
            </div>
        </div>
        <a href="../Auth/logout.php" class="logout-btn">🚪 Logout</a>
    </div>

    <div class="main-content">
        <div class="header-bar">
            <h1 class="welcome-title">🛍️ Selamat Datang, <?php echo htmlspecialchars($_SESSION['username']); ?>!</h1>
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
                <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
            </div>
        </div>

        <?php if(isset($_GET['added'])): ?>
            <div class="alert alert-success">✅ Produk berhasil ditambahkan ke keranjang!</div>
        <?php endif; ?>

        <h2 style="font-family: 'Source Serif Pro', sans-serif; color: #e67e22; margin-bottom: 20px;">📂 Kategori</h2>
        <div class="category-filter">
            <a href="user_dashboard.php" class="category-btn active">Semua</a>
            <?php while($cat = mysqli_fetch_assoc($categories)): ?>
                <a href="user_dashboard.php?category=<?php echo $cat['id']; ?>" class="category-btn"><?php echo htmlspecialchars($cat['name']); ?></a>
            <?php endwhile; ?>
        </div>

        <h2 style="font-family: 'Source Serif Pro', sans-serif; color: #e67e22; margin-bottom: 20px;">🛒 Produk Tersedia</h2>
        
        <div class="products-grid">
            <?php if(mysqli_num_rows($products) > 0): ?>
                <?php while($row = mysqli_fetch_assoc($products)): ?>
                <div class="product-card">
                    <?php if($row['image']): ?>
                        <img src="../uploads/<?php echo $row['image']; ?>" class="product-image" alt="<?php echo htmlspecialchars($row['name']); ?>">
                    <?php else: ?>
                        <div class="product-image" style="display:flex;align-items:center;justify-content:center;background:#ddd;color:#666;">No Image</div>
                    <?php endif; ?>
                    <div class="product-info">
                        <h3 class="product-name"><?php echo htmlspecialchars($row['name']); ?></h3>
                        <div class="product-price">Rp <?php echo number_format($row['price'], 0, ',', '.'); ?></div>
                        <div class="product-stock">📦 Stok: <?php echo $row['stock']; ?></div>
                        <a href="user_produk_detail.php?id=<?php echo $row['id']; ?>" class="btn-view">👁️ Lihat Detail</a>
                        <form method="POST" action="">
                            <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" name="add_to_cart" class="btn-cart">🛒 + Keranjang</button>
                        </form>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 50px; color: #666;">
                    <h3>😔 Belum ada produk tersedia</h3>
                    <p>Silakan kembali nanti untuk melihat produk baru!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Auto hide alert after 3 seconds
        setTimeout(function() {
            const alert = document.querySelector('.alert');
            if (alert) alert.style.display = 'none';
        }, 3000);
    </script>
</body>
</html>