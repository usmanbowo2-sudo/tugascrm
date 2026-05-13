CREATE DATABASE IF NOT EXISTS tugascrm CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tugascrm;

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

CREATE TABLE IF NOT EXISTS prices (
    id VARCHAR(40) PRIMARY KEY,
    service VARCHAR(120) NOT NULL,
    unit VARCHAR(30) NOT NULL,
    price INT NOT NULL,
    duration VARCHAR(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS vouchers (
    id VARCHAR(40) PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    points INT NOT NULL,
    discount VARCHAR(60) NOT NULL,
    quota INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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

INSERT IGNORE INTO users (id, name, phone, email, username, password, role, points, created_at)
VALUES ('USR-ADMIN', 'Administrator', '081234567890', 'admin@laundrycare.local', 'admin', '$2y$10$Vq0cnODqPHBDRVvIsx7g6OvYGoUBXXJDWEX6EaGxolCxlSC5B8C/a', 'admin', 0, NOW());

INSERT IGNORE INTO prices (id, service, unit, price, duration) VALUES
('P001', 'Cuci Kering', 'kg', 7000, '2 hari'),
('P002', 'Cuci Setrika', 'kg', 10000, '2 hari'),
('P003', 'Express', 'kg', 15000, '1 hari'),
('P004', 'Bed Cover', 'pcs', 25000, '3 hari');

INSERT IGNORE INTO vouchers (id, name, points, discount, quota) VALUES
('V001', 'Diskon Member Baru', 30, '10%', 20),
('V002', 'Gratis Ongkir Area Dekat', 50, 'Ongkir', 10),
('V003', 'Potongan Rp15.000', 80, 'Rp15.000', 8);
