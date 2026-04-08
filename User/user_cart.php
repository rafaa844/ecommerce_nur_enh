<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'user') {
    header("Location: ../Auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle Remove from Cart
if (isset($_GET['remove'])) {
    $cart_id = mysqli_real_escape_string($conn, $_GET['remove']);
    mysqli_query($conn, "DELETE FROM cart WHERE id='$cart_id' AND user_id='$user_id'");
    header("Location: user_cart.php");
    exit;
}

// Handle Update Quantity
if (isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $cart_id => $qty) {
        $cart_id = mysqli_real_escape_string($conn, $cart_id);
        $qty = mysqli_real_escape_string($conn, $qty);
        if ($qty > 0) {
            mysqli_query($conn, "UPDATE cart SET quantity='$qty' WHERE id='$cart_id' AND user_id='$user_id'");
        }
    }
    header("Location: user_cart.php");
    exit;
}

// Get Cart Items
$cart_items = mysqli_query($conn, "
    SELECT c.*, p.name, p.price, p.image, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id='$user_id'
");

// Calculate Total - PERBAIKAN: Hapus mysqli_data_seek dari dalam loop
$total = 0;
$cart_items_array = []; // Simpan ke array agar bisa dipakai berkali-kali
while($item = mysqli_fetch_assoc($cart_items)) {
    $total += $item['price'] * $item['quantity'];
    $cart_items_array[] = $item; // Simpan ke array
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Keranjang - User</title>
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
        .page-title {
            font-family: 'Tilt Warp', sans-serif;
            font-size: 2.5rem;
            color: #e67e22;
            letter-spacing: 2px;
            margin-bottom: 30px;
        }
        .cart-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }
        .cart-items {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(230, 126, 34, 0.2);
        }
        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto auto;
            gap: 20px;
            padding: 20px 0;
            border-bottom: 1px solid #eee;
            align-items: center;
        }
        .cart-item:last-child { border-bottom: none; }
        .item-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
            background: #f0f0f0;
        }
        .item-name {
            font-family: 'Source Serif Pro', sans-serif;
            font-size: 1.2rem;
            color: #2c3e50;
        }
        .item-price {
            font-family: 'Tilt Neon', sans-serif;
            font-size: 1.1rem;
            color: #e67e22;
            font-weight: bold;
        }
        .item-quantity {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .item-quantity input {
            width: 60px;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-align: center;
            font-family: 'Tajawal', sans-serif;
        }
        .btn-remove {
            padding: 8px 15px;
            background-color: #e74c3c;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            font-family: 'Tajawal', sans-serif;
        }
        .cart-summary {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(230, 126, 34, 0.2);
            height: fit-content;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
            font-size: 1.1rem;
        }
        .summary-total {
            font-size: 1.5rem;
            font-weight: bold;
            color: #e67e22;
            border-bottom: none;
        }
        .btn-checkout {
            display: block;
            width: 100%;
            padding: 15px;
            background-color: #e67e22;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 10px;
            font-family: 'Tajawal', sans-serif;
            font-size: 1.2rem;
            font-weight: bold;
            margin-top: 20px;
            transition: 0.3s;
            border: none;
            cursor: pointer;
        }
        .btn-checkout:hover { background-color: #d35400; }
        .btn-update {
            padding: 10px 20px;
            background-color: #2c3e50;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-family: 'Tajawal', sans-serif;
            margin-top: 20px;
        }
        .empty-cart {
            text-align: center;
            padding: 50px;
            color: #666;
        }
        .empty-cart a {
            color: #e67e22;
            text-decoration: none;
            font-weight: bold;
        }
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
                <a href="user_cart.php" class="menu-link active">
                    <span>🛒 Keranjang</span>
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
        <h1 class="page-title">🛒 Keranjang Belanja</h1>

        <?php if(count($cart_items_array) > 0): ?>
        <div class="cart-container">
            <div class="cart-items">
                <form method="POST" action="">
                    <?php foreach($cart_items_array as $item): ?>
                    <div class="cart-item">
                        <?php if($item['image']): ?>
                            <img src="../uploads/<?php echo $item['image']; ?>" class="item-image" alt="<?php echo htmlspecialchars($item['name']); ?>">
                        <?php else: ?>
                            <div class="item-image" style="display:flex;align-items:center;justify-content:center;background:#ddd;">No Img</div>
                        <?php endif; ?>
                        <div>
                            <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                            <div class="item-price">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></div>
                        </div>
                        <div class="item-quantity">
                            <label>Qty:</label>
                            <input type="number" name="quantity[<?php echo $item['id']; ?>]" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock']; ?>">
                        </div>
                        <a href="user_cart.php?remove=<?php echo $item['id']; ?>" class="btn-remove" onclick="return confirm('Hapus dari keranjang?')">🗑️ Hapus</a>
                    </div>
                    <?php endforeach; ?>
                    <button type="submit" name="update_cart" class="btn-update">🔄 Update Keranjang</button>
                </form>
            </div>

            <div class="cart-summary">
                <h3 style="font-family: 'Source Serif Pro', sans-serif; color: #e67e22; margin-bottom: 20px;">📊 Ringkasan</h3>
                <!-- PERBAIKAN: Gunakan $total yang sudah dihitung di atas, tidak perlu loop lagi -->
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                </div>
                <div class="summary-row">
                    <span>Ongkos Kirim</span>
                    <span>Rp 15.000</span>
                </div>
                <div class="summary-row summary-total">
                    <span>Total</span>
                    <span>Rp <?php echo number_format($total + 15000, 0, ',', '.'); ?></span>
                </div>
                <a href="user_checkout.php" class="btn-checkout">💳 Checkout Sekarang</a>
            </div>
        </div>
        <?php else: ?>
        <div class="empty-cart">
            <h2>🛒 Keranjang Anda Kosong</h2>
            <p style="margin: 20px 0;">Mulai belanja sekarang untuk menambahkan produk!</p>
            <a href="user_dashboard.php" style="display: inline-block; padding: 15px 30px; background: #e67e22; color: white; border-radius: 10px; text-decoration: none;">🛍️ Belanja Sekarang</a>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>