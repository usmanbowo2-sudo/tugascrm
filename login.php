<?php
require_once __DIR__ . '/config.php';

if (current_user()) {
    redirect(role_home());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    foreach (read_json('users') as $user) {
        if (($user['username'] ?? '') === $username && password_verify($password, $user['password'] ?? '')) {
            $_SESSION['user_id'] = $user['id'];
            flash('Selamat datang, ' . $user['name'] . '.');
            redirect(role_home($user['role'] ?? 'customer'));
        }
    }

    flash('Username atau password tidak sesuai.', 'danger');
}

$flash = flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">
    <main class="auth-shell login-shell">
        <section class="auth-panel">
            <div class="auth-brand-row">
                <div class="brand-mark">LC</div>
                <div>
                    <strong>LaundryCare</strong>
                </div>
            </div>
            <h1>Masuk ke akun Anda</h1>
            <p class="text-secondary">Kelola pesanan, member, poin, voucher, review, dan feedback pelanggan dalam dashboard yang rapi.</p>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <form method="post" class="stack-form">
                <label>Username
                    <input class="form-control" type="text" name="username" required autofocus>
                </label>
                <label>Password
                    <input class="form-control" type="password" name="password" required>
                </label>
                <button class="btn btn-primary btn-lg w-100" type="submit">Masuk</button>
            </form>

            <div class="auth-note">
            
                Belum memiliki akun? <a href="register.php">Registrasi pelanggan</a>
            </div>
        </section>
        <section class="auth-visual">
            <div>
                <h2>Layanan personal, transaksi lebih rapi.</h2>
                <p>Konsep eCRM membantu laundry menjaga hubungan pelanggan melalui data member, riwayat transaksi, poin, voucher, ulasan, dan feedback layanan.</p>
                <div class="auth-feature-list">
                    <span>Member & poin</span>
                    <span>Voucher aktif</span>
                    <span>Review pelanggan</span>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
