<?php
require_once __DIR__ . '/config.php';

$user = require_login();
$pdo = db();
$orderId = trim((string) ($_GET['order_id'] ?? ''));

if ($orderId === '') {
    flash('Order tidak ditemukan.', 'danger');
    redirect(role_home());
}

$stmt = $pdo->prepare('SELECT * FROM `orders` WHERE `id` = :id AND `user_id` = :user_id LIMIT 1');
$stmt->execute(['id' => $orderId, 'user_id' => $user['id']]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    flash('Pesanan tidak ditemukan atau tidak dapat diakses.', 'danger');
    redirect(role_home());
}

$uploadDir = __DIR__ . '/uploads/payment_proofs';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$flash = flash();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
        flash('Unggah bukti transfer terlebih dahulu.', 'danger');
        redirect('pembayaran.php?order_id=' . urlencode($orderId));
    }

    $file = $_FILES['payment_proof'];
    $allowed = ['jpg', 'jpeg', 'png'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed, true)) {
        flash('Format file tidak valid. Gunakan JPG atau PNG.', 'danger');
        redirect('pembayaran.php?order_id=' . urlencode($orderId));
    }

    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '-', pathinfo($file['name'], PATHINFO_FILENAME));
    $filename = $orderId . '_' . time() . '_' . $safeName . '.' . $extension;
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        flash('Terjadi kesalahan saat mengunggah bukti transfer.', 'danger');
        redirect('pembayaran.php?order_id=' . urlencode($orderId));
    }

    $update = $pdo->prepare('UPDATE `orders` SET `payment_proof` = :proof, `payment_status` = :payment_status WHERE `id` = :id');
    $update->execute([
        'proof' => $filename,
        'payment_status' => 'Menunggu Konfirmasi Admin',
        'id' => $orderId,
    ]);

    flash('Bukti transfer berhasil diunggah. Status pembayaran menunggu konfirmasi admin.', 'success');
    redirect('pembayaran.php?order_id=' . urlencode($orderId));
}

$membershipRate = getMembershipDiscountRate($user['membership_level'] ?? 'Bronze');
$membershipDiscount = (int) round(((int) $order['subtotal']) * $membershipRate);
$paymentStatus = $order['payment_status'] ?: 'Belum Dibayar';
$discountDetail = [];
if ($membershipRate > 0) {
    $discountDetail[] = sprintf('Diskon membership %s (%d%%)', $user['membership_level'] ?? 'Bronze', (int) ($membershipRate * 100));
}
if (!empty($order['voucher_name'])) {
    $discountDetail[] = sprintf('Voucher: %s', $order['voucher_name']);
}
$discountText = $discountDetail ? implode(', ', $discountDetail) : 'Tidak ada diskon tambahan';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pembayaran - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between mb-4">
                            <div>
                                <h1 class="h4">Pembayaran Pesanan</h1>
                                <p class="text-muted mb-0">Order ID: <?= e($orderId) ?></p>
                            </div>
                            <a href="<?= e(BASE_URL) ?>invoice.php?order_id=<?= e($orderId) ?>" class="btn btn-outline-primary">Lihat Invoice</a>
                        </div>

                        <?php if ($flash): ?>
                            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                        <?php endif; ?>

                        <div class="mb-4">
                            <h2 class="h6">Rincian Tagihan</h2>
                            <dl class="row">
                                <dt class="col-sm-5">Subtotal</dt>
                                <dd class="col-sm-7"><?= format_rupiah((int) $order['subtotal']) ?></dd>

                                <dt class="col-sm-5">Ongkir</dt>
                                <dd class="col-sm-7"><?= format_rupiah((int) $order['delivery_fee']) ?></dd>

                                <dt class="col-sm-5">Diskon</dt>
                                <dd class="col-sm-7"><?= format_rupiah((int) $order['discount_amount']) ?></dd>

                                <dt class="col-sm-5">Keterangan Diskon</dt>
                                <dd class="col-sm-7"><?= e($discountText) ?></dd>

                                <dt class="col-sm-5">Total Tagihan</dt>
                                <dd class="col-sm-7 h5 mb-0 text-primary"><?= format_rupiah((int) $order['total']) ?></dd>

                                <dt class="col-sm-5">Status Pembayaran</dt>
                                <dd class="col-sm-7"><?= e($paymentStatus) ?></dd>
                            </dl>
                        </div>

                        <div class="border rounded p-4 mb-4 text-center bg-white">
                            <div class="h5 mb-3">QRIS Dummy</div>
                            <div class="mx-auto mb-3" style="width:220px; height:220px; background:#f8f9fa; border:1px solid #dee2e6; display:flex; align-items:center; justify-content:center;">
                                <span class="text-muted">QR CODE</span>
                            </div>
                            <p class="text-muted mb-0">Gunakan aplikasi pembayaran digital untuk scan dan transfer.</p>
                        </div>

                        <?php if (empty($order['payment_status'])): ?>
                            <form method="post" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label class="form-label">Upload Bukti Transfer</label>
                                    <input type="file" class="form-control" name="payment_proof" accept="image/jpeg,image/png" required>
                                </div>
                                <button type="submit" class="btn btn-primary">Kirim Bukti Transfer</button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-info">
                                Bukti transfer sudah diunggah: <strong><?= e($order['payment_proof'] ?: '-') ?></strong>.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
