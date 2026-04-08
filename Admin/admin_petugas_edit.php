<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: ../Auth/login.php");
    exit;
}

// Handle Update Petugas
if (isset($_POST['update_petugas'])) {
    $id = mysqli_real_escape_string($conn, $_POST['petugas_id']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $role = 'petugas'; // Force role to petugas
    
    // Handle Password Update (only if filled)
    $password_query = '';
    if (!empty($_POST['password'])) {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $password_query = ", password='$password'";
    }
    
    mysqli_query($conn, "UPDATE users SET username='$username', email='$email', role='$role' $password_query WHERE id='$id'");
    header("Location: admin_petugas.php");
    exit;
}

// Get Petugas Data
if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    $petugas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id='$id' AND role='petugas'"));
    
    if (!$petugas) {
        header("Location: admin_petugas.php");
        exit;
    }
} else {
    header("Location: admin_petugas.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Edit Petugas - Admin</title>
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
        .form-container {
            background-color: #f5f5f5;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            max-width: 700px;
        }
        .form-group { margin-bottom: 25px; }
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: bold;
            color: #252525;
            font-size: 1.1rem;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 15px 20px;
            border-radius: 10px;
            border: 1px solid #ddd;
            font-family: 'Tajawal', sans-serif;
            font-size: 1rem;
        }
        .form-group small {
            color: #666;
            font-size: 0.9rem;
            display: block;
            margin-top: 5px;
        }
        .form-group input:disabled {
            background: #eee;
            cursor: not-allowed;
        }
        .btn {
            padding: 15px 30px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 1.1rem;
            display: inline-block;
            border: none;
            cursor: pointer;
            font-family: 'Tajawal', sans-serif;
        }
        .btn-submit { background-color: #1235e5; color: white; }
        .btn-cancel { background-color: #d75d5d; color: white; margin-left: 10px; }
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
        .role-badge {
            display: inline-block;
            padding: 5px 15px;
            background-color: #1235e5;
            color: white;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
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
                <a href="admin_petugas.php" class="menu-link active">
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

        <h1 class="page-title">✏️ Edit Petugas</h1>

        <div class="form-container">
            <form method="POST" action="">
                <input type="hidden" name="petugas_id" value="<?php echo $petugas['id']; ?>">
                
                <div class="form-group">
                    <label>ID Petugas</label>
                    <input type="text" value="#<?php echo $petugas['id']; ?>" disabled style="background:#eee;cursor:not-allowed;">
                </div>
                
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" value="<?php echo htmlspecialchars($petugas['username']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($petugas['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>Role</label>
                    <input type="text" value="Petugas" disabled style="background:#eee;cursor:not-allowed;">
                    <small>Role petugas tidak dapat diubah dari halaman ini</small>
                </div>
                
                <div class="form-group">
                    <label>Password Baru (Opsional)</label>
                    <input type="password" name="password" placeholder="Kosongkan jika tidak ingin mengubah password">
                    <small>Biarkan kosong jika tidak ingin mengubah password</small>
                </div>
                
                <div class="form-group">
                    <label>Terdaftar Sejak</label>
                    <input type="text" value="<?php echo date('d M Y H:i', strtotime($petugas['created_at'])); ?>" disabled style="background:#eee;cursor:not-allowed;">
                </div>
                
                <div style="margin-top: 30px;">
                    <button type="submit" name="update_petugas" class="btn btn-submit">💾 Update Petugas</button>
                    <a href="admin_petugas.php" class="btn btn-cancel">❌ Batal</a>
                </div>
            </form>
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