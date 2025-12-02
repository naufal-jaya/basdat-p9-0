<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Eka Farma Company</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #f5f7fb;
        }

        /* ===== HEADER WRAPPER ===== */
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 40px;
            background: white;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .title {
            font-size: 22px;
            font-weight: bold;
            color: #2c3e50;
        }

        /* ===== NAVBAR (Disesuaikan) ===== */
        nav a {
            text-decoration: none;
            margin-left: 20px;
            padding: 8px 12px; /* Tambahkan padding */
            border-radius: 6px; /* Tambahkan radius */
            font-size: 15px;
            color: #34495e;
            font-weight: 500;
            transition: 0.2s;
        }

        nav a:hover {
            color: #0077ff;
            background: #e9f0f9;
        }

        /* ===== ACTIVE STATE (Bubble) - BARU ===== */
        nav a.active {
            color: white; /* Teks putih */
            background: #3b7ddd; /* Warna latar belakang biru */
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(59, 125, 221, 0.4); /* Efek bayangan */
        }
        nav a.active:hover {
            color: white;
            background: #3b7ddd;
        }
    </style>

</head>


<body>

    <div class="header-container">
        <div class="title">Pharmacy Information System - Eka Farma Company</div>

        <nav>
            <a href="/project/index.php">Home</a>
            <a href="/project/buku/obat.php">Drug</a>
            <a href="/project/buku/supplier.php">Supplier</a>
            <a href="/project/buku/pegawai.php">Employee</a>
            <a href="/project/buku/transaksi_pembelian.php">Purchase Transaction</a>
            <a href="/project/buku/transaksi_penjualan.php">Sales Transaction</a>
        </nav>
    </div>

    <br>