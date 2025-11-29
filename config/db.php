<?php
$host = 'localhost';
$dbname = 'eka_farma_company';
$user = 'postgres';
$password = '@Hakim296';

$conn = pg_connect("host=$host dbname=$dbname user=$user password=$password");
if (!$conn) {
      die("Koneksi gagal: " . pg_last_error());
}

// Set search_path
pg_query($conn, "SET search_path TO ekaFarmaCompany");
