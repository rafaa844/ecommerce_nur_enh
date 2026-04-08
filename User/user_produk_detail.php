<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'user') {
    header("Location: ../Auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle Add to Cart
if (isset($_POST['add_to_cart'])) {
    $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
    $quantity = mysqli_real_escape_string($conn, $_POST['quantity']);
    
    $check = mysqli_query($conn, "SELECT * FROM cart WHERE user_id='$user_id' AND product_id='$product_id'");
    
    if (mysqli_num_rows($check) > 0) {
        mysqli_query($conn, "UPDATE cart SET quantity=quantity+$quantity WHERE user_id='$user_id' AND product_id='$product_id'");
    } else {
        mysqli_query($conn, "INSERT INTO cart (user_id, product_id, quantity) VALUES ('$user_id', '$product_id', '$quantity')");
    }
    
    header("Location: user_produk_detail.php?id=$product_id&added=1");
    exit;
}

// Get Product Detail
if (isset($_GET['id'])) {
    $product_id = mysqli_real_escape_string($conn, $_GET['id']);
    $product = mysqli_fetch_assoc(mysqli_query($conn, "
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id='$product_id'
    "));
} else {
    header("Location: user_dashboard.php");
    exit;
}

// Get Cart Count
$cart_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM cart WHERE user_id='$user_id'"))['count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Detail Produk - User</title>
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
        .sidebar {
            width: 300px;
            background-color: #e67e22;
            height: 100vh;
            overflow-y: auto;
            position: relative;
            flex-shrink: 0;
        }
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid #f39c12; }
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
        .main-content {
            flex: 1;
            padding: 30px 50px;
            overflow-y: auto;
            background-color: #f9f9f9;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #e67e22;
            text-decoration: none;
            font-weight: bold;
        }
        .product-detail {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 50px;
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 4px 15px rgba(230, 126, 34, 0.2);
        }
        .product-image-large {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 15px;
            background: #f0f0f0;
        }
        .product-info h1 {
            font-family: 'Source Serif Pro', sans-serif;
            font-size: 2.5rem;
            color: #2c3e50;
            margin-bottom: 15px;
        }
        .product-price {
            font-family: 'Tilt Neon', sans-serif;
            font-size: 2.5rem;
            color: #e67e22;
            font-weight: bold;
            margin-bottom: 20px;
        }
        .product-description {
            color: #7f8c8d;
            line-height: 1.8;
            margin-bottom: 30px;
        }
        .product-meta {
            display: flex;
            gap: 30px;
            margin-bottom: 30px;
            padding: 20px;
            background: #fff5e6;
            border-radius: 10px;
        }
        .meta-item {
            display: flex;
            flex-direction: column;
        }
        .meta-label {
            font-size: 0.9rem;
            color: #7f8c8d;
        }
        .meta-value {
            font-weight: bold;
            color: #2c3e50;
        }
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }
        .quantity-selector input {
            width: 80px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 10px;
            text-align: center;
            font-size: 1.2rem;
            font-family: 'Tajawal', sans-serif;
        }
        .btn-add-cart {
            display: block;
            width: 100%;
            padding: 15px;
            background-color: #e67e22;
            color: white;
            text-align: center;
            border: none;
            border-radius: 10px;
            font-family: 'Tajawal', sans-serif;
            font-size: 1.2rem;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
            margin-bottom: 10px;
        }
        .btn-add-cart:hover { background-color: #d35400; }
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
                <a href="user_dashboard.php" class="menu-link">
                    <span>🏠 Dashboard</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="user_cart.php" class="menu-link">
                    <span>🛒 Keranjang</span>
                    <span style="background:#d35400;padding:2px 8px;border-radius:10px;font-size:0.8rem;"><?php echo $cart_count; ?></span>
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
        <a href="user_dashboard.php" class="back-link">← Kembali ke Dashboard</a>

        <?php if(isset($_GET['added'])): ?>
            <div class="alert alert-success">✅ Produk berhasil ditambahkan ke keranjang!</div>
        <?php endif; ?>

        <div class="product-detail">
            <div>
                <?php if($product['image']): ?>
                    <img src="../uploads/<?php echo $product['image']; ?>" class="product-image-large" alt="<?php echo htmlspecialchars($product['name']); ?>">
                <?php else: ?>
                    <div class="product-image-large" style="display:flex;align-items:center;justify-content:center;background:#ddd;color:#666;">No Image</div>
                <?php endif; ?>
            </div>

            <div class="product-info">
                <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                <div class="product-price">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></div>
                
                <div class="product-meta">
                    <div class="meta-item">
                        <span class="meta-label">📦 Stok</span>
                        <span class="meta-value"><?php echo $product['stock']; ?> unit</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">📂 Kategori</span>
                        <span class="meta-value"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">📅 Ditambahkan</span>
                        <span class="meta-value"><?php echo date('d M Y', strtotime($product['created_at'])); ?></span>
                    </div>
                </div>

                <h3 style="font-family: 'Source Serif Pro', sans-serif; color: #2c3e50; margin-bottom: 15px;">📝 Deskripsi Produk</h3>
                <p class="product-description"><?php echo nl2br(htmlspecialchars($product['description'] ?? 'Tidak ada deskripsi')); ?></p>

                <form method="POST" action="">
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    <div class="quantity-selector">
                        <label style="font-weight: bold;">Jumlah:</label>
                        <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['stock']; ?>">
                    </div>
                    <button type="submit" name="add_to_cart" class="btn-add-cart">🛒 Tambahkan ke Keranjang</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        setTimeout(function() {
            const alert = document.querySelector('.alert');
            if (alert) alert.style.display = 'none';
        }, 3000);
    </script>
</body>
</html>