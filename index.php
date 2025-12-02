<?php
include "layout/header.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

include './config/db.php';
?>

<!DOCTYPE html>
<html>

<head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>Eka Farma Company</title>
      <link rel="stylesheet" href="style/home.css">
</head>

<body>

      <!-- WAVE TOP -->
      <div class="wave-top">
            <svg viewBox="0 0 500 150" preserveAspectRatio="none">
                  <path class="shape-fill"
                        d="M0.00,49.98 C149.99,150.00 349.46,-49.98 500.00,49.98 L500.00,150.00 L0.00,150.00 Z">
                  </path>
            </svg>
      </div>

      <!-- BUBBLES -->
      <div class="bubbles">
            <span></span><span></span><span></span><span></span><span></span>
      </div>

      <div class="container">

            <h1>Eka Farma Company</h1>
            <h3>Welcome to the Pharmacy Information System</h3>

            <p style="text-align:center; color:#555;">
                  Please select a menu below to manage data.
            </p>

            <div class="menu-title">Menu</div>

            <ul class="menu">
                  <li><a href="buku/obat.php">Drug</a></li>
                  <li><a href="buku/pegawai.php">Employee</a></li>
                  <li><a href="buku/supplier.php">Supplier</a></li>
                  <li><a href="buku/transaksi_penjualan.php">Sales Transaction</a></li>
                  <li><a href="buku/transaksi_pembelian.php">Purchase Transaction</a></li>
            </ul>

      </div>

      <!-- WAVE BOTTOM -->
      <div class="wave-bottom">
            <svg viewBox="0 0 500 150" preserveAspectRatio="none">
                  <path class="shape-fill"
                        d="M0.00,49.98 C149.99,150.00 349.46,-49.98 500.00,49.98 L500.00,150.00 L0.00,150.00 Z">
                  </path>
            </svg>
      </div>


</body>

</html>
<?php include "layout/footer.php"; ?>