<?php
function role_dashboard(array $user): void
{
    $myOrders = user_orders($user['id']);
    $completed = array_filter($myOrders, fn ($order) => strcasecmp(($order['status'] ?? ''), 'Selesai') === 0);
    $completedSpending = array_sum(array_map(fn ($order) => (int) ($order['total'] ?? 0), $completed));
    $spending = array_sum(array_map(fn ($order) => (int) ($order['total'] ?? 0), $myOrders));
    $level = calculateMembership($user['id'], db());
    $nextLevel = 'Silver';
    $nextThreshold = 500000;
    $nextDiscount = '5%';
    $badgeClass = 'bg-secondary';

    if ($level === 'Silver') {
        $nextLevel = 'Gold';
        $nextThreshold = 1500000;
        $nextDiscount = '10%';
        $badgeClass = 'bg-info text-dark';
    } elseif ($level === 'Gold') {
        $nextLevel = '';
        $nextThreshold = 0;
        $nextDiscount = '10%';
        $badgeClass = 'bg-warning text-dark';
    }

    $remaining = max(0, $nextThreshold - $completedSpending);
    ?>
    <div class="page-heading">
        <div>
            <p class="eyebrow">Dashboard Pelanggan</p>
            <h1>Halo, <?= e($user['name']) ?></h1>
        </div>
        <span class="status-pill"><?= (int) ($user['points'] ?? 0) ?> poin</span>
    </div>
    <div class="row g-3">
        <?php metric_card('Pesanan Saya', (string) count($myOrders), 'primary'); ?>
        <?php metric_card('Poin Member', (string) ($user['points'] ?? 0), 'success'); ?>
        <?php metric_card('Transaksi Selesai', (string) count($completed), 'warning'); ?>
        <?php metric_card('Total Belanja', format_rupiah($spending), 'info'); ?>
    </div>
    <div class="row g-3 mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div>
                            <h2 class="h5 mb-1">Membership Anda</h2>
                            <span class="badge <?= e($badgeClass) ?>"><?= e($level) ?></span>
                        </div>
                        <div class="text-end text-muted">Diskon <?= e($level === 'Gold' ? '10%' : ($level === 'Silver' ? '5%' : '0%')) ?></div>
                    </div>
                    <p class="mb-0">
                        <?= $level === 'Gold'
                            ? 'Anda sudah berada di level tertinggi. Nikmati diskon 10% untuk setiap transaksi.'
                            : 'Belanja lagi ' . format_rupiah($remaining) . ' untuk naik ke ' . e($nextLevel) . ' dan dapatkan diskon ' . e($nextDiscount) . '.'
                        ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
    <div class="content-card mt-4 dashboard-note customer-note">
        <h2>Area Pelanggan</h2>
        <p>Pelanggan dapat melihat daftar harga, membuat pesanan online, melakukan pembayaran digital, menukar poin, memberi review, mengirim feedback, dan memperbarui profil.</p>
        <p>Mulai pesan sekarang lewat menu <a href="<?= e(role_home('customer', 'pesanan')) ?>">Pesanan</a>.</p>
    </div>
    <?php
}

