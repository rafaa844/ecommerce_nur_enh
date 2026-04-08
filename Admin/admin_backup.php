<?php
session_start();
require_once '../config.php';

// Proteksi halaman admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../Auth/login.php");
    exit;
}

// Mengambil data untuk statistik (Contoh query asumsikan tabel sudah ada)
$total_user = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM users WHERE role='user'"));
$total_petugas = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM users WHERE role='petugas'"));
$total_produk = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM products"));
$total_payment = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM transactions"));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - E-Commerce</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Spinnaker&family=Tajawal:wght@400;700&display=swap">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Tajawal', sans-serif;
            display: flex;
            height: 100vh;
            background-color: #f4f4f4;
        }

        /* SIDEBAR */
        .sidebar {
            width: 300px;
            background-color: #222;
            color: white;
            display: flex;
            flex-direction: column;
            padding: 20px;
            position: relative;
        }
        .sidebar-header h2 {
            font-family: 'Spinnaker', sans-serif;
            font-size: 2rem;
            margin-bottom: 30px;
        }
        .dashboard-box {
            background-color: #444;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 30px;
            font-weight: bold;
            font-size: 1.2rem;
        }
        .menu-title {
            font-size: 1.5rem;
            margin-bottom: 15px;
        }
        .menu-item {
            margin-bottom: 10px;
        }
        .menu-link {
            text-decoration: none;
            color: #ccc;
            display: block;
            padding: 10px;
            transition: 0.3s;
        }
        .menu-link:hover {
            color: white;
            background-color: #333;
            border-radius: 5px;
        }

        /* TOMBOL LOGOUT DI BAWAH */
        .logout-btn {
            background-color: #d9534f;
            color: white;
            text-decoration: none;
            padding: 12px;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            margin-top: auto; /* Ini yang membuat tombol ke paling bawah */
            transition: 0.3s;
        }
        .logout-btn:hover {
            background-color: #c9302c;
        }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            padding: 40px;
            overflow-y: auto;
            position: relative;
        }
        .admin-info {
            position: absolute;
            top: 20px;
            right: 40px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .admin-avatar {
            width: 40px;
            height: 40px;
            background-color: #d9534f;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .welcome-text {
            font-size: 2.5rem;
            font-weight: bold;
            border-bottom: 3px solid #333;
            display: inline-block;
            margin-bottom: 30px;
        }
        .backup-info {
            background-color: #ece0db;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* STATS CARDS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        .stat-card {
            background-color: #d9d9d9;
            padding: 30px;
            border-radius: 15px;
            text-align: left;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .stat-card .icon {
            width: 50px;
            height: 50px;
            background-color: #444;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-bottom: 15px;
        }
        .stat-card h3 { font-size: 1.2rem; color: #333; margin-bottom: 10px; }
        .stat-card p { font-size: 2.5rem; font-weight: bold; color: #000; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-header">
            <h2>Admin Panel</h2>
        </div>
        
        <div class="dashboard-box">Dashboard</div>

        <div class="menu-title">Menu</div>
        <div class="menu-item">
            <a href="admin_users.php" class="menu-link">👤 Kelola Data User</a>
        </div>
        <div class="menu-item">
            <a href="admin_petugas.php" class="menu-link">🧔 Kelola Data Petugas</a>
        </div>
        <div class="menu-item">
            <a href="admin_transaksi.php" class="menu-link">📦 Kelola Data Transaksi</a>
        </div>
        <div class="menu-item">
            <a href="admin_kategori.php" class="menu-link">📂 Kelola Kategori</a>
        </div>
        <div class="menu-item">
            <a href="admin_produk.php" class="menu-link">🛒 Kelola Data Produk ▼</a>
        </div>
        <div class="menu-item">
            <a href="admin_backup.php" class="menu-link">💾 Backup & Restore Data</a>
        </div>

        <a href="../Auth/logout.php" class="logout-btn">📕 Logout</a>
    </div>

    <div class="main-content">
        <div class="admin-info">
            <span>Administrator</span>
            <div class="admin-avatar">A</div>
        </div>

        <h1 class="welcome-text">WELCOME TO ADMIN</h1>

        <div class="backup-info">
            <span>🕒</span>
            <span>Backup Terakhir: Belum ada backup</span>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">👥</div>
                <h3>Total User</h3>
                <p><?php echo $total_user; ?></p>
            </div>
            <div class="stat-card">
                <div class="icon">📦</div>
                <h3>Total Produk</h3>
                <p><?php echo $total_produk; ?></p>
            </div>
            <div class="stat-card">
                <div class="icon">💳</div>
                <h3>Total Payment</h3>
                <p><?php echo $total_payment; ?></p>
            </div>
            <div class="stat-card">
                <div class="icon">👨‍✈️</div>
                <h3>Total Petugas</h3>
                <p><?php echo $total_petugas; ?></p>
            </div>
        </div>
    </div>

</body>
</html>