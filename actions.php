<?php
require_once __DIR__ . '/config.php';

$user = require_login();
$action = $_POST['action'] ?? '';

if ($action === 'create_order') {
    $service = trim($_POST['service'] ?? '');
    $weight = max(1, (float) ($_POST['weight'] ?? 1));
    $deliveryFee = max(0, (int) ($_POST['delivery_fee'] ?? 0));
    $price = find_price($service);
    $customer = $user;
    $redemptions = read_json('redemptions');
    $usedRedemption = null;

    if (($user['role'] ?? '') === 'admin' && !empty($_POST['customer_id'])) {
        foreach (all_members() as $member) {
            if (($member['id'] ?? '') === $_POST['customer_id']) {
                $customer = $member;
                break;
            }
        }
    }

    if (!$price) {
        flash('Layanan tidak ditemukan.', 'danger');
        redirect(role_home($user['role'] ?? 'customer', ($user['role'] ?? '') === 'admin' ? 'pesanan' : 'riwayat'));
    }

    $subtotal = (int) round($weight * (int) $price['price']);
    $discountAmount = 0;
    $voucherName = '';

    if (($user['role'] ?? '') === 'admin' && !empty($_POST['redemption_id'])) {
        foreach ($redemptions as &$redemption) {
            if (
                ($redemption['id'] ?? '') === $_POST['redemption_id']
                && ($redemption['user_id'] ?? '') === ($customer['id'] ?? '')
                && ($redemption['status'] ?? 'Aktif') === 'Aktif'
            ) {
                $usedRedemption = &$redemption;
                $voucherName = $redemption['voucher'] ?? '';
                $discountAmount = discount_amount($redemption['discount'] ?? '', $subtotal, $deliveryFee);
                break;
            }
        }
    }

    $membershipRate = getMembershipDiscountRate($customer['membership_level'] ?? 'Bronze');
    $membershipDiscount = (int) round($subtotal * $membershipRate);
    $discountAmount += $membershipDiscount;
    if ($membershipDiscount > 0 && $voucherName === '') {
        $voucherName = ucfirst(strtolower($customer['membership_level'] ?? 'Bronze')) . ' Member';
    }

    $orderId = 'ORD-' . date('His') . random_int(10, 99);
    $total = max(0, $subtotal + $deliveryFee - $discountAmount);
    $orders = read_json('orders');
    $orders[] = [
        'id' => $orderId,
        'user_id' => $customer['id'],
        'customer_name' => $customer['name'],
        'service' => $service,
        'weight' => $weight,
        'subtotal' => $subtotal,
        'delivery_fee' => $deliveryFee,
        'discount_amount' => $discountAmount,
        'voucher_name' => $voucherName,
        'payment_proof' => '',
        'payment_status' => '',
        'total' => $total,
        'status' => 'Diproses',
        'created_at' => date('Y-m-d H:i:s'),
    ];
    if ($usedRedemption !== null) {
        $usedRedemption['status'] = 'Sudah Digunakan';
        $usedRedemption['used_order_id'] = $orderId;
        $usedRedemption['used_at'] = date('Y-m-d H:i:s');
        write_json('redemptions', $redemptions);
    }
    write_json('orders', $orders);
    flash('Pesanan berhasil dibuat dan masuk status diproses.');
    redirect(role_home($user['role'] ?? 'customer', ($user['role'] ?? '') === 'admin' ? 'pesanan' : 'pesanan'));
}

if ($action === 'update_order' && ($user['role'] ?? '') === 'admin') {
    $orders = read_json('orders');
    $users = read_json('users');
    $membershipUpdatedFor = '';
    foreach ($orders as &$order) {
        if (($order['id'] ?? '') === ($_POST['order_id'] ?? '')) {
            $oldStatus = $order['status'] ?? '';
            $newStatus = $_POST['status'] ?? $order['status'];
            $order['status'] = $newStatus;

            if ($oldStatus !== 'Selesai' && $newStatus === 'Selesai') {
                $earnedPoints = max(1, (int) floor(((int) ($order['total'] ?? 0)) / 10000));
                foreach ($users as &$member) {
                    if (($member['id'] ?? '') === ($order['user_id'] ?? '') && ($member['role'] ?? '') === 'customer') {
                        $member['points'] = (int) ($member['points'] ?? 0) + $earnedPoints;
                    }
                }
                $membershipUpdatedFor = $order['user_id'] ?? '';
            }
        }
    }
    write_json('orders', $orders);
    write_json('users', $users);
    if ($membershipUpdatedFor !== '') {
        calculateMembership($membershipUpdatedFor, db());
    }
    flash('Status pesanan diperbarui.');
    redirect(role_home('admin', 'pesanan'));
}

