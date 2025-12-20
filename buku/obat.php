<?php
include "../layout/header.php";
include '../config/db.php';

// -------------------------
// Submit Data Obat
// -------------------------
if (isset($_POST['submit'])) {
      $id = $_POST['id'];
      $nama  = $_POST['nama'];
      $harga_beli = $_POST['harga_beli'];
      $harga_jual = $_POST['harga_jual'];
      $tanggal_kadaluwarsa = $_POST['tanggal_kadaluwarsa'];
      if ($id && $nama && is_numeric($harga_beli) && is_numeric($harga_jual) && $tanggal_kadaluwarsa) {
            $query_obat = "INSERT INTO obat (id, nama, harga_beli, harga_jual, tanggal_kadaluwarsa) VALUES ($1, $2, $3, $4, $5)";

            $values_obat = array($id, $nama, $harga_beli, $harga_jual, $tanggal_kadaluwarsa);

            $result_obat = pg_query_params($conn, $query_obat, $values_obat);
            if ($result_obat) {
                  echo "<script>alert('data successfully entered'); window.location='obat.php';</script>";
                  exit;
            } else {
                  echo "<p style='color:red;'>Failed to add data: " . pg_last_error($conn) . "</p>";
            }
      } else {
            echo "<p style='color:red;'>Invalid input. Make sure all fields are filled and qty ≥ 0.</p>";
      }
}

// -------------------------
// Update Data Obat
// -------------------------
if (isset($_POST['update'])) {
      $id = $_POST['id'];
      $nama  = $_POST['nama'];
      $harga_beli = $_POST['harga_beli'];
      $harga_jual = $_POST['harga_jual'];
      $jumlah = $_POST['jumlah'];
      $tanggal_kadaluwarsa = $_POST['tanggal_kadaluwarsa'];

      if ($id && $nama && is_numeric($harga_beli) && is_numeric($harga_jual) && is_numeric($jumlah) && $tanggal_kadaluwarsa) {
            $query_obat = "UPDATE obat SET nama = $2, harga_beli = $3, harga_jual = $4, tanggal_kadaluwarsa = $5 WHERE id = $1";
            $values_obat = array($id, $nama, $harga_beli, $harga_jual, $tanggal_kadaluwarsa);

            $result_obat = pg_query_params($conn, $query_obat, $values_obat);
            if ($result_obat) {

                  $id_obat = $id;

                  $stock_query = "UPDATE stock SET jumlah = $2 WHERE id_obat = $1";
                  $stock_values = array($id, $jumlah);
                  $stock_result = pg_query_params($conn, $stock_query, $stock_values);
                  if ($stock_result) {
                        // Kedua query (obat & stock) berhasil
                        echo "<script>alert('data successfully updated'); window.location='obat.php';</script>";
                  } else {
                        // Query stock gagal, mungkin perlu rollback di lingkungan produksi
                        echo "<p style='color:red;'>Failed to update stock data: " . pg_last_error($conn) . "</p>";
                  }
            } else {
                  echo "<p style='color:red;'>Failed to update data: " . pg_last_error($conn) . "</p>";
            }
      } else {
            echo "<p style='color:red;'>Invalid input. Make sure all fields are filled and qty ≥ 0.</p>";
      }
}
$edit_data = null;
if (isset($_GET['edit'])) {
      $id = $_GET['edit'];

      $query_edit = "SELECT o.id, o.nama, o.harga_beli, o.harga_jual, o.tanggal_kadaluwarsa,s.jumlah FROM obat o LEFT JOIN stock s ON o.id = s.id_obat WHERE o.id = $1";

      $result = pg_query_params($conn, $query_edit, array($id));
      $edit_data = pg_fetch_assoc($result);
}

// -------------------------
// Delete Data Obat
// -------------------------
if (isset($_GET['delete'])) {
      $id_obat_delete = $_GET['delete'];
      $success = false;
      pg_query($conn, "BEGIN");
      try {
            $query_stock = "DELETE FROM stock WHERE id_obat = $1";
            $result_stock = pg_query_params($conn, $query_stock, array($id_obat_delete));
            if (!$result_stock) {
                  throw new Exception("Gagal menghapus stok: " . pg_last_error($conn));
            }
            $query_obat = "DELETE FROM obat WHERE id = $1";
            $result_obat = pg_query_params($conn, $query_obat, array($id_obat_delete));
            if (!$result_obat) {
                  throw new Exception("Gagal menghapus data obat: " . pg_last_error($conn));
            }
            $success = true;
      } catch (Exception $e) {
            pg_query($conn, "ROLLBACK");
            echo "<script>alert('Failed to delete drug data: " . $e->getMessage() . "'); window.location='obat.php';</script>";
            // Hentikan eksekusi di sini agar pesan terlihat, lalu tidak lanjut COMMIT
            exit;
      }
      if ($success) {
            pg_query($conn, "COMMIT");
            echo "<script>alert('Drug and stock data for ID $id_obat_delete successfully deleted.'); window.location='obat.php';</script>";
            exit;
      }
}
?>

<!DOCTYPE html>
<html>

<head>
      <title>Manage Drug</title>
      <link rel="stylesheet" href="../style/main.css">
</head>

