<?php
$judul   = "Ajukan Return | FootTokzz";
$halaman = 'return';
include __DIR__ . '/includes/header.php';
?>

  <main class="container">
    <h1 class="page-title">Ajukan return</h1>
    <p class="page-sub">Pesanan <strong id="orderId">-</strong>. Return maksimal 14 hari setelah paket diterima.</p>

    <!-- Kalau pesanan tidak boleh direturn, bagian ini yang muncul -->
    <div class="empty" id="returnError" hidden>
      <h3>Return tidak bisa diajukan</h3>
      <p id="returnErrorText">Pesanan tidak ditemukan.</p>
      <a class="btn btn-yellow btn-sm" href="belanja.php#pesanan">Kembali ke pesanan</a>
    </div>

    <div id="returnContent">
      <form id="returnForm" novalidate style="max-width:640px;margin-bottom:56px">

        <h2 class="pay-title">1. Barang yang direturn</h2>
        <div class="option-list" id="itemList"></div>
        <p class="error" id="err-barang"></p>

        <h2 class="pay-title">2. Alasan dan penyelesaian</h2>
        <div class="field">
          <label for="alasan">Alasan return</label>
          <select class="select" id="alasan" name="alasan">
            <option value="">Pilih alasan</option>
            <option value="Barang rusak atau cacat">Barang rusak atau cacat</option>
            <option value="Salah kirim">Salah kirim</option>
            <option value="Ukuran tidak sesuai">Ukuran tidak sesuai</option>
            <option value="Tidak sesuai ekspektasi">Tidak sesuai ekspektasi</option>
            <option value="Berubah pikiran">Berubah pikiran</option>
          </select>
          <p class="info-bayar" id="infoAlasan" hidden></p>
          <p class="error" id="err-alasan"></p>
        </div>
        <div class="field">
          <label for="keterangan">Ceritakan masalahnya</label>
          <textarea class="input" id="keterangan" name="keterangan" rows="4" placeholder="Jelaskan kondisi barang (minimal 10 huruf)"></textarea>
          <p class="error" id="err-keterangan"></p>
        </div>
        <div class="field">
          <label for="solusi">Penyelesaian yang diinginkan</label>
          <select class="select" id="solusi" name="solusi">
            <option value="">Pilih penyelesaian</option>
            <option value="Refund dana">Refund dana</option>
            <option value="Tukar ukuran">Tukar ukuran</option>
            <option value="Tukar produk lain">Tukar produk lain</option>
          </select>
          <p class="error" id="err-solusi"></p>
        </div>

        <h2 class="pay-title">3. Bukti</h2>
        <div class="field">
          <label for="bukti">Foto atau video unboxing (JPG, PNG, atau MP4, maksimal 5 MB)</label>
          <input class="input" id="bukti" name="bukti" type="file" accept=".jpg,.jpeg,.png,.mp4">
          <p class="error" id="err-bukti"></p>
        </div>

        <div class="alert-ok" id="returnSuccess" hidden role="status">
          Pengajuan return terkirim. Penjual akan meninjaunya. Kamu akan diarahkan ke riwayat pesanan.
        </div>

        <button class="btn btn-yellow" type="submit" id="returnBtn">Kirim pengajuan return</button>
      </form>
    </div>
  </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php include __DIR__ . '/includes/close.php'; ?>
