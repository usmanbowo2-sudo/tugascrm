<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $users = read_json('users');
    $exists = array_filter($users, fn ($user) => ($user['username'] ?? '') === $username || ($user['email'] ?? '') === $email);

    if ($password !== $confirm) {
        flash('Konfirmasi password belum sama.', 'danger');
    } elseif ($exists) {
        flash('Username atau email sudah terdaftar.', 'danger');
    } else {
        $users[] = [
            'id' => uniqid('USR-'),
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'username' => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => 'customer',
            'membership_level' => 'Bronze',
            'points' => 25,
            'created_at' => date('Y-m-d H:i:s'),
        ];
        write_json('users', $users);
        flash('Registrasi berhasil. Silakan login. Bonus 25 poin sudah ditambahkan.');
        redirect('login.php');
    }
}

$flash = flash();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrasi - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">
    <main class="auth-shell register-shell">
        <section class="auth-panel">
            <div class="auth-brand-row">
                <div class="brand-mark">LC</div>
                <div>
                    <strong>LaundryCare</strong>
                    <span>Daftar Member</span>
                </div>
            </div>
            <p class="auth-kicker">Bonus 25 poin member baru</p>
            <h1>Registrasi Member</h1>
            <p class="text-secondary">Daftarkan akun pelanggan untuk melihat riwayat, memberi review, mengirim feedback, dan menukar poin.</p>
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>
            <form method="post" class="stack-form register-form">
                <label>Nama
                    <input class="form-control" type="text" name="name" required>
                </label>
                <label>No. HP
                    <input class="form-control" type="tel" name="phone" required>
                </label>
                <label>Email
                    <input class="form-control" type="email" name="email" required>
                </label>
                <label>Username
                    <input class="form-control" type="text" name="username" required>
                </label>
                <label>Password
                    <input class="form-control" type="password" name="password" minlength="6" required>
                </label>
                <label>Konfirmasi Password
                    <input class="form-control" type="password" name="confirm_password" minlength="6" required>
                </label>
                <button class="btn btn-primary btn-lg w-100 register-submit" type="submit">Daftar Member</button>
            </form>
            <div class="auth-note">Sudah punya akun? <a href="login.php">Login</a></div>
        </section>
    </main>
</body>
</html>
