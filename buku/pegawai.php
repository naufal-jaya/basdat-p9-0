<?php
include '../layout/header.php';
include '../config/db.php';

?>

<html>

<head>
      <title>CRUD pegawai</title>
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

      <h2>Drug List</h2>
      <?php
      $stok_result = pg_query($conn, "SELECT * FROM pegawai");
      if (!$stok_result) {
            // Tampilkan pesan error 
            echo "<tr><td colspan='4' style='color:red;'>QUERY GAGAL: " . pg_last_error($conn) . "</td></tr>";
            echo "</table>"; // Tutup tag table agar tampilan tidak kacau
            die(); // Hentikan eksekusi setelah error
      }
      echo "<table>
                  <tr>
                        <th>ID</th>
                        <th>Employee Name</th>
                        <th>Employee Adress</th>
                        <th>Phone</th>
                  </tr>";
      while ($row = pg_fetch_assoc($stok_result)) {
            echo "<tr>
            <td>{$row['id']}</td>
            <td>{$row['nama']}</td>
            <td>{$row['alamat']}</td>
            <td>{$row['no_telp']}</td>
            <td><a href='?edit=" . urlencode($row['id']) . "'>Edit</a> |
                  <a href='?delete=" . urlencode($row['id']) . "' onclick=\"return confirm('Yakin ingin menghapus " . htmlspecialchars($row['id']) . "?');\">Delete</a>
            </td>
      </tr>";
      }
      echo "</table>";
      ?>
</body>

</html>