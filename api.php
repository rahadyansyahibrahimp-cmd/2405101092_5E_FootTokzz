<?php
require __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const EMAIL_DEMO    = 'demo@foottokzz.id';
const MAKS_PER_ITEM = 5;
const ALASAN_BEBAS  = ['Barang rusak atau cacat', 'Salah kirim'];   // boleh dipakai untuk produk diskon
const ALASAN_RETURN = ['Barang rusak atau cacat', 'Salah kirim', 'Ukuran tidak sesuai', 'Tidak sesuai ekspektasi', 'Berubah pikiran'];
const SOLUSI_RETURN = ['Refund dana', 'Tukar ukuran', 'Tukar produk lain'];


function jawab(array $data, $kode = 200) {
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function gagal($pesan, $kode = 400, array $errors = []) {
    jawab(['ok' => false, 'pesan' => $pesan, 'errors' => (object)$errors], $kode);
}

function sesi() {
    return $_SESSION['user'] ?? null;
}

function wajibLogin($peran = null) {
    $u = sesi();
    if (!$u) gagal('Silakan masuk dulu.', 401);
    if ($peran && $u['role'] !== $peran) gagal('Akun ini tidak punya izin untuk aksi tersebut.', 403);
    return $u;
}

function iso($s) {
    return $s ? (new DateTime($s))->format('c') : null;
}

function bersih($t) {
    return preg_replace('/[\s-]/', '', (string)$t);
}

function cekHp($hp) {
    return (bool)preg_match('/^(\+62|62|0)8[0-9]{8,12}$/', $hp);
}

function cekSandi($s) {
    return strlen($s) >= 8 && preg_match('/[A-Za-z]/', $s) && preg_match('/[0-9]/', $s);
}

function panjang($t) {
    // hitung jumlah karakter (UTF-8) tanpa memerlukan ekstensi mbstring
    return preg_match_all('/./su', trim((string)$t));
}

function kosongJadiNull($t) {
    $t = trim((string)$t);
    return $t === '' ? null : $t;
}

/** Menerima satu file upload. Mengembalikan [namaFileTersimpan|null, pesanError] */
function terimaBerkas($kunci, array $mimeOk, $maksMB, $awalan, $wajib, $pesanWajib, $namaFormat) {
    $f = $_FILES[$kunci] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return [null, $wajib ? $pesanWajib : ''];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) return [null, "Ukuran file maksimal $maksMB MB."];
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return [null, 'File gagal diunggah, coba lagi.'];
    if ($f['size'] > $maksMB * 1024 * 1024) return [null, "Ukuran file maksimal $maksMB MB."];

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($mimeOk[$mime])) return [null, "Format file harus $namaFormat."];

    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $nama = $awalan . '-' . bin2hex(random_bytes(8)) . '.' . $mimeOk[$mime];
    if (!move_uploaded_file($f['tmp_name'], "$dir/$nama")) return [null, 'File gagal disimpan di server.'];
    return [$nama, ''];
}

function hapusBerkas($nama) {
    if ($nama) @unlink(__DIR__ . '/uploads/' . basename($nama));
}

/** Menggabungkan item yang sama dan memeriksa bentuk datanya. Mengembalikan daftar [id,size,qty] */
function rapikanItem($items) {
    if (!is_array($items)) gagal('Data barang tidak valid.');
    $gabung = [];
    foreach ($items as $it) {
        $id = (int)($it['id'] ?? 0);
        $size = (int)($it['size'] ?? 0);
        $qty = (int)($it['qty'] ?? 0);
        if ($id < 1 || $size < 39 || $size > 44 || $qty < 1) gagal('Data barang tidak valid.');
        $k = "$id-$size";
        $gabung[$k] = ['id' => $id, 'size' => $size, 'qty' => ($gabung[$k]['qty'] ?? 0) + $qty];
    }
    return array_values($gabung);
}

/* ---------- baca permintaan ---------- */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') gagal('Metode tidak diizinkan.', 405);
// header ini tidak bisa dikirim form dari situs lain, jadi sekaligus jadi pengaman CSRF sederhana
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'fetch') gagal('Permintaan tidak valid.', 400);

