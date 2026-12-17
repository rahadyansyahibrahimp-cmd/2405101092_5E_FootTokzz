<?php
$judul   = "Panel Penjual | FootTokzz";
$halaman = 'admin';
include __DIR__ . '/includes/header.php';
?>

  <main class="container">

    <!-- ====== DASHBOARD ====== -->
    <section data-view="dashboard" data-judul="Dashboard Penjual">
      <h1 class="page-title">Dashboard penjual</h1>
      <p class="page-sub">Ringkasan toko FootTokzz. Datanya berasal dari database FootTokzz.</p>

      <!-- Kartu angka (diisi dari script.js) -->
      <div class="stat-grid" id="statGrid"></div>

      <div class="two-panels">
        <section>
          <h2 class="pay-title">Pesanan terbaru</h2>
          <div class="table-wrap" id="pesananTerbaru"></div>
        </section>
        <section>
          <h2 class="pay-title">Stok menipis</h2>
          <div id="stokMenipis"></div>
        </section>
      </div>
    </section>

    <!-- ====== KELOLA PESANAN ====== -->
    <section data-view="pesanan" data-judul="Kelola Pesanan">
      <h1 class="page-title">Kelola pesanan</h1>
      <p class="page-sub">Cek bukti pembayaran, kirim pesanan, dan tinjau pengajuan return dari pembeli.</p>

      <input class="input" id="adminSearch" type="search" placeholder="Cari nomor pesanan, nama, atau email pembeli" aria-label="Cari pesanan" style="margin-bottom:16px">
      <div class="chips" id="statusTabs" style="margin-bottom:24px"></div>
      <div class="orders" id="adminOrdersBox" aria-live="polite"></div>
    </section>

    <!-- ====== KELOLA PRODUK ====== -->
    <section data-view="produk" data-judul="Kelola Produk">
      <h1 class="page-title">Kelola produk dan stok</h1>
      <p class="page-sub">Ubah stok, diskon, dan ukuran yang habis. Perubahan langsung tersimpan ke database dan terlihat di halaman pembeli.</p>

      <div class="table-wrap">
        <table class="tabel" id="tabelProduk"></table>
      </div>

      <p style="margin:20px 0 56px"></p>
    </section>

  </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php include __DIR__ . '/includes/close.php'; ?>
