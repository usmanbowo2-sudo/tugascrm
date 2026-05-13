<?php
declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function data_file(string $name): string
{
    return DATA_PATH . DIRECTORY_SEPARATOR . $name . '.json';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $server = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function getMembershipLevelFromSpent(int $totalSpent): string
{
    if ($totalSpent > 1500000) {
        return 'Gold';
    }

    if ($totalSpent > 500000) {
        return 'Silver';
    }

    return 'Bronze';
}

function getMembershipDiscountRate(string $membershipLevel): float
{
    return match (strtolower($membershipLevel)) {
        'gold' => 0.10,
        'silver' => 0.05,
        default => 0.0,
    };
}

function calculateMembership(string $user_id, PDO $pdo): string
{
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(`total`), 0) AS total_spent FROM `orders` WHERE `user_id` = :user_id AND LOWER(`status`) = 'selesai'");
    $stmt->execute(['user_id' => $user_id]);
    $totalSpent = (int) $stmt->fetchColumn();

    $level = getMembershipLevelFromSpent($totalSpent);

    $update = $pdo->prepare("UPDATE `users` SET `membership_level` = :membership_level WHERE `id` = :user_id");
    $update->execute(['membership_level' => $level, 'user_id' => $user_id]);

    return $level;
}

function table_name(string $name): string
{
    $map = [
        'users' => 'users',
        'orders' => 'orders',
        'prices' => 'prices',
        'vouchers' => 'vouchers',
        'reviews' => 'reviews',
        'feedback' => 'feedback',
        'redemptions' => 'redemptions',
    ];

    return $map[$name] ?? $name;
}

function read_json(string $name, array $default = []): array
{
    try {
        $table = table_name($name);
        return db()->query("SELECT * FROM `$table`")->fetchAll() ?: $default;
    } catch (Throwable $exception) {
        return $default;
    }
}

function write_json(string $name, array $data): void
{
    $table = table_name($name);
    $pdo = db();
    $pdo->beginTransaction();
    $pdo->exec("DELETE FROM `$table`");

    foreach ($data as $row) {
        if (!$row) {
            continue;
        }
        $columns = array_keys($row);
        $fields = '`' . implode('`,`', $columns) . '`';
        $marks = ':' . implode(',:', $columns);
        $stmt = $pdo->prepare("INSERT INTO `$table` ($fields) VALUES ($marks)");
        $stmt->execute($row);
    }

    $pdo->commit();
}

