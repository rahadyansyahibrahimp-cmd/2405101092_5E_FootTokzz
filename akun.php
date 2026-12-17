<?php
$judul   = "Akun | FootTokzz";
$halaman = 'akun';
include __DIR__ . '/includes/header.php';
?>

  <main class="container">

    <!-- ====== MASUK ====== -->
    <section data-view="masuk" data-judul="Masuk">
      <div class="auth">
        <div class="auth-side">
          <div>
            <h1 id="authTitle">Masuk sebagai pelanggan</h1>
            <p id="authDesc">Lanjutkan belanja, pantau pesanan, dan ajukan return dari satu akun.</p>
          </div>
          <p id="authHint">Untuk mencoba tanpa mendaftar, pakai akun contoh:<br>
            <strong>demo@foottokzz.id</strong><br>
            <strong>demo12345</strong></p>
        </div>

        <form class="auth-form" id="loginForm" novalidate>
          <div class="role-tabs" role="tablist" aria-label="Masuk sebagai">
            <button class="role-tab" type="button" role="tab" id="tabPembeli" aria-selected="true">Pelanggan</button>
            <button class="role-tab" type="button" role="tab" id="tabAdmin" aria-selected="false">Penjual</button>
          </div>

          <div class="alert-ok" id="loginInfo" hidden role="status">
            Kamu sudah masuk. Kembali ke <a href="index.php"><u>beranda</u></a> atau masuk dengan akun lain di bawah.
          </div>

          <div class="field">
            <label for="email">Email</label>
            <input class="input" id="email" name="email" type="email" autocomplete="email" placeholder="nama@email.com">
            <p class="error" id="err-email"></p>
          </div>
          <div class="field">
            <label for="password">Kata sandi</label>
            <input class="input" id="password" name="password" type="password" autocomplete="current-password" placeholder="Kata sandi kamu">
            <p class="error" id="err-password"></p>
          </div>
          <p class="error" id="err-login" role="alert"></p>

          <button class="btn btn-yellow" type="submit" id="loginBtn">Masuk sebagai pelanggan</button>
          <p class="muted" style="margin:0">
            <a class="link-plain" href="#" id="forgotLink">Lupa kata sandi?</a>
            <span id="daftarHint">&nbsp;&middot;&nbsp; Belum punya akun? <a class="link-plain" href="#daftar">Daftar di sini</a>.</span>
          </p>
        </form>

        <form class="auth-form" id="resetForm" novalidate hidden>
          <div class="field">
            <label for="rEmail">Email terdaftar</label>
            <input class="input" id="rEmail" type="email" autocomplete="email" placeholder="nama@email.com">
          </div>
          <div class="field">
            <label for="rHp">Nomor HP terdaftar</label>
            <input class="input" id="rHp" type="tel" autocomplete="tel" placeholder="08xxxxxxxxxx">
          </div>
          <div class="field">
            <label for="rBaru">Kata sandi baru</label>
            <input class="input" id="rBaru" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter, huruf dan angka">
          </div>
          <div class="field">
            <label for="rKonfirmasi">Konfirmasi kata sandi baru</label>
            <input class="input" id="rKonfirmasi" type="password" autocomplete="new-password">
          </div>
          <p class="error" id="err-reset" role="alert"></p>
          <button class="btn btn-yellow" type="submit">Simpan kata sandi baru</button>
          <p class="muted" style="margin:0"><a class="link-plain" href="#" id="kembaliLogin">Kembali ke halaman masuk</a></p>
        </form>
      </div>
    </section>

    <!-- ====== DAFTAR ====== -->
    <section data-view="daftar" data-judul="Daftar Akun">
      <div class="auth">
        <div class="auth-side">
          <div>
            <h1>Buat akun FootTokzz</h1>
            <p>Dengan akun, kamu bisa memesan sepatu, memantau pengiriman, dan mengajukan return.</p>
          </div>
          <ul>
            <li>Cek stok per ukuran sebelum membeli</li>
            <li>Lacak status pesanan kapan saja</li>
            <li>Ajukan return dalam 14 hari</li>
          </ul>
        </div>

        <form class="auth-form" id="registerForm" novalidate>
          <div class="alert-ok" id="successBox" hidden role="status">
            Akun berhasil dibuat. Sekarang kamu bisa <a href="#masuk"><u>masuk ke akunmu</u></a>.
          </div>

          <div class="field">
            <label for="dNama">Nama lengkap</label>
            <input class="input" id="dNama" type="text" autocomplete="name" placeholder="Contoh: Rahadyansyah Ibrahim">
            <p class="error" id="err-dNama"></p>
          </div>
          <div class="field">
            <label for="dEmail">Email</label>
            <input class="input" id="dEmail" type="email" autocomplete="email" placeholder="nama@email.com">
            <p class="error" id="err-dEmail"></p>
          </div>
          <div class="field">
            <label for="dHp">Nomor HP</label>
            <input class="input" id="dHp" type="tel" autocomplete="tel" placeholder="08xxxxxxxxxx">
            <p class="error" id="err-dHp"></p>
          </div>
          <div class="field">
            <label for="dSandi">Kata sandi</label>
            <input class="input" id="dSandi" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter, huruf dan angka">
            <p class="error" id="err-dSandi"></p>
          </div>
          <div class="field">
            <label for="dKonfirmasi">Konfirmasi kata sandi</label>
            <input class="input" id="dKonfirmasi" type="password" autocomplete="new-password" placeholder="Ulangi kata sandi">
            <p class="error" id="err-dKonfirmasi"></p>
          </div>

          <button class="btn btn-yellow" type="submit">Buat akun</button>
          <p class="muted" style="margin:0">Sudah punya akun? <a class="link-plain" href="#masuk">Masuk di sini</a>.</p>
        </form>
      </div>
    </section>

    <!-- ====== PROFIL ====== -->
    <section data-view="profil" data-judul="Profil Saya">
      <h1 class="page-title">Profil saya</h1>
      <p class="page-sub">Kelola data diri, alamat pengiriman, dan kata sandi akunmu.</p>

      <div class="profile-layout">
        <aside class="profile-card">
          <div class="avatar" id="profInisial" aria-hidden="true">?</div>
          <h2 id="profNamaTampil"></h2>
          <p class="muted" id="profEmailTampil"></p>
          <dl class="profile-stats">
            <div><dt>Total pesanan</dt><dd id="profPesanan">0</dd></div>
            <div><dt>Bergabung</dt><dd id="profBergabung">-</dd></div>
          </dl>
          <a class="btn btn-yellow btn-sm" href="belanja.php#pesanan">Lihat pesanan saya</a>
        </aside>

        <div class="profile-forms">
          <form class="panel" id="profilForm" novalidate>
            <h2>Data diri dan alamat</h2>
            <div class="field">
              <label for="pNama">Nama lengkap</label>
              <input class="input" id="pNama" type="text" autocomplete="name">
              <p class="error" id="err-pNama"></p>
            </div>
            <div class="two-col">
              <div class="field">
                <label for="pEmail">Email</label>
                <input class="input" id="pEmail" type="email" readonly aria-describedby="infoEmail">
                <p class="muted small" id="infoEmail">Email tidak bisa diubah.</p>
              </div>
              <div class="field">
                <label for="pHp">Nomor HP</label>
                <input class="input" id="pHp" type="tel" autocomplete="tel" placeholder="08xxxxxxxxxx">
                <p class="error" id="err-pHp"></p>
              </div>
            </div>
            <div class="field">
              <label for="pAlamat">Alamat pengiriman</label>
              <textarea class="input" id="pAlamat" rows="3" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan"></textarea>
              <p class="error" id="err-pAlamat"></p>
            </div>
            <div class="two-col">
              <div class="field">
                <label for="pKota">Kota / kabupaten</label>
                <input class="input" id="pKota" type="text" placeholder="Contoh: Madiun">
                <p class="error" id="err-pKota"></p>
              </div>
              <div class="field">
                <label for="pPos">Kode pos</label>
                <input class="input" id="pPos" type="text" inputmode="numeric" maxlength="5" placeholder="5 digit">
                <p class="error" id="err-pPos"></p>
              </div>
            </div>
            <p class="muted small">Alamat ini otomatis terisi di bagian pembayaran.</p>
            <button class="btn btn-yellow" type="submit">Simpan profil</button>
          </form>

          <form class="panel" id="sandiForm" novalidate>
            <h2>Ganti kata sandi</h2>
            <div class="field">
              <label for="sLama">Kata sandi lama</label>
              <input class="input" id="sLama" type="password" autocomplete="current-password">
              <p class="error" id="err-sLama"></p>
            </div>
            <div class="two-col">
              <div class="field">
                <label for="sBaru">Kata sandi baru</label>
                <input class="input" id="sBaru" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter, huruf dan angka">
                <p class="error" id="err-sBaru"></p>
              </div>
              <div class="field">
                <label for="sKonfirmasi">Konfirmasi kata sandi baru</label>
                <input class="input" id="sKonfirmasi" type="password" autocomplete="new-password">
                <p class="error" id="err-sKonfirmasi"></p>
              </div>
            </div>
            <button class="btn" type="submit">Ganti kata sandi</button>
          </form>
        </div>
      </div>
    </section>

  </main>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php include __DIR__ . '/includes/close.php'; ?>
