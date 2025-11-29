<?php
include "../layout/header.php";
include '../config/db.php';

// -------------------------
// TAMBA OBAT
// -------------------------
if (isset($_POST['submit'])) {
      $id = $_POST['id'];
      $nama  = $_POST['nama'];
      $harga = $_POST['harga'];
      $jumlah = $_POST['jumlah'];
      $tanggal_kadaluwarsa = $_POST['tanggal_kadaluwarsa'];
      if ($id && $nama && is_numeric($harga) && is_numeric($jumlah) && $tanggal_kadaluwarsa) {
            $query_obat = "INSERT INTO obat (id, nama, harga, tanggal_kadaluwarsa) VALUES ($1, $2, $3, $4)";

            $values_obat = array($id, $nama, $harga, $tanggal_kadaluwarsa);

            $result_obat = pg_query_params($conn, $query_obat, $values_obat);
            if ($result_obat) {

                  $id_obat = $id;

                  $stock_query = "INSERT INTO stock (id_obat, jumlah) VALUES ($1, $2)";
                  $stock_values = array($id_obat, $jumlah);
                  $stock_result = pg_query_params($conn, $stock_query, $stock_values);
                  if ($stock_result) {
                        // Kedua query (obat & stock) berhasil
                        echo "<p style='color:green;'>Data obat dan stok berhasil ditambahkan!</p>";
                        header("Location: obat.php");
                        exit;
                  } else {
                        // Query stock gagal, mungkin perlu rollback di lingkungan produksi
                        echo "<p style='color:red;'>Gagal menambahkan data stok: " . pg_last_error($conn) . "</p>";
                  }
            } else {
                  echo "<p style='color:red;'>Gagal menambahkan data: " . pg_last_error($conn) . "</p>";
            }
      } else {
            echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi dan qty ≥ 0.</p>";
      }
}

// -------------------------
// UPDATE OBAT
// -------------------------
if (isset($_POST['update'])) {
      $id = $_POST['id'];
      $nama  = $_POST['nama'];
      $harga = $_POST['harga'];
      $jumlah = $_POST['jumlah'];
      $tanggal_kadaluwarsa = $_POST['tanggal_kadaluwarsa'];
      if ($id && $nama && is_numeric($harga) && is_numeric($jumlah) && $tanggal_kadaluwarsa) {
            $query_obat = "UPDATE obat SET nama = $2, harga = $3, tanggal_kadaluwarsa = $4 WHERE id = $1";
            $values_obat = array($id, $nama, $harga, $tanggal_kadaluwarsa);

            $result_obat = pg_query_params($conn, $query_obat, $values_obat);
            if ($result_obat) {

                  $id_obat = $id;

                  $stock_query = "UPDATE stock SET jumlah = $2 WHERE id_obat = $1";
                  $stock_values = array($id, $jumlah);
                  $stock_result = pg_query_params($conn, $stock_query, $stock_values);
                  if ($stock_result) {
                        // Kedua query (obat & stock) berhasil
                        echo "<p style='color:green;'>Data obat dan stok berhasil ditambahkan!</p>";
                  } else {
                        // Query stock gagal, mungkin perlu rollback di lingkungan produksi
                        echo "<p style='color:red;'>Gagal menambahkan data stok: " . pg_last_error($conn) . "</p>";
                  }
                  header("Location: obat.php");
                  exit;
            } else {
                  echo "<p style='color:red;'>Gagal menambahkan data: " . pg_last_error($conn) . "</p>";
            }
      } else {
            echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi dan qty ≥ 0.</p>";
      }
}
$edit_data = null;
if (isset($_GET['edit'])) {
      $id = $_GET['edit'];

      $query_edit = "SELECT o.id, o.nama, o.harga, o.tanggal_kadaluwarsa,s.jumlah FROM obat o LEFT JOIN stock s ON o.id = s.id_obat WHERE o.id = $1";

      $result = pg_query_params($conn, $query_edit, array($id));
      $edit_data = pg_fetch_assoc($result);
}

// -------------------------
// DELETE OBAT
// -------------------------
if (isset($_GET['delete'])) {
      $id_obat_delete = $_GET['delete'];

      $query_stock = "DELETE FROM stock WHERE id_obat = $1";
      $result_stock = pg_query_params($conn, $query_stock, array($id_obat_delete));

      if ($result_stock) {
            $query_obat = "DELETE FROM obat WHERE id = $1";
            $result_obat = pg_query_params($conn, $query_obat, array($id_obat_delete));

            if ($result_obat) {
                  echo "<p style='color:green;'>Obat dan data stok untuk ID $id_obat_delete berhasil dihapus lengkap.</p>";
                  header("Location: obat.php");
                  exit;
            } else {
                  echo "<p style='color:red;'>Gagal menghapus data obat: " . pg_last_error($conn) . "</p>";
            }
      } else {
            echo "<p style='color:red;'>Gagal menghapus data stok: " . pg_last_error($conn) . "</p>";
      }
}

