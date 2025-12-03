<?php
include '../layout/header.php';
include '../config/db.php';

// -------------------------
// SUBMIT DATA SUPPLIER
// -------------------------
if (isset($_POST['submit'])) {
      // 1. Ambil data
      $id = $_POST['id'];
      $nama  = $_POST['nama'];
      $alamat = $_POST['alamat'];
      $email = $_POST['email'];
      $no_telp = $_POST['no_telp'];
      $jenis = $_POST['jenis'];

      // 2. Validasi
      if ($id && $nama && $alamat && $email && $no_telp && $jenis) {

            $success = false;
            pg_query($conn, "BEGIN"); // <<< MULAI TRANSAKSI

            try {
                  // A. INSERT SUPPLIER (Induk)
                  $query_supplier = "INSERT INTO supplier (id, nama, alamat, email, no_telp) VALUES ($1, $2, $3, $4, $5)";
                  $values_supplier = array($id, $nama, $alamat, $email, $no_telp);
                  $result_supplier = pg_query_params($conn, $query_supplier, $values_supplier);

                  if (!$result_supplier) {
                        // Jika query utama gagal (misal: ID duplikat)
                        throw new Exception("Gagal INSERT Supplier: " . pg_last_error($conn));
                  }

                  // B. INSERT SUBCLASS (Anak)
                  if ($jenis == "pabrik") {
                        $jenis_produksi = $_POST['jenis_produksi'];
                        $query_sub = "INSERT INTO pabrik (id_supplier, jenis_produksi) VALUES ($1, $2)";
                        $result_sub = pg_query_params($conn, $query_sub, array($id, $jenis_produksi));
                  } elseif ($jenis == "distributor") {
                        $wilayah_cakupan = $_POST['wilayah_cakupan'];
                        $jenis_distributor = $_POST['jenis_distributor'];
                        $query_sub = "INSERT INTO distributor (id_supplier, wilayah_cakupan, jenis_distributor) VALUES ($1, $2, $3)";
                        $result_sub = pg_query_params($conn, $query_sub, array($id, $wilayah_cakupan, $jenis_distributor));
                  } elseif ($jenis == "apotek_lain") {
                        $jenis_kerjasama = $_POST['jenis_kerjasama'];
                        $query_sub = "INSERT INTO apotek_lain (id_supplier, jenis_kerjasama) VALUES ($1, $2)";
                        $result_sub = pg_query_params($conn, $query_sub, array($id, $jenis_kerjasama));
                  }

                  // PENTING: Cek hasil INSERT subclass (jika $result_sub tidak didefinisikan, asumsikan berhasil)
                  if (isset($result_sub) && !$result_sub) {
                        throw new Exception("Gagal INSERT Subclass: " . pg_last_error($conn));
                  }

                  // Jika semua query sukses:
                  pg_query($conn, "COMMIT"); // <<< SIMPAN PERMANEN
                  echo "<p style='color:green;'>Data supplier berhasil ditambahkan!</p>";
                  // header("Location: supplier.php");
                  // exit;

            } catch (Exception $e) {
                  pg_query($conn, "ROLLBACK"); // <<< BATALKAN SEMUA PERUBAHAN
                  echo "<p style='color:red;'>Gagal menambahkan data: " . $e->getMessage() . "</p>";
            }
      } else {
            echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi.</p>";
      }
}
if (isset($_POST['update'])) {
      $id      = $_POST['id'];
      $nama    = $_POST['nama'];
      $alamat  = $_POST['alamat'];
      $email   = $_POST['email'];
      $no_telp = $_POST['no_telp'];
      $jenis   = $_POST['jenis'];

      $jenis_produksi    = $_POST['jenis_produksi'] ?? null;
      $wilayah_cakupan   = $_POST['wilayah_cakupan'] ?? null;
      $jenis_distributor = $_POST['jenis_distributor'] ?? null;
      $jenis_kerjasama   = $_POST['jenis_kerjasama'] ?? null;

      if ($id && $nama && $alamat && $email && $no_telp && $jenis) {

            pg_query($conn, "BEGIN");

            try {
                  // Update supplier
                  $query_supplier = "UPDATE supplier SET nama = $2, alamat = $3, email = $4, no_telp = $5 WHERE id = $1";
                  $values_supplier = array($id, $nama, $alamat, $email, $no_telp);
                  $result_supplier = pg_query_params($conn, $query_supplier, $values_supplier);

                  if (!$result_supplier) {
                        throw new Exception("Gagal UPDATE Supplier: " . pg_last_error($conn));
                  }

                  // Hapus subclass lama
                  pg_query_params($conn, "DELETE FROM pabrik WHERE id_supplier=$1", array($id));
                  pg_query_params($conn, "DELETE FROM distributor WHERE id_supplier=$1", array($id));
                  pg_query_params($conn, "DELETE FROM apotek_lain WHERE id_supplier=$1", array($id));

                  // Insert subclass baru (Berdasarkan jenis)
                  if ($jenis == 'pabrik') {
                        $query_sub = "INSERT INTO pabrik (id_supplier, jenis_produksi) VALUES ($1, $2)";
                        $result_sub = pg_query_params($conn, $query_sub, array($id, $jenis_produksi));
                  } elseif ($jenis == 'distributor') {
                        $query_sub = "INSERT INTO distributor (id_supplier, wilayah_cakupan, jenis_distributor) VALUES ($1, $2, $3)";
                        $result_sub = pg_query_params($conn, $query_sub, array($id, $wilayah_cakupan, $jenis_distributor));
                  } elseif ($jenis == 'apotek_lain') {
                        $query_sub = "INSERT INTO apotek_lain (id_supplier, jenis_kerjasama) VALUES ($1, $2)";
                        $result_sub = pg_query_params($conn, $query_sub, array($id, $jenis_kerjasama));
                  }

                  if (isset($result_sub) && !$result_sub) {
                        throw new Exception("Gagal INSERT Subclass baru: " . pg_last_error($conn));
                  }

                  // Jika semua sukses, simpan perubahan
                  pg_query($conn, "COMMIT");
                  echo "<p style='color:green;'>Data supplier berhasil diperbarui!</p>";
                  header("Location: supplier.php");
                  exit;
            } catch (Exception $e) {
                  // Jika ada error, batalkan semua perubahan
                  pg_query($conn, "ROLLBACK");
                  echo "<p style='color:red;'>Gagal memperbarui data: " . $e->getMessage() . "</p>";
            }
      } else {
            echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi.</p>";
      }
}

