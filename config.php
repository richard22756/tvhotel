<?php
// Konfigurasi Database XAMPP Default
$host = "localhost";
$user = "root";      // Default User XAMPP
$pass = "";          // Default Password XAMPP (Kosong)
$db   = "iptv_local"; // Nama Database yang kita buat di atas

// Membuat Koneksi
$conn = new mysqli($host, $user, $pass, $db);

// Cek Koneksi (Opsional, untuk debugging)
if ($conn->connect_error) {
    die("Koneksi Database Gagal: " . $conn->connect_error);
}

// Set Charset agar support emoji atau karakter khusus
$conn->set_charset("utf8");
?>