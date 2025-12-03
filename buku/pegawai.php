<?php
include '../layout/header.php';
include '../config/db.php';

// -------------------------
// SUBMIT DATA PEGAWAI
// -------------------------
if (isset($_POST['submit'])) {
      $id = $_POST['id'];
      $nama  = $_POST['nama'];
      $alamat = $_POST['alamat'];
      $no_telp = $_POST['no_telp'];
      if ($id && $nama && $alamat && $no_telp) {
            $query_pegawai = "INSERT INTO pegawai (id, nama, alamat, no_telp) VALUES ('$id', '$nama', '$alamat', '$no_telp')";
            $result_pegawai = pg_query($conn, $query_pegawai);
            if ($result_pegawai) {
                  echo "<script>alert('Data successfully entered'); window.location='pegawai.php';</script>";
                  exit;
            } else {
                  echo "<p style='color:red;'>Gagal menambahkan data: " . pg_last_error($conn) . "</p>";
            }
      } else {
            echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi.</p>";
      }
}
if (isset($_POST['update'])) {
      $id = $_POST['id'];
      $nama  = $_POST['nama'];
      $alamat = $_POST['alamat'];
      $no_telp = $_POST['no_telp'];
      if ($id && $nama && $alamat && $no_telp) {
            $query_employee = "UPDATE pegawai SET nama = $2, alamat = $3, no_telp = $4 WHERE id = $1";
            $result_employee = pg_query_params($conn, $query_employee, array($id, $nama, $alamat, $no_telp));
            if ($result_employee) {
                  echo "<script>alert('Data successfully updated'); window.location='pegawai.php';</script>";
                  exit;
                  exit;
            } else {
                  echo "<p style='color:red;'>Gagal memperbarui data: " . pg_last_error($conn) . "</p>";
            }
      } else {
            echo "<p style='color:red;'>Input tidak valid. Pastikan semua kolom terisi.</p>";
      }
}
$edit_data = null;
if (isset($_GET['edit'])) {
      $id = $_GET['edit'];
      $result = pg_query_params($conn, "SELECT * FROM pegawai WHERE id = $1", array($id));
      $edit_data = pg_fetch_assoc($result);
}
if (isset($_GET['delete'])) {
      $id_employee_delete = $_GET['delete'];
      $delete_query = "DELETE FROM pegawai WHERE id = $1";
      $delete_result = pg_query_params($conn, $delete_query, array($id_employee_delete));
      if ($delete_result) {
            echo "<script>alert('Employee successfully deleted');window.location = 'pegawai.php';</script>";
            exit;
      } else {
            echo "<p style='color:red;'>Gagal menghapus data: " . pg_last_error($conn) . "</p>";
      }
}

?>

<!DOCTYPE html>
<html>

<head>
      <title>Employee Management</title>
      <link rel="stylesheet" href="../style/main.css">
</head>

<body>

      <div class="page-container">

            <h1>Employee Management</h1>

            <!-- =========================
            FORM INPUT (CREATE)
            ========================== -->
            <h2>Add New Employee</h2>
            <button onclick="toggleForm()" class="btn btn-submit" style="margin-bottom: 20px;">
                  + Add New Employee
            </button>
            <div id="addForm" style="display: none;">
                  <form method="POST" action="" class="form-box">

                        <label>Employee ID:</label>
                        <input type="text" name="id" required>

                        <label>Employee Name:</label>
                        <input type="text" name="nama" required>

                        <label>Address:</label>
                        <input type="text" name="alamat" required>

                        <label>Phone:</label>
                        <input type="text" name="no_telp" required>

                        <button type="submit" name="submit" class="btn btn-submit">Submit</button>
                        <button type="button" onclick="toggleForm()" class="btn " style="margin-left: 1px;">Cancel</button>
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


            <!-- =========================
            FORM UPDATE (EDIT)
            ========================== -->
            <?php if ($edit_data): ?>

                  <h2>Edit Employee: <?= htmlspecialchars($edit_data['nama']); ?></h2>

                  <form method="POST" action="" class="form-box">

                        <label>Employee ID:</label>
                        <input type="text" name="id" readonly
                              value="<?= htmlspecialchars($edit_data['id']); ?>">

                        <label>Employee Name:</label>
                        <input type="text" name="nama" required
                              value="<?= htmlspecialchars($edit_data['nama']); ?>">

                        <label>Address:</label>
                        <input type="text" name="alamat" required
                              value="<?= htmlspecialchars($edit_data['alamat']); ?>">
                        <label>Phone:</label>
                        <input type="text" name="no_telp" required
                              value="<?= htmlspecialchars($edit_data['no_telp']); ?>">
                        <button type="submit" name="update" class="btn btn-submit">Update</button>
                        <a href="pegawai.php" class="btn-back">Cancel</a>
                  </form>
            <?php endif; ?>

            <!-- =========================
            TABEL LIST PEGAWAI
            ========================== -->

            <h2>Employee List</h2>

            <div class="table-wrapper">
                  <table>
                        <thead>
                              <tr>
                                    <th>ID</th>
                                    <th>Employee Name</th>
                                    <th>Address</th>
                                    <th>Phone</th>
                                    <th>Action</th>
                              </tr>
                        </thead>

                        <tbody>
                              <?php
                              $employee_result = pg_query($conn, "SELECT * FROM pegawai ORDER BY id ASC");

                              if (!$employee_result) {
                                    echo "<tr><td colspan='5' style='color:red;'>QUERY FAILED: " . pg_last_error($conn) . "</td></tr>";
                              }

                              while ($row = pg_fetch_assoc($employee_result)):
                              ?>
                                    <tr>
                                          <td><?= $row['id'] ?></td>
                                          <td><?= $row['nama'] ?></td>
                                          <td><?= $row['alamat'] ?></td>
                                          <td><?= $row['no_telp'] ?></td>

                                          <td>
                                                <a href="?edit=<?= urlencode($row['id']) ?>" class="btn btn-edit">Edit</a>
                                                <a href="?delete=<?= urlencode($row['id']) ?>"
                                                      onclick="return confirm('Delete employee <?= htmlspecialchars($row['id']) ?>?');"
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