function ensure_storage(): void
{
    $pdo = db();
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id VARCHAR(40) PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            email VARCHAR(120) NOT NULL UNIQUE,
            username VARCHAR(60) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin','customer') NOT NULL DEFAULT 'customer',
            membership_level ENUM('Bronze','Silver','Gold') NOT NULL DEFAULT 'Bronze',
            points INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN membership_level ENUM('Bronze','Silver','Gold') NOT NULL DEFAULT 'Bronze' AFTER role");
    } catch (Throwable $exception) {
        // Column already exists on databases created before this update.
    }
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS orders (
            id VARCHAR(40) PRIMARY KEY,
            user_id VARCHAR(40) NOT NULL,
            customer_name VARCHAR(120) NOT NULL,
            service VARCHAR(120) NOT NULL,
            weight DECIMAL(10,2) NOT NULL,
            subtotal INT NOT NULL DEFAULT 0,
            delivery_fee INT NOT NULL DEFAULT 0,
            discount_amount INT NOT NULL DEFAULT 0,
            voucher_name VARCHAR(120) NOT NULL DEFAULT '',
            payment_proof VARCHAR(255) NOT NULL DEFAULT '',
            payment_status VARCHAR(80) NOT NULL DEFAULT '',
            total INT NOT NULL,
            status VARCHAR(40) NOT NULL,
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    foreach ([
        "ALTER TABLE orders ADD COLUMN subtotal INT NOT NULL DEFAULT 0 AFTER weight",
        "ALTER TABLE orders ADD COLUMN delivery_fee INT NOT NULL DEFAULT 0 AFTER subtotal",
        "ALTER TABLE orders ADD COLUMN discount_amount INT NOT NULL DEFAULT 0 AFTER delivery_fee",
        "ALTER TABLE orders ADD COLUMN voucher_name VARCHAR(120) NOT NULL DEFAULT '' AFTER discount_amount",
        "ALTER TABLE orders ADD COLUMN payment_proof VARCHAR(255) NOT NULL DEFAULT '' AFTER voucher_name",
        "ALTER TABLE orders ADD COLUMN payment_status VARCHAR(80) NOT NULL DEFAULT '' AFTER payment_proof",
        "ALTER TABLE orders ADD COLUMN delivery_fee INT NOT NULL DEFAULT 0 AFTER subtotal",
        "ALTER TABLE orders ADD COLUMN discount_amount INT NOT NULL DEFAULT 0 AFTER delivery_fee",
        "ALTER TABLE orders ADD COLUMN voucher_name VARCHAR(120) NOT NULL DEFAULT '' AFTER discount_amount",
    ] as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Throwable $exception) {
            // Column already exists on databases created before this update.
        }
    }
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS prices (
            id VARCHAR(40) PRIMARY KEY,
            service VARCHAR(120) NOT NULL,
            unit VARCHAR(30) NOT NULL,
            price INT NOT NULL,
            duration VARCHAR(60) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS vouchers (
            id VARCHAR(40) PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            points INT NOT NULL,
            discount VARCHAR(60) NOT NULL,
            quota INT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS reviews (
            id VARCHAR(40) PRIMARY KEY,
            user_id VARCHAR(40) NOT NULL,
            name VARCHAR(120) NOT NULL,
            service VARCHAR(120) NOT NULL DEFAULT 'Umum',
            rating INT NOT NULL,
            message TEXT NOT NULL,
            admin_reply TEXT NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    try {
        $pdo->exec("ALTER TABLE reviews ADD COLUMN service VARCHAR(120) NOT NULL DEFAULT 'Umum' AFTER name");
    } catch (Throwable $exception) {
        // Column already exists on databases created before this update.
    }
    try {
        $pdo->exec("ALTER TABLE reviews ADD COLUMN admin_reply TEXT NOT NULL DEFAULT '' AFTER message");
    } catch (Throwable $exception) {
        // Column already exists on databases created before this update.
    }
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS feedback (
            id VARCHAR(40) PRIMARY KEY,
            user_id VARCHAR(40) NOT NULL,
            name VARCHAR(120) NOT NULL,
            category VARCHAR(80) NOT NULL,
            message TEXT NOT NULL,
            admin_reply TEXT NOT NULL DEFAULT '',
            status VARCHAR(40) NOT NULL,
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    try {
        $pdo->exec("ALTER TABLE feedback ADD COLUMN admin_reply TEXT NOT NULL DEFAULT '' AFTER message");
    } catch (Throwable $exception) {
        // Column already exists on databases created before this update.
    }
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS redemptions (
            id VARCHAR(40) PRIMARY KEY,
            user_id VARCHAR(40) NOT NULL,
            voucher_id VARCHAR(40) NOT NULL DEFAULT '',
            voucher VARCHAR(120) NOT NULL,
            discount VARCHAR(60) NOT NULL DEFAULT '',
            points INT NOT NULL DEFAULT 0,
            status VARCHAR(40) NOT NULL DEFAULT 'Aktif',
            used_order_id VARCHAR(40) NOT NULL DEFAULT '',
            used_at DATETIME NULL,
            created_at DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
    foreach ([
        "ALTER TABLE redemptions ADD COLUMN voucher_id VARCHAR(40) NOT NULL DEFAULT '' AFTER user_id",
        "ALTER TABLE redemptions ADD COLUMN discount VARCHAR(60) NOT NULL DEFAULT '' AFTER voucher",
        "ALTER TABLE redemptions ADD COLUMN points INT NOT NULL DEFAULT 0 AFTER discount",
        "ALTER TABLE redemptions ADD COLUMN status VARCHAR(40) NOT NULL DEFAULT 'Aktif' AFTER points",
        "ALTER TABLE redemptions ADD COLUMN used_order_id VARCHAR(40) NOT NULL DEFAULT '' AFTER status",
        "ALTER TABLE redemptions ADD COLUMN used_at DATETIME NULL AFTER used_order_id",
    ] as $sql) {
        try {
            $pdo->exec($sql);
        } catch (Throwable $exception) {
            // Column already exists on databases created before this update.
        }
    }

    $seed = [
        'orders' => [
            [
                'id' => 'ORD-1001',
                'user_id' => 'demo',
                'customer_name' => 'Pelanggan Demo',
                'service' => 'Cuci Kering',
                'weight' => 4,
                'total' => 28000,
                'status' => 'Selesai',
                'created_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
            ],
        ],
        'prices' => [
            ['id' => 'P001', 'service' => 'Cuci Kering', 'unit' => 'kg', 'price' => 7000, 'duration' => '2 hari'],
            ['id' => 'P002', 'service' => 'Cuci Setrika', 'unit' => 'kg', 'price' => 10000, 'duration' => '2 hari'],
            ['id' => 'P003', 'service' => 'Express', 'unit' => 'kg', 'price' => 15000, 'duration' => '1 hari'],
            ['id' => 'P004', 'service' => 'Bed Cover', 'unit' => 'pcs', 'price' => 25000, 'duration' => '3 hari'],
        ],
        'vouchers' => [
            ['id' => 'V001', 'name' => 'Diskon Member Baru', 'points' => 30, 'discount' => '10%', 'quota' => 20],
            ['id' => 'V002', 'name' => 'Gratis Ongkir Area Dekat', 'points' => 50, 'discount' => 'Ongkir', 'quota' => 10],
            ['id' => 'V003', 'name' => 'Potongan Rp15.000', 'points' => 80, 'discount' => 'Rp15.000', 'quota' => 8],
        ],
        'reviews' => [],
        'feedback' => [],
        'redemptions' => [],
    ];

    foreach ($seed as $name => $value) {
        $table = table_name($name);
        $count = (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        if ($count === 0) {
            write_json($name, $value);
        }
    }
}

function ensure_default_admin(): void
{
    $users = read_json('users');
    foreach ($users as &$user) {
        if (($user['username'] ?? '') === 'admin') {
            if (!password_verify('admin123', $user['password'] ?? '')) {
                $user['password'] = password_hash('admin123', PASSWORD_DEFAULT);
                write_json('users', $users);
            }
            return;
        }
    }

    $users[] = [
        'id' => uniqid('USR-'),
        'name' => 'Administrator',
        'phone' => '081234567890',
        'email' => 'admin@laundrycare.local',
        'username' => 'admin',
        'password' => password_hash('admin123', PASSWORD_DEFAULT),
        'role' => 'admin',
        'membership_level' => 'Bronze',
        'points' => 0,
        'created_at' => date('Y-m-d H:i:s'),
    ];
    write_json('users', $users);
}

function flash(?string $message = null, string $type = 'success'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }

    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function role_home(?string $role = null, string $page = 'dashboard'): string
{
    $targetRole = $role ?? (current_user()['role'] ?? 'customer');
    $folder = $targetRole === 'admin' ? 'admin/' : 'pelanggan/';
    return BASE_URL . $folder . 'index.php?page=' . urlencode($page);
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    foreach (read_json('users') as $user) {
        if (($user['id'] ?? '') === $_SESSION['user_id']) {
            return $user;
        }
    }

    return null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('Silakan login terlebih dahulu.', 'warning');
        redirect(BASE_URL . 'login.php');
    }

    return $user;
}

function format_rupiah(int|float $value): string
{
    return 'Rp' . number_format((float) $value, 0, ',', '.');
}

function user_orders(string $userId): array
{
    return array_values(array_filter(read_json('orders'), fn ($order) => ($order['user_id'] ?? '') === $userId));
}

function find_price(string $service): ?array
{
    foreach (read_json('prices') as $price) {
        if (($price['service'] ?? '') === $service) {
            return $price;
        }
    }

    return null;
}

function all_members(): array
{
    return array_values(array_filter(read_json('users'), fn ($user) => ($user['role'] ?? '') === 'customer'));
}

function discount_amount(string $discount, int $subtotal, int $deliveryFee = 0): int
{
    $value = trim($discount);
    if ($subtotal <= 0 || $value === '') {
        return 0;
    }

    if (str_contains($value, '%')) {
        $percent = (float) str_replace(['%', ','], ['', '.'], $value);
        return min($subtotal, (int) round($subtotal * ($percent / 100)));
    }

    if (stripos($value, 'ongkir') !== false) {
        return max(0, $deliveryFee);
    }

    $number = (int) preg_replace('/[^0-9]/', '', $value);
    return min($subtotal + $deliveryFee, $number);
}

function active_redemptions_for_user(string $userId): array
{
    return array_values(array_filter(
        read_json('redemptions'),
        fn ($item) => ($item['user_id'] ?? '') === $userId && ($item['status'] ?? 'Aktif') === 'Aktif'
    ));
}
