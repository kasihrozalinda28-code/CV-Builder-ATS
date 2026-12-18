
<?php
date_default_timezone_set('Asia/Jakarta');

$host = "localhost";
$user = "root";
$password = "";
$database = "cv_builder_ats";
$port = 3308;

$conn = mysqli_connect($host, $user, $password, $database, $port);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Mengatur waktu database ke WIB
mysqli_query($conn, "SET time_zone = '+07:00'");

?>
