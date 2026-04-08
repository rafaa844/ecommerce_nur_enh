<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'user') {
    header("Location: ../Auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get User Transactions
$transactions = mysqli_query($conn, "
    SELECT * FROM transactions 
    WHERE user_id='$user_id' 
    ORDER BY created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Riwayat Transaksi - User</title>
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
        .transaction-list {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .transaction-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(230, 126, 34, 0.2);
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr;
            gap: 20px;
            align-items: center;
        }
        .transaction-info h3 {
            font-family: 'Source Serif Pro', sans-serif;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        .transaction-info p {
            color: #7f8c8d;
            font-size: 0.9rem;
        }
        .transaction-amount {
            font-family: 'Tilt Neon', sans-serif;
            font-size: 1.5rem;
            color: #e67e22;
            font-weight: bold;
        }
        .badge {
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
            display: inline-block;
        }
        .badge-pending { background-color: #f39c12; color: white; }
        .badge-paid { background-color: #3498db; color: white; }
        .badge-shipped { background-color: #9b59b6; color: white; }
        .badge-completed { background-color: #27ae60; color: white; }
        .empty-state {
            text-align: center;
            padding: 50px;
            color: #666;
        }
        .empty-state a {
            color: #e67e22;
            text-decoration: none;
            font-weight: bold;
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
                <a href="user_dashboard.php" class="menu-link">
                    <span>🏠 Dashboard</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="user_cart.php" class="menu-link">
                    <span>🛒 Keranjang</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="user_transaksi.php" class="menu-link active">
                    <span>📋 Riwayat Transaksi</span>
                </a>
            </div>
        </div>
        <a href="../Auth/logout.php" class="logout-btn">🚪 Logout</a>
    </div>

    <div class="main-content">
        <h1 class="page-title">📋 Riwayat Transaksi</h1>

        <?php if(isset($_GET['success'])): ?>
            <div class="alert alert-success">✅ Pesanan berhasil dibuat! Silakan lakukan pembayaran.</div>
        <?php endif; ?>

        <?php if(mysqli_num_rows($transactions) > 0): ?>
        <div class="transaction-list">
            <?php while($row = mysqli_fetch_assoc($transactions)): ?>
            <div class="transaction-card">
                <div class="transaction-info">
                    <h3>📦 Order #<?php echo $row['id']; ?></h3>
                    <p>📅 <?php echo date('d M Y H:i', strtotime($row['created_at'])); ?></p>
                </div>
                <div class="transaction-amount">
                    Rp <?php echo number_format($row['total_amount'], 0, ',', '.'); ?>
                </div>
                <div>
                    <span class="badge badge-<?php echo $row['status']; ?>">
                        <?php 
                            if ($row['status'] === 'pending') {
                                echo 'PROSES';
                            } else {
                                echo strtoupper($row['status']);
                            }
                        ?>
                    </span>
                </div>
                <div>
                    <span>💳 <?php echo str_replace('_', ' ', ucfirst($row['payment_method'])); ?></span>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <h2>📭 Belum Ada Transaksi</h2>
            <p style="margin: 20px 0;">Mulai belanja untuk melihat riwayat transaksi Anda!</p>
            <a href="user_dashboard.php" style="display: inline-block; padding: 15px 30px; background: #e67e22; color: white; border-radius: 10px; text-decoration: none;">🛍️ Belanja Sekarang</a>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>