if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && empty($_POST) && empty($_FILES)
    && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) {
    gagal('Ukuran data yang dikirim melebihi batas server (post_max_size di php.ini).', 413);
}

if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) $in = [];
} else {
    $in = $_POST;
}

$aksi = $_GET['aksi'] ?? '';
$db = $koneksi;

/* ---------- AKUN ---------- */

function aksi_daftar($db, $in) {
    $nama  = trim($in['nama'] ?? '');
    $email = strtolower(trim($in['email'] ?? ''));
    $hp    = bersih($in['hp'] ?? '');
    $sandi = (string)($in['sandi'] ?? '');

    $e = [];
    if (panjang($nama) < 3) $e['dNama'] = 'Nama lengkap minimal 3 huruf.';
    if (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email)) $e['dEmail'] = 'Format email belum benar, contoh: nama@email.com.';
    if (!cekHp($hp)) $e['dHp'] = 'Nomor HP harus diawali 08 atau +62 dan 10-13 digit.';
    if (!cekSandi($sandi)) $e['dSandi'] = 'Kata sandi minimal 8 karakter, berisi huruf dan angka.';
    if ($e) gagal('Masih ada isian yang perlu diperbaiki.', 422, $e);

    try {
        // kata sandi di-hash di PostgreSQL (pgcrypto, bcrypt) sama seperti akun contoh di file SQL
        // password = teks asli, HANYA agar bisa dilihat di pgAdmin. Hapus kolom ini sebelum website dipublikasikan.
        $st = $db->prepare("INSERT INTO users (nama, email, no_hp, password_hash, password, role)
                            VALUES (:n, :e, :h, crypt(:p, gen_salt('bf')), :p2, 'pembeli')");
        $st->execute([':n' => $nama, ':e' => $email, ':h' => $hp, ':p' => $sandi, ':p2' => $sandi]);
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23505') gagal('Email ini sudah terdaftar.', 422, ['dEmail' => 'Email ini sudah terdaftar. Gunakan email lain.']);
        throw $ex;
    }
    jawab(['ok' => true]);
}

function aksi_masuk($db, $in) {
    $email = strtolower(trim($in['email'] ?? ''));
    $sandi = (string)($in['sandi'] ?? '');
    $peran = ($in['peran'] ?? '') === 'admin' ? 'admin' : 'pembeli';

    $st = $db->prepare("SELECT id, nama, email, role FROM users WHERE email = :e AND password_hash = crypt(:p, password_hash)");
    $st->execute([':e' => $email, ':p' => $sandi]);
    $u = $st->fetch();

    if (!$u) {
        usleep(400000);  // memperlambat tebak-tebakan kata sandi
        gagal('Email atau kata sandi salah. Periksa lagi' . ($peran === 'pembeli' ? ', atau daftar akun baru.' : '.'), 422);
    }
    if ($u['role'] !== $peran) {
        gagal($u['role'] === 'admin' ? 'Ini akun penjual. Pilih tab Penjual untuk masuk.' : 'Ini akun pelanggan. Pilih tab Pelanggan untuk masuk.', 422);
    }

    session_regenerate_id(true);
    $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['nama'], 'email' => $u['email'], 'role' => $u['role']];
    jawab(['ok' => true, 'nama' => $u['nama'], 'role' => $u['role']]);
}

function aksi_keluar($db, $in) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    jawab(['ok' => true]);
}

function aksi_reset_sandi($db, $in) {
    $email = strtolower(trim($in['email'] ?? ''));
    $hp    = bersih($in['hp'] ?? '');
    $baru  = (string)($in['baru'] ?? '');
    $inti  = function ($n) { return preg_replace('/^(\+62|62|0)/', '', bersih($n)); };

    $st = $db->prepare("SELECT id, no_hp, role FROM users WHERE email = :e");
    $st->execute([':e' => $email]);
    $u = $st->fetch();

    if (!$u || $hp === '' || $inti($u['no_hp']) !== $inti($hp)) gagal('Email dan nomor HP tidak cocok dengan akun mana pun.', 422);
    if ($u['role'] === 'admin') gagal('Akun penjual tidak bisa diatur ulang dari sini.', 422);
    if (!cekSandi($baru)) gagal('Kata sandi baru minimal 8 karakter, berisi huruf dan angka.', 422);

    $db->prepare("UPDATE users SET password_hash = crypt(:p, gen_salt('bf')), password = :p2 WHERE id = :id")
       ->execute([':p' => $baru, ':p2' => $baru, ':id' => $u['id']]);
    jawab(['ok' => true]);
}