if ($action === 'save_price' && ($user['role'] ?? '') === 'admin') {
    $prices = read_json('prices');
    $id = $_POST['id'] ?: uniqid('P-');
    $updated = false;
    foreach ($prices as &$price) {
        if (($price['id'] ?? '') === $id) {
            $price = ['id' => $id, 'service' => trim($_POST['service']), 'unit' => trim($_POST['unit']), 'price' => (int) $_POST['price'], 'duration' => trim($_POST['duration'])];
            $updated = true;
        }
    }
    if (!$updated) {
        $prices[] = ['id' => $id, 'service' => trim($_POST['service']), 'unit' => trim($_POST['unit']), 'price' => (int) $_POST['price'], 'duration' => trim($_POST['duration'])];
    }
    write_json('prices', $prices);
    flash('Daftar harga tersimpan.');
    redirect(role_home('admin', 'harga'));
}

if ($action === 'save_voucher' && ($user['role'] ?? '') === 'admin') {
    $vouchers = read_json('vouchers');
    $id = trim($_POST['id'] ?? '') ?: 'V' . random_int(100, 999);
    $updated = false;
    foreach ($vouchers as &$voucher) {
        if (($voucher['id'] ?? '') === $id) {
            $voucher = [
                'id' => $id,
                'name' => trim($_POST['name']),
                'points' => (int) $_POST['points'],
                'discount' => trim($_POST['discount']),
                'quota' => (int) $_POST['quota'],
            ];
            $updated = true;
        }
    }
    if (!$updated) {
        $vouchers[] = [
            'id' => $id,
            'name' => trim($_POST['name']),
            'points' => (int) $_POST['points'],
            'discount' => trim($_POST['discount']),
            'quota' => (int) $_POST['quota'],
        ];
    }
    write_json('vouchers', $vouchers);
    flash('Data voucher berhasil disimpan.');
    redirect(role_home('admin', 'voucher'));
}

if ($action === 'delete_voucher' && ($user['role'] ?? '') === 'admin') {
    $vouchers = array_values(array_filter(read_json('vouchers'), fn ($voucher) => ($voucher['id'] ?? '') !== ($_POST['id'] ?? '')));
    write_json('vouchers', $vouchers);
    flash('Voucher berhasil dihapus.');
    redirect(role_home('admin', 'voucher'));
}

if ($action === 'save_member' && ($user['role'] ?? '') === 'admin') {
    $users = read_json('users');
    $id = trim($_POST['id'] ?? '') ?: uniqid('USR-');
    $updated = false;

    foreach ($users as &$member) {
        if (($member['id'] ?? '') === $id) {
            $member['name'] = trim($_POST['name']);
            $member['phone'] = trim($_POST['phone']);
            $member['email'] = trim($_POST['email']);
            $member['username'] = trim($_POST['username']);
            $member['points'] = (int) ($_POST['points'] ?? 0);
            if (!empty($_POST['password'])) {
                $member['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }
            $updated = true;
        }
    }

    if (!$updated) {
        $users[] = [
            'id' => $id,
            'name' => trim($_POST['name']),
            'phone' => trim($_POST['phone']),
            'email' => trim($_POST['email']),
            'username' => trim($_POST['username']),
            'password' => password_hash($_POST['password'] ?: 'member123', PASSWORD_DEFAULT),
            'role' => 'customer',
            'points' => (int) ($_POST['points'] ?? 0),
            'created_at' => date('Y-m-d H:i:s'),
        ];
    }

    write_json('users', $users);
    flash('Data member berhasil disimpan.');
    redirect(role_home('admin', 'member'));
}

if ($action === 'delete_member' && ($user['role'] ?? '') === 'admin') {
    $memberId = $_POST['id'] ?? '';
    $users = array_values(array_filter(read_json('users'), fn ($member) => ($member['id'] ?? '') !== $memberId || ($member['role'] ?? '') === 'admin'));
    $orders = array_values(array_filter(read_json('orders'), fn ($order) => ($order['user_id'] ?? '') !== $memberId));
    write_json('users', $users);
    write_json('orders', $orders);
    flash('Member dan pesanan terkait berhasil dihapus.');
    redirect(role_home('admin', 'member'));
}

if ($action === 'redeem_voucher') {
    $voucherId = $_POST['voucher_id'] ?? '';
    $vouchers = read_json('vouchers');
    $users = read_json('users');
    $voucher = null;

    foreach ($vouchers as &$item) {
        if (($item['id'] ?? '') === $voucherId) {
            $voucher = $item;
            if (($item['quota'] ?? 0) > 0 && ($user['points'] ?? 0) >= ($item['points'] ?? 0)) {
                $item['quota']--;
            }
        }
    }

    if (!$voucher || ($voucher['quota'] ?? 0) <= 0 || ($user['points'] ?? 0) < ($voucher['points'] ?? 0)) {
        flash('Voucher tidak dapat ditukar. Cek poin atau kuota.', 'danger');
        redirect(role_home($user['role'] ?? 'customer', 'poin'));
    }

    foreach ($users as &$item) {
        if (($item['id'] ?? '') === $user['id']) {
            $item['points'] -= (int) $voucher['points'];
        }
    }

    $redemptions = read_json('redemptions');
    $redemptions[] = [
        'id' => uniqid('RDM-'),
        'user_id' => $user['id'],
        'voucher_id' => $voucher['id'],
        'voucher' => $voucher['name'],
        'discount' => $voucher['discount'],
        'points' => (int) $voucher['points'],
        'status' => 'Aktif',
        'used_order_id' => '',
        'used_at' => null,
        'created_at' => date('Y-m-d H:i:s'),
    ];
    write_json('vouchers', $vouchers);
    write_json('users', $users);
    write_json('redemptions', $redemptions);
    flash('Voucher berhasil ditukar.');
    redirect(role_home($user['role'] ?? 'customer', 'poin'));
}

if ($action === 'review') {
    $reviews = read_json('reviews');
    $reviews[] = [
        'id' => uniqid('REV-'),
        'user_id' => $user['id'],
        'name' => $user['name'],
        'service' => trim($_POST['service'] ?? 'Umum'),
        'rating' => (int) $_POST['rating'],
        'message' => trim($_POST['message']),
        'admin_reply' => '',
        'created_at' => date('Y-m-d H:i:s'),
    ];
    write_json('reviews', $reviews);
    flash('Terima kasih, review Anda tersimpan.');
    redirect(role_home($user['role'] ?? 'customer', 'review'));
}

if ($action === 'review_reply' && ($user['role'] ?? '') === 'admin') {
    $reviews = read_json('reviews');
    foreach ($reviews as &$review) {
        if (($review['id'] ?? '') === ($_POST['review_id'] ?? '')) {
            $review['admin_reply'] = trim($_POST['admin_reply'] ?? '');
            break;
        }
    }
    write_json('reviews', $reviews);
    flash('Balasan review telah dikirim.');
    redirect(role_home('admin', 'review'));
}

if ($action === 'feedback') {
    $feedback = read_json('feedback');
    $feedback[] = [
        'id' => uniqid('FDB-'),
        'user_id' => $user['id'],
        'name' => $user['name'],
        'category' => trim($_POST['category']),
        'message' => trim($_POST['message']),
        'admin_reply' => '',
        'status' => 'Baru',
        'created_at' => date('Y-m-d H:i:s'),
    ];
    write_json('feedback', $feedback);
    flash('Feedback berhasil dikirim.');
    redirect(role_home($user['role'] ?? 'customer', 'feedback'));
}

if ($action === 'feedback_reply' && ($user['role'] ?? '') === 'admin') {
    $feedback = read_json('feedback');
    foreach ($feedback as &$item) {
        if (($item['id'] ?? '') === ($_POST['feedback_id'] ?? '')) {
            $item['admin_reply'] = trim($_POST['admin_reply'] ?? '');
            $item['status'] = 'Direspon';
            break;
        }
    }
    write_json('feedback', $feedback);
    flash('Balasan feedback telah dikirim.');
    redirect(role_home('admin', 'feedback'));
}

if ($action === 'profile') {
    $users = read_json('users');
    foreach ($users as &$item) {
        if (($item['id'] ?? '') === $user['id']) {
            $item['name'] = trim($_POST['name']);
            $item['phone'] = trim($_POST['phone']);
            $item['email'] = trim($_POST['email']);
            if (!empty($_POST['password'])) {
                $item['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }
        }
    }
    write_json('users', $users);
    flash('Profil berhasil diperbarui.');
    redirect(role_home($user['role'] ?? 'customer', 'profil'));
}

if ($action === 'delete_profile' && ($user['role'] ?? '') === 'customer') {
    $users = array_values(array_filter(read_json('users'), fn ($item) => ($item['id'] ?? '') !== $user['id']));
    $orders = array_values(array_filter(read_json('orders'), fn ($order) => ($order['user_id'] ?? '') !== $user['id']));
    write_json('users', $users);
    write_json('orders', $orders);
    session_destroy();
    session_start();
    flash('Akun pelanggan berhasil dihapus.');
    redirect(BASE_URL . 'login.php');
}

flash('Aksi tidak dikenali.', 'danger');
redirect(role_home($user['role'] ?? 'customer'));
