<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../Auth/login.php");
    exit;
}

// Create Table if Not Exists
mysqli_query($conn, "
    CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        total_amount DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'paid', 'shipped', 'completed') DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

// Filter by Date
$start_date = isset($_GET['start_date']) ? mysqli_real_escape_string($conn, $_GET['start_date']) : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? mysqli_real_escape_string($conn, $_GET['end_date']) : date('Y-m-d');

// Get Transactions
$transactions = mysqli_query($conn, "
    SELECT t.*, u.username as user_name, u.email as user_email 
    FROM transactions t 
    LEFT JOIN users u ON t.user_id = u.id 
    WHERE DATE(t.created_at) BETWEEN '$start_date' AND '$end_date'
    ORDER BY t.created_at DESC
");

// Calculate Statistics
$total_transactions = mysqli_num_rows($transactions);
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT SUM(total_amount) as total FROM transactions 
    WHERE status='completed' AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'
"))['total'] ?? 0;

$pending_count = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) as count FROM transactions 
    WHERE status='pending' AND DATE(created_at) BETWEEN '$start_date' AND '$end_date'
"))['count'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Laporan Transaksi - Admin</title>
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
            width: 350px;
            background-color: #252525;
            height: 100vh;
            overflow-y: auto;
            position: relative;
            flex-shrink: 0;
        }
        .sidebar-header { padding: 30px 20px; border-bottom: 1px solid #444; }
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
        .menu-section { padding: 15px 20px; }
        .menu-title {
            font-family: 'Spinnaker', sans-serif;
            font-size: 1.8rem;
            color: #fffbfb;
            letter-spacing: 2px;
            margin-bottom: 15px;
        }
        .menu-item { margin-bottom: 10px; }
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
        }
        .menu-link:hover { background-color: #484747; }
        .menu-link.active { background-color: #d75d5d; }
        .dropdown-content { display: none; padding-left: 20px; margin-top: 5px; }
        .dropdown-content.show { display: block; }
        .dropdown-item {
            padding: 8px 15px;
            color: #ccc;
            text-decoration: none;
            font-size: 0.9rem;
            display: block;
            border-radius: 5px;
            transition: 0.3s;
        }
        .dropdown-item:hover { color: #fff; background-color: #3a3939; }
        .arrow { transition: 0.3s; }
        .arrow.rotate { transform: rotate(180deg); }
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
        .logout-btn:hover { background-color: #c0392b; }
        .main-content {
            flex: 1;
            padding: 30px 50px;
            overflow-y: auto;
            background-color: #ffffff;
        }
        .page-title {
            font-family: 'Tilt Warp', sans-serif;
            font-size: 2.5rem;
            color: #252525;
            letter-spacing: 2px;
            margin-bottom: 30px;
        }
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, #d9d9d9 0%, #c8c8c8 100%);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .stat-label {
            font-family: 'Tilt Neon', sans-serif;
            font-size: 1.2rem;
            color: #191818;
            margin-bottom: 10px;
        }
        .stat-value {
            font-family: 'Tilt Neon', sans-serif;
            font-size: 2.5rem;
            color: #000000;
            font-weight: bold;
        }
        .table-container {
            background-color: #f5f5f5;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th {
            background-color: #252525;
            color: #fff;
            font-family: 'Source Serif Pro', sans-serif;
            font-size: 1.1rem;
        }
        tr:hover { background-color: #e8e8e8; }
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
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            display: inline-block;
        }
        .badge-pending { background-color: #f39c12; color: white; }
        .badge-paid { background-color: #1235e5; color: white; }
        .badge-shipped { background-color: #9b59b6; color: white; }
        .badge-completed { background-color: #18f018; color: white; }
        .filter-form {
            background-color: #f5f5f5;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            gap: 20px;
            align-items: flex-end;
        }
        .form-group { display: flex; flex-direction: column; }
        .form-group label {
            margin-bottom: 8px;
            font-weight: bold;
            color: #252525;
        }
        .form-group input {
            padding: 10px 15px;
            border-radius: 8px;
            border: 1px solid #ddd;
            font-family: 'Tajawal', sans-serif;
        }
        .btn-filter {
            background-color: #1235e5;
            color: white;
            padding: 10px 25px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-family: 'Tajawal', sans-serif;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <div class="admin-title">Admin Panel</div>
        </div>
        <div class="dashboard-menu">
            <h3>Dashboard</h3>
        </div>
        <div class="menu-section">
            <div class="menu-title">Menu</div>
            <div class="menu-item">
                <a href="admin_users.php" class="menu-link">
                    <span>👤 Kelola Data User</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="admin_petugas.php" class="menu-link">
                    <span>👨‍ Kelola Data Petugas</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="admin_transaksi.php" class="menu-link">
                    <span>📦 Kelola Data Transaksi</span>
                </a>
            </div>
            <div class="menu-item">
                <a href="admin_kategori.php" class="menu-link">
                    <span>📂 Kelola Kategori</span>
                </a>
            </div>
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
            <div class="menu-item">
                <div class="menu-link" onclick="toggleDropdown('laporan-dropdown', this)">
                    <span>📊 Laporan</span>
                    <span class="arrow rotate">▼</span>
                </div>
                <div class="dropdown-content show" id="laporan-dropdown">
                    <a href="admin_laporan_stok.php" class="dropdown-item">• Laporan Stok</a>
                    <a href="admin_laporan_transaksi.php" class="dropdown-item" style="background-color: #3a3939; color: #fff;">• Laporan Transaksi</a>
                    <a href="admin_laporan_penjualan.php" class="dropdown-item">• Laporan Penjualan</a>
                </div>
            </div>
            <div class="menu-item">
                <a href="admin_backup.php" class="menu-link">
                    <span>💾 Backup & Restore Data</span>
                </a>
            </div>
        </div>
        <a href="../Auth/logout.php" class="logout-btn">🚪 Logout</a>
    </div>

    <div class="main-content">
        <div class="user-info">
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
        </div>

        <h1 class="page-title">📊 Laporan Transaksi</h1>

        <form method="GET" class="filter-form">
            <div class="form-group">
                <label>Tanggal Mulai</label>
                <input type="date" name="start_date" value="<?php echo $start_date; ?>">
            </div>
            <div class="form-group">
                <label>Tanggal Akhir</label>
                <input type="date" name="end_date" value="<?php echo $end_date; ?>">
            </div>
            <button type="submit" class="btn-filter">🔍 Filter</button>
        </form>

        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-label">Total Transaksi</div>
                <div class="stat-value"><?php echo $total_transactions; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Pendapatan</div>
                <div class="stat-value">Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Transaksi Proses</div>
                <div class="stat-value" style="color: #f39c12;"><?php echo $pending_count; ?></div>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($transactions) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($transactions)): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td>
                                <?php echo htmlspecialchars($row['user_name'] ?? 'N/A'); ?><br>
                                <small><?php echo htmlspecialchars($row['user_email'] ?? ''); ?></small>
                            </td>
                            <td>Rp <?php echo number_format($row['total_amount'], 0, ',', '.'); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $row['status']; ?>">
                                    <?php 
                                        // Mengubah tampilan text status khusus untuk pending menjadi PROSES
                                        if($row['status'] == 'pending'){
                                            echo "PROSES";
                                        } else {
                                            echo strtoupper($row['status']); 
                                        }
                                    ?>
                                </span>
                            </td>
                            <td><?php echo date('d M Y H:i', strtotime($row['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align:center;">Tidak ada transaksi pada periode ini</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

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