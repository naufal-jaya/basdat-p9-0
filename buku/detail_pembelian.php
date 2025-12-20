<?php
include "../layout/header.php";
include "../config/db.php";

if (!isset($_GET['id'])) die("Sales ID not Found.");
$id_pembelian = $_GET['id'];


// ===========================================
// 1. AMBIL DATA HEADER TRANSAKSI
// ===========================================
$query_transaksi = pg_query_params($conn, "SELECT tb.*, p.nama AS pegawai_nama, s.nama AS supplier_nama FROM transaksi_pembelian tb LEFT JOIN pegawai p ON p.id = tb.id_pegawai LEFT JOIN supplier s ON s.id = tb.id_supplier WHERE tb.id = $1", array($id_pembelian));

$transaksi = pg_fetch_assoc($query_transaksi);
if (!$transaksi) die("Transaction not found.");


// ===========================================
// 2. CREATE DETAIL
// ===========================================
if (isset($_POST['submit_detail'])) {
      $id_obat = $_POST['id_obat'];
      $jumlah_barang = intval($_POST['jumlah']);

      $dj_result = pg_query_params($conn, "INSERT INTO detail_pembelian (id_pembelian, id_obat,jumlah_barang) VALUES ($1, $2, $3)", array($id_pembelian, $id_obat, $jumlah_barang));

      if ($dj_result) {
            echo "<script>alert('Detail successfully added'); window.location='detail_pembelian.php?id=$id_pembelian';</script>";
      } else {
            echo "<p style='color:red;'>Failed to add detail: " . pg_last_error($conn) . "</p>";
      }
}


// ===========================================
// 3. DELETE DETAIL
// ===========================================
if (isset($_GET['delete_detail'])) {
      $id_detail_obat = $_GET['delete_detail'];
      if (!isset($id_pembelian)) {
            $id_pembelian = $_GET['id'];
      }
      $delete_result = pg_query_params($conn, "DELETE FROM detail_pembelian WHERE id_pembelian = $1 AND id_obat = $2", array($id_pembelian, $id_detail_obat));
      if ($delete_result) {
            // Cek apakah ada baris yang terhapus
            if (pg_affected_rows($delete_result) > 0) {
                  echo "<script>alert('Medicine successfully deleted.'); window.location='detail_pembelian.php?id=$id_pembelian';</script>";
            } else {
                  echo "<script>alert('Data not found (possibly wrong ID).'); window.location='detail_pembelian.php?id=$id_pembelian';</script>";
            }
      } else {
            echo "<script>alert('Failed to delete: " . pg_last_error($conn) . "'); window.location='detail_pembelian.php?id=$id_pembelian';</script>";
      }
}


// ===========================================
// 4. UPDATE DETAIL (TAMPILKAN FORM EDIT)
// ===========================================
$edit_detail_data = null;

if (isset($_GET['edit_detail'])) {
      $id_obat_edit = $_GET['edit_detail'];

      if (!isset($id_pembelian)) $id_pembelian = $_GET['id'];
      $dj_edit = pg_query_params(
            $conn,
            "SELECT * FROM detail_pembelian WHERE id_pembelian = $1 AND id_obat = $2",
            [$id_pembelian, $id_obat_edit]
      );

      $edit_detail_data = pg_fetch_assoc($dj_edit);
}

// ===========================================
// 4b. Proses UPDATE (Disesuaikan dengan Trigger & Composite Key)
// ===========================================
if (isset($_POST['update_detail'])) {

      if (!isset($id_pembelian)) $id_pembelian = $_GET['id'];

      $id_obat_lama = $_POST['id_obat_lama'];
      $id_obat_baru = $_POST['id_obat_baru'];
      $jumlah_baru  = intval($_POST['jumlah_barang']);

      $cek_obat = pg_query_params($conn, "SELECT harga_beli FROM obat WHERE id = $1", [$id_obat_baru]);
      $data_obat = pg_fetch_assoc($cek_obat);

      if (!$data_obat) {
            echo "<script>alert('Medicine data not found!'); window.location='?id=$id_pembelian';</script>";
            exit;
      }

      $harga_satuan = intval($data_obat['harga_beli']);
      $total_biaya_baru = $jumlah_baru * $harga_satuan;

      $query_update = "UPDATE detail_pembelian SET id_obat = $1, jumlah_barang = $2, total_biaya = $3 WHERE id_pembelian = $4 AND id_obat = $5";

      $result_update = pg_query_params($conn, $query_update, array($id_obat_baru,      $jumlah_baru, $total_biaya_baru, $id_pembelian, $id_obat_lama));

      if ($result_update) {
            echo "<script>alert('Update successful! Stock automatically adjusted.'); window.location='detail_pembelian.php?id=$id_pembelian';</script>";
      } else {
            echo "<script>alert('Failed to update: " . pg_last_error($conn) . "'); window.location='detail_pembelian.php?id=$id_pembelian';</script>";
      }
}