<body>

      <div class="page-container">

            <h1>Drug Management</h1>

            <!-- =======================
      FORM INPUT (CREATE)
      ======================== -->
            <h2>Add New Drug</h2>
            <button onclick="toggleForm()" class="btn btn-submit" style="margin-bottom: 20px;">
                  + Add New Drug
            </button>

            <div id="addForm" style="display: none;">

                  <form method="POST" action="" class="form-box">
                        <label for="id">Drug ID:</label>
                        <input type="text" id="id" name="id" required>

                        <label for="nama">Drug Name:</label>
                        <input type="text" id="nama" name="nama" required>

                        <label for="harga_beli">Purchase Price:</label>
                        <input type="number" id="harga_beli" name="harga_beli" required min="0">

                        <label for="harga_jual">Selling Price:</label>
                        <input type="number" id="harga_jual" name="harga_jual" required min="0">

                        <label for="tanggal_kadaluwarsa">Expired Date:</label>
                        <input type="date" id="tanggal_kadaluwarsa" name="tanggal_kadaluwarsa" required>

                        <button type="submit" name="submit" class="btn btn-submit">Submit</button>

                        <button type="button" onclick="toggleForm()" class="btn " style="margin-left: 1px;">Cancel</button>
                  </form>
            </div>

            <script>
                  function toggleForm() {
                        var form = document.getElementById("addForm");

                        // Cek jika form sedang sembunyi (none), maka tampilkan (block)
                        if (form.style.display === "none") {
                              form.style.display = "block";
                        } else {
                              // Jika sedang tampil, maka sembunyikan
                              form.style.display = "none";
                        }
                  }
            </script>



            <!-- =======================
      FORM EDIT
      ======================== -->
            <?php if ($edit_data): ?>

                  <h2>Edit Drug: <?php echo htmlspecialchars($edit_data['nama']); ?></h2>

                  <form method="POST" action="" class="form-box">

                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($edit_data['id']); ?>">

                        <label>Drug ID:</label>
                        <input type="text" value="<?php echo htmlspecialchars($edit_data['id']); ?>" readonly>

                        <label>Drug Name:</label>
                        <input type="text" name="nama" required
                              value="<?php echo htmlspecialchars($edit_data['nama']); ?>">

                        <label>Purchase Price:</label>
                        <input type="number" name="harga_beli" required min="1"
                              value="<?php echo htmlspecialchars($edit_data['harga_beli']); ?>">

                        <label>Selling Price:</label>
                        <input type="number" name="harga_jual" required min="1"
                              value="<?php echo htmlspecialchars($edit_data['harga_jual']); ?>">

                        <label>Quantity:</label>
                        <input type="number" name="jumlah" required min="1"
                              value="<?php echo htmlspecialchars($edit_data['jumlah']); ?>">

                        <label>Expired Date:</label>
                        <input type="date" name="tanggal_kadaluwarsa" required
                              value="<?php echo htmlspecialchars($edit_data['tanggal_kadaluwarsa']); ?>">

                        <button type="submit" name="update" class="btn btn-submit">Update</button>
                        <a href="obat.php" class="btn-back">Cancel</a>

                  </form>

            <?php endif; ?>



            <!-- =======================
      TABEL LIST OBAT
      ======================== -->

            <h2>Drug List</h2>

            <div class="table-wrapper">
                  <table>
                        <thead>
                              <tr>
                                    <th>ID</th>
                                    <th>Drug Name</th>
                                    <th>Purchase Price</th>
                                    <th>Selling Price</th>
                                    <th>Quantity</th>
                                    <th>Expired Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                              </tr>
                        </thead>

                        <tbody>
                              <?php
                              $stok_result = pg_query(
                                    $conn,
                                    "SELECT v.id, v.nama, o.harga_beli, o.harga_jual, s.jumlah, v.tanggal_kadaluwarsa, v.status_obat FROM view_status_obat v JOIN obat o ON v.id = o.id LEFT JOIN stock s ON v.id = s.id_obat ORDER BY v.id"
                              );

                              while ($row = pg_fetch_assoc($stok_result)):
                              ?>
                                    <tr>
                                          <td><?= $row['id'] ?></td>
                                          <td><?= $row['nama'] ?></td>
                                          <td>Rp<?= $row['harga_beli'] ?></td>
                                          <td>Rp<?= $row['harga_jual'] ?></td>
                                          <td><?= $row['jumlah'] ?></td>
                                          <td><?= $row['tanggal_kadaluwarsa'] ?></td>
                                          <td>
                                                <?php
                                                $status = $row['status_obat'];
                                                if ($status === 'EXPIRED') {
                                                      echo "<span style='color:red;font-weight:bold;'>EXPIRED</span>";
                                                } elseif ($status === 'NEAR_EXPIRED') {
                                                      echo "<span style='color:orange;font-weight:bold;'>NEAR EXPIRED</span>";
                                                } else {
                                                      echo "<span style='color:green;'>SAFE</span>";
                                                }
                                                ?>
                                          </td>
                                          <td>
                                                <a href="?edit=<?= urlencode($row['id']) ?>" class="btn btn-edit">Edit</a>
                                                <a href="?delete=<?= urlencode($row['id']) ?>"
                                                      onclick="return confirm('Are you sure you want to delete <?= htmlspecialchars($row['id']) ?>?');"
                                                      class="btn btn-delete">
                                                      Delete
                                                </a>
                                          </td>
                                    </tr>
                              <?php endwhile; ?>
                        </tbody>

                  </table>
            </div>
            <a href="index.php" class="btn-back">← Back to Home</a>
      </div>

</body>

</html>

<?php include "../layout/footer.php"; ?>