<?php
// config/db.php
// ini file buat nyambungin web kita ke database MySQL pake mysqli bawaan PHP

$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'dochelp_db';

// buka koneksi ke database
$conn = new mysqli($host, $user, $password, $dbname);

// jika gagal konek, hentikan script dan tampilkan pesan error
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// set charset biar support huruf apa aja & ga error pas render teks
$conn->set_charset("utf8mb4");
