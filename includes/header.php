<?php
// config.php harus dimuat paling awal (sebelum ada output HTML) supaya session login bisa dimulai
require_once __DIR__ . '/../config.php';

/**
 * Header bersama semua halaman.
 * Variabel yang diisi dari halaman pemanggil sebelum include:
 *   $judul      -> isi <title>
 *   $halaman    -> nilai data-page pada <body> (dipakai script.js)
 *   $deskripsi  -> (opsional) meta description
 */
$judul     = $judul     ?? 'FootTokzz';
$halaman   = $halaman   ?? '';
$deskripsi = $deskripsi ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($judul, ENT_QUOTES, 'UTF-8') ?></title>
<?php if ($deskripsi !== ''): ?>
  <meta name="description" content="<?= htmlspecialchars($deskripsi, ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>
  <link rel="stylesheet" href="style.css">
</head>
<body data-page="<?= htmlspecialchars($halaman, ENT_QUOTES, 'UTF-8') ?>">

  <header id="navbar"></header>