$edit_data = null;
if (isset($_GET['edit'])) {
      $id = $_GET['edit'];

      $query_edit = "SELECT s.*,
            CASE 
                WHEN p.id_supplier IS NOT NULL THEN 'pabrik'
                WHEN d.id_supplier IS NOT NULL THEN 'distributor'
                WHEN a.id_supplier IS NOT NULL THEN 'apotek_lain'
            END AS jenis,

            p.jenis_produksi,
            d.wilayah_cakupan,
            d.jenis_distributor,
            a.jenis_kerjasama

            FROM supplier s
            LEFT JOIN pabrik p ON p.id_supplier = s.id
            LEFT JOIN distributor d ON d.id_supplier = s.id
            LEFT JOIN apotek_lain a ON a.id_supplier = s.id
            WHERE s.id = $1";
      $result_supplier = pg_query_params($conn, $query_edit, array($id));
      if ($result_supplier) {
            $edit_data = pg_fetch_assoc($result_supplier);
      } else {
            echo "<p style='color:red;'>Gagal mengambil data untuk edit: " . pg_last_error($conn) . "</p>";
      }
}

if (isset($_GET['delete'])) {
      $id = $_GET['delete'];

      // Hapus subclass dulu
      pg_query_params($conn, "DELETE FROM pabrik WHERE id_supplier=$1", array($id));
      pg_query_params($conn, "DELETE FROM distributor WHERE id_supplier=$1", array($id));
      pg_query_params($conn, "DELETE FROM apotek_lain WHERE id_supplier=$1", array($id));

      // Hapus supplier
      pg_query_params($conn, "DELETE FROM supplier WHERE id=$1", array($id));

      header("Location: supplier.php");
      exit;
}
?>

<html>

<head>
      <title>Manage Supplier</title>
      <link rel="stylesheet" href="../style/supplier.css">
</head>

