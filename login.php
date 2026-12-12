<?php
session_start();
include 'koneksi.php';

// Jika sudah login, langsung arahkan ke dashboard sesuai role
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin-dashboard.php");
        exit;
    } elseif ($_SESSION['role'] === 'penghuni') {
        header("Location: penghuni-dashboard.php");
        exit;
    }
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = trim($_POST['password']);

    // 1. Cek ke tabel users (Admin)
    $query_admin = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username' LIMIT 1");

    if ($query_admin && mysqli_num_rows($query_admin) === 1) {
        $user = mysqli_fetch_assoc($query_admin);
        $db_pass = $user['password'];

        $valid = ($password === $db_pass) || (md5($password) === $db_pass) || password_verify($password, $db_pass);

        if ($valid) {
            $_SESSION['id']       = $user['id'];
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = 'admin';

            header("Location: admin-dashboard.php");
            exit;
        } else {
            $error = "Password admin yang Anda masukkan salah.";
        }
    } else {
        // 2. Jika tidak ada di tabel users, cek ke tabel penghuni
        $query_penghuni = mysqli_query($conn, "SELECT * FROM penghuni WHERE username = '$username' LIMIT 1");

        if ($query_penghuni && mysqli_num_rows($query_penghuni) === 1) {
            $penghuni = mysqli_fetch_assoc($query_penghuni);
            $db_pass  = $penghuni['password'];

            $valid = ($password === $db_pass) || (md5($password) === $db_pass) || password_verify($password, $db_pass);

            if ($valid) {
                $_SESSION['id']          = $penghuni['id_penghuni'];
                $_SESSION['id_penghuni'] = $penghuni['id_penghuni'];
                $_SESSION['nama']        = $penghuni['nama'];
                $_SESSION['username']    = $penghuni['username'];
                $_SESSION['role']        = 'penghuni';

                header("Location: penghuni-dashboard.php");
                exit;
            } else {
                $error = "Password penghuni yang Anda masukkan salah.";
            }
        } else {
            $error = "Username tidak ditemukan.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KOSKU</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .auth-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background-color: var(--bg-main);
        }

        .auth-card {
            display: grid;
            grid-template-columns: 1fr 1.05fr;
            width: 100%;
            max-width: 860px;
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 12px 32px rgba(28, 25, 23, 0.08);
        }

        .auth-visual {
            position: relative;
            background: var(--secondary);
            min-height: 440px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 32px;
            color: #ffffff;
        }

        .auth-visual img {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            opacity: 0.42;
        }

        .auth-visual-content {
            position: relative;
            z-index: 2;
        }

        .auth-brand {
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -1px;
            color: #ffffff;
        }

        .auth-brand span {
            color: #f59e0b;
        }

        .auth-visual-footer {
            position: relative;
            z-index: 2;
            background: rgba(28, 25, 23, 0.65);
            backdrop-filter: blur(6px);
            padding: 16px 18px;
            border-radius: 14px;
            border: 1px solid rgba(255, 255, 255, 0.14);
        }

        .auth-visual-footer h3 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 4px;
            color: #ffffff;
        }

        .auth-visual-footer p {
            font-size: 13px;
            color: #e7e5e4;
            line-height: 1.5;
        }

        .auth-form-side {
            padding: 44px 38px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .auth-form-side h1 {
            font-size: 26px;
            font-weight: 800;
            color: var(--secondary);
            letter-spacing: -0.6px;
            margin-bottom: 6px;
        }

        .auth-subtitle {
            font-size: 14px;
            color: var(--text-muted);
            margin-bottom: 24px;
        }

        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fecaca;
            padding: 10px 14px;
            border-radius: var(--radius-md);
            font-size: 13.5px;
            font-weight: 600;
            margin-bottom: 18px;
        }

        .btn-login-full {
            width: 100%;
            padding: 12px 20px;
            font-size: 14.5px;
            margin-top: 6px;
        }

        .auth-back {
            margin-top: 24px;
            padding-top: 18px;
            border-top: 1px solid var(--border-color);
            text-align: center;
        }

        .auth-back a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .auth-back a:hover {
            color: var(--primary);
        }

        @media (max-width: 720px) {
            .auth-card {
                grid-template-columns: 1fr;
            }
            .auth-visual {
                min-height: 190px;
                padding: 24px;
            }
            .auth-form-side {
                padding: 32px 24px;
            }
        }
    </style>
</head>
<body>

    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-visual">
                <img src="img/depan.png" alt="KOSKU">
                <div class="auth-visual-content">
                    <div class="auth-brand">KOSKU<span>.</span></div>
                </div>
                <div class="auth-visual-footer">
                    <h3>Portal Penghuni & Pengelola</h3>
                    <p>Pantau status kamar, tagihan sewa bulanan, dan riwayat pembayaran secara transparan dalam satu tempat.</p>
                </div>
            </div>

            <div class="auth-form-side">
                <h1>Selamat Datang</h1>
                <p class="auth-subtitle">Silakan masuk menggunakan akun Admin atau Penghuni KOSKU.</p>

                <?php if (!empty($error)): ?>
                    <div class="alert-error"><?= htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" placeholder="Masukkan username" required autofocus>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                    </div>

                    <button type="submit" class="btn-primary btn-login-full">Masuk ke Portal</button>
                </form>

                <div class="auth-back">
                    <a href="index.php">← Kembali ke Halaman Depan</a>
                </div>
            </div>
        </div>
    </div>

</body>
</html>