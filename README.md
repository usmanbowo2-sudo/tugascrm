# LaundryCare CRM

Website eCRM laundry sederhana memakai PHP native, JavaScript, Bootstrap, dan database MySQL.

## Setup XAMPP

1. Letakkan folder ini di `c:\xampp\htdocs\tugascrm`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka `http://localhost/tugascrm`.
4. Database `tugascrm` dan tabel akan dibuat otomatis oleh aplikasi.

Opsional: import manual file `database.sql` lewat phpMyAdmin jika ingin membuat database dari SQL.

## Akun Default

- Username: `admin`
- Password: `admin123`

## Menu Admin

Dashboard, daftar harga, pesanan, riwayat transaksi, daftar member, voucher, review, feedback, laporan, dan edit profil.

Folder tampilan admin ada di `admin/index.php`.

## Menu Pelanggan

Dashboard, daftar harga, riwayat transaksi, tukar poin, review, feedback, dan edit profil.

Folder tampilan pelanggan ada di `pelanggan/index.php`.

## Sistem Poin

- Pelanggan baru mendapat bonus 25 poin saat registrasi.
- Saat admin mengubah status pesanan menjadi `Selesai`, pelanggan mendapat poin dari nilai transaksi.
- Rumus poin transaksi: `total transaksi / 10.000`, dibulatkan ke bawah, minimal 1 poin.
- Poin berkurang saat pelanggan menukar voucher di menu Tukar Poin.
- Voucher yang sudah ditukar berstatus `Aktif`.
- Saat admin membuat pesanan untuk member tersebut, admin dapat memilih voucher aktif milik member.
- Sistem menghitung subtotal, nominal diskon, dan total akhir secara otomatis.
- Setelah voucher dipakai pada pesanan, status voucher berubah menjadi `Sudah Digunakan`.

## Logika Diskon Voucher

- Voucher persen, contoh `10%`, memotong subtotal layanan.
- Voucher nominal, contoh `Rp15.000`, memotong subtotal layanan + ongkir.
- Voucher `Gratis Ongkir` memotong nilai ongkir saja.
- Total akhir dihitung dari `subtotal layanan + ongkir - diskon`.

## Struktur Folder

```text
tugascrm/
├── admin/
│   ├── dashboard.php
│   └── index.php
├── pelanggan/
│   ├── dashboard.php
│   └── index.php
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── actions.php
├── config.php
├── dashboard.php
├── dashboard_view.php
├── database.sql
├── functions.php
├── index.php
├── login.php
├── logout.php
└── register.php
```
