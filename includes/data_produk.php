<?php
require_once __DIR__ . '/../config.php';

$produk = $koneksi->query("
    SELECT p.id, p.nama AS name, b.nama AS brand, c.nama AS cat,
           p.harga AS price, p.diskon AS discount, p.stok AS stock,
           p.gambar AS img, p.deskripsi AS \"desc\"
    FROM products p
    JOIN brands b     ON b.id = p.brand_id
    JOIN categories c ON c.id = p.category_id
    ORDER BY p.brand_id, p.id
")->fetchAll(PDO::FETCH_ASSOC);

// ukuran yang habis dikelompokkan per produk
$habis = [];
foreach ($koneksi->query("SELECT product_id, ukuran FROM product_sizes WHERE habis ORDER BY ukuran") as $r) {
    $habis[(int)$r['product_id']][] = (int)$r['ukuran'];
}

foreach ($produk as &$p) {
    $p['id']       = (int)$p['id'];
    $p['price']    = (int)$p['price'];
    $p['discount'] = (int)$p['discount'];
    $p['stock']    = (int)$p['stock'];
    $p['soldOut']  = $habis[$p['id']] ?? [];
}
unset($p);