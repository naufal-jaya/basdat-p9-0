<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "../layout/header.php";
include "../config/db.php";

if (!isset($_GET['id'])) die("Sales ID not found.");
$id_penjualan = $_GET['id'];


// ===========================================
// Mengambil data header transaksi
// ===========================================
$query_transaksi = pg_query_params($conn, "SELECT tj.*, p.nama AS pegawai_nama FROM transaksi_penjualan tj LEFT JOIN pegawai p ON p.id = tj.id_pegawai WHERE tj.id = $1", array($id_penjualan));

$transaksi = pg_fetch_assoc($query_transaksi);
if (!$transaksi) die("Transaction not found.");


// ===========================================
// 1. Create Detail Penjualan
// ===========================================

if (isset($_POST['submit_detail'])) {
      $id_obat = $_POST['id_obat'];
      $jumlah_barang = intval($_POST['jumlah']);

      // Cek stok sebelum menambahkan
      $cek_stok = pg_query_params($conn, "SELECT jumlah FROM stock WHERE id_obat = $1", array($id_obat));
      $stok_obat = pg_fetch_assoc($cek_stok);
      if (!$stok_obat) {
            echo "<script>alert('Medicine not found.'); window.location='detail_penjualan.php?id=$id_penjualan';</script>";
            exit;
      }
      if ($stok_obat['jumlah'] < $jumlah_barang) {
            echo "<script>alert('Insufficient stock! Available stock: {$stok_obat['jumlah']}'); window.location='detail_penjualan.php?id=$id_penjualan';</script>";
            exit;
      }

      // Menambahkan detail penjualan
      $dj_result = pg_query_params($conn, "INSERT INTO detail_penjualan (id_penjualan, id_obat,jumlah_barang) VALUES ($1, $2, $3)", array($id_penjualan, $id_obat, $jumlah_barang));

      if ($dj_result) {
            echo "<script>alert('Detail successfully added'); window.location='detail_penjualan.php?id=$id_penjualan';</script>";
      } else {
            echo "<p style='color:red;'>Failed to add detail: " . pg_last_error($conn) . "</p>";
      }
}


// ===========================================
// 2. Delete Detail Penjualan
// ===========================================
if (isset($_GET['delete_detail'])) {
      $id_detail_obat = $_GET['delete_detail'];
      if (!isset($id_penjualan)) {
            $id_penjualan = $_GET['id'];
      }
      $delete_result = pg_query_params($conn, "DELETE FROM detail_penjualan WHERE id_penjualan = $1 AND id_obat = $2", array($id_penjualan, $id_detail_obat));
      if ($delete_result) {
            // Cek apakah ada baris yang terhapus
            if (pg_affected_rows($delete_result) > 0) {
                  echo "<script>alert('Medicine successfully deleted.'); window.location='detail_penjualan.php?id=$id_penjualan';</script>";
            } else {
                  echo "<script>alert('Data not found (possibly wrong ID).'); window.location='detail_penjualan.php?id=$id_penjualan';</script>";
            }
      } else {
            echo "<script>alert('Failed to delete: " . pg_last_error($conn) . "'); window.location='detail_penjualan.php?id=$id_penjualan';</script>";
      }
}


// ===========================================
// 3. Update Detail Penjualan 
// ===========================================
$edit_detail_data = null;

if (isset($_GET['edit_detail'])) {
      $id_obat_edit = $_GET['edit_detail'];

      if (!isset($id_penjualan)) $id_penjualan = $_GET['id'];
      $dj_edit = pg_query_params(
            $conn,
            "SELECT * FROM detail_penjualan WHERE id_penjualan = $1 AND id_obat = $2",
            [$id_penjualan, $id_obat_edit]
      );

      $edit_detail_data = pg_fetch_assoc($dj_edit);
}
// Proses Update Detail Penjualan
if (isset($_POST['update_detail'])) {
      if (!isset($id_penjualan)) $id_penjualan = $_GET['id'];

      $id_obat_lama = $_POST['id_obat_lama'];
      $id_obat_baru = $_POST['id_obat_baru'];
      $jumlah_baru  = intval($_POST['jumlah_barang']);

      $cek_obat = pg_query_params($conn, "SELECT harga_jual FROM obat WHERE id = $1", [$id_obat_baru]);
      $data_obat = pg_fetch_assoc($cek_obat);

      if (!$data_obat) {
            echo "<script>alert('Data obat tidak ditemukan!'); window.location='?id=$id_penjualan';</script>";
            exit;
      }
      $harga_satuan = intval($data_obat['harga_jual']);
      $total_biaya_baru = $jumlah_baru * $harga_satuan;

      $query_update = "UPDATE detail_penjualan SET id_obat = $1, jumlah_barang = $2, total_biaya = $3 WHERE id_penjualan = $4 AND id_obat = $5";

      $result_update = pg_query_params($conn, $query_update, array($id_obat_baru, $jumlah_baru, $total_biaya_baru, $id_penjualan, $id_obat_lama));

      if ($result_update) {
            echo "<script>alert('Update successful! Stock automatically adjusted.'); window.location='detail_penjualan.php?id=$id_penjualan';</script>";
      } else {
            echo "<script>alert('Failed to update: " . pg_last_error($conn) . "'); window.location='detail_penjualan.php?id=$id_penjualan';</script>";
      }
}



// Mengambil daftar obat & detail penjualan
$q_obat = pg_query($conn, "SELECT id, nama FROM obat ORDER BY nama");
?>
<html>

<head>
      <title>Detail Penjualan <?= $id_penjualan ?></title>
      <link rel="stylesheet" href="../style/detail.css">
</head>

