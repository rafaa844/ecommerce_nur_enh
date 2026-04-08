<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'user') {
    header("Location: ../Auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get Cart Items
$cart_items = mysqli_query($conn, "
    SELECT c.*, p.name, p.price, p.stock 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id='$user_id'
");

if (mysqli_num_rows($cart_items) == 0) {
    header("Location: user_cart.php");
    exit;
}

$cart_items_array = [];
$total = 0;
$item_count = 0;

while($item = mysqli_fetch_assoc($cart_items)) {
    $total += $item['price'] * $item['quantity'];
    $item_count += $item['quantity'];
    $cart_items_array[] = $item;
}

$shipping = 15000;
$grand_total = $total + $shipping;

// HANDLE CHECKOUT
if (isset($_POST['checkout'])) {
    $payment_method = mysqli_real_escape_string($conn, $_POST['payment_method']);
    $shipping_address = mysqli_real_escape_string($conn, $_POST['shipping_address']);
    $phone = mysqli_real_escape_string($conn, $_POST['phone']);
    $no_rekening = isset($_POST['no_rekening']) ? mysqli_real_escape_string($conn, $_POST['no_rekening']) : NULL;

    if ($payment_method == "transfer_bank" && empty($no_rekening)) {
        echo "<script>alert('Nomor rekening wajib diisi untuk Transfer Bank!');</script>";
    } else {

        $insert_transaction = mysqli_query($conn, "INSERT INTO transactions 
        (user_id, total_amount, payment_method, shipping_address, phone, no_rekening, status) 
        VALUES 
        ('$user_id', '$grand_total', '$payment_method', '$shipping_address', '$phone', '$no_rekening', 'pending')");

        if ($insert_transaction) {
            $transaction_id = mysqli_insert_id($conn);
            
            foreach($cart_items_array as $item) {
                mysqli_query($conn, "INSERT INTO order_items 
                (transaction_id, product_id, quantity, price) 
                VALUES 
                ('$transaction_id', '".$item['product_id']."', '".$item['quantity']."', '".$item['price']."')");
                
                mysqli_query($conn, "UPDATE products 
                SET stock=stock-".$item['quantity']." 
                WHERE id='".$item['product_id']."'");
            }
            
            mysqli_query($conn, "DELETE FROM cart WHERE user_id='$user_id'");
            
            header("Location: user_transaksi.php?success=1");
            exit;
        } else {
            echo "Error: " . mysqli_error($conn);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Checkout - User</title>

<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Spinnaker:wght@400&display=swap" />
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Serif+Pro:wght@400&display=swap" />
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tilt+Warp:wght@400&display=swap" />
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400&display=swap" />

<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: 'Tajawal', sans-serif;
    height: 100vh;
    display: flex;
    background-color: #ffffff;
}

.sidebar {
    width: 300px;
    background-color: #e67e22;
    height: 100vh;
}

.sidebar-header {
    padding: 30px 20px;
}

.user-title {
    font-family: 'Spinnaker', sans-serif;
    font-size: 2.5rem;
    color: #ffffff;
}

.menu-section {
    padding: 20px;
}

.menu-link {
    display: block;
    padding: 10px;
    color: #fff;
    text-decoration: none;
}

.main-content {
    flex: 1;
    padding: 30px 50px;
    background-color: #f9f9f9;
}

.page-title {
    font-family: 'Tilt Warp', sans-serif;
    font-size: 2.5rem;
    color: #e67e22;
    margin-bottom: 30px;
}

.checkout-container {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
}

.checkout-form, .order-summary {
    background: white;
    border-radius: 15px;
    padding: 30px;
}

.form-group {
    margin-bottom: 25px;
}

.form-group label {
    display: block;
    margin-bottom: 10px;
    font-weight: bold;
}

.form-group input, textarea {
    width: 100%;
    padding: 15px;
    border-radius: 10px;
    border: 1px solid #ddd;
}

.payment-methods {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.payment-option {
    padding: 20px;
    border: 2px solid #ddd;
    border-radius: 10px;
    cursor: pointer;
    text-align: center;
}

.payment-option.selected {
    border-color: #e67e22;
    background-color: #fff5e6;
}

.btn-checkout {
    width: 100%;
    padding: 15px;
    background-color: #e67e22;
    color: white;
    border: none;
    border-radius: 10px;
    font-size: 1.2rem;
}

.btn-cancel {
    display: block;
    width: 100%;
    padding: 15px;
    background-color: #95a5a6;
    color: white;
    text-align: center;
    border-radius: 10px;
    margin-top: 10px;
}

.summary-item {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
}

.summary-total {
    font-weight: bold;
    color: #e67e22;
}
</style>
</head>

<body>

<div class="sidebar">
    <div class="sidebar-header">
        <div class="user-title">User Panel</div>
    </div>
</div>

<div class="main-content">
<h1 class="page-title">💳 Checkout</h1>

<div class="checkout-container">

<div class="checkout-form">
<form method="POST">

<h3>📦 Informasi Pengiriman</h3>

<div class="form-group">
<label>Nomor Telepon</label>
<input type="text" name="phone" required>
</div>

<div class="form-group">
<label>Alamat Lengkap</label>
<textarea name="shipping_address" required></textarea>
</div>

<h3>💰 Metode Pembayaran</h3>

<div class="payment-methods">
<label class="payment-option">
<input type="radio" name="payment_method" value="transfer_bank" required>
🏦 Transfer Bank
</label>

<label class="payment-option">
<input type="radio" name="payment_method" value="cod">
💵 COD
</label>
</div>

<!-- 🔥 TAMBAHAN -->
<div class="form-group" id="rekeningField" style="display:none;">
<label>Nomor Rekening</label>
<input type="text" name="no_rekening">
</div>

<button type="submit" name="checkout" class="btn-checkout">✅ Konfirmasi Pesanan</button>
<a href="user_cart.php" class="btn-cancel">❌ Batal</a>

</form>
</div>

<div class="order-summary">
<h3>📊 Ringkasan</h3>

<div class="summary-item">
<span>Total Produk</span>
<span>Rp <?php echo number_format($total,0,',','.'); ?></span>
</div>

<div class="summary-item">
<span>Ongkir</span>
<span>Rp 15.000</span>
</div>

<div class="summary-item summary-total">
<span>Total</span>
<span>Rp <?php echo number_format($grand_total,0,',','.'); ?></span>
</div>

</div>

</div>
</div>

<script>
document.querySelectorAll('.payment-option').forEach(option => {
    option.addEventListener('click', function() {
        document.querySelectorAll('.payment-option').forEach(o => o.classList.remove('selected'));
        this.classList.add('selected');
        this.querySelector('input').checked = true;

        let metode = this.querySelector('input').value;
        let rekening = document.getElementById('rekeningField');

        rekening.style.display = (metode === 'transfer_bank') ? 'block' : 'none';
    });
});
</script>

</body>
</html>