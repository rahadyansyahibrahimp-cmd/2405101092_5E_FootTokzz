<?php
$judul   = "FootTokzz | Toko Sepatu Multi-Brand";
$deskripsi = 'FootTokzz menjual sepatu Nike, Adidas, Jordan, Converse, New Balance, Puma, Vans, dan Onitsuka Tiger dalam satu toko online.';
$halaman = 'home';
include __DIR__ . '/includes/header.php';
?>

  <main>
    <!-- Banner halaman koleksi (hero besar ada di landing.php) -->
    <section class="page-banner">
      <div class="container">
        <h1>Koleksi FootTokzz</h1>
        <p>Delapan brand, ukuran 39 sampai 44. Filter, cari, lalu pilih sepatumu.</p>
      </div>
    </section>



    <!-- Brand -->
    <section class="section" id="brand">
      <div class="container">
        <div class="section-head">
          <div>
            <h2>Pilih brand favoritmu</h2>
            <p>Boleh pilih lebih dari satu brand. Daftar koleksi di bawah ikut berubah.</p>
          </div>
        </div>
        <div class="chips" id="brandChips"></div>
      </div>
    </section>

    <!-- Kategori -->
    <section class="section" style="padding-top:0">
      <div class="container">
        <div class="section-head">
          <div><h2>Belanja per kategori</h2></div>
        </div>
        <div class="cat-grid" id="catGrid"></div>
      </div>
    </section>

    <!-- Koleksi -->
    <section class="section" id="koleksi" style="padding-top:0">
      <div class="container">
        <div class="section-head">
          <div>
            <h2>Koleksi sepatu</h2>
            <p>Cari berdasarkan nama atau brand, lalu urutkan sesuai harga.</p>
          </div>
        </div>
        <div class="toolbar">
          <input class="input" id="searchInput" type="search" placeholder="Cari sepatu, misalnya Samba atau Puma" aria-label="Cari sepatu">
          <select class="select" id="sortSelect" aria-label="Urutkan produk">
            <option value="default">Urutan awal</option>
            <option value="low">Harga terendah</option>
            <option value="high">Harga tertinggi</option>
          </select>
        </div>
        <p class="result-info" id="resultInfo" aria-live="polite"></p>
        <div class="grid grid-3" id="productGrid"></div>
        <nav class="pagination" id="pagination" aria-label="Halaman produk"></nav>
      </div>
    </section>

    <!-- Promo -->
    <section class="section" style="padding-top:0">
      <div class="container">
        <div class="promo">
          <div>
            <h2>Diskon sampai 30% untuk koleksi pilihan</h2>
            <p>Puma Suede Classic, New Balance 530, Adidas Ultraboost Light, dan beberapa lainnya sedang turun harga.</p>
          </div>
          <button class="btn btn-yellow" type="button" id="promoBtn">Lihat sepatu diskon</button>
        </div>
      </div>
    </section>

    <!-- Kebijakan & FAQ -->
    <section class="section" id="kebijakan" style="padding-top:0">
      <div class="container policy">
        <div>
          <div class="section-head"><div><h2>Kebijakan pengembalian</h2>
            <p>Sepatu tidak sesuai? Ajukan return dari halaman pesanan.</p></div></div>
          <ul class="policy-list">
            <li><b>14 hari</b> sejak paket diterima untuk mengajukan return.</li>
            <li>Sepatu harus baru, belum dipakai, dan tag masih lengkap.</li>
            <li>Produk diskon hanya bisa direturn jika rusak, salah kirim, atau hilang.</li>
            <li>Video unboxing wajib untuk klaim rusak, salah kirim, atau hilang.</li>
            <li>Refund 7-14 hari kerja setelah barang return diterima dan dicek.</li>
          </ul>
        </div>
        <div id="faq">
          <div class="section-head"><div><h2>Pertanyaan umum</h2></div></div>
          <details>
            <summary>Berapa lama batas waktu return?</summary>
            <p>Pengajuan return paling lambat 14 hari setelah paket kamu terima.</p>
          </details>
          <details>
            <summary>Siapa yang menanggung ongkir return?</summary>
            <p>Toko menanggung ongkir jika sepatu rusak atau salah kirim. Untuk alasan lain, ongkir return ditanggung pembeli.</p>
          </details>
          <details>
            <summary>Kapan uang refund masuk?</summary>
            <p>Estimasi 7-14 hari kerja setelah barang return diterima dan kondisinya sesuai. Nominal refund tidak termasuk ongkir dan potongan voucher.</p>
          </details>
          <details>
            <summary>Apakah saya bisa membatalkan pesanan?</summary>
            <p>Bisa, selama pesanan masih berstatus Menunggu Pembayaran. Buka halaman Pesanan lalu pilih Batalkan pesanan.</p>
          </details>
        </div>
      </div>
    </section>
  </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php include __DIR__ . '/includes/close.php'; ?>
