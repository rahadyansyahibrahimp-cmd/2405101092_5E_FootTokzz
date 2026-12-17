<?php
$judul   = "Detail Produk | FootTokzz";
$halaman = 'detail';
include __DIR__ . '/includes/header.php';
?>

  <main class="container">
    <p class="crumb"><a href="index.php">Beranda</a> / <a href="index.php#koleksi">Koleksi</a> / <span id="crumbName">Produk</span></p>

    <!-- Isi detail diisi oleh script.js berdasarkan ?id= di alamat halaman -->
    <section class="detail" id="detailBox"></section>

    <section class="section" id="relatedSection" style="padding-top:0">
      <div class="section-head"><div><h2 id="relatedTitle">Produk lainnya</h2></div></div>
      <div class="grid" id="related"></div>
    </section>
  </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php include __DIR__ . '/includes/close.php'; ?>
