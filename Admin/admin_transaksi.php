<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../Auth/login.php");
    exit;
}

// Handle Update Status
if (isset($_POST['update_status'])) {
    $id = mysqli_real_escape_string($conn, $_POST['transaction_id']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    mysqli_query($conn, "UPDATE transactions SET status='$status' WHERE id='$id'");
    header("Location: admin_transaksi.php");
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = mysqli_real_escape_string($conn, $_GET['delete']);
    mysqli_query($conn, "DELETE FROM transactions WHERE id='$id'");
    header("Location: admin_transaksi.php");
    exit;
}

// Get All Transactions with User Info
$transactions = mysqli_query($conn, "
    SELECT t.*, u.username as user_name, u.email as user_email 
    FROM transactions t 
    LEFT JOIN users u ON t.user_id = u.id 
    ORDER BY t.created_at DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Kelola Data Transaksi - Admin</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Spinnaker:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Serif+Pro:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tilt+Warp:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tilt+Neon:wght@400&display=swap" />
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
            justify-content: space-between;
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
        .btn {
            padding: 8px 15px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9rem;
            margin-right: 5px;
            display: inline-block;
            border: none;
            cursor: pointer;
        }
        .btn-edit { background-color: #1235e5; color: white; }
        .btn-delete { background-color: #d75d5d; color: white; }
        .btn:hover { opacity: 0.8; }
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
            text-transform: uppercase;
        }
        .badge-pending { background-color: #f39c12; color: white; }
        .badge-paid { background-color: #1235e5; color: white; }
        .badge-shipped { background-color: #9b59b6; color: white; }
        .badge-completed { background-color: #18f018; color: white; }
        select {
            padding: 8px 12px;
            border-radius: 5px;
            border: 1px solid #ddd;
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
                <a href="admin_transaksi.php" class="menu-link active">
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
                    <span class="arrow">▼</span>
                </div>
                <div class="dropdown-content" id="laporan-dropdown">
                    <a href="admin_laporan_stok.php" class="dropdown-item">• Laporan Stok</a>
                    <a href="admin_laporan_transaksi.php" class="dropdown-item">• Laporan Transaksi</a>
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

        <h1 class="page-title">📦 Kelola Data Transaksi</h1>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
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
                                    echo $row['status'] == 'pending' ? 'PROSES' : strtoupper($row['status']); 
                                ?>
                            </span>
                        </td>
                        <td><?php echo date('d M Y H:i', strtotime($row['created_at'])); ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="transaction_id" value="<?php echo $row['id']; ?>">
                                <select name="status" onchange="this.form.submit()">
                                    <option value="pending" <?php echo $row['status']=='pending'?'selected':''; ?>>Proses</option>
                                    <option value="paid" <?php echo $row['status']=='paid'?'selected':''; ?>>Paid</option>
                                    <option value="shipped" <?php echo $row['status']=='shipped'?'selected':''; ?>>Shipped</option>
                                    <option value="completed" <?php echo $row['status']=='completed'?'selected':''; ?>>Completed</option>
                                </select>
                                <input type="hidden" name="update_status" value="1">
                            </form>
                            <a href="admin_transaksi.php?delete=<?php echo $row['id']; ?>" class="btn btn-delete" onclick="return confirm('Yakin ingin menghapus transaksi ini?')">Hapus</a>
                        </td>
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
            arrow.classList.toggle('rotate');
        }
    </script>
</body>
</html>