<body>

      <div class="page-container">
            <h1>Supplier Management</h1>
            <h2>Add New Supplier</h2>

            <button onclick="toggleForm()" class="btn btn-submit" style="margin-bottom: 20px;">
                  + Add New Supplier
            </button>
            <div id="addForm" style="display: none;">
            <form method="POST" action="" class="form-box">
                  <div>
                        <label for="id">Supplier ID:</label>
                        <input type="text" id="id" name="id" required>
                  </div>
                  <div>
                        <label for="nama">Name:</label>
                        <input type="text" id="nama" name="nama" required>
                  </div>
                  <div>
                        <label for="alamat">Address:</label>
                        <input type="text" id="alamat" name="alamat" required>
                  </div>
                  <div>
                        <label for="email">Email:</label>
                        <input type="text" id="email" name="email">
                  </div>
                  <div>
                        <label for="no_telp">Phone:</label>
                        <input type="text" id="no_telp" name="no_telp">
                  </div>

                  <div>
                        <label for="jenis">Supplier Type:</label>
                        <select name="jenis" id="jenis" onchange="showFields()" required>
                              <option value="">--Select--</option>
                              <option value="pabrik">Factory</option>
                              <option value="distributor">Distributor</option>
                              <option value="apotek_lain">Other Pharmacy</option>
                        </select>
                  </div>

                  <div id="pabrik" style="display:none;">
                        <label for="jenis_produksi">Production Type:</label>
                        <input type="text" id="jenis_produksi" name="jenis_produksi">
                  </div>

                  <div id="distributor" style="display:none;">
                        <label for="wilayah_cakupan">Coverage Area:</label>
                        <input type="text" id="wilayah_cakupan" name="wilayah_cakupan">
                        <label for="jenis_distributor">Distributor Type:</label>
                        <input type="text" id="jenis_distributor" name="jenis_distributor">
                  </div>
                  <div id="apotek_lain" style="display:none;">
                        <label for="jenis_kerjasama">Cooperation Type:</label>
                        <input type="text" id="jenis_kerjasama" name="jenis_kerjasama">
                  </div>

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

            <script>
                  function showFields() {
                        let jenis = document.getElementById('jenis').value;

                        document.getElementById('pabrik').style.display = 'none';
                        document.getElementById('distributor').style.display = 'none';
                        document.getElementById('apotek_lain').style.display = 'none';

                        if (jenis === 'pabrik')
                              document.getElementById('pabrik').style.display = 'block';
                        else if (jenis === 'distributor')
                              document.getElementById('distributor').style.display = 'block';
                        else if (jenis === 'apotek_lain')
                              document.getElementById('apotek_lain').style.display = 'block';
                  }


                  function showFieldsEdit(jenis) {
                        // ID yang ditargetkan di sini harus cocok dengan ID div di form edit
                        const pabrikDiv = document.getElementById('pabrik_edit_div');
                        const distributorDiv = document.getElementById('distributor_edit_div');
                        const apotekDiv = document.getElementById('apotek_lain_edit_div');

                        // Sembunyikan semua dulu
                        if (pabrikDiv) pabrikDiv.style.display = 'none';
                        if (distributorDiv) distributorDiv.style.display = 'none';
                        if (apotekDiv) apotekDiv.style.display = 'none';

                        // Tampilkan yang sesuai
                        if (jenis === 'pabrik' && pabrikDiv)
                              pabrikDiv.style.display = 'block';
                        else if (jenis === 'distributor' && distributorDiv)
                              distributorDiv.style.display = 'block';
                        else if (jenis === 'apotek_lain' && apotekDiv)
                              apotekDiv.style.display = 'block';
                  }

                  // Tambahkan ini untuk memanggil fungsi saat halaman selesai dimuat 
                  // (agar atribut khusus yang SEKARANG dipilih tampil saat form dibuka)
                  window.onload = function() {
                        const editSelect = document.getElementById('jenis_edit');
                        if (editSelect) {
                              showFieldsEdit(editSelect.value);
                        }
                  };
            </script>

            <?php if ($edit_data): ?>
                  <h2>Edit Supplier: <?php echo htmlspecialchars($edit_data['nama']); ?></h2>

                  <form method="POST" action="" class="form-box">
                        <div>
                              <label>Supplier ID</label>
                              <input type="text" value="<?php echo htmlspecialchars($edit_data['id']); ?>" readonly>
                        </div>
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($edit_data['id']); ?>">
                        <input type="hidden" name="jenis" value="<?php echo htmlspecialchars($edit_data['jenis']); ?>">

                        <div>
                              <label>Name</label>
                              <input type="text" name="nama" required
                                    value="<?php echo htmlspecialchars($edit_data['nama']); ?>">
                        </div>
                        <div>
                              <label>Address</label>
                              <input type="text" name="alamat" required
                                    value="<?php echo htmlspecialchars($edit_data['alamat']); ?>">
                        </div>
                        <div>
                              <label>Email</label>
                              <input type="text" name="email" required
                                    value="<?php echo htmlspecialchars($edit_data['email']); ?>">
                        </div>
                        <div>
                              <label>Phone</label>
                              <input type="text" name="no_telp" required
                                    value="<?php echo htmlspecialchars($edit_data['no_telp']); ?>">
                        </div>
                        <div>
                              <label>Supplier Type</label>
                              <select name="jenis" id="jenis_edit" onchange="showFieldsEdit(this.value)" required>
                                    <?php
                                    $current_jenis = htmlspecialchars($edit_data['jenis']);
                                    $options = [
                                          'pabrik' => 'Factory',
                                          'distributor' => 'Distributor',
                                          'apotek_lain' => 'Other Pharmacy'
                                    ];

                                    foreach ($options as $value => $label) {
                                          $selected = ($current_jenis == $value) ? 'selected' : '';
                                          echo "<option value=\"{$value}\" {$selected}>{$label}</option>";
                                    }
                                    ?>
                              </select>
                        </div>

                        <div id="pabrik_edit_div" style="display:none;">
                              <label>Production Type</label>
                              <input type="text" name="jenis_produksi" value="<?php echo htmlspecialchars($edit_data['jenis_produksi'] ?? ''); ?>">
                        </div>

                        <div id="distributor_edit_div" style="display:none;">
                              <label>Coverage Area</label>
                              <input type="text" name="wilayah_cakupan" value="<?php echo htmlspecialchars($edit_data['wilayah_cakupan'] ?? ''); ?>">
                              <label>Distributor Type</label>
                              <input type="text" name="jenis_distributor" value="<?php echo htmlspecialchars($edit_data['jenis_distributor'] ?? ''); ?>">
                        </div>

                        <div id="apotek_lain_edit_div" style="display:none;">
                              <label>Cooperation Type</label>
                              <input type="text" name="jenis_kerjasama" value="<?php echo htmlspecialchars($edit_data['jenis_kerjasama'] ?? ''); ?>">
                        </div>

                        <div class="button-group">
                              <button type="submit" name="update" class="btn btn-submit">Update</button>
                              <a href="supplier.php" class="btn btn-back">Cancel</a>
                        </div>
                  </form>
            <?php endif; ?>


            <h2>Supplier List</h2>

            <div class="table-wrapper">
                  <table>
                        <thead>
                              <tr>
                                    <th>Supplier ID</th>
                                    <th>Name</th>
                                    <th>Address</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Type</th>
                                    <th>Actions</th>
                              </tr>
                        </thead>
                        <tbody>
                              <?php
                              $query = "SELECT s.*, CASE WHEN p.id_supplier IS NOT NULL THEN 'Pabrik' WHEN d.id_supplier IS NOT NULL THEN 'Distributor' WHEN a.id_supplier IS NOT NULL THEN 'Apotek' ELSE 'Unknown' END AS jenis FROM supplier s
                              LEFT JOIN pabrik p ON p.id_supplier = s.id
                              LEFT JOIN distributor d ON d.id_supplier = s.id
                              LEFT JOIN apotek_lain a ON a.id_supplier = s.id
                              ORDER BY s.id ASC";
                              $supplier_result = pg_query($conn, $query);
                              if (!$supplier_result) {
                                    echo "<tr><td colspan='7' style='color:red;'>QUERY GAGAL: " . pg_last_error($conn) . "</td></tr>";
                              } else {
                                    while ($row = pg_fetch_assoc($supplier_result)) {
                                          echo "<tr>
                                    <td>{$row['id']}</td>
                                    <td>{$row['nama']}</td>
                                    <td>{$row['alamat']}</td>
                                    <td>{$row['email']}</td>
                                    <td>{$row['no_telp']}</td>
                                    <td>{$row['jenis']}</td>
                                    <td>
                                    <a href='?edit=" . urlencode($row['id']) . "' class='btn btn-edit'>Edit</a> 
                                    <a href='?delete=" . urlencode($row['id']) . "' 
                                          onclick=\" return confirm('Yakin ingin menghapus " . htmlspecialchars($row['id']) . " ?');\" class='btn btn-delete'>Delete</a>
                                    </td>
                              </tr>";
                              }
                              }
                              ?>
                        </tbody>
                  </table>
            </div>
            <a href="index.php" class="btn-back">← Back to Home</a>
      </div>
</body>

</html>

<?php include "../layout/footer.php"; ?>