function aksi_profil_simpan($db, $in) {
    $u = wajibLogin('pembeli');
    $nama   = trim($in['nama'] ?? '');
    $hp     = bersih($in['hp'] ?? '');
    $alamat = trim($in['alamat'] ?? '');
    $kota   = trim($in['kota'] ?? '');
    $pos    = trim($in['pos'] ?? '');
    $isiAlamat = $alamat !== '' || $kota !== '' || $pos !== '';

    $e = [];
    if (panjang($nama) < 3) $e['pNama'] = 'Nama lengkap minimal 3 huruf.';
    if (!cekHp($hp)) $e['pHp'] = 'Nomor HP harus diawali 08 atau +62 dan 10-13 digit.';
    if ($isiAlamat && panjang($alamat) < 10) $e['pAlamat'] = 'Alamat terlalu pendek, tulis lengkap dengan nama jalan dan nomor rumah.';
    if ($isiAlamat && $kota === '') $e['pKota'] = 'Kota atau kabupaten wajib diisi.';
    if ($isiAlamat && !preg_match('/^[0-9]{5}$/', $pos)) $e['pPos'] = 'Kode pos harus 5 digit angka.';
    if ($e) gagal('Masih ada isian yang perlu diperbaiki.', 422, $e);

    $db->prepare("UPDATE users SET nama = :n, no_hp = :h, alamat = :a, kota = :k, kode_pos = :p WHERE id = :id")
       ->execute([':n' => $nama, ':h' => $hp, ':a' => $isiAlamat ? $alamat : null, ':k' => $isiAlamat ? $kota : null,
                  ':p' => $isiAlamat ? $pos : null, ':id' => $u['id']]);
    $_SESSION['user']['name'] = $nama;
    jawab(['ok' => true, 'nama' => $nama]);
}

function aksi_ganti_sandi($db, $in) {
    $u = wajibLogin('pembeli');
    $lama = (string)($in['lama'] ?? '');
    $baru = (string)($in['baru'] ?? '');

    $st = $db->prepare("SELECT 1 FROM users WHERE id = :id AND password_hash = crypt(:p, password_hash)");
    $st->execute([':id' => $u['id'], ':p' => $lama]);
    if (!$st->fetchColumn()) gagal('Kata sandi lama salah.', 422, ['sLama' => 'Kata sandi lama salah.']);
    if (!cekSandi($baru)) gagal('Kata sandi baru tidak memenuhi syarat.', 422, ['sBaru' => 'Kata sandi minimal 8 karakter, berisi huruf dan angka.']);

    $db->prepare("UPDATE users SET password_hash = crypt(:p, gen_salt('bf')), password = :p2 WHERE id = :id")
       ->execute([':p' => $baru, ':p2' => $baru, ':id' => $u['id']]);
    jawab(['ok' => true]);
}

/* ---------- KERANJANG ---------- */

function aksi_keranjang_simpan($db, $in) {
    $u = wajibLogin('pembeli');
    $items = rapikanItem($in['items'] ?? []);

    $db->beginTransaction();
    $db->prepare("DELETE FROM cart_items WHERE user_id = :u")->execute([':u' => $u['id']]);
    // hanya barang + ukuran yang benar-benar ada di product_sizes yang dimasukkan
    $ins = $db->prepare("INSERT INTO cart_items (user_id, product_id, ukuran, qty)
                         SELECT :u, ps.product_id, ps.ukuran, :q FROM product_sizes ps
                         WHERE ps.product_id = :p AND ps.ukuran = :s");
    foreach ($items as $it) {
        $ins->execute([':u' => $u['id'], ':p' => $it['id'], ':s' => $it['size'], ':q' => min(MAKS_PER_ITEM, $it['qty'])]);
    }
    $db->commit();
    jawab(['ok' => true]);
}

/* ---------- PESANAN ---------- */

/** Mengubah baris database menjadi bentuk objek pesanan yang dipakai script.js */
function susunPesanan($db, $admin, $uid) {
    $sql = "SELECT o.*, u.nama AS nama_pembeli, u.email AS email_pembeli, k.nama AS kurir, pm.nama AS metode
            FROM orders o
            JOIN users u ON u.id = o.user_id
            LEFT JOIN couriers k ON k.id = o.courier_id
            LEFT JOIN payment_methods pm ON pm.id = o.payment_method_id"
         . ($admin ? "" : " WHERE o.user_id = :u") . " ORDER BY o.tanggal DESC, o.id DESC";
    $st = $db->prepare($sql);
    $st->execute($admin ? [] : [':u' => $uid]);
    $baris = $st->fetchAll();

    $hasil = [];
    foreach ($baris as $o) {
        $hasil[$o['id']] = [
            'id' => $o['id'], 'email' => $o['email_pembeli'], 'namaPembeli' => $o['nama_pembeli'],
            'date' => iso($o['tanggal']), 'status' => $o['status'],
            'receivedAt' => iso($o['diterima_pada']), 'paidAt' => iso($o['dibayar_pada']),
            'resi' => $o['no_resi'], 'kurir' => $o['kurir'], 'metode' => $o['metode'],
            'ongkir' => (int)$o['ongkir'], 'bukti' => $o['bukti_bayar'], 'catatanAdmin' => $o['catatan_admin'],
            'alamat' => $o['nama_penerima'] === null ? null : [
                'nama' => $o['nama_penerima'], 'hp' => $o['hp_penerima'], 'alamat' => $o['alamat_kirim'],
                'kota' => $o['kota_kirim'], 'pos' => $o['kode_pos_kirim'], 'catatan' => $o['catatan'] ?? '',
            ],
            'items' => [], 'returnRequest' => null,
        ];
    }
    if (!$hasil) return [];

    $st = $db->prepare("SELECT oi.* FROM order_items oi" . ($admin ? "" : " WHERE oi.order_id IN (SELECT id FROM orders WHERE user_id = :u)") . " ORDER BY oi.id");
    $st->execute($admin ? [] : [':u' => $uid]);
    foreach ($st as $i) {
        if (!isset($hasil[$i['order_id']])) continue;
        $hasil[$i['order_id']]['items'][] = [
            'itemId' => (int)$i['id'], 'id' => (int)$i['product_id'], 'size' => (int)$i['ukuran'], 'qty' => (int)$i['qty'],
            'harga' => (int)$i['harga_satuan'], 'diskon' => (int)$i['diskon'], 'hargaAkhir' => (int)$i['harga_akhir'],
        ];
    }

    $st = $db->prepare("SELECT r.*, oi.product_id, oi.ukuran, oi.id AS item_id FROM order_returns r
                        JOIN order_items oi ON oi.id = r.order_item_id"
                     . ($admin ? "" : " WHERE r.order_id IN (SELECT id FROM orders WHERE user_id = :u)"));
    $st->execute($admin ? [] : [':u' => $uid]);
    foreach ($st as $r) {
        if (!isset($hasil[$r['order_id']])) continue;
        $hasil[$r['order_id']]['returnRequest'] = [
            'barang' => ['itemId' => (int)$r['item_id'], 'id' => (int)$r['product_id'], 'size' => (int)$r['ukuran']],
            'alasan' => $r['alasan'], 'keterangan' => $r['keterangan'], 'solusi' => $r['solusi'],
            'bukti' => $r['bukti'] ?? '', 'tanggal' => iso($r['tanggal_pengajuan']),
            'hasil' => $r['hasil'], 'catatan' => $r['catatan_penjual'],
        ];
    }
    return array_values($hasil);
}

function aksi_pesanan_list($db, $in) {
    $u = wajibLogin();
    $admin = $u['role'] === 'admin';
    $out = ['ok' => true, 'pesanan' => susunPesanan($db, $admin, $u['id'])];
    if ($admin) {
        $st = $db->prepare("SELECT count(*) FROM users WHERE role = 'pembeli' AND email <> :d");
        $st->execute([':d' => EMAIL_DEMO]);
        $out['jumlahPembeli'] = (int)$st->fetchColumn();
    }
    jawab($out);
}

function aksi_pesanan_buat($db, $in) {
    $u = wajibLogin('pembeli');
    $items = rapikanItem($in['items'] ?? []);
    if (!$items) gagal('Pilih barang dulu.');

    $db->beginTransaction();
    $cariP = $db->prepare("SELECT nama, harga, diskon, stok FROM products WHERE id = :id");
    $cariS = $db->prepare("SELECT habis FROM product_sizes WHERE product_id = :p AND ukuran = :s");
    $data = [];
    foreach ($items as $it) {
        $cariP->execute([':id' => $it['id']]);
        $p = $cariP->fetch();
        $cariS->execute([':p' => $it['id'], ':s' => $it['size']]);
        $s = $cariS->fetch();
        if (!$p || !$s) gagal('Produk atau ukuran tidak ditemukan.', 404);
        if ((int)$p['stok'] === 0 || $s['habis']) gagal($p['nama'] . ' ukuran ' . $it['size'] . ' sedang habis.', 422);
        if ($it['qty'] > min(MAKS_PER_ITEM, (int)$p['stok'])) gagal('Jumlah ' . $p['nama'] . ' melebihi stok atau batas ' . MAKS_PER_ITEM . ' per barang.', 422);
        $data[] = [$it, $p];
    }

    $id = $db->query("INSERT INTO orders (user_id) VALUES (" . (int)$u['id'] . ") RETURNING id")->fetchColumn();
    $ins = $db->prepare("INSERT INTO order_items (order_id, product_id, ukuran, qty, harga_satuan, diskon) VALUES (:o, :p, :s, :q, :h, :d)");
    foreach ($data as [$it, $p]) {
        $ins->execute([':o' => $id, ':p' => $it['id'], ':s' => $it['size'], ':q' => $it['qty'], ':h' => $p['harga'], ':d' => $p['diskon']]);
    }
    if (!empty($in['dariKeranjang'])) {
        $db->prepare("DELETE FROM cart_items WHERE user_id = :u")->execute([':u' => $u['id']]);
    }
    $db->commit();
    jawab(['ok' => true, 'id' => $id]);
}

function aksi_pesanan_batal($db, $in) {
    $u = wajibLogin('pembeli');
    $st = $db->prepare("UPDATE orders SET status = 'Dibatalkan' WHERE id = :id AND user_id = :u AND status = 'Menunggu Pembayaran'");
    $st->execute([':id' => trim($in['id'] ?? ''), ':u' => $u['id']]);
    if (!$st->rowCount()) gagal('Pesanan tidak bisa dibatalkan.', 422);
    jawab(['ok' => true]);
}

function aksi_pesanan_bayar($db, $in) {
    $u = wajibLogin('pembeli');
    $id = trim($in['id'] ?? '');

    $st = $db->prepare("SELECT status FROM orders WHERE id = :id AND user_id = :u");
    $st->execute([':id' => $id, ':u' => $u['id']]);
    $status = $st->fetchColumn();
    if ($status !== 'Menunggu Pembayaran') gagal('Pesanan tidak ditemukan, sudah dibayar, atau sudah dibatalkan.', 404);

    $nama = trim($in['nama'] ?? '');
    $hp = bersih($in['hp'] ?? '');
    $alamat = trim($in['alamat'] ?? '');
    $kota = trim($in['kota'] ?? '');
    $pos = trim($in['pos'] ?? '');

    $kur = $db->prepare("SELECT id, tarif FROM couriers WHERE nama = :n");
    $kur->execute([':n' => $in['kurir'] ?? '']);
    $kurir = $kur->fetch();
    $met = $db->prepare("SELECT id FROM payment_methods WHERE nama = :n");
    $met->execute([':n' => $in['metode'] ?? '']);
    $metodeId = $met->fetchColumn();

    $e = [];
    if (panjang($nama) < 3) $e['nama'] = 'Nama penerima minimal 3 huruf.';
    if (!cekHp($hp)) $e['hp'] = 'Nomor HP harus diawali 08 atau +62 dan 10-13 digit.';
    if (panjang($alamat) < 10) $e['alamat'] = 'Alamat terlalu pendek, tulis lengkap dengan nama jalan dan nomor rumah.';
    if ($kota === '') $e['kota'] = 'Kota atau kabupaten wajib diisi.';
    if (!preg_match('/^[0-9]{5}$/', $pos)) $e['pos'] = 'Kode pos harus 5 digit angka.';
    if (!$kurir) $e['kurir'] = 'Pilih kurir pengiriman.';
    if (!$metodeId) $e['metode'] = 'Pilih metode pembayaran.';
    $cekBerkas = $_FILES['bukti'] ?? null;
    if (!$cekBerkas || $cekBerkas['error'] === UPLOAD_ERR_NO_FILE) $e['bukti'] = 'Unggah bukti transfer dulu.';
    if ($e) gagal('Masih ada isian yang perlu diperbaiki.', 422, $e);

    [$berkas, $errBerkas] = terimaBerkas('bukti', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'], 2,
        'bukti-' . $id, true, 'Unggah bukti transfer dulu.', 'JPG, PNG, atau PDF');
    if ($errBerkas) gagal($errBerkas, 422, ['bukti' => $errBerkas]);

    try {
        $st = $db->prepare("UPDATE orders SET nama_penerima = :n, hp_penerima = :h, alamat_kirim = :a, kota_kirim = :k, kode_pos_kirim = :p,
                                catatan = :c, courier_id = :cid, ongkir = :ong, payment_method_id = :pid, bukti_bayar = :b,
                                dibayar_pada = now(), status = 'Diproses', catatan_admin = NULL
                            WHERE id = :id AND user_id = :u AND status = 'Menunggu Pembayaran'");
        $st->execute([':n' => $nama, ':h' => $hp, ':a' => $alamat, ':k' => $kota, ':p' => $pos, ':c' => kosongJadiNull($in['catatan'] ?? ''),
                      ':cid' => $kurir['id'], ':ong' => $kurir['tarif'], ':pid' => $metodeId, ':b' => $berkas, ':id' => $id, ':u' => $u['id']]);
        if (!$st->rowCount()) throw new RuntimeException('Pesanan sudah berubah.');
    } catch (Throwable $ex) {
        hapusBerkas($berkas);
        throw $ex;
    }
    jawab(['ok' => true]);
}

function aksi_return_ajukan($db, $in) {
    $u = wajibLogin('pembeli');
    $id = trim($in['id'] ?? '');

    $st = $db->prepare("SELECT status, diterima_pada FROM orders WHERE id = :id AND user_id = :u FOR UPDATE");
    $db->beginTransaction();
    $st->execute([':id' => $id, ':u' => $u['id']]);
    $o = $st->fetch();
    if (!$o) gagal('Pesanan tidak ditemukan.', 404);
    if ($o['status'] !== 'Selesai') gagal('Return hanya bisa diajukan untuk pesanan yang sudah selesai (paket sudah diterima).', 422);
    $sudah = $db->prepare("SELECT 1 FROM order_returns WHERE order_id = :id");
    $sudah->execute([':id' => $id]);
    if ($sudah->fetchColumn()) gagal('Pesanan ini sudah pernah diajukan return, jadi tidak bisa diajukan lagi.', 422);
    if ((time() - strtotime($o['diterima_pada'])) / 86400 > 14) gagal('Masa pengajuan return (14 hari setelah paket diterima) sudah berakhir.', 422);

    $it = $db->prepare("SELECT id, diskon FROM order_items WHERE id = :i AND order_id = :o");
    $it->execute([':i' => (int)($in['itemId'] ?? 0), ':o' => $id]);
    $item = $it->fetch();

    $alasan = $in['alasan'] ?? '';
    $solusi = $in['solusi'] ?? '';
    $ket = trim($in['keterangan'] ?? '');
    $bebas = in_array($alasan, ALASAN_BEBAS, true);

    $e = [];
    if (!$item) $e['barang'] = 'Pilih barang yang mau direturn.';
    if (!in_array($alasan, ALASAN_RETURN, true)) $e['alasan'] = 'Pilih alasan return.';
    elseif ($item && (int)$item['diskon'] > 0 && !$bebas) $e['alasan'] = 'Produk diskon hanya bisa direturn jika rusak atau salah kirim.';
    if (panjang($ket) < 10) $e['keterangan'] = 'Ceritakan masalahnya minimal 10 huruf.';
    if (!in_array($solusi, SOLUSI_RETURN, true)) $e['solusi'] = 'Pilih penyelesaian yang kamu inginkan.';
    $ada = isset($_FILES['bukti']) && $_FILES['bukti']['error'] !== UPLOAD_ERR_NO_FILE;
    if ($bebas && !$ada) $e['bukti'] = 'Unggah foto atau video unboxing sebagai bukti.';
    if ($e) gagal('Masih ada isian yang perlu diperbaiki.', 422, $e);

    [$berkas, $errBerkas] = terimaBerkas('bukti', ['image/jpeg' => 'jpg', 'image/png' => 'png', 'video/mp4' => 'mp4'], 5,
        'return-' . $id, false, '', 'JPG, PNG, atau MP4');
    if ($errBerkas) gagal($errBerkas, 422, ['bukti' => $errBerkas]);

    try {
        $db->prepare("INSERT INTO order_returns (order_id, order_item_id, alasan, keterangan, solusi, bukti) VALUES (:o, :i, :a, :k, :s, :b)")
           ->execute([':o' => $id, ':i' => $item['id'], ':a' => $alasan, ':k' => $ket, ':s' => $solusi, ':b' => $berkas]);
        $db->prepare("UPDATE orders SET status = 'Return Diajukan' WHERE id = :id")->execute([':id' => $id]);
        $db->commit();
    } catch (Throwable $ex) {
        hapusBerkas($berkas);
        throw $ex;
    }
    jawab(['ok' => true]);
}

/* ---------- ADMIN ---------- */

function aksi_admin_aksi($db, $in) {
    wajibLogin('admin');
    $aksi = $in['aksi'] ?? '';
    $id = trim($in['id'] ?? '');
    $alasan = trim($in['alasan'] ?? '');

    $db->beginTransaction();
    $st = $db->prepare("SELECT status FROM orders WHERE id = :id FOR UPDATE");
    $st->execute([':id' => $id]);
    $status = $st->fetchColumn();
    if ($status === false) gagal('Pesanan tidak ditemukan.', 404);

    $perlu = function ($s) use ($status) {
        if ($status !== $s) gagal("Aksi ini hanya untuk pesanan berstatus $s (sekarang: $status).", 422);
    };
    $ubah = function ($sql, array $p = []) use ($db, $id) {
        $db->prepare($sql)->execute($p + [':id' => $id]);
    };

    if ($aksi === 'kirim') {
        $perlu('Diproses');
        $resi = trim($in['resi'] ?? '');
        if (!preg_match('/^[A-Za-z0-9]{6,20}$/', $resi)) gagal('Isi nomor resi dulu (huruf dan angka, 6-20 karakter).', 422);
        $ubah("UPDATE orders SET status = 'Dikirim', no_resi = :r WHERE id = :id", [':r' => $resi]);
        // stok berkurang sesuai barang yang dikirim
        $ubah("UPDATE products p SET stok = GREATEST(0, p.stok - x.jml)
               FROM (SELECT product_id, SUM(qty) AS jml FROM order_items WHERE order_id = :id GROUP BY product_id) x
               WHERE p.id = x.product_id");
    } elseif ($aksi === 'tolakbayar') {
        $perlu('Diproses');
        if ($alasan === '') gagal('Alasan penolakan wajib diisi.', 422);
        hapusBerkas($db->query("SELECT bukti_bayar FROM orders WHERE id = " . $db->quote($id))->fetchColumn());
        $ubah("UPDATE orders SET status = 'Menunggu Pembayaran', bukti_bayar = NULL, dibayar_pada = NULL, catatan_admin = :c WHERE id = :id",
              [':c' => 'Bukti pembayaran ditolak: ' . $alasan]);
    } elseif ($aksi === 'batal') {
        $perlu('Menunggu Pembayaran');
        $ubah("UPDATE orders SET status = 'Dibatalkan', catatan_admin = 'Pesanan dibatalkan oleh penjual.' WHERE id = :id");
    } elseif ($aksi === 'diterima') {
        $perlu('Dikirim');
        $ubah("UPDATE orders SET status = 'Selesai', diterima_pada = now() WHERE id = :id");
    } elseif ($aksi === 'setujui') {
        $perlu('Return Diajukan');
        $ubah("UPDATE orders SET status = 'Return Disetujui' WHERE id = :id");
        $ubah("UPDATE order_returns SET hasil = 'Disetujui', catatan_penjual = 'Penjual akan menghubungimu untuk pengiriman balik barang.' WHERE order_id = :id");
    } elseif ($aksi === 'tolakreturn') {
        $perlu('Return Diajukan');
        if ($alasan === '') gagal('Alasan penolakan wajib diisi.', 422);
        $ubah("UPDATE orders SET status = 'Selesai' WHERE id = :id");
        $ubah("UPDATE order_returns SET hasil = 'Ditolak', catatan_penjual = :c WHERE order_id = :id", [':c' => $alasan]);
    } else {
        gagal('Aksi tidak dikenal.');
    }
    $db->commit();
    jawab(['ok' => true]);
}

function aksi_produk_simpan($db, $in) {
    wajibLogin('admin');
    $id = (int)($in['id'] ?? 0);
    $stok = $in['stok'] ?? null;
    $diskon = $in['diskon'] ?? null;
    $habis = array_map('intval', is_array($in['habis'] ?? null) ? $in['habis'] : []);

    if (!is_numeric($stok) || (int)$stok != $stok || $stok < 0 || $stok > 999) gagal('Stok harus angka bulat 0 sampai 999.', 422);
    if (!is_numeric($diskon) || (int)$diskon != $diskon || $diskon < 0 || $diskon > 90) gagal('Diskon harus angka bulat 0 sampai 90.', 422);

    $db->beginTransaction();
    $st = $db->prepare("UPDATE products SET stok = :s, diskon = :d WHERE id = :id");
    $st->execute([':s' => (int)$stok, ':d' => (int)$diskon, ':id' => $id]);
    if (!$st->rowCount()) gagal('Produk tidak ditemukan.', 404);
    $up = $db->prepare("UPDATE product_sizes SET habis = CAST(:h AS boolean) WHERE product_id = :p AND ukuran = :u");
    foreach ([39, 40, 41, 42, 43, 44] as $ukuran) {
        $up->execute([':h' => in_array($ukuran, $habis, true) ? 't' : 'f', ':p' => $id, ':u' => $ukuran]);
    }
    $db->commit();
    jawab(['ok' => true]);
}

/* ---------- ROUTER ---------- */

$daftarAksi = [
    'daftar', 'masuk', 'keluar', 'reset_sandi', 'profil_simpan', 'ganti_sandi',
    'keranjang_simpan', 'pesanan_list', 'pesanan_buat', 'pesanan_batal', 'pesanan_bayar', 'return_ajukan',
    'admin_aksi', 'produk_simpan',
];
if (!in_array($aksi, $daftarAksi, true)) gagal('Aksi tidak dikenal.', 404);

try {
    call_user_func('aksi_' . $aksi, $db, $in);
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    error_log('[FootTokzz api:' . $aksi . '] ' . $e->getMessage());
    gagal('Terjadi kesalahan di server.' . (APP_DEBUG ? ' (' . $e->getMessage() . ')' : ''), 500);
}
