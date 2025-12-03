<?php
include '../layout/header.php';
include '../config/db.php';

// =========================
// CREATE TRANSAKSI
// =========================
if (isset($_POST['submit'])) {
      $id = $_POST['id'];
      $id_pegawai = $_POST['id_pegawai'];
      $id_supplier = $_POST['id_supplier'];

      $cek = pg_query_params($conn, "SELECT * FROM transaksi_pembelian WHERE id = $1", [$id]);

      if (pg_num_rows($cek) > 0) {
            echo "<p style='color:red;'>Purchase ID is already in use! Use another ID</p>";
      } else {
            $query_tj = "INSERT INTO transaksi_pembelian (id, id_pegawai, id_supplier)
            VALUES ($1, $2, $3)";

            $result = pg_query_params($conn, $query_tj, array($id, $id_pegawai, $id_supplier));

            if ($result) {
                  echo "<script>alert('Purchase successfully created.'); window.location='transaksi_pembelian.php';</script>";
            } else {
                  echo "<p style='color:red;'>Failed to create purchase.</p>";
            }
      }
}

// Ambil pegawai untuk dropdown
$pegawai_submit = pg_query($conn, "SELECT id, nama FROM pegawai ORDER BY nama");
if (!$pegawai_submit) {
      die("Query Employee Failed: " . pg_last_error($conn));
}


$pegawai_edit = pg_query($conn, "SELECT id, nama FROM pegawai ORDER BY nama");
if (!$pegawai_edit) {
      die("Query Employee Failed: " . pg_last_error($conn));
}
// Ambil supplier untuk dropdown
$supplier_submit = pg_query($conn, "SELECT id, nama FROM supplier ORDER BY nama");
if (!$supplier_submit) {
      die("Query Supplier Failed: " . pg_last_error($conn));
}

$supplier_edit = pg_query($conn, "SELECT id, nama FROM supplier ORDER BY nama");
if (!$supplier_edit) {
      die("Query Supplier Failed: " . pg_last_error($conn));
}

// ========================================
// UPDATE Transaksi (hanya pegawai)
// ========================================
if (isset($_POST['update'])) {
      $id_pegawai_baru = $_POST['id_pegawai'];
      $id_supplier_baru = $_POST['id_supplier'];
      $id = $_POST['id'];

      $update = pg_query_params($conn, "UPDATE transaksi_pembelian SET id_pegawai = $2, id_supplier = $3 WHERE id = $1", array($id, $id_pegawai_baru, $id_supplier_baru));

      if ($update) {
            echo "<script>alert('Update successful'); window.location='transaksi_pembelian.php';</script>";
            exit;
      } else {
            echo "<p style='color:red;'>Failed to update.</p>";
      }
}


$edit_data = null;
if (isset($_GET['edit'])) {
      $id = $_GET['edit'];
      $result = pg_query_params($conn, "SELECT * FROM transaksi_pembelian WHERE id = $1", array($id));
      $edit_data = pg_fetch_assoc($result);
}


if (isset($_GET['delete'])) {
      $id = $_GET['delete'];
      $delete_result = pg_query_params($conn, "DELETE FROM transaksi_pembelian WHERE id = $1", [$id]);

      if ($delete_result) {
            echo "<script>alert('Purchase successfully deleted.');window.location = 'transaksi_pembelian.php';</script>";
            exit;
      } else {
            echo "<p style='color:red;'>Failed to delete purchase.</p>";
      }
}
?>


<html>

<head>
      <title>Manage Purchase Transaction</title>
      <link rel="stylesheet" href="../style/supplier.css">
</head>

<body>
      <div class="page-container">

            <h1>Purchase Transactions</h1>

            <h2>Create New Transaction</h2>
            <button onclick="toggleForm()" class="btn btn-submit" style="margin-bottom: 20px;">
                  + Create New Transaction
            </button>
            <div id="addForm" style="display: none;">
                  <form method="POST" action="" class="form-box">
                        <div>
                              <label for="id">Purchase ID:</label>
                              <input type="text" name="id" required>
                        </div>
                        <div>
                              <label for="id_pegawai">Employee:</label>
                              <select name="id_pegawai" required>
                                    <option value="">-- select employee --</option>

                                    <?php while ($p = pg_fetch_assoc($pegawai_submit)) : ?>
                                          <option value="<?= $p['id'] ?>">
                                                <?= htmlspecialchars($p['nama']) ?> (<?= htmlspecialchars($p['id']) ?>)
                                          </option>
                                    <?php endwhile; ?>
                              </select>
                        </div>
                        <div>
                              <label for="id_supplier">Supplier:</label>
                              <select name="id_supplier" required>
                                    <option value="">-- select supplier --</option>

                                    <?php while ($s = pg_fetch_assoc($supplier_submit)) : ?>
                                          <option value="<?= $s['id'] ?>">
                                                <?= htmlspecialchars($s['nama']) ?> (<?= htmlspecialchars($s['id']) ?>)
                                          </option>
                                    <?php endwhile; ?>
                              </select>
                        </div>

                        <button type="submit" name="submit" class="btn btn-submit">Create Transaction</button>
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

            <?php if ($edit_data): ?>
                  <h2>Edit Transaction (ID: <?= $edit_data['id'] ?>)</h2>
                  <form method="POST" class="form-box">
                        <div>
                              <label for="id">Purchase ID:</label>
                              <input type="text" name="id" value="<?= htmlspecialchars($edit_data['id']) ?>" readonly>
                        </div>
                        <div>
                              <label>Employee:</label>
                              <select name="id_pegawai" required>
                                    <option value="">-- select employee --</option>

                                    <?php while ($p = pg_fetch_assoc($pegawai_edit)): ?>
                                          <option value="<?= htmlspecialchars($p['id']) ?>"
                                                <?= ($edit_data['id_pegawai'] == $p['id']) ? "selected" : "" ?>>
                                                <?= htmlspecialchars($p['nama']) ?> (<?= htmlspecialchars($p['id']) ?>)
                                          </option>
                                    <?php endwhile; ?>
                              </select>
                        </div>
                        <div>
                              <label for="id_supplier">Supplier:</label>
                              <select name="id_supplier" required>
                                    <option value="">-- select supplier --</option>

                                    <?php while ($s = pg_fetch_assoc($supplier_edit)): ?>
                                          <option value="<?= htmlspecialchars($s['id']) ?>"
                                                <?= ($edit_data['id_supplier'] == $s['id']) ? "selected" : "" ?>>
                                                <?= htmlspecialchars($s['nama']) ?> (<?= htmlspecialchars($s['id']) ?>)
                                          </option>
                                    <?php endwhile; ?>
                              </select>
                        </div>

                        <div class="button-group">
                              <button type="submit" name="update" class="btn btn-submit">Update</button>
                              <a href="transaksi_pembelian.php" class="btn btn-back">Cancel</a>
                        </div>
                  </form>
            <?php endif; ?>

            <h2>Purchase Transactions List</h2>

            <div class="table-wrapper">
                  <?php
                  $tj_result = pg_query($conn, "SELECT * FROM transaksi_pembelian ORDER BY id ASC");

                  if (!$tj_result) {
                        // Tampilkan pesan error di dalam tabel yang konsisten
                        echo "<table><tr><td colspan='5' style='color:red;'>QUERY FAILED: " . pg_last_error($conn) . "</td></tr></table>";
                  } else {
                        // Tambahkan thead dan tbody
                        echo "<table>
                        <thead>
                        <tr>
                              <th>Purchase ID</th>
                              <th>Date & Time</th>
                              <th>Employee ID</th>
                              <th>Supplier ID</th>
                              <th>Action</th>
                        </tr>
                        </thead>
                        <tbody>";

                        while ($row = pg_fetch_assoc($tj_result)) {
                              echo "<tr>
                              <td>{$row['id']}</td>
                              <td>{$row['tanggal_waktu']}</td>
                              <td>{$row['id_pegawai']}</td>
                              <td>{$row['id_supplier']}</td>
                              <td>
                                    <a href='detail_pembelian.php?id=" . urlencode($row['id']) . "' class='btn btn-detail'>Detail</a> 
                                    <a href='?edit=" . urlencode($row['id']) . "' class='btn btn-edit'>Edit</a> 
                                    <a href='?delete=" . urlencode($row['id']) . "' 
                                          onclick=\"return confirm('Are You Sure you want to delete transaction " . htmlspecialchars($row['id']) . "?');\" 
                                          class='btn btn-delete'> Delete </a>
                              </td>
                        </tr>";
                        }
                        echo "</tbody></table>";
                  }
                  ?>
            </div>
            <a href="index.php" class="btn-back">← Back to Home</a>
      </div>
</body>

</html>

<?php include "../layout/footer.php"; ?>