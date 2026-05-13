<?php
require_once __DIR__ . '/config.php';

$user = require_login();
$role = $user['role'] ?? 'customer';
$expectedRole = $expectedRole ?? null;
if ($expectedRole && $role !== $expectedRole) {
    redirect(role_home($role));
}

$baseUrl = $baseUrl ?? '';
$currentUrl = $currentUrl ?? 'dashboard.php';
$page = $_GET['page'] ?? 'dashboard';
$flash = flash();

$adminMenu = [
    'dashboard' => 'Dashboard',
    'harga' => 'Daftar Harga',
    'pesanan' => 'Pesanan',
    'riwayat' => 'Riwayat Transaksi',
    'member' => 'Daftar Member',
    'voucher' => 'Voucher',
    'review' => 'Review',
    'feedback' => 'Feedback',
    'laporan' => 'Laporan',
    'profil' => 'Edit Profil',
];
$customerMenu = [
    'dashboard' => 'Dashboard',
    'harga' => 'Daftar Harga',
    'pesanan' => 'Pesanan',
    'riwayat' => 'Riwayat Transaksi',
    'poin' => 'Tukar Poin',
    'review' => 'Review',
    'feedback' => 'Feedback',
    'profil' => 'Edit Profil',
];
$menu = $role === 'admin' ? $adminMenu : $customerMenu;
if (!isset($menu[$page])) {
    $page = 'dashboard';
}

require_once __DIR__ . '/' . ($role === 'admin' ? 'admin/dashboard.php' : 'pelanggan/dashboard.php');

function metric_card(string $label, string $value, string $tone = 'primary'): void
{
    echo '<div class="col-md-3"><div class="metric metric-' . e($tone) . '"><span>' . e($label) . '</span><strong>' . e($value) . '</strong></div></div>';
}

function page_prices(string $role): void
{
    global $baseUrl;
    $prices = read_json('prices');
    ?>
    <div class="page-heading"><div><p class="eyebrow">Layanan</p><h1>Daftar Harga</h1></div></div>
    <div class="content-card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>Layanan</th><th>Satuan</th><th>Harga</th><th>Estimasi</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($prices as $price): ?>
                    <tr>
                        <td><?= e($price['service']) ?></td>
                        <td><?= e($price['unit']) ?></td>
                        <td><?= format_rupiah((int) $price['price']) ?></td>
                        <td><?= e($price['duration']) ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" onclick="editPrice('<?= e($price['id']) ?>', '<?= e($price['service']) ?>', '<?= e($price['unit']) ?>', '<?= e($price['price']) ?>', '<?= e($price['duration']) ?>')">Edit</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($role === 'admin'): ?>
        <div class="content-card mt-3">
            <h2 id="form-title">Tambah / Ubah Harga</h2>
            <form class="row g-3" method="post" action="<?= e($baseUrl) ?>actions.php">
                <input type="hidden" name="action" value="save_price">
                <input type="hidden" name="id" id="price-id" value="">
                <div class="col-md-3"><input class="form-control" name="service" id="service" placeholder="Nama layanan" required></div>
                <div class="col-md-2"><input class="form-control" name="unit" id="unit" placeholder="kg/pcs" required></div>
                <div class="col-md-3"><input class="form-control" type="number" name="price" id="price" placeholder="Harga" required></div>
                <div class="col-md-2"><input class="form-control" name="duration" id="duration" placeholder="Estimasi" required></div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary flex-fill" id="submit-btn">Simpan</button>
                    <button type="button" class="btn btn-secondary" onclick="resetForm()">Tambah Baru</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
    <script>
        function editPrice(id, service, unit, price, duration) {
            document.getElementById('price-id').value = id;
            document.getElementById('service').value = service;
            document.getElementById('unit').value = unit;
            document.getElementById('price').value = price;
            document.getElementById('duration').value = duration;
            document.getElementById('form-title').textContent = 'Ubah Harga';
            document.getElementById('submit-btn').textContent = 'Update';
        }
        function resetForm() {
            document.getElementById('price-id').value = '';
            document.getElementById('service').value = '';
            document.getElementById('unit').value = '';
            document.getElementById('price').value = '';
            document.getElementById('duration').value = '';
            document.getElementById('form-title').textContent = 'Tambah / Ubah Harga';
            document.getElementById('submit-btn').textContent = 'Simpan';
        }
    </script>
<?php
}

function page_orders(array $user, string $role, bool $history = false): void
{
    global $baseUrl;
    global $currentUrl;
    $orders = $role === 'admin' ? read_json('orders') : user_orders($user['id']);
    $prices = read_json('prices');
    $members = all_members();
    $memberNames = array_column($members, 'name', 'id');
    $activeRedemptions = array_values(array_filter(read_json('redemptions'), fn ($item) => ($item['status'] ?? 'Aktif') === 'Aktif'));
    ?>
    <div class="page-heading"><div><p class="eyebrow"><?= $history ? 'Transaksi' : 'Operasional' ?></p><h1><?= $history ? 'Riwayat Transaksi' : 'Pesanan' ?></h1></div></div>
    <?php if (!$history): ?>
        <div class="order-form-card mb-3">
            <div class="order-form-head">
                <div>
                    <p class="eyebrow">Form Pesanan</p>
                    <h2><?= $role === 'admin' ? 'Tambah Pesanan Member' : 'Buat Pesanan Baru' ?></h2>
                </div>
                <span><?= $role === 'admin' ? 'Admin mencatat transaksi pelanggan' : 'Pesanan masuk ke admin' ?></span>
            </div>
            <form method="post" action="<?= e($baseUrl) ?>actions.php" class="row g-3 order-form-grid">
                <input type="hidden" name="action" value="create_order">
                <?php if ($role === 'admin'): ?>
                    <div class="col-md-3">
                        <label class="form-label">Member</label>
                        <select class="form-select" name="customer_id" required data-member-select>
                            <option value="">Pilih member</option>
                            <?php foreach ($members as $member): ?><option value="<?= e($member['id']) ?>"><?= e($member['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="<?= $role === 'admin' ? 'col-md-3' : 'col-md-5' ?>">
                    <label class="form-label">Jenis Layanan</label>
                    <select class="form-select" name="service" required>
                        <?php foreach ($prices as $price): ?><option><?= e($price['service']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="<?= $role === 'admin' ? 'col-md-2' : 'col-md-4' ?>">
                    <label class="form-label">Berat / Jumlah</label>
                    <input class="form-control" type="number" step="0.1" min="1" name="weight" placeholder="Contoh: 3" required>
                </div>
                <?php if ($role === 'admin'): ?>
                    <div class="col-md-2">
                        <label class="form-label">Ongkir</label>
                        <input class="form-control" type="number" min="0" name="delivery_fee" value="0" placeholder="Ongkir">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Voucher Aktif</label>
                        <select class="form-select" name="redemption_id" data-voucher-select>
                            <option value="">Tanpa voucher</option>
                            <?php foreach ($activeRedemptions as $redemption): ?>
                                <option value="<?= e($redemption['id']) ?>" data-user="<?= e($redemption['user_id']) ?>">
                                    <?= e(($memberNames[$redemption['user_id']] ?? 'Member') . ' - ' . $redemption['voucher'] . ' (' . ($redemption['discount'] ?? '-') . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="<?= $role === 'admin' ? 'col-md-2' : 'col-md-3' ?> d-flex align-items-end"><button class="btn btn-primary w-100"><?= $role === 'admin' ? 'Simpan' : 'Kirim' ?></button></div>
            </form>
        </div>
    <?php endif; ?>
    <div class="content-card">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead><tr><th>ID</th><th>Pelanggan</th><th>Layanan</th><th>Subtotal</th><th>Ongkir</th><th>Voucher</th><th>Diskon</th><th>Total Akhir</th><th>Status</th><th>Tanggal</th><th>Pembayaran</th><?= $role === 'admin' ? '<th>Aksi</th>' : '' ?></tr></thead>
                <tbody>
                <?php foreach (array_reverse($orders) as $order): ?>
                    <?php $subtotal = (int) ($order['subtotal'] ?: ((int) ($order['total'] ?? 0) + (int) ($order['discount_amount'] ?? 0))); ?>
                    <tr>
                        <td><?= e($order['id']) ?></td>
                        <td><?= e($order['customer_name']) ?></td>
                        <td><?= e($order['service']) ?> (<?= e((string) $order['weight']) ?>)</td>
                        <td><?= format_rupiah($subtotal) ?></td>
                        <td><?= format_rupiah((int) ($order['delivery_fee'] ?? 0)) ?></td>
                        <td><?= e($order['voucher_name'] ?: '-') ?></td>
                        <td><?= format_rupiah((int) ($order['discount_amount'] ?? 0)) ?></td>
                        <td>
                            <span class="badge rounded-pill text-bg-secondary"><?= e($order['status']) ?></span>
                            <?php if (!empty($order['payment_status'])): ?>
                                <div class="mt-1"><small class="text-muted"><?= e($order['payment_status']) ?></small></div>
                            <?php endif; ?>
                        </td>
                        <td><?= e($order['created_at']) ?></td>
                        <td>
                            <?php if ($role === 'customer' && empty($order['payment_status']) && $order['status'] !== 'Selesai'): ?>
                                <a class="btn btn-sm btn-outline-success" href="<?= e($baseUrl) ?>pembayaran.php?order_id=<?= e($order['id']) ?>">Bayar</a>
                            <?php elseif (!empty($order['payment_status'])): ?>
                                <span class="badge bg-info text-dark"><?= e($order['payment_status']) ?></span>
                            <?php else: ?>
                                <a class="btn btn-sm btn-outline-secondary" href="<?= e($baseUrl) ?>invoice.php?order_id=<?= e($order['id']) ?>">Invoice</a>
                            <?php endif; ?>
                        </td>
                        <?php if ($role === 'admin'): ?>
                            <td>
                                <form method="post" action="<?= e($baseUrl) ?>actions.php" class="d-flex gap-2">
                                    <input type="hidden" name="action" value="update_order">
                                    <input type="hidden" name="order_id" value="<?= e($order['id']) ?>">
                                    <select class="form-select form-select-sm" name="status">
                                        <?php foreach (['Diproses', 'Dicuci', 'Siap Diambil', 'Selesai'] as $status): ?>
                                            <option <?= $status === $order['status'] ? 'selected' : '' ?>><?= e($status) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary">OK</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}

function page_members(): void
{
    global $baseUrl;
    ?>
    <div class="page-heading"><div><p class="eyebrow">CRM</p><h1>Daftar Member</h1></div></div>
    <div class="content-card mb-3">
        <h2>Tambah Member</h2>
        <form class="row g-3" method="post" action="<?= e($baseUrl) ?>actions.php">
            <input type="hidden" name="action" value="save_member">
            <div class="col-md-3"><input class="form-control" name="name" placeholder="Nama" required></div>
            <div class="col-md-2"><input class="form-control" name="phone" placeholder="No. HP" required></div>
            <div class="col-md-3"><input class="form-control" type="email" name="email" placeholder="Email" required></div>
            <div class="col-md-2"><input class="form-control" name="username" placeholder="Username" required></div>
            <div class="col-md-2"><input class="form-control" type="password" name="password" placeholder="Password" required></div>
            <div class="col-md-2"><input class="form-control" type="number" name="points" placeholder="Poin" value="0"></div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Tambah</button></div>
        </form>
    </div>
    <div class="content-card table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Nama</th><th>No. HP</th><th>Email</th><th>Username</th><th>Poin</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach (all_members() as $member): ?>
                <tr>
                    <form method="post" action="<?= e($baseUrl) ?>actions.php">
                        <input type="hidden" name="action" value="save_member">
                        <input type="hidden" name="id" value="<?= e($member['id']) ?>">
                        <td><input class="form-control form-control-sm" name="name" value="<?= e($member['name']) ?>" required></td>
                        <td><input class="form-control form-control-sm" name="phone" value="<?= e($member['phone']) ?>" required></td>
                        <td><input class="form-control form-control-sm" type="email" name="email" value="<?= e($member['email']) ?>" required></td>
                        <td><input class="form-control form-control-sm" name="username" value="<?= e($member['username']) ?>" required></td>
                        <td><input class="form-control form-control-sm" type="number" name="points" value="<?= e((string) $member['points']) ?>"></td>
                        <td class="action-cell">
                            <input type="password" class="form-control form-control-sm mb-2" name="password" placeholder="Password baru">
                            <button class="btn btn-sm btn-outline-primary">Update</button>
                    </form>
                            <form class="d-inline" method="post" action="<?= e($baseUrl) ?>actions.php" onsubmit="return confirm('Hapus member ini?')">
                                <input type="hidden" name="action" value="delete_member">
                                <input type="hidden" name="id" value="<?= e($member['id']) ?>">
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

function page_voucher(array $user, string $role): void
{
    global $baseUrl;
    $vouchers = read_json('vouchers');
    $redemptions = array_values(array_filter(read_json('redemptions'), fn ($item) => ($item['user_id'] ?? '') === ($user['id'] ?? '')));
    ?>
    <div class="page-heading"><div><p class="eyebrow">Loyalty</p><h1><?= $role === 'admin' ? 'Voucher' : 'Tukar Poin' ?></h1></div><span class="status-pill"><?= (int) ($user['points'] ?? 0) ?> poin</span></div>
    <?php if ($role !== 'admin'): ?>
        <div class="content-card mb-3">
            <h2>Cara Klaim dan Pakai Voucher</h2>
            <p class="mb-0">Tukar poin menjadi voucher. Voucher berstatus <strong>Aktif</strong> akan muncul di kasir/admin saat pesanan Anda dicatat. Setelah dipilih admin, total pesanan otomatis dipotong dan status voucher berubah menjadi <strong>Sudah Digunakan</strong>.</p>
        </div>
    <?php endif; ?>
    <div class="row g-3">
        <?php foreach ($vouchers as $voucher): ?>
            <div class="col-md-4">
                <div class="voucher-card">
                    <span><?= e($voucher['discount']) ?></span>
                    <h2><?= e($voucher['name']) ?></h2>
                    <p><?= (int) $voucher['points'] ?> poin &middot; kuota <?= (int) $voucher['quota'] ?></p>
                    <?php if ($role !== 'admin'): ?>
                        <form method="post" action="<?= e($baseUrl) ?>actions.php">
                            <input type="hidden" name="action" value="redeem_voucher">
                            <input type="hidden" name="voucher_id" value="<?= e($voucher['id']) ?>">
                            <button class="btn btn-light w-100">Tukar</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($role === 'admin'): ?>
        <div class="content-card mt-3">
            <h2>Tambah Voucher</h2>
            <form class="row g-3" method="post" action="<?= e($baseUrl) ?>actions.php">
                <input type="hidden" name="action" value="save_voucher">
                <div class="col-md-3"><input class="form-control" name="name" placeholder="Nama voucher" required></div>
                <div class="col-md-3"><input class="form-control" name="discount" placeholder="Nilai diskon" required></div>
                <div class="col-md-2"><input class="form-control" type="number" name="points" placeholder="Poin" required></div>
                <div class="col-md-2"><input class="form-control" type="number" name="quota" placeholder="Kuota" required></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Tambah</button></div>
            </form>
        </div>
        <div class="content-card mt-3 table-responsive">
            <h2>Kelola Voucher</h2>
            <table class="table align-middle">
                <thead><tr><th>Nama</th><th>Diskon</th><th>Poin</th><th>Kuota</th><th>Aksi</th></tr></thead>
                <tbody>
                    <?php foreach ($vouchers as $voucher): ?>
                        <tr>
                            <form method="post" action="<?= e($baseUrl) ?>actions.php">
                                <input type="hidden" name="action" value="save_voucher">
                                <input type="hidden" name="id" value="<?= e($voucher['id']) ?>">
                                <td><input class="form-control form-control-sm" name="name" value="<?= e($voucher['name']) ?>" required></td>
                                <td><input class="form-control form-control-sm" name="discount" value="<?= e($voucher['discount']) ?>" required></td>
                                <td><input class="form-control form-control-sm" type="number" name="points" value="<?= (int) $voucher['points'] ?>" required></td>
                                <td><input class="form-control form-control-sm" type="number" name="quota" value="<?= (int) $voucher['quota'] ?>" required></td>
                                <td class="action-cell">
                                    <button class="btn btn-sm btn-outline-primary">Update</button>
                            </form>
                                    <form class="d-inline" method="post" action="<?= e($baseUrl) ?>actions.php" onsubmit="return confirm('Hapus voucher ini?')">
                                        <input type="hidden" name="action" value="delete_voucher">
                                        <input type="hidden" name="id" value="<?= e($voucher['id']) ?>">
                                        <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="content-card mt-3 table-responsive">
            <h2>Riwayat Penukaran Poin</h2>
            <table class="table align-middle">
                <thead><tr><th>Voucher</th><th>Diskon</th><th>Poin</th><th>Status</th><th>Dipakai Pada</th><th>Tanggal Tukar</th></tr></thead>
                <tbody>
                    <?php foreach (array_reverse($redemptions) as $item): ?>
                        <tr>
                            <td><?= e($item['voucher'] ?? '-') ?></td>
                            <td><?= e($item['discount'] ?? '-') ?></td>
                            <td><?= (int) ($item['points'] ?? 0) ?></td>
                            <td><span class="badge rounded-pill <?= ($item['status'] ?? 'Aktif') === 'Aktif' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= e($item['status'] ?? 'Aktif') ?></span></td>
                            <td><?= e($item['used_order_id'] ?: '-') ?></td>
                            <td><?= e($item['created_at'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif;
}

function page_review(): void
{
    global $baseUrl;
    global $role;
    $reviews = read_json('reviews');
    $prices = read_json('prices');
    ?>
    <div class="page-heading"><div><p class="eyebrow">Suara Pelanggan</p><h1>Review</h1></div></div>
    <?php if ($role === 'customer'): ?>
        <div class="content-card mb-3">
            <form method="post" action="<?= e($baseUrl) ?>actions.php" class="row g-3">
                <input type="hidden" name="action" value="review">
                <div class="col-md-3">
                    <select class="form-select" name="service" required>
                        <?php foreach ($prices as $price): ?><option><?= e($price['service']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2"><select class="form-select" name="rating"><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> bintang</option><?php endfor; ?></select></div>
                <div class="col-md-5"><input class="form-control" name="message" placeholder="Tulis review layanan" required></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Kirim</button></div>
            </form>
        </div>
    <?php endif; ?>
    <div class="row g-3">
        <?php foreach (array_reverse($reviews) as $review): ?>
            <div class="col-md-4">
                <div class="content-card h-100">
                    <strong><?= e($review['name']) ?></strong>
                    <p class="mb-1 text-secondary"><?= e($review['service'] ?? 'Umum') ?></p>
                    <p class="rating"><?= str_repeat('*', (int) $review['rating']) ?></p>
                    <p><?= e($review['message']) ?></p>
                    <?php if (!empty($review['admin_reply'])): ?>
                        <div class="mt-3 p-3 bg-light rounded">
                            <strong>Balasan Admin</strong>
                            <p class="mb-0"><?= e($review['admin_reply']) ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if ($role === 'admin'): ?>
                        <form method="post" action="<?= e($baseUrl) ?>actions.php" class="mt-3">
                            <input type="hidden" name="action" value="review_reply">
                            <input type="hidden" name="review_id" value="<?= e($review['id']) ?>">
                            <textarea class="form-control mb-2" name="admin_reply" rows="3" placeholder="Ketik balasan untuk pelanggan..."><?= e($review['admin_reply'] ?? '') ?></textarea>
                            <button class="btn btn-sm btn-primary">Kirim Balasan</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

function page_feedback(): void
{
    global $baseUrl;
    global $role;
    $feedback = read_json('feedback');
    ?>
    <div class="page-heading"><div><p class="eyebrow">Perbaikan Layanan</p><h1>Feedback</h1></div></div>
    <?php if ($role === 'customer'): ?>
        <div class="content-card mb-3">
            <form method="post" action="<?= e($baseUrl) ?>actions.php" class="row g-3">
                <input type="hidden" name="action" value="feedback">
                <div class="col-md-3"><select class="form-select" name="category"><option>Pelayanan</option><option>Kualitas Cucian</option><option>Ketepatan Waktu</option><option>Harga</option></select></div>
                <div class="col-md-7"><input class="form-control" name="message" placeholder="Masukan atau keluhan" required></div>
                <div class="col-md-2"><button class="btn btn-primary w-100">Kirim</button></div>
            </form>
        </div>
    <?php endif; ?>
    <div class="content-card table-responsive">
        <table class="table align-middle"><thead><tr><th>Nama</th><th>Kategori</th><th>Pesan</th><th>Status</th><th>Balasan</th><th>Tanggal</th><th><?= $role === 'admin' ? 'Aksi' : '' ?></th></tr></thead><tbody>
            <?php foreach (array_reverse($feedback) as $item): ?>
                <tr>
                    <td><?= e($item['name']) ?></td>
                    <td><?= e($item['category']) ?></td>
                    <td><?= e($item['message']) ?></td>
                    <td><?= e($item['status']) ?></td>
                    <td><?= e($item['admin_reply'] ?? '-') ?></td>
                    <td><?= e($item['created_at']) ?></td>
                    <?php if ($role === 'admin'): ?>
                        <td>
                            <form method="post" action="<?= e($baseUrl) ?>actions.php">
                                <input type="hidden" name="action" value="feedback_reply">
                                <input type="hidden" name="feedback_id" value="<?= e($item['id']) ?>">
                                <textarea class="form-control form-control-sm mb-2" name="admin_reply" rows="2" placeholder="Ketik balasan..."><?= e($item['admin_reply'] ?? '') ?></textarea>
                                <button class="btn btn-sm btn-primary w-100">Kirim Balasan</button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody></table>
    </div>
    <?php
}

function page_report(): void
{
    $orders = read_json('orders');
    $completed = array_filter($orders, fn ($order) => ($order['status'] ?? '') === 'Selesai');
    ?>
    <div class="page-heading"><div><p class="eyebrow">Analitik</p><h1>Laporan</h1></div><button class="btn btn-outline-primary" onclick="window.print()">Cetak</button></div>
    <div class="row g-3">
        <?php metric_card('Transaksi', (string) count($orders), 'primary'); ?>
        <?php metric_card('Selesai', (string) count($completed), 'success'); ?>
        <?php metric_card('Pendapatan', format_rupiah(array_sum(array_map(fn ($o) => (int) $o['total'], $orders))), 'warning'); ?>
        <?php metric_card('Member', (string) count(all_members()), 'info'); ?>
    </div>
    <div class="content-card mt-3"><p>Laporan ini merangkum performa eCRM laundry berdasarkan transaksi, pendapatan, dan jumlah member yang terdaftar.</p></div>
    <?php
}

function page_profile(array $user): void
{
    global $baseUrl;
    ?>
    <div class="page-heading"><div><p class="eyebrow">Akun</p><h1>Edit Profil</h1></div></div>
    <div class="content-card">
        <form method="post" action="<?= e($baseUrl) ?>actions.php" class="row g-3">
            <input type="hidden" name="action" value="profile">
            <div class="col-md-6"><label class="form-label">Nama</label><input class="form-control" name="name" value="<?= e($user['name']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">No. HP</label><input class="form-control" name="phone" value="<?= e($user['phone']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($user['email']) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Password Baru</label><input class="form-control" type="password" name="password" placeholder="Kosongkan jika tidak diganti"></div>
            <div class="col-md-3"><button class="btn btn-primary w-100">Simpan Profil</button></div>
        </form>
        <?php if (($user['role'] ?? '') === 'customer'): ?>
            <form method="post" action="<?= e($baseUrl) ?>actions.php" class="mt-3" onsubmit="return confirm('Hapus akun pelanggan Anda?')">
                <input type="hidden" name="action" value="delete_profile">
                <button class="btn btn-outline-danger">Hapus Akun Saya</button>
            </form>
        <?php endif; ?>
    </div>
    <?php
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($menu[$page]) ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e($baseUrl) ?>assets/css/style.css" rel="stylesheet">
</head>
<body class="role-<?= e($role) ?>">
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="<?= e($currentUrl) ?>"><span>LC</span><strong>LaundryCare</strong></a>
            <nav>
                <?php foreach ($menu as $key => $label): ?>
                    <a class="<?= $page === $key ? 'active' : '' ?>" href="<?= e($currentUrl) ?>?page=<?= e($key) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <a class="logout" href="<?= e($baseUrl) ?>logout.php">Logout</a>
        </aside>
        <main class="main-content">
            <div class="topbar">
                <button class="menu-toggle" type="button" data-menu-toggle>Menu</button>
                <div><strong><?= e($user['name']) ?></strong><span><?= e($role === 'admin' ? 'Administrator' : 'Pelanggan') ?></span></div>
            </div>
            <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
            <?php
                match ($page) {
                    'dashboard' => role_dashboard($user),
                    'harga' => page_prices($role),
                    'pesanan' => page_orders($user, $role),
                    'riwayat' => page_orders($user, $role, true),
                    'member' => page_members(),
                    'voucher', 'poin' => page_voucher($user, $role),
                    'review' => page_review(),
                    'feedback' => page_feedback(),
                    'laporan' => page_report(),
                    'profil' => page_profile($user),
                    default => role_dashboard($user),
                };
            ?>
        </main>
    </div>
    <script src="<?= e($baseUrl) ?>assets/js/app.js"></script>
</body>
</html>
