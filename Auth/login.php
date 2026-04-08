<?php
require_once '../config.php';

$error = '';

if (isset($_POST['login'])) {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE email = '$email'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        if (password_verify($password, $row['password'])) {
            $_SESSION['login'] = true;
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['email'] = $row['email'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];

            if ($row['role'] == 'admin') header("Location: ../Admin/admin_dashboard.php");
            elseif ($row['role'] == 'petugas') header("Location: ../Petugas/petugas_dashboard.php");
            else header("Location: ../User/user_dashboard.php");
            exit;
        } else { $error = "Password salah!"; }
    } else { $error = "Email tidak terdaftar!"; }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login - E-Commerce</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tilt+Warp:wght@400&display=swap" />
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Tajawal', sans-serif;
            height: 100vh;
            width: 100vw;
            overflow: hidden; /* Mencegah scroll */
            display: flex;
        }
        
        /* Bagian Kiri (Gambar) */
        .left-panel {
            width: 50%;
            background-color: #252525;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: relative;
            color: #fffbfb;
        }
        .left-panel img {
            max-width: 80%;
            max-height: 60vh;
            object-fit: contain;
            margin-bottom: 20px;
        }
        .welcome-text {
            font-family: 'Tilt Warp', sans-serif;
            font-size: 5vw; /* Ukuran font responsif */
            letter-spacing: 5px;
            text-align: center;
        }

        /* Bagian Kanan (Form) */
        .right-panel {
            width: 50%;
            background-color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            position: relative;
        }
        .form-container {
            width: 70%;
            max-width: 500px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        h2 {
            font-family: 'Tilt Warp', sans-serif;
            font-size: 3rem;
            color: #231d1d;
            margin-bottom: 20px;
            text-align: center;
        }
        .input-group {
            position: relative;
        }
        .input-field {
            width: 100%;
            padding: 15px 20px;
            border-radius: 30px;
            border: 1px solid #000;
            background-color: #d9d9d9;
            font-family: 'Tajawal', sans-serif;
            font-size: 1.2rem;
            outline: none;
        }
        .btn-login {
            width: 100%;
            padding: 15px;
            border-radius: 30px;
            border: none;
            background-color: #1235e5;
            color: white;
            font-family: 'Tajawal', sans-serif;
            font-size: 1.5rem;
            cursor: pointer;
            margin-top: 20px;
            transition: 0.3s;
        }
        .btn-login:hover { background-color: #0d27b5; }
        .error-msg {
            color: red;
            text-align: center;
            margin-bottom: 10px;
            font-weight: bold;
        }
        .footer-link {
            margin-top: 20px;
            text-align: center;
            font-size: 1.2rem;
        }
        .footer-link a { color: #1235e5; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

    <!-- Panel Kiri -->
    <div class="left-panel">
        <img src="https://codia-f2c.s3.us-west-1.amazonaws.com/image/2026-02-25/64mEq7KXHS.png" alt="Logo">
        <div class="welcome-text">WELCOME TO</div>
    </div>

    <!-- Panel Kanan -->
    <div class="right-panel">
        <div class="form-container">
            <h2>login</h2>
            
            <?php if($error): ?>
                <div class="error-msg"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="input-group">
                    <input type="email" name="email" class="input-field" placeholder="Email" required>
                </div>
                <div class="input-group">
                    <input type="password" name="password" class="input-field" placeholder="Password" required>
                </div>
                <button type="submit" name="login" class="btn-login">LOGIN</button>
            </form>

            <div class="footer-link">
                Belum punya akun? <a href="register.php">Daftar disini</a>
            </div>
        </div>
    </div>

</body>
</html>