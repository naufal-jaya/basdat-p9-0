<?php
include "layout/header.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

include './config/db.php';
?>

<!DOCTYPE html>
<html>

<head>
      <title>Eka Farma Company</title>
      <style>
            body {
                  font-family: Arial, sans-serif;
                  margin: 40px;
            }

            h1 {
                  text-align: center;
                  margin-bottom: 40px;
            }

            h2 {
                  margin-top: 40px;
            }

            table {
                  border-collapse: collapse;
                  width: 100%;
                  margin-bottom: 20px;
            }

            th,
            td {
                  border: 1px solid #999;
                  padding: 8px;
                  text-align: left;
            }

            th {
                  background-color: #eee;
            }
      </style>
</head>

<body>
      
      <h3>Selamat datang di Sistem Informasi Apotek</h3>
      <p>Pilih menu di atas untuk mengelola data.</p>
      
      <h3 style="text-align:left;">Menu</h3>
      <ul style="margin:auto;">
            <li><a href="buku/obat.php">Data Obat</a></li>
            <li><a href="buku/pegawai.php">Data Pegawai</a></li>
            <li><a href="buku/supplier.php">Data Supplier</a></li>
            <li><a href="buku/transaksi_penjualan.php">Data Penjualan</a></li>
            <li><a href="buku/transaksi_pembelian.php">Data Pembelian</a></li>
      </ul>
</body>

</html>

<?php include "layout/footer.php";  ?>