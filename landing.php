<?php
$judul   = "FootTokzz | Sepatu Original, Ukuran Pas";
$deskripsi = 'FootTokzz toko sepatu online: Nike, Adidas, Jordan, Converse, New Balance, Puma, Vans, dan Onitsuka Tiger. Cek stok per ukuran, return 14 hari.';
$halaman = 'landing';
include __DIR__ . '/includes/header.php';
?>

  <main>
    <!-- Hero -->
    <section class="hero">
      <div class="container">
        <div>
          <h1>Foot<span class="z">Tokzz</span></h1>
          <p style="text-align: justify;">FootTokzz adalah destinasi utama footwear yang menghadirkan koleksi sneaker terbaik dari merek merek
            ternama dunia, seperti Nike, Jordan, Adidas, New Balance, Puma, Converse, Vans, dan Onitsuka Tiger. </p>
          <div class="hero-actions">
            <a class="btn btn-dark" href="index.php#koleksi">Belanja sekarang</a>
            <a class="btn" href="akun.php#daftar" data-tamu>Daftar akun gratis</a>
          </div>
        </div>
        <div class="hero-art">
          <img id="heroShoe" src="" alt="Sepatu Air Jordan 1 Low merah putih" width="240" height="170">
          <span class="hero-note">Diskon sampai 30%</span>
        </div>
      </div>
    </section>


    <!-- Keunggulan toko -->
    <section class="section">
      <div class="container">
        <div class="section-head">
          <div>
            <h2>Kenapa belanja di FootTokzz</h2>
            <p>Beli sepatu online sering bikin ragu soal ukuran dan keaslian. Ini yang kami siapkan.</p>
          </div>
        </div>
        <div class="features">
          <div class="feature">
            <h3>Sepatu original</h3>
            <p>Produk dari brand resmi seperti Nike, Adidas, Jordan, dan Onitsuka Tiger.</p>
          </div>
          <div class="feature">
            <h3>Stok per ukuran</h3>
            <p>Ukuran 39 sampai 44 ditampilkan jelas. Ukuran yang habis langsung dinonaktifkan.</p>
          </div>
          <div class="feature">
            <h3>Return 14 hari</h3>
            <p>Salah ukuran atau barang rusak? Ajukan return maksimal 14 hari setelah paket diterima.</p>
          </div>
          <div class="feature">
            <h3>Bayar mudah</h3>
            <p>Transfer BCA, Mandiri, DANA, atau GoPay. Cukup unggah bukti pembayarannya.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Produk pilihan (diisi dari script.js) -->
    <section class="section" style="padding-top:0">
      <div class="container">
        <div class="section-head">
          <div>
            <h2>Pilihan untuk kamu</h2>
            <p>Beberapa sepatu yang paling sering dilirik pengunjung.</p>
          </div>
          <a class="btn btn-sm" href="index.php#koleksi">Lihat semua koleksi</a>
        </div>
        <div class="grid" id="featuredGrid"></div>
      </div>
    </section>

    <!-- Cara belanja -->
    <section class="section" style="padding-top:0">
      <div class="container">
        <div class="section-head">
          <div><h2>Cara belanja</h2></div>
        </div>
        <ol class="steps">
          <li><h3>Pilih sepatu</h3><p>Cari di koleksi, filter per brand atau kategori, lalu buka halaman detailnya.</p></li>
          <li><h3>Masukkan keranjang</h3><p>Pilih ukuran dan jumlah, lalu tekan Tambah ke keranjang.</p></li>
          <li><h3>Bayar</h3><p>Isi alamat, pilih kurir dan metode bayar, lalu unggah bukti transfer.</p></li>
          <li><h3>Tunggu paket</h3><p>Pantau status pesananmu di halaman Pesanan sampai paket sampai.</p></li>
        </ol>
      </div>
    </section>

    <!-- Ajakan daftar (disembunyikan kalau sudah login) -->
    <section class="section" style="padding-top:0" data-tamu>
      <div class="container">
        <div class="promo">
          <div>
            <h2>Siap cari sepatu barumu?</h2>
            <p>Buat akun gratis untuk memesan, memantau pengiriman, dan mengajukan return.</p>
          </div>
          <div class="hero-actions">
            <a class="btn btn-yellow" href="akun.php#daftar">Daftar sekarang</a>
            <a class="btn" href="akun.php#masuk">Sudah punya akun</a>
          </div>
        </div>
      </div>
    </section>
  </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php include __DIR__ . '/includes/close.php'; ?>
