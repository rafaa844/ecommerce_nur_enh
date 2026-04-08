<?php
require_once '../config.php';

$error = '';
$success = '';

if (isset($_POST['register'])) {
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($email) || empty($username) || empty($password)) {
        $error = "Semua field harus diisi!";
    } elseif ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak cocok!";
    } else {
        $check_query = "SELECT id FROM users WHERE email = '$email'";
        $check_result = mysqli_query($conn, $check_query);

        if (mysqli_num_rows($check_result) > 0) {
            $error = "Email sudah terdaftar!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user'; 
            $insert_query = "INSERT INTO users (email, username, password, role) VALUES ('$email', '$username', '$hashed_password', '$role')";
            
            if (mysqli_query($conn, $insert_query)) {
                $success = "Registrasi berhasil! Silakan login.";
                header("refresh:2;url=login.php");
            } else {
                $error = "Terjadi kesalahan: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Register - E-Commerce</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400&display=swap" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tilt+Warp:wght@400&display=swap" />
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Tajawal', sans-serif;
            height: 100vh;
            width: 100vw;
            overflow: hidden;
            display: flex;
        }
        .left-panel {
            width: 50%;
            background-color: #252525;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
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
            font-size: 5vw;
            letter-spacing: 5px;
            text-align: center;
        }
        .right-panel {
            width: 50%;
            background-color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            overflow-y: auto; /* Agar bisa scroll jika layar terlalu kecil vertikal */
        }
        .form-container {
            width: 70%;
            max-width: 500px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            padding: 20px 0;
        }
        h2 {
            font-family: 'Tilt Warp', sans-serif;
            font-size: 3rem;
            color: #231d1d;
            margin-bottom: 10px;
            text-align: center;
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
        .btn-register {
            width: 100%;
            padding: 15px;
            border-radius: 30px;
            border: none;
            background-color: #18f018;
            color: white;
            font-family: 'Tajawal', sans-serif;
            font-size: 1.5rem;
            cursor: pointer;
            margin-top: 10px;
            transition: 0.3s;
        }
        .btn-register:hover { background-color: #14c914; }
        .alert {
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            margin-bottom: 10px;
            font-weight: bold;
        }
        .alert-error { background-color: #ffdddd; color: #d8000c; }
        .alert-success { background-color: #ddffdd; color: #4f8a10; }
        .footer-link {
            margin-top: 15px;
            text-align: center;
            font-size: 1.2rem;
        }
        .footer-link a { color: #1235e5; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

    <div class="left-panel">
        <img src="https://codia-f2c.s3.us-west-1.amazonaws.com/image/2026-02-25/Lm9q5qcAj8.png" alt="Logo">
        <div class="welcome-text">WELCOME TO</div>
    </div>

    <div class="right-panel">
        <div class="form-container">
            <h2>Daftar</h2>
            
            <?php if($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="email" name="email" class="input-field" placeholder="Email" required>
                <input type="text" name="username" class="input-field" placeholder="Username" required>
                <input type="password" name="password" class="input-field" placeholder="Password" required>
                <input type="password" name="confirm_password" class="input-field" placeholder="Konfirmasi password" required>
                
                <button type="submit" name="register" class="btn-register">Daftar</button>
            </form>

            <div class="footer-link">
                Sudah punya akun? silahkan <a href="login.php">Login</a>
            </div>
        </div>
    </div>

</body>
</html>