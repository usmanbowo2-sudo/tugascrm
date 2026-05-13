<?php
require_once __DIR__ . '/config.php';

$user = require_login();
$pdo = db();
$orderId = trim((string) ($_GET['order_id'] ?? ''));

if ($orderId === '') {
    flash('Order tidak ditemukan.', 'danger');
    redirect(role_home());
}

$stmt = $pdo->prepare('SELECT * FROM `orders` WHERE `id` = :id LIMIT 1');
$stmt->execute(['id' => $orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    flash('Invoice tidak ditemukan.', 'danger');
    redirect(role_home());
}

if (($user['role'] ?? '') === 'customer' && $order['user_id'] !== $user['id']) {
    flash('Anda tidak memiliki akses ke invoice ini.', 'danger');
    redirect(role_home());
}

$paymentProofUrl = '';
if (!empty($order['payment_proof'])) {
    $paymentProofUrl = BASE_URL . 'uploads/payment_proofs/' . $order['payment_proof'];
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice <?= e($orderId) ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .invoice-box { background: #fff; border: 1px solid #dee2e6; border-radius: .75rem; padding: 2rem; }
        .invoice-header { margin-bottom: 1.5rem; }
        .invoice-footer { margin-top: 2rem; font-size: .95rem; color: #6c757d; }
        .no-print { margin-bottom: 1rem; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; }
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="no-print d-flex justify-content-between align-items-center mb-4">
            <a href="<?= e(BASE_URL) ?>" class="btn btn-outline-secondary">Kembali</a>
            <button type="button" class="btn btn-primary" onclick="window.print();">Cetak / Save PDF</button>
        </div>

        <div class="invoice-box mx-auto">
            <div class="invoice-header row align-items-center">
                <div class="col-md-8">
                    <h1 class="h3">Invoice Digital</h1>
                    <p class="mb-1">Order ID: <strong><?= e($orderId) ?></strong></p>
                    <p class="mb-0 text-muted">Tanggal: <?= e($order['created_at']) ?></p>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-sm-6">
                    <h6>Tagihan Untuk</h6>
                    <p class="mb-1"><strong><?= e($order['customer_name']) ?></strong></p>
                </div>
                <div class="col-sm-6 text-sm-end">
                    <h6>Informasi Pesanan</h6>
                    <p class="mb-1">Layanan: <?= e($order['service']) ?></p>
                    <p class="mb-1">Berat: <?= e((string) $order['weight']) ?> kg</p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Deskripsi</th>
                            <th class="text-end">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Subtotal</td>
                            <td class="text-end"><?= format_rupiah((int) $order['subtotal']) ?></td>
                        </tr>
                        <tr>
                            <td>Ongkir</td>
                            <td class="text-end"><?= format_rupiah((int) $order['delivery_fee']) ?></td>
                        </tr>
                        <tr>
                            <td>Diskon</td>
                            <td class="text-end">- <?= format_rupiah((int) $order['discount_amount']) ?></td>
                        </tr>
                        <?php if (!empty($order['voucher_name'])): ?>
                            <tr>
                                <td>Voucher</td>
                                <td class="text-end"><?= e($order['voucher_name']) ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr class="fw-semibold">
                            <td>Total Akhir</td>
                            <td class="text-end"><?= format_rupiah((int) $order['total']) ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <?php if ($paymentProofUrl !== ''): ?>
                <div class="mb-4">
                    <h6>Bukti Pembayaran</h6>
                    <a href="<?= e($paymentProofUrl) ?>" target="_blank"><?= e($order['payment_proof']) ?></a>
                </div>
            <?php endif; ?>

            <div class="invoice-footer text-muted">
                <p>Invoice ini dibuat secara otomatis oleh sistem Harefa Laundry. Simpan halaman ini sebagai bukti pembayaran atau cetak langsung dari browser.</p>
            </div>
        </div>
    </div>
</body>
</html>
