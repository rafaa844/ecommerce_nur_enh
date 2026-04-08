<?php
// --- SESSION PROTECTION & DATABASE CONNECTION ---
session_start();
require_once '../config.php';

// Cek apakah user sudah login dan role-nya admin
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../Auth/login.php");
    exit;
}

// --- AMBIL DATA STATISTIK DENGAN ERROR HANDLING ---
$total_users = 0;
$total_petugas = 0;
$total_produk = 0;
$total_transaksi = 0;
$last_backup = 'Belum ada backup';

// Total Users
$query_users = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='user'");
if ($query_users) {
    $row = mysqli_fetch_assoc($query_users);
    $total_users = $row['count'] ?? 0;
}

// Total Petugas
$query_petugas = mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='petugas'");
if ($query_petugas) {
    $row = mysqli_fetch_assoc($query_petugas);
    $total_petugas = $row['count'] ?? 0;
}

// Total Produk (cek tabel dulu)
$check_products = mysqli_query($conn, "SHOW TABLES LIKE 'products'");
if ($check_products && mysqli_num_rows($check_products) > 0) {
    $query_produk = mysqli_query($conn, "SELECT COUNT(*) as count FROM products");
    if ($query_produk) {
        $row = mysqli_fetch_assoc($query_produk);
        $total_produk = $row['count'] ?? 0;
    }
}

// Total Transaksi (cek tabel dulu)
$check_transactions = mysqli_query($conn, "SHOW TABLES LIKE 'transactions'");
if ($check_transactions && mysqli_num_rows($check_transactions) > 0) {
    $query_transaksi = mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions");
    if ($query_transaksi) {
        $row = mysqli_fetch_assoc($query_transaksi);
        $total_transaksi = $row['count'] ?? 0;
    }
}

// Last Backup (cek tabel settings dulu)
$check_settings = mysqli_query($conn, "SHOW TABLES LIKE 'settings'");
if ($check_settings && mysqli_num_rows($check_settings) > 0) {
    // Gunakan backticks untuk reserved word 'key'
    $query_backup = mysqli_query($conn, "SELECT value FROM settings WHERE `key`='last_backup'");
    if ($query_backup && mysqli_num_rows($query_backup) > 0) {
        $row = mysqli_fetch_assoc($query_backup);
        $last_backup = $row['value'] ?? 'Belum ada backup';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Dashboard - E-Commerce</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Spinnaker:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Serif+Pro:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tilt+Warp:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tilt+Neon:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Scheherazade:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tauri:wght@400&display=swap" />
    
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

        /* ========== SIDEBAR ========== */
        .sidebar {
            width: 350px;
            background-color: #252525;
            height: 100vh;
            overflow-y: auto;
            position: relative;
            flex-shrink: 0;
        }

        .sidebar-header {
            padding: 30px 20px;
            border-bottom: 1px solid #444;
        }

        .admin-title {
            font-family: 'Spinnaker', sans-serif;
            font-size: 2.5rem;
            color: #fffbfb;
            letter-spacing: 3px;
        }

        .dashboard-menu {
            background: linear-gradient(135deg, #484747 0%, #3a3939 100%);
            padding: 20px;
            margin: 20px;
            border-radius: 10px;
        }

        .dashboard-menu h3 {
            font-family: 'Source Serif Pro', sans-serif;
            font-size: 2rem;
            color: #fff5f5;
            letter-spacing: 3px;
        }

        .menu-section {
            padding: 15px 20px;
        }

        .menu-title {
            font-family: 'Spinnaker', sans-serif;
            font-size: 1.8rem;
            color: #fffbfb;
            letter-spacing: 2px;
            margin-bottom: 15px;
        }

        .menu-item {
            margin-bottom: 10px;
        }

        .menu-link {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: #fffbfb;
            text-decoration: none;
            font-family: 'Tajawal', sans-serif;
            font-size: 1rem;
            border-radius: 8px;
            transition: 0.3s;
            cursor: pointer;
            justify-content: space-between;
        }

        .menu-link:hover {
            background-color: #484747;
        }

        .menu-link.active {
            background-color: #d75d5d;
        }

        .dropdown-content {
            display: none;
            padding-left: 20px;
            margin-top: 5px;
        }

        .dropdown-content.show {
            display: block;
        }

        .dropdown-item {
            padding: 8px 15px;
            color: #ccc;
            text-decoration: none;
            font-size: 0.9rem;
            display: block;
            border-radius: 5px;
            transition: 0.3s;
        }

        .dropdown-item:hover {
            color: #fff;
            background-color: #3a3939;
        }

        .arrow {
            transition: 0.3s;
        }

        .arrow.rotate {
            transform: rotate(180deg);
        }

        .logout-btn {
            position: absolute;
            bottom: 30px;
            left: 20px;
            right: 20px;
            padding: 15px;
            background-color: #d75d5d;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 10px;
            font-family: 'Tajawal', sans-serif;
            font-size: 1.2rem;
            transition: 0.3s;
        }

        .logout-btn:hover {
            background-color: #c0392b;
        }

        /* ========== MAIN CONTENT ========== */
        .main-content {
            flex: 1;
            padding: 30px 50px;
            overflow-y: auto;
            background-color: #ffffff;
        }

        .welcome-section {
            margin-bottom: 40px;
        }

        .welcome-title {
            font-family: 'Tilt Warp', sans-serif;
            font-size: 2.5rem;
            color: #252525;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }

        .welcome-line {
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, #252525 0%, #d75d5d 100%);
            border-radius: 2px;
        }

        /* ========== STATS CARDS ========== */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: linear-gradient(135deg, #d9d9d9 0%, #c8c8c8 100%);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background-color: #252525;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
            font-size: 1.5rem;
        }

        .stat-label {
            font-family: 'Tilt Neon', sans-serif;
            font-size: 1.2rem;
            color: #191818;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .stat-value {
            font-family: 'Tilt Neon', sans-serif;
            font-size: 2.5rem;
            color: #000000;
            letter-spacing: 2px;
            font-weight: bold;
        }

        /* ========== INFO SECTION ========== */
        .info-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
        }

        .info-card {
            background-color: #f5f5f5;
            border-radius: 15px;
            padding: 25px;
            border-left: 5px solid #d75d5d;
        }

        .info-title {
            font-family: 'Source Serif Pro', sans-serif;
            font-size: 1.8rem;
            color: #000000;
            margin-bottom: 15px;
        }

        .info-text {
            font-family: 'Tauri', sans-serif;
            font-size: 1rem;
            color: #333;
            line-height: 1.6;
        }

        .backup-info {
            font-family: 'Scheherazade', sans-serif;
            font-size: 1.5rem;
            color: #000000;
            padding: 15px 20px;
            background-color: rgba(185, 161, 161, 0.26);
            border-radius: 10px;
            margin-bottom: 25px;
        }

        /* ========== USER INFO ========== */
        .user-info {
            position: absolute;
            top: 20px;
            right: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            background-color: #d75d5d;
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
            color: #252525;
            font-size: 1rem;
        }
    </style>
</head>
<body>

    <!-- ========== SIDEBAR ========== -->
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="admin-title">Admin Panel</div>
        </div>

        <div class="dashboard-menu">
            <h3>Dashboard</h3>
        </div>

        <div class="menu-section">
            <div class="menu-title">Menu</div>

            <!-- Kelola Data User -->
            <div class="menu-item">
                <a href="admin_users.php" class="menu-link">
                    <span>👤 Kelola Data User</span>
                </a>
            </div>

            <!-- Kelola Data Petugas -->
            <div class="menu-item">
                <a href="admin_petugas.php" class="menu-link">
                    <span>👨‍ Kelola Data Petugas</span>
                </a>
            </div>

            <!-- Kelola Data Transaksi -->
            <div class="menu-item">
                <a href="admin_transaksi.php" class="menu-link">
                    <span>📦 Kelola Data Transaksi</span>
                </a>
            </div>

            <!-- Kelola Kategori -->
            <div class="menu-item">
                <a href="admin_kategori.php" class="menu-link">
                    <span>📂 Kelola Kategori</span>
                </a>
            </div>

            <!-- Kelola Data Produk (Dropdown) -->
            <div class="menu-item">
                <div class="menu-link" onclick="toggleDropdown('produk-dropdown', this)">
                    <span>🛒 Kelola Data Produk</span>
                    <span class="arrow">▼</span>
                </div>
                <div class="dropdown-content" id="produk-dropdown">
                    <a href="admin_produk.php" class="dropdown-item">• Kelola Produk</a>
                    <a href="admin_produk_edit.php" class="dropdown-item">• Ubah Produk</a>
                    <a href="admin_produk_tambah.php" class="dropdown-item">• Tambah Produk</a>
                </div>
            </div>

            <!-- Laporan (Dropdown) -->
            <div class="menu-item">
                <div class="menu-link" onclick="toggleDropdown('laporan-dropdown', this)">
                    <span>📊 Laporan</span>
                    <span class="arrow">▼</span>
                </div>
                <div class="dropdown-content" id="laporan-dropdown">
                    <a href="admin_laporan_stok.php" class="dropdown-item">• Laporan Stok</a>
                    <a href="admin_laporan_transaksi.php" class="dropdown-item">• Laporan Transaksi</a>
                    <a href="admin_laporan_penjualan.php" class="dropdown-item">• Laporan Penjualan</a>
                </div>
            </div>

            <!-- Backup & Restore -->
            <div class="menu-item">
                <a href="admin_backup.php" class="menu-link">
                    <span>💾 Backup & Restore Data</span>
                </a>
            </div>
        </div>

        <a href="../Auth/logout.php" class="logout-btn">🚪 Logout</a>
    </div>

    <!-- ========== MAIN CONTENT ========== -->
    <div class="main-content">
        
        <!-- User Info -->
        <div class="user-info">
            <div class="user-name">
                <?php echo htmlspecialchars($_SESSION['username']); ?>
            </div>
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
            </div>
        </div>

        <!-- Welcome Section -->
        <div class="welcome-section">
            <h1 class="welcome-title">WELCOME TO ADMIN</h1>
            <div class="welcome-line"></div>
        </div>

        <!-- Backup Info -->
        <div class="backup-info">
            🕐 Backup Terakhir: <?php echo $last_backup; ?>
        </div>

        <!-- Stats Cards -->
        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-label">Total User</div>
                <div class="stat-value"><?php echo number_format($total_users); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-label">Total Produk</div>
                <div class="stat-value"><?php echo number_format($total_produk); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">💳</div>
                <div class="stat-label">Total Payment</div>
                <div class="stat-value"><?php echo number_format($total_transaksi); ?></div>
            </div>

            <div class="stat-card">
                <div class="stat-icon">👨‍💼</div>
                <div class="stat-label">Total Petugas</div>
                <div class="stat-value"><?php echo number_format($total_petugas); ?></div>
            </div>
        </div>

        <!-- Info Section -->
        <div class="info-section">
            <div class="info-card">
                <h3 class="info-title">📋 100 Orders</h3>
                <p class="info-text">100 orders cultivating confirmation. Semua pesanan sedang diproses dengan baik.</p>
            </div>

            <div class="info-card">
                <h3 class="info-title">👥 25 Customers</h3>
                <p class="info-text">25 customers cultivating confirmation. Pelanggan aktif bulan ini.</p>
            </div>
        </div>
    </div>

    <!-- ========== JAVASCRIPT FOR DROPDOWN ========== -->
    <script>
        function toggleDropdown(dropdownId, element) {
            const dropdown = document.getElementById(dropdownId);
            const arrow = element.querySelector('.arrow');
            
            dropdown.classList.toggle('show');
            arrow.classList.toggle('rotate');
        }
    </script>

</body>
</html>