<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'petugas') {
    header("Location: ../Auth/login.php");
    exit;
}

// Ambil data statistik dari database
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users WHERE role='user'"))['count'] ?? 0;
$total_produk = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM products"))['count'] ?? 0;
$total_transaksi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM transactions"))['count'] ?? 0;

// Get recent transactions
$recent_transactions = mysqli_query($conn, "SELECT * FROM transactions ORDER BY created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Dashboard Petugas - E-Commerce</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Spinnaker:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Serif+Pro:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tilt+Warp:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tilt+Neon:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tauri:wght@400&display=swap" />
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

        /* ========== SIDEBAR ========== */
        .sidebar {
            width: 350px;
            background-color: #1a5f7a;
            height: 100vh;
            position: relative;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }

        .sidebar-header {
            padding: 30px 20px;
            border-bottom: 1px solid #2d7a94;
        }

        .petugas-title {
            font-family: 'Spinnaker', sans-serif;
            font-size: 2.5rem;
            color: #ffffff;
            letter-spacing: 3px;
        }

        .dashboard-menu {
            background: linear-gradient(135deg, #2d7a94 0%, #1a5f7a 100%);
            padding: 20px;
            margin: 20px;
            border-radius: 10px;
        }

        .dashboard-menu h3 {
            font-family: 'Source Serif Pro', sans-serif;
            font-size: 2rem;
            color: #e0f7fa;
            letter-spacing: 3px;
        }

        .menu-section { 
            padding: 15px 20px; 
            flex-grow: 1; 
            overflow-y: auto;
            margin-bottom: 80px; /* Ruang untuk tombol logout */
        }
        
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
            border-radius: 8px;
            transition: 0.3s;
            justify-content: space-between;
        }
        .menu-link:hover { background-color: #2d7a94; }

        .dropdown-content { display: none; padding-left: 20px; margin-top: 5px; }
        .dropdown-content.show { display: block; }
        .dropdown-item {
            padding: 8px 15px;
            color: #b2ebf2;
            text-decoration: none;
            display: block;
            border-radius: 5px;
            transition: 0.3s;
        }
        .dropdown-item:hover { color: #fff; background-color: #2d7a94; }

        /* TOMBOL LOGOUT DI BAWAH */
        .logout-btn {
            position: absolute;
            bottom: 30px;
            left: 20px;
            right: 20px;
            padding: 15px;
            background-color: #0d7377;
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 10px;
            font-weight: bold;
            transition: 0.3s;
        }
        .logout-btn:hover { background-color: #0a5c5f; }

        /* ========== MAIN CONTENT ========== */
        .main-content {
            flex: 1;
            padding: 30px 50px;
            overflow-y: auto;
        }

        .user-info {
            position: absolute;
            top: 20px;
            right: 30px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 50px; height: 50px;
            background-color: #1a5f7a;
            color: white;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: bold;
        }

        .welcome-title {
            font-family: 'Tilt Warp', sans-serif;
            font-size: 2.5rem;
            color: #1a5f7a;
            margin-bottom: 10px;
        }

        .welcome-line {
            width: 100%; height: 3px;
            background: linear-gradient(90deg, #1a5f7a 0%, #0d7377 100%);
            margin-bottom: 40px;
        }

        /* STATS */
        .stats-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        .stat-card {
            background: linear-gradient(135deg, #e0f7fa 0%, #b2ebf2 100%);
            border-radius: 15px;
            padding: 25px;
            border-left: 5px solid #1a5f7a;
        }
        .stat-value { font-size: 2.5rem; font-weight: bold; color: #0d7377; }

        /* TABLE & BADGES */
        .recent-table { background-color: #f5f5f5; border-radius: 15px; padding: 25px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #1a5f7a; color: white; }

        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            display: inline-block;
        }
        /* Style badge untuk PROSES (sebelumnya pending) */
        .badge-proses { background-color: #f39c12; color: white; }
        .badge-paid { background-color: #1a5f7a; color: white; }
        .badge-shipped { background-color: #9b59b6; color: white; }
        .badge-completed { background-color: #0d7377; color: white; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="petugas-title">Petugas Panel</div>
        </div>
        <div class="dashboard-menu">
            <h3>Dashboard</h3>
        </div>
        <div class="menu-section">
            <div class="menu-title">Menu</div>
            <div class="menu-item">
                <a href="petugas_transaksi.php" class="menu-link"><span>📦 Kelola Transaksi</span></a>
            </div>
            <div class="menu-item">
                <a href="petugas_kategori.php" class="menu-link"><span>📂 Kelola Kategori</span></a>
            </div>
            <div class="menu-item">
                <div class="menu-link" onclick="toggleDropdown('produk-dropdown', this)">
                    <span>🛒 Kelola Data Produk</span>
                    <span class="arrow">▼</span>
                </div>
                <div class="dropdown-content" id="produk-dropdown">
                    <a href="petugas_produk.php" class="dropdown-item">• Kelola Produk</a>
                    <a href="petugas_produk_tambah.php" class="dropdown-item">• Tambah Produk</a>
                </div>
            </div>
            <div class="menu-item">
                <div class="menu-link" onclick="toggleDropdown('laporan-dropdown', this)">
                    <span>📊 Laporan</span>
                    <span class="arrow">▼</span>
                </div>
                <div class="dropdown-content" id="laporan-dropdown">
                    <a href="petugas_laporan_transaksi.php" class="dropdown-item">• Laporan Transaksi</a>
                    <a href="petugas_laporan_penjualan.php" class="dropdown-item">• Laporan Penjualan</a>
                </div>
            </div>
        </div>
        <a href="../Auth/logout.php" class="logout-btn">🚪 Logout</a>
    </div>

    <div class="main-content">
        <div class="user-info">
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
        </div>

        <div class="welcome-section">
            <h1 class="welcome-title">WELCOME TO PETUGAS</h1>
            <div class="welcome-line"></div>
        </div>

        <div class="stats-container">
            <div class="stat-card">
                <div class="stat-label">Total User</div>
                <div class="stat-value"><?php echo number_format($total_users); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Produk</div>
                <div class="stat-value"><?php echo number_format($total_produk); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Transaksi</div>
                <div class="stat-value"><?php echo number_format($total_transaksi); ?></div>
            </div>
        </div>

        <h2 style="color: #1a5f7a; margin-bottom: 20px;">🕐 Transaksi Terakhir</h2>
        <div class="recent-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($recent_transactions)): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td>Rp <?php echo number_format($row['total_amount'], 0, ',', '.'); ?></td>
                        <td>
                            <?php 
                                // Ubah 'pending' menjadi 'proses' untuk tampilan
                                $status_raw = strtolower($row['status']);
                                $status_display = ($status_raw == 'pending') ? 'proses' : $status_raw;
                            ?>
                            <span class="badge badge-<?php echo $status_display; ?>">
                                <?php echo strtoupper($status_display); ?>
                            </span>
                        </td>
                        <td><?php echo date('d M Y H:i', strtotime($row['created_at'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function toggleDropdown(dropdownId, element) {
            const dropdown = document.getElementById(dropdownId);
            const arrow = element.querySelector('.arrow');
            dropdown.classList.toggle('show');
            if(arrow) arrow.style.transform = dropdown.classList.contains('show') ? 'rotate(180deg)' : 'rotate(0deg)';
        }
    </script>
</body>
</html>