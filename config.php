<?php
// Koneksi ke PostgreSQL (database FootTokzz di pgAdmin) + session login.

$host     = "localhost";
$port     = "5432";
$dbname   = "FootTokzz";
$username = "postgres";
$password = "Ryan280105";

// true = pesan error database ikut tampil di respon API (enak buat belajar). Ganti false kalau sudah dipublikasikan.
define('APP_DEBUG', true);

try {
    $koneksi = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Session dipakai untuk menyimpan siapa yang sedang login
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