<body>

      <div class="page-container">

            <h1>Sales Details</h1>

            <h3>Transaction: <?= $transaksi['id'] ?></h3>
            <div class="transaction-header-box">
                  Employee: <?= $transaksi['pegawai_nama'] ?> <br>
                  Date & Time: <?= $transaksi['tanggal_waktu'] ?>
            </div>

            <?php
            $expired = pg_query(
                  $conn,
                  "SELECT id, nama FROM view_status_obat WHERE status_obat = 'EXPIRED'"
            );
            $near_expired = pg_query(
                  $conn,
                  "SELECT id, nama FROM view_status_obat WHERE status_obat = 'NEAR_EXPIRED'"
            );
            ?>

            <?php if (pg_num_rows($expired) > 0): ?>
                  <div style="background:#ffe5e5; padding:10px; margin-bottom:15px; border-left:5px solid red;">
                        ⚠️ <strong><?= pg_num_rows($expired) ?></strong> drug(s) have <strong>EXPIRED</strong> and cannot be sold.
                  </div>
            <?php endif; ?>

            <?php if (pg_num_rows($near_expired) > 0): ?>
                  <div style="background:#fff3cd; padding:10px; margin-bottom:15px; border-left:5px solid orange;">
                        ⏳ <strong><?= pg_num_rows($near_expired) ?></strong> drug(s) are <strong>NEAR EXPIRED</strong>.
                  </div>
            <?php endif; ?>

            <h2>Add Sales Data</h2>
            <div class="detail-form-box">
                  <form method="POST">
                        <div class="form-inline-group">
                              <div>
                                    <label>Drug:</label>
                                    <select name="id_obat" required>
                                          <option value="">-- choose a drug --</option>
                                          <?php
                                          $q_obat2 = pg_query(
                                                $conn,
                                                "SELECT id, nama, status_obat FROM view_status_obat WHERE status_obat != 'EXPIRED' ORDER BY nama"
                                          );
                                          while ($o = pg_fetch_assoc($q_obat2)): ?>
                                                <option value="<?= $o['id'] ?>">
                                                      <?= $o['nama'] ?>
                                                </option>
                                          <?php endwhile; ?>
                                    </select>
                              </div>
                              <div>
                                    <label>Quantity:</label>
                                    <input type="number" name="jumlah" min="1" required>
                              </div>
                        </div>
                        <button type="submit" name="submit_detail" class="btn btn-submit">Submit</button>
                        <a href="?id=<?= $id_penjualan ?>" class="btn btn-back">Cancel</a>
                  </form>
            </div>

            <?php if ($edit_detail_data): ?>
                  <hr>
                  <h2>Edit Drug Detail: <?= $edit_detail_data['id_obat'] ?></h2>

                  <form method="POST" class="detail-form-box">

                        <input type="hidden" name="id_obat_lama" value="<?= $edit_detail_data['id_obat'] ?>">

                        <div class="form-inline-group">
                              <div>
                                    <label>Drug:</label>
                                    <select name="id_obat_baru" required>
                                          <?php
                                          // Query daftar obat untuk dropdown
                                          $q_obat2 = pg_query(
                                                $conn,
                                                "SELECT id, nama, status_obat FROM view_status_obat WHERE status_obat != 'EXPIRED' ORDER BY nama"
                                          );
                                          while ($o = pg_fetch_assoc($q_obat2)): ?>
                                                <option value="<?= $o['id'] ?>"
                                                      <?= ($o['id'] == $edit_detail_data['id_obat']) ? "selected" : "" ?>>
                                                      <?= $o['nama'] ?>
                                                </option>
                                          <?php endwhile; ?>
                                    </select>
                              </div>
                              <div>
                                    <label>Quantity:</label>
                                    <input type="number" name="jumlah_barang" value="<?= $edit_detail_data['jumlah_barang'] ?>" required>
                              </div>
                        </div>

                        <div class="button-group-detail">
                              <button type="submit" name="update_detail" class="btn btn-submit">Update</button>
                              <a href="?id=<?= $id_penjualan ?>" class="btn btn-back">Cancel</a>
                        </div>
                  </form>
            <?php endif; ?>

            <h2>List Detail Transaction</h2>

            <div class="table-wrapper">
                  <?php
                  $dj_result = pg_query_params($conn, "SELECT d.*, o.nama AS obat_nama, o.harga_jual AS harga_jual FROM detail_penjualan d JOIN obat o ON o.id = d.id_obat WHERE id_penjualan=$1 ORDER BY d.id_obat ASC", array($id_penjualan));

                  if (!$dj_result) {
                        echo "<table><tr><td colspan='6' style='color:red;'>QUERY FAILED: " . pg_last_error($conn) . "</td></tr></table>";
                  } else {
                        echo "<table>
                              <thead>
                                    <tr>
                                          <th>Drug ID</th>
                                          <th>Drug Name </th>
                                          <th>Quantity</th>
                                          <th>Price</th>
                                          <th>Sum Price</th>
                                          <th>Action</th>
                                    </tr>
                              </thead>
                        <tbody>";
                        while ($d = pg_fetch_assoc($dj_result)) {
                              echo "<tr>
                              <td>{$d['id_obat']}</td>
                              <td>{$d['obat_nama']}</td>
                              <td>{$d['jumlah_barang']}</td>
                              <td>Rp{$d['harga_jual']},00</td>
                              <td>Rp{$d['total_biaya']},00</td>
                              <td>
                                    <a href='?id=" . urlencode($id_penjualan) . "&edit_detail=" . urlencode($d['id_obat']) . "' class='btn btn-edit'>Edit</a> 
                                    <a href='?id=" . urlencode($id_penjualan) . "&delete_detail=" . urlencode($d['id_obat']) . "' 
                                          onclick=\"return confirm('Are you sure you want to delete this item?');\" class='btn btn-delete'> Delete </a>
                              </td>
                        </tr>";
                        }
                        echo "</tbody></table>";
                  }
                  ?>
            </div>

            <a href="transaksi_penjualan.php" class="btn-back">← Back to Transactions</a>
      </div>

</body>

</html>

<?php include "../layout/footer.php"; ?>