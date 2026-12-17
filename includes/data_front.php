<?php
/**
 * Mengumpulkan data dari database lalu dikirim ke JavaScript lewat window.FT
 * (dipanggil di includes/footer.php, sebelum script.js dimuat).
 */
require_once __DIR__ . '/data_produk.php';   // menghasilkan $produk (produk + ukuran habis)

function isoWaktu($s) {
    return $s ? (new DateTime($s))->format('c') : null;
}

$FT = [
    'produk'   => $produk,
    'brands'   => $koneksi->query("SELECT nama FROM brands ORDER BY id")->fetchAll(PDO::FETCH_COLUMN),
    'kategori' => $koneksi->query("SELECT nama, COALESCE(keterangan, '') AS ket FROM categories ORDER BY id")->fetchAll(),
    'kurir'    => [],
    'rekening' => [],
    'sesi'     => null,
    'profil'   => null,
    'keranjang'=> [],
];

foreach ($koneksi->query("SELECT nama, tarif FROM couriers ORDER BY id") as $r) {
    $FT['kurir'][$r['nama']] = (int)$r['tarif'];
}
foreach ($koneksi->query("SELECT nama, rekening FROM payment_methods ORDER BY id") as $r) {
    $FT['rekening'][$r['nama']] = $r['rekening'];
}

// kalau sedang login, ambil data akun (dicek ulang ke database supaya akun yang sudah dihapus otomatis keluar)
if (!empty($_SESSION['user']['id'])) {
    $st = $koneksi->prepare("SELECT id, nama, email, no_hp, alamat, kota, kode_pos, role, created_at FROM users WHERE id = :id");
    $st->execute([':id' => $_SESSION['user']['id']]);
    $u = $st->fetch();

    if (!$u) {
        $_SESSION = [];
    } else {
        $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['nama'], 'email' => $u['email'], 'role' => $u['role']];
        $FT['sesi'] = ['name' => $u['nama'], 'email' => $u['email'], 'role' => $u['role']];
        $FT['profil'] = [
            'name' => $u['nama'], 'email' => $u['email'], 'phone' => $u['no_hp'],
            'alamat' => $u['alamat'], 'kota' => $u['kota'], 'pos' => $u['kode_pos'],
            'createdAt' => isoWaktu($u['created_at']),
        ];
        if ($u['role'] === 'pembeli') {
            $st = $koneksi->prepare("SELECT product_id, ukuran, qty FROM cart_items WHERE user_id = :id ORDER BY product_id, ukuran");
            $st->execute([':id' => $u['id']]);
            foreach ($st as $r) {
                $FT['keranjang'][] = ['id' => (int)$r['product_id'], 'size' => (int)$r['ukuran'], 'qty' => (int)$r['qty']];
            }
        }
    }
}

$FT_JSON = json_encode($FT, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