// ===========================================
// AMBIL LIST OBAT & DETAIL
// ===========================================
$q_obat = pg_query($conn, "SELECT id, nama FROM obat ORDER BY nama");
?>
<html>

<head>
      <title>Purchase Details <?= $id_pembelian ?></title>
      <link rel="stylesheet" href="../style/detail.css">
</head>

<body>
      <div class="page-container">

            <h1>Purchase Details</h1>

            <h3>Transaction: <?= $transaksi['id'] ?></h3>
            <div class="transaction-header-box">
                  Employee: <?= $transaksi['pegawai_nama'] ?> <br>
                  Supplier: <?= $transaksi['supplier_nama'] ?> <br>
                  Date & Time: <?= $transaksi['tanggal_waktu'] ?>
            </div>


            <h2>Add Detail Purchase</h2>
            <div class="detail-form-box">
                  <form method="POST">
                        <div class="form-inline-group">
                              <div>
                                    <label>Drug:</label>
                                    <select name="id_obat" required>
                                          <option value="">-- choose a drug --</option>
                                          <?php while ($o = pg_fetch_assoc($q_obat)): ?>
                                                <option value="<?= $o['id'] ?>"><?= $o['nama'] ?></option>
                                          <?php endwhile; ?>
                                    </select>
                              </div>
                              <div>
                                    <label>Quantity:</label>
                                    <input type="number" name="jumlah" min="1" required>
                              </div>
                        </div>
                        <button type="submit" name="submit_detail" class="btn btn-submit">Submit</button>
                        <a href="?id=<?= $id_pembelian ?>" class="btn btn-back">Cancel</a>
                  </form>
            </div>


            <?php if ($edit_detail_data): ?>
                  <hr>
                  <h2>Edit Detail Drug: <?= $edit_detail_data['id_obat'] ?></h2>

                  <form method="POST" class="detail-form-box">

                        <input type="hidden" name="id_obat_lama" value="<?= $edit_detail_data['id_obat'] ?>">

                        <div class="form-inline-group">
                              <div>
                                    <label>Drug:</label>
                                    <select name="id_obat_baru" required>
                                          <?php
                                          // Query daftar obat untuk dropdown
                                          $q_obat2 = pg_query($conn, "SELECT id, nama FROM obat ORDER BY nama");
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
                              <a href="?id=<?= $id_pembelian ?>" class="btn btn-back">Cancel</a>
                        </div>
                  </form>
            <?php endif; ?>

            <h2>List Detail Transaksi</h2>

            <div class="table-wrapper">
                  <?php
                  // FIX: Mengubah o.harga_jual menjadi o.harga_beli untuk Purchase Details
                  $db_result = pg_query_params(
                        $conn,
                        "SELECT d.*, o.nama AS obat_nama, o.harga_beli AS harga_unit FROM detail_pembelian d JOIN obat o ON o.id = d.id_obat WHERE id_pembelian=$1 ORDER BY d.id_obat ASC",
                        array($id_pembelian)
                  );

                  if (!$db_result) {
                        echo "<table><tr><td colspan='6' style='color:red;'>QUERY GAGAL: " . pg_last_error($conn) . "</td></tr></table>";
                  } else {
                        echo "<table>
                            <thead>
                                <tr>
                                      <th>Drug ID</th>
                                      <th>Drug Name </th>
                                      <th>Quantity</th>
                                      <th>Purchase Price</th> <th>Total Price</th>    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>";
                        while ($d = pg_fetch_assoc($db_result)) {
                              echo "<tr>
                                    <td>{$d['id_obat']}</td>
                                    <td>{$d['obat_nama']}</td>
                                    <td>{$d['jumlah_barang']}</td>
                                    <td>Rp{$d['harga_unit']},00</td> 
                                    <td>Rp{$d['total_biaya']},00</td>
                                    <td>
                                          <a href='?id=" . urlencode($id_pembelian) . "&edit_detail=" . urlencode($d['id_obat']) . "' class='btn btn-edit'>Edit</a> 
                                          <a href='?id=" . urlencode($id_pembelian) . "&delete_detail=" . urlencode($d['id_obat']) . "' 
                                              onclick=\"return confirm('Are you sure you want to delete this item?');\" 
                                              class='btn btn-delete'> Delete </a>
                                    </td>
                              </tr>";
                        }
                        echo "</tbody></table>";
                  }
                  ?>
            </div> <a href="transaksi_pembelian.php" class="btn-back">← Back to Transactions</a>
      </div>
</body>

</html>

<?php include "../layout/footer.php"; ?>