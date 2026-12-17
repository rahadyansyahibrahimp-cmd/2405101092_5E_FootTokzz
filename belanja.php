<?php
$judul   = "Belanja | FootTokzz";
$halaman = 'belanja';
include __DIR__ . '/includes/header.php';
?>

  <main class="container">

    <!-- ====== KERANJANG ====== -->
    <section data-view="keranjang" data-judul="Keranjang">
      <h1 class="page-title">Keranjang belanja</h1>
      <p class="page-sub">Periksa ukuran dan jumlah sepatu sebelum lanjut ke pembayaran.</p>

      <!-- Tampil kalau keranjang kosong -->
      <div class="empty" id="cartEmpty" hidden>
        <h3>Keranjangmu masih kosong</h3>
        <p>Pilih sepatu dari koleksi, lalu tekan Tambah ke keranjang.</p>
        <a class="btn btn-yellow btn-sm" href="index.php#koleksi">Mulai belanja</a>
      </div>

      <div class="pay-layout" id="cartContent">
        <!-- Daftar barang diisi oleh script.js -->
        <div class="cart-list" id="cartList"></div>

        <aside class="summary" aria-label="Ringkasan belanja">
          <h2 class="pay-title" style="margin-top:0">Ringkasan belanja</h2>
          <div class="sum-row"><span>Jumlah barang</span><span id="cartJumlah">0 pasang</span></div>
          <div class="sum-row total"><span>Subtotal</span><span id="cartTotal">Rp0</span></div>
          <p class="muted" style="margin:10px 0 14px;font-size:.9rem">Ongkos kirim dihitung di bagian pembayaran.</p>
          <p class="error" id="cartWarn" role="alert"></p>
          <button class="btn btn-yellow" type="button" id="checkoutBtn" style="width:100%">Lanjut ke pembayaran</button>
          <button class="btn btn-sm" type="button" id="clearBtn" style="width:100%;margin-top:10px">Kosongkan keranjang</button>
        </aside>
      </div>
    </section>

    <!-- ====== RIWAYAT PESANAN ====== -->
    <section data-view="pesanan" data-judul="Riwayat Pesanan">
      <h1 class="page-title">Riwayat pesanan</h1>
      <p class="page-sub">Pantau status pesanan dan batalkan yang belum dibayar.</p>

      <div class="chips" id="statusTabs" style="margin-bottom:24px"></div>
      <div class="orders" id="ordersBox" aria-live="polite"></div>
    </section>

    <!-- ====== PEMBAYARAN ====== -->
    <section data-view="bayar" data-judul="Pembayaran">
      <h1 class="page-title">Pembayaran</h1>
      <p class="page-sub">Pesanan <strong id="orderId">-</strong>. Isi alamat pengiriman, pilih kurir dan metode bayar, lalu unggah bukti transfer.</p>

      <!-- Kalau pesanan tidak ditemukan atau sudah dibayar, bagian ini yang muncul -->
      <div class="empty" id="payError" hidden>
        <h3>Pesanan tidak bisa dibayar</h3>
        <p>Pesanan tidak ditemukan, sudah dibayar, atau sudah dibatalkan.</p>
        <a class="btn btn-yellow btn-sm" href="belanja.php#pesanan">Kembali ke pesanan</a>
      </div>

      <div class="pay-layout" id="payContent">

        <!-- Form pembayaran -->
        <form id="payForm" novalidate>

          <h2 class="pay-title">1. Alamat pengiriman</h2>
          <div class="field">
            <label for="nama">Nama penerima</label>
            <input class="input" id="nama" name="nama" type="text" placeholder="Nama lengkap penerima">
            <p class="error" id="err-nama"></p>
          </div>
          <div class="field">
            <label for="hp">Nomor HP penerima</label>
            <input class="input" id="hp" name="hp" type="tel" placeholder="08xxxxxxxxxx">
            <p class="error" id="err-hp"></p>
          </div>
          <div class="field">
            <label for="alamat">Alamat lengkap</label>
            <textarea class="input" id="alamat" name="alamat" rows="3" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan"></textarea>
            <p class="error" id="err-alamat"></p>
          </div>
          <div class="two-col">
            <div class="field">
              <label for="kota">Kota / Kabupaten</label>
              <input class="input" id="kota" name="kota" type="text" placeholder="Contoh: Madiun">
              <p class="error" id="err-kota"></p>
            </div>
            <div class="field">
              <label for="pos">Kode pos</label>
              <input class="input" id="pos" name="pos" type="text" inputmode="numeric" maxlength="5" placeholder="5 digit">
              <p class="error" id="err-pos"></p>
            </div>
          </div>
          <div class="field">
            <label for="catatan">Catatan ukuran (boleh dikosongkan)</label>
            <input class="input" id="catatan" name="catatan" type="text" placeholder="Contoh: kalau ukuran 43 habis, kirim 42">
          </div>

          <h2 class="pay-title">2. Kurir pengiriman</h2>
          <div class="field">
            <select class="select" id="kurir" name="kurir" aria-label="Pilih kurir">
              <option value="">Pilih kurir</option>
              <option value="JNE">JNE Reguler (Rp15.000)</option>
              <option value="J&T">J&amp;T Express (Rp18.000)</option>
              <option value="SiCepat">SiCepat Reguler (Rp17.000)</option>
            </select>
            <p class="error" id="err-kurir"></p>
          </div>

          <h2 class="pay-title">3. Metode pembayaran</h2>
          <div class="option-list">
            <label class="option"><input type="radio" name="metode" value="Transfer BCA"> Transfer bank BCA</label>
            <label class="option"><input type="radio" name="metode" value="Transfer Mandiri"> Transfer bank Mandiri</label>
            <label class="option"><input type="radio" name="metode" value="DANA"> DANA</label>
            <label class="option"><input type="radio" name="metode" value="GoPay"> GoPay</label>
          </div>
          <p class="info-bayar" id="infoBayar" hidden></p>
          <p class="error" id="err-metode"></p>

          <h2 class="pay-title">4. Bukti pembayaran</h2>
          <div class="field">
            <label for="bukti">Unggah bukti transfer (JPG, PNG, atau PDF, maksimal 2 MB)</label>
            <input class="input" id="bukti" name="bukti" type="file" accept=".jpg,.jpeg,.png,.pdf">
            <p class="error" id="err-bukti"></p>
          </div>

          <div class="alert-ok" id="paySuccess" hidden role="status">
            Bukti pembayaran terkirim. Status pesanan sekarang Diproses. Kamu akan diarahkan ke riwayat pesanan.
          </div>

          <button class="btn btn-yellow" type="submit" id="payBtn">Kirim bukti pembayaran</button>
        </form>

        <!-- Ringkasan pesanan -->
        <aside class="summary" aria-label="Ringkasan pesanan">
          <h2 class="pay-title" style="margin-top:0">Ringkasan pesanan</h2>
          <div id="summaryItems"></div>
          <div class="sum-row"><span>Subtotal</span><span id="sumSubtotal">-</span></div>
          <div class="sum-row"><span>Ongkos kirim</span><span id="sumOngkir">Pilih kurir dulu</span></div>
          <div class="sum-row total"><span>Total bayar</span><span id="sumTotal">-</span></div>
        </aside>
      </div>
    </section>

  </main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<!-- Modal Form Pengembalian / Retur -->
<div id="modalReturn" class="modal-return">
  <div class="modal-content">
    <span class="close-btn" onclick="closeReturnModal()">&times;</span>
    <h2>Pengajuan Pengembalian Barang</h2>
    <form id="formReturn" onsubmit="handleReturnSubmit(event)">
      <div class="form-group">
        <label for="orderId">ID Pesanan / Nomor Transaksi:</label>
        <input type="text" id="orderId" name="orderId" placeholder="Contoh: FTZ-10023" required />
      </div>

      <div class="form-group">
        <label for="returnReason">Alasan Pengembalian:</label>
        <select id="returnReason" name="returnReason" required>
          <option value="">-- Pilih Alasan --</option>
          <option value="Ukuran Tidak Sesuai">Ukuran Tidak Sesuai</option>
          <option value="Barang Cacat/Rusak">Barang Cacat / Rusak</option>
          <option value="Produk Berbeda">Produk Tidak Sesuai Pesanan</option>
          <option value="Lainnya">Lainnya</option>
        </select>
      </div>

      <div class="form-group">
        <label for="returnNotes">Catatan Tambahan:</label>
        <textarea id="returnNotes" name="returnNotes" rows="4" placeholder="Jelaskan kondisi barang..."></textarea>
      </div>

      <div class="form-group">
        <label for="returnFoto">Unggah Foto Bukti:</label>
        <input type="file" id="returnFoto" name="returnFoto" accept="image/*" required />
      </div>

      <button type="submit" class="btn-submit-return">Kirim Pengajuan Retur</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/includes/close.php'; ?>