?>

<!DOCTYPE html>
<html>

<head>
      <title>CRUD Obat</title>
      <style>
            body {
                  font-family: Arial;
                  margin: 40px;
            }

            table {
                  width: 100%;
                  border-collapse: collapse;
                  margin-top: 20px;
            }

            table,
            th,
            td {
                  border: 1px solid #aaa;
                  padding: 8px;
            }

            th {
                  background: #eee;
            }

            input[type=text],
            input[type=number] {
                  width: 100%;
                  padding: 6px;
            }
      </style>
</head>

<body>
      <h1>Drug Data</h1>

      <h2>Input Drug Data</h2>
      <form method="POST" action="">
            <div>
                  <label for="id">Drug ID:</label>
                  <input type="text" id="id" name="id" required>
            </div>
            <div>
                  <label for="nama">Drug Name:</label>
                  <input type="text" id="nama" name="nama" required>
            </div>
            <div>
                  <label for="harga">Price:</label>
                  <input type="number" id="harga" name="harga" required min="0">
            </div>
            <div>
                  <label for="jumlah">Quantity:</label>
                  <input type="number" id="jumlah" name="jumlah" required min="1">
            </div>
            <div>
                  <label for="tanggal_kadaluwarsa">Expired Date:</label>
                  <input type="date" id="tanggal_kadaluwarsa" name="tanggal_kadaluwarsa" required>
            </div>
            <button type="submit" name="submit">Submit</button>
      </form>

      <?php if ($edit_data): ?>
            <h2>Edit Data Obat: <?php echo htmlspecialchars($edit_data['nama']); ?></h2>
            <form method="POST" action="">
                  <input type="hidden" name="id" value="<?php echo htmlspecialchars($edit_data['id']); ?>">
                  <div>
                        <label for="id_display">Drug ID:</label>
                        <input type="text" id="id_display" value="<?php echo htmlspecialchars($edit_data['id']); ?>" readonly>
                  </div>
                  <br>
                  <div>
                        <label for="nama">Drug Name:</label>
                        <input type="text" id="nama" name="nama" required value="<?php echo htmlspecialchars($edit_data['nama']); ?>">
                  </div>
                  <div>
                        <label for="harga">Price:</label>
                        <input type="number" id="harga" name="harga" required min="1" value="<?php echo htmlspecialchars($edit_data['harga']); ?>">
                  </div>
                  <div>
                        <label for="jumlah">Quantity:</label>
                        <input type="number" id="jumlah" name="jumlah" required min="1" value="<?php echo htmlspecialchars($edit_data['jumlah']); ?>">
                  </div>
                  <div>
                        <label for="tanggal_kadaluwarsa">Expired Date:</label>
                        <input type="date" id="tanggal_kadaluwarsa" name="tanggal_kadaluwarsa" required value="<?php echo htmlspecialchars($edit_data['tanggal_kadaluwarsa']); ?>">
                  </div>
                  <button type="submit" name="update">Perbarui Data & Stok</button>
                  <a href="obat.php" style="margin-left: 10px;">Batal Edit</a>
            </form>
      <?php endif; ?>

      <h2>Drug List</h2>
      <?php
      $stok_result = pg_query($conn, "SELECT o.id, o.nama, o.harga, s.jumlah, o.tanggal_kadaluwarsa FROM obat o LEFT JOIN stock s ON o.id = s.id_obat ORDER BY o.id");
      if (!$stok_result) {
            // Tampilkan pesan error 
            echo "<tr><td colspan='4' style='color:red;'>QUERY GAGAL: " . pg_last_error($conn) . "</td></tr>";
            echo "</table>"; // Tutup tag table agar tampilan tidak kacau
            die(); // Hentikan eksekusi setelah error
      }
      echo "<table>
                  <tr>
                        <th>ID</th>
                        <th>Drug Name</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Expired Date</th>
                        <th>Action</th>
                  </tr>";
      while ($row = pg_fetch_assoc($stok_result)) {
            echo "<tr>
            <td>{$row['id']}</td>
            <td>{$row['nama']}</td>
            <td>Rp{$row['harga']},00</td>
            <td>{$row['jumlah']}</td>
            <td>{$row['tanggal_kadaluwarsa']}</td>
            <td><a href='?edit=" . urlencode($row['id']) . "'>Edit</a> |
                  <a href='?delete=" . urlencode($row['id']) . "' onclick=\"return confirm('Yakin ingin menghapus " . htmlspecialchars($row['id']) . "?');\">Delete</a>
            </td>
      </tr>";
      }
      echo "</table>";
      ?>

</body>

</html>

<?php include "../layout/footer.php";  ?>