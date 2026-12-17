const brands = FT.brands || [];
const kategoriList = FT.kategori || [];
const ukuranList = [39, 40, 41, 42, 43, 44];
const products = FT.produk || [];
const ongkirKurir = FT.kurir || {};   
const rekening = FT.rekening || {};   

// ===== FUNGSI BANTU =====
const $ = id => document.getElementById(id);
const rupiah = n => "Rp" + Math.round(n).toLocaleString("id-ID");
const hargaAkhir = p => p.price - (p.price * p.discount / 100);   // harga setelah diskon
const cariProduk = id => products.find(p => p.id === Number(id)) || null;
// escape teks buatan pengguna sebelum dimasukkan ke innerHTML (mencegah XSS)
const esc = x => String(x ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

// kirim permintaan ke api.php. data bisa objek biasa (JSON) atau FormData (kalau ada file)
async function api(aksi, data = {}) {
  const form = data instanceof FormData;
  let res, json;
  try {
    res = await fetch("api.php?aksi=" + encodeURIComponent(aksi), {
      method: "POST",
      headers: form ? { "X-Requested-With": "fetch" } : { "X-Requested-With": "fetch", "Content-Type": "application/json" },
      body: form ? data : JSON.stringify(data)
    });
    json = await res.json();
  } catch (err) {
    throw Object.assign(new Error("Tidak bisa terhubung ke server. Pastikan Apache/PHP dan PostgreSQL sedang jalan."), { errors: {} });
  }
  if (res.status === 401) arahkanKeLogin(location.pathname.split("/").pop() + location.search + location.hash);
  if (!json.ok) throw Object.assign(new Error(json.pesan || "Terjadi kesalahan di server."), { errors: json.errors || {}, status: res.status });
  return json;
}

// tampilkan error dari server di bawah kolom yang bersangkutan
function errorServer(err) {
  const daftar = Object.entries(err.errors || {});
  daftar.forEach(([kolom, pesan]) => { if ($("err-" + kolom)) tulis(kolom, pesan); });
  toast(daftar.length ? "Masih ada isian yang perlu diperbaiki." : err.message);
}
const formatTanggal = iso => new Date(iso).toLocaleDateString("id-ID", { day: "numeric", month: "long", year: "numeric" });
const selisihHari = iso => Math.floor((Date.now() - new Date(iso)) / 864e5);
const kelasStatus = s => s.split(" ")[0].toLowerCase();
const bersih = teks => teks.replace(/[\s-]/g, "");
const daftarStatus = ["Semua", "Menunggu Pembayaran", "Diproses", "Dikirim", "Selesai", "Return Diajukan", "Return Disetujui", "Dibatalkan"];
const pesanHp = "Nomor HP harus diawali 08 atau +62 dan 10-13 digit.";
const pesanSandi = "Kata sandi minimal 8 karakter, berisi huruf dan angka.";
const cekHp = hp => /^(\+62|62|0)8[0-9]{8,12}$/.test(hp);
const cekSandi = s => s.length >= 8 && /[A-Za-z]/.test(s) && /[0-9]/.test(s);

let timerToast;
function toast(pesan) {
  let el = $("toast");
  if (!el) {
    el = document.createElement("div");
    el.id = el.className = "toast";
    document.body.appendChild(el);
  }
  el.textContent = pesan;
  el.classList.add("show");
  clearTimeout(timerToast);
  timerToast = setTimeout(() => el.classList.remove("show"), 2600);
}

// tulis / hapus pesan error di bawah kolom. Mengembalikan true kalau tidak ada error
function tulis(id, pesan) {
  $("err-" + id).textContent = pesan;
  if ($(id)) $(id).classList.toggle("invalid", pesan !== "");
  return pesan === "";
}

// cek file upload, hasilnya pesan error ("" kalau file benar)
function cekFile(file, tipe, namaTipe, maksMB, pesanWajib) {
  if (!file) return pesanWajib;
  if (!tipe.includes(file.type)) return "Format file harus " + namaTipe + ".";
  if (file.size > maksMB * 1024 * 1024) return "Ukuran file maksimal " + maksMB + " MB.";
  return "";
}

// ===== KERANJANG, PESANAN, AKUN =====
let keranjang = FT.keranjang || [];   // salinan isi tabel cart_items milik user yang login
const ambilKeranjang = () => keranjang;
const simpanKeranjang = () => api("keranjang_simpan", { items: keranjang }).catch(err => toast(err.message));
const jumlahKeranjang = () => ambilKeranjang().reduce((total, item) => total + item.qty, 0);

function updateBadge() {
  if ($("cartCount")) $("cartCount").textContent = jumlahKeranjang();
}

async function tambahKeranjang(id, size, qty) {
  const ada = keranjang.find(item => item.id === id && item.size === size);  // barang dan ukuran sama -> tambah jumlah
  if (ada) ada.qty += qty;
  else keranjang.push({ id, size, qty });
  updateBadge();
  await simpanKeranjang();
}

// ===== PESANAN (tabel orders, order_items, order_returns) =====
let daftarPesanan = [];
let jumlahPembeliAdmin = 0;
const ambilPesanan = () => daftarPesanan;

// ambil pesanan dari database (pembeli: miliknya sendiri, admin: semua)
async function muatPesanan() {
  const hasil = await api("pesanan_list");
  daftarPesanan = hasil.pesanan;
  jumlahPembeliAdmin = hasil.jumlahPembeli || 0;
}

// subtotal = harga barang saja (memakai harga yang tersimpan saat pesanan dibuat), total = subtotal + ongkir
const subtotalPesanan = o => o.items.reduce((t, it) => t + it.hargaAkhir * it.qty, 0);
const totalPesanan = o => subtotalPesanan(o) + (o.ongkir || 0);

async function buatPesanan(items, dariKeranjang = false) {
  const hasil = await api("pesanan_buat", { items, dariKeranjang });
  return hasil.id;
}

const emailDemo = "demo@foottokzz.id";

// sesi login berasal dari session PHP
let sesiAktif = FT.sesi || null;   // { name, email, role }
const ambilSession = () => sesiAktif;
const adalahAdmin = () => sesiAktif?.role === "admin";
const arahkanKeLogin = tujuan => { location.href = "akun.php?next=" + encodeURIComponent(tujuan) + "#masuk"; };

// ===== NAVBAR DAN FOOTER (dipakai semua halaman) =====
const ikonKeranjang = '<svg class="cart-icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.6"/><circle cx="18" cy="20" r="1.6"/><path d="M2.5 3.5h3l2.4 11.2a1.8 1.8 0 0 0 1.8 1.4h8.1a1.8 1.8 0 0 0 1.8-1.4L21.5 7.5H6.2"/></svg>';
const ikonAkun = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>';
const tombolKeluar = '<button class="btn btn-sm" type="button" id="logoutBtn">Keluar</button>';
const linkNav = (href, teks, key, aktif) => `<a href="${href}" class="${key === aktif ? "active" : ""}">${teks}</a>`;

// aktif = nama halaman / bagian yang sedang dibuka (supaya menunya diberi warna)
function tampilkanLayout(aktif, modeAdmin) {
  const user = ambilSession();
  const admin = adalahAdmin();
  let logo = '<a href="landing.php" class="logo">Foot<span>Tokzz</span></a>';
  let menu;

  if (modeAdmin) {
    logo = '<a href="admin.php" class="logo">Foot<span>Tokzz</span> <small class="tag-admin">Admin</small></a>';
    menu = linkNav("admin.php#dashboard", "Dashboard", "dashboard", aktif) + linkNav("admin.php#pesanan", "Pesanan", "pesanan", aktif) +
      linkNav("admin.php#produk", "Produk", "produk", aktif) + '<a href="landing.php">Lihat toko</a><span class="nav-user" id="namaUser"></span>' + tombolKeluar;
  } else {
    let akun = `<a href="akun.php#masuk" class="nav-login ${aktif === "masuk" ? "active" : ""}">${ikonAkun}Masuk</a>` + linkNav("akun.php#daftar", "Daftar", "daftar", aktif);
    if (admin) akun = '<span class="nav-user" id="namaUser"></span>' + tombolKeluar;
    else if (user) akun = `<a href="akun.php#profil" class="nav-login ${aktif === "profil" ? "active" : ""}" id="namaUser" title="Profil saya">${ikonAkun}<span id="namaUserTeks"></span></a>` + tombolKeluar;

    // admin tidak punya menu Pesanan dan Keranjang pembeli, diganti link ke panel admin
    const menuPesanan = admin ? linkNav("admin.php", "Panel Admin", "admin", aktif) : linkNav("belanja.php#pesanan", "Pesanan", "pesanan", aktif);
    const keranjang = admin ? "" : `<a class="cart-btn" href="belanja.php#keranjang" aria-label="Keranjang belanja" title="Keranjang">${ikonKeranjang}<span class="count" id="cartCount">0</span></a>`;
    menu = linkNav("landing.php", "Beranda", "landing", aktif) + linkNav("index.php", "Koleksi", "home", aktif) + menuPesanan + akun + keranjang;
  }

  $("navbar").className = "navbar";
  $("navbar").innerHTML = `
    <div class="container">
      ${logo}
      <button class="nav-toggle" id="navToggle" type="button">Menu</button>
      <nav class="nav-links" id="navLinks">${menu}</nav>
    </div>`;
  $("navToggle").onclick = () => $("navLinks").classList.toggle("open");

  if (user) {
    const nama = user.name.split(" ")[0];
    ($("namaUserTeks") || $("namaUser")).textContent = modeAdmin ? user.name : admin ? "Halo, " + nama : nama;
    $("logoutBtn").onclick = async () => {
      try { await api("keluar"); } catch (err) { /* tetap lanjut keluar */ }
      location.href = modeAdmin ? "akun.php#masuk" : "landing.php";
    };
  }
  updateBadge();

  $("footer").className = "footer";
  $("footer").innerHTML = modeAdmin
    ? '<div class="container"><p class="copy" style="margin:0;border:0;padding:0">&copy; 2026 FootTokzz. Panel penjual</p></div>'
    : `
      <div class="container">
        <div class="footer-grid">
          <div>
            <h4>FootTokzz</h4>
            <p style="text-align: justify;"> Destinasi utama sneakers original & streetwear dari brand ternama dunia. Lengkapi setiap langkah dan gaya hidupmu di sini.</p>
          </div>
          <div>
            <h4>Bantuan</h4>
            <ul>
              <li><a href="index.php#kebijakan">Kebijakan Pengembalian</a></li>
              <li><a href="index.php#faq">FAQ</a></li>
              <li><a href="belanja.php#pesanan">Lacak pesanan</a></li>
            </ul>
          </div>
          <div id="kontak">
            <h4>Kontak Customer Service</h4>
            <ul>
              <li>admin@foottokzz.id</li>
              <li>WhatsApp 0812-1616-0808</li>
              <li>Madiun, Jawa Timur</li>
            </ul>
          </div>
        </div>
        <p class="copy">&copy; 2026 FootTokzz. Project mata kuliah.</p>
      </div>`;
}

// ===== KARTU PRODUK (dipakai di landing, koleksi, dan detail) =====
function kartuProduk(p) {
  const badge = p.stock === 0 ? '<span class="badge sold">Habis</span>' : p.discount > 0 ? `<span class="badge">-${p.discount}%</span>` : "";
  const harga = rupiah(hargaAkhir(p)) + (p.discount > 0 ? "<s>" + rupiah(p.price) + "</s>" : "");
  return `
    <a class="card" href="detail.php?id=${p.id}">
      ${badge}
      <img src="${p.img}" alt="${p.brand} ${p.name}" width="400" height="300" loading="lazy">
      <div class="card-body">
        <span class="brand">${p.brand}</span>
        <h3>${p.name}</h3>
        <span class="price">${harga}</span>
      </div>
    </a>`;
}

// ===== HALAMAN LANDING =====
function halamanLanding() {
  // tombol dan banner ajakan daftar tidak perlu tampil kalau sudah login
  if (ambilSession()) document.querySelectorAll("[data-tamu]").forEach(el => el.remove());
  $("heroShoe").src = "img/hero-jordan-1-low.jpg";
  // produk pilihan: Air Force 1, Chuck Taylor, New Balance 530, Mexico 66
  $("featuredGrid").innerHTML = [1, 7, 9, 15].map(id => kartuProduk(cariProduk(id))).join("");
}

// ===== HALAMAN KOLEKSI (index.php) =====
function halamanKoleksi() {
  const f = { brand: [], kat: "", kata: "", urut: "default", diskon: false, hal: 1 };  // filter yang sedang aktif
  const perHalaman = 6;
  const hitung = (kunci, nilai) => products.filter(p => p[kunci] === nilai).length;

  $("brandChips").innerHTML = brands.map(b => `<button class="chip" type="button" data-brand="${b}" aria-pressed="false">${b}<small class="chip-count" aria-label="${hitung("brand", b)} model">${hitung("brand", b)}</small></button>`).join("");
  $("catGrid").innerHTML = kategoriList.map(k => `<button class="cat-card" type="button" data-cat="${k.nama}" aria-pressed="false"><strong>${k.nama}</strong><span>${hitung("cat", k.nama) ? hitung("cat", k.nama) + " produk. " : "Segera hadir. "}${k.ket}</span></button>`).join("");
  const tombolBrand = document.querySelectorAll("#brandChips .chip");
  const tombolKat = document.querySelectorAll(".cat-card");
  const keKoleksi = () => $("koleksi").scrollIntoView({ behavior: "smooth" });

  // brand boleh pilih lebih dari satu
  tombolBrand.forEach(t => t.onclick = () => {
    const b = t.dataset.brand;
    f.brand = f.brand.includes(b) ? f.brand.filter(x => x !== b) : [...f.brand, b];
    t.setAttribute("aria-pressed", f.brand.includes(b));
    tampil();
  });
  // klik kategori yang sama lagi = batal pilih
  tombolKat.forEach(t => t.onclick = () => {
    f.kat = f.kat === t.dataset.cat ? "" : t.dataset.cat;
    tombolKat.forEach(x => x.setAttribute("aria-pressed", x.dataset.cat === f.kat));
    tampil();
    keKoleksi();
  });
  $("searchInput").oninput = e => { f.kata = e.target.value.trim().toLowerCase(); tampil(); };
  $("sortSelect").onchange = e => { f.urut = e.target.value; tampil(); };
  $("promoBtn").onclick = () => { f.diskon = true; tampil(); keKoleksi(); };

  function hapusFilter() {
    Object.assign(f, { brand: [], kat: "", kata: "", urut: "default", diskon: false });
    $("searchInput").value = "";
    $("sortSelect").value = "default";
    [...tombolBrand, ...tombolKat].forEach(t => t.setAttribute("aria-pressed", "false"));
    tampil();
  }

  // tampil() tanpa argumen = kembali ke halaman 1 (dipakai saat filter berubah)
  function tampil(tetapDiHalaman) {
    if (!tetapDiHalaman) f.hal = 1;
    const hasil = products.filter(p =>
      (!f.brand.length || f.brand.includes(p.brand)) && (!f.kat || p.cat === f.kat) &&
      (!f.diskon || p.discount > 0) && (p.brand + " " + p.name).toLowerCase().includes(f.kata));
    if (f.urut === "low") hasil.sort((a, b) => hargaAkhir(a) - hargaAkhir(b));
    if (f.urut === "high") hasil.sort((a, b) => hargaAkhir(b) - hargaAkhir(a));

    const total = Math.max(1, Math.ceil(hasil.length / perHalaman));
    f.hal = Math.min(f.hal, total);
    const mulai = (f.hal - 1) * perHalaman;
    const akhir = Math.min(mulai + perHalaman, hasil.length);

    let info = "Tidak ada produk yang cocok";
    if (hasil.length) {
      info = `Menampilkan ${mulai + 1}-${akhir} dari ${hasil.length} produk` + (hasil.length !== products.length ? ` (total ${products.length})` : "") + (f.diskon ? ", hanya yang diskon" : "");
    }
    $("resultInfo").textContent = info + ".";

    $("productGrid").innerHTML = hasil.length ? hasil.slice(mulai, akhir).map(kartuProduk).join("") : `
      <div class="empty">
        <h3>Belum ada sepatu yang cocok</h3>
        <p>Coba kata kunci lain, atau hapus filter yang sedang aktif.</p>
        <button class="btn btn-yellow btn-sm" type="button" id="resetBtn">Hapus semua filter</button>
      </div>`;
    if (!hasil.length) $("resetBtn").onclick = hapusFilter;
    paginasi(total);
  }

  // tombol paginasi: Sebelumnya, 1 2 3 ..., Berikutnya
  function paginasi(total) {
    const nav = $("pagination");
    nav.innerHTML = "";
    if (total <= 1) return;

    let html = `<button class="page-btn page-nav" type="button" data-page="${f.hal - 1}" ${f.hal === 1 ? "disabled" : ""} aria-label="Halaman sebelumnya">&lsaquo; Sebelumnya</button>`;
    let terakhir = 0;
    for (let i = 1; i <= total; i++) {
      // sampai 7 halaman tampilkan semua nomor, lebih dari itu dipersingkat dengan titik-titik
      if (total > 7 && i !== 1 && i !== total && Math.abs(i - f.hal) > 1) continue;
      if (i - terakhir > 1) html += '<span class="page-dots" aria-hidden="true">&hellip;</span>';
      const aktif = i === f.hal;
      html += `<button class="page-btn${aktif ? " active" : ""}" type="button" data-page="${i}"${aktif ? ' aria-current="page"' : ""} aria-label="Halaman ${i}">${i}</button>`;
      terakhir = i;
    }
    html += `<button class="page-btn page-nav" type="button" data-page="${f.hal + 1}" ${f.hal === total ? "disabled" : ""} aria-label="Halaman berikutnya">Berikutnya &rsaquo;</button>`;
    nav.innerHTML = html;
    nav.querySelectorAll(".page-btn").forEach(t => t.onclick = () => {
      f.hal = Number(t.dataset.page);
      tampil(true);
      keKoleksi();
    });
  }

  tampil();
}

// ===== HALAMAN DETAIL PRODUK =====
function halamanDetail() {
  const box = $("detailBox");
  const p = cariProduk(new URLSearchParams(location.search).get("id"));

  if (!p) {  // id produk tidak ada di data
    box.innerHTML = `
      <div class="empty">
        <h3>Produk tidak ditemukan</h3>
        <p>Link produk mungkin salah atau produknya sudah dihapus.</p>
        <a class="btn btn-yellow btn-sm" href="index.php#koleksi">Kembali ke koleksi</a>
      </div>`;
    return;
  }

  document.title = p.brand + " " + p.name + " | FootTokzz";
  $("crumbName").textContent = p.brand + " " + p.name;

  let ukuran = 0;  // 0 = belum pilih ukuran
  let jumlah = 1;
  const teksStok = p.stock === 0 ? '<span class="stock-out">Stok habis</span>'
    : p.stock <= 5 ? `<span class="stock-low">Stok tinggal ${p.stock} pasang</span>`
    : `<span class="stock-ok">Stok tersedia (${p.stock} pasang)</span>`;
  const teksHarga = rupiah(hargaAkhir(p)) + (p.discount > 0 ? `<s>${rupiah(p.price)}</s> <span class="badge" style="position:static;margin-left:8px">-${p.discount}%</span>` : "");
  const tombolUkuran = ukuranList.map(u => `<button class="size" type="button" data-size="${u}" aria-pressed="false" ${p.soldOut.includes(u) ? "disabled" : ""}>${u}</button>`).join("");
  const matiBeli = p.stock === 0 ? "disabled" : "";

  box.innerHTML = `
    <div class="detail-img"><img src="${p.img}" alt="${p.brand} ${p.name}" width="400" height="300"></div>
    <div class="detail-info">
      <span class="brand-tag">${p.brand}</span>
      <h1>${p.name}</h1>
      <div class="detail-price">${teksHarga}</div>
      <div>${teksStok} &middot; Kategori ${p.cat}</div>
      <p>${p.desc}</p>

      <span class="label">Pilih ukuran</span>
      <div class="sizes">${tombolUkuran}</div>

      <span class="label">Jumlah</span>
      <div class="qty">
        <button type="button" id="minus">&minus;</button>
        <output id="qtyOut">1</output>
        <button type="button" id="plus">+</button>
      </div>

      <div class="buy-row">
        <button class="btn btn-yellow" type="button" id="addBtn" ${matiBeli}>Tambah ke keranjang</button>
        <button class="btn btn-dark" type="button" id="buyBtn" ${matiBeli}>Pesan sekarang</button>
      </div>

      <div class="return-box">
        <h3>Ringkasan syarat return</h3>
        <ul>
          <li>Pengajuan maksimal 14 hari setelah paket diterima.</li>
          <li>Produk diskon hanya bisa direturn jika rusak, salah kirim, atau hilang.</li>
          <li>Siapkan video unboxing untuk klaim kerusakan.</li>
        </ul>
      </div>
    </div>`;

  const semuaUkuran = document.querySelectorAll(".size");
  semuaUkuran.forEach(t => t.onclick = () => {
    ukuran = Number(t.dataset.size);
    semuaUkuran.forEach(x => x.setAttribute("aria-pressed", x === t));
  });

  $("minus").onclick = () => { jumlah = Math.max(1, jumlah - 1); $("qtyOut").textContent = jumlah; };
  $("plus").onclick = () => {
    if (jumlah >= Math.min(5, p.stock)) return toast("Jumlah maksimal sesuai stok (maks. 5 per pesanan).");
    $("qtyOut").textContent = ++jumlah;
  };

  // cek ukuran dan login dulu sebelum tambah keranjang / pesan
  function bolehBeli(pesanUkuran) {
    if (!ukuran) toast(pesanUkuran);
    else if (!ambilSession()) arahkanKeLogin("detail.php?id=" + p.id);
    else if (adalahAdmin()) toast("Akun penjual tidak bisa berbelanja. Masuk dengan akun pembeli.");
    else return true;
    return false;
  }

  $("addBtn").onclick = async () => {
    if (!bolehBeli("Pilih ukuran dulu sebelum menambah ke keranjang.")) return;
    await tambahKeranjang(p.id, ukuran, jumlah);
    toast(p.name + " ukuran " + ukuran + " masuk keranjang.");
  };
  $("buyBtn").onclick = async () => {
    if (!bolehBeli("Pilih ukuran dulu sebelum memesan.")) return;
    try {
      await buatPesanan([{ id: p.id, size: ukuran, qty: jumlah }]);
      location.href = "belanja.php#pesanan";
    } catch (err) { toast(err.message); }
  };

  // produk lain dari brand yang sama
  const lainnya = products.filter(x => x.brand === p.brand && x.id !== p.id);
  if (lainnya.length) {
    $("relatedTitle").textContent = "Produk " + p.brand + " lainnya";
    $("related").innerHTML = lainnya.map(kartuProduk).join("");
  } else {
    $("relatedSection").hidden = true;
  }
}

// ===== BAGIAN PEMBELI DI belanja.php: KERANJANG, PESANAN, PEMBAYARAN =====

function halamanKeranjang() {
  function tampil() {
    const cart = ambilKeranjang();
    $("cartContent").hidden = cart.length === 0;
    $("cartEmpty").hidden = cart.length > 0;
    updateBadge();
    if (!cart.length) return;

    let total = 0, jumlah = 0, adaMasalah = false;  // adaMasalah = ada barang yang stoknya habis
    $("cartList").innerHTML = cart.map((item, i) => {
      const p = cariProduk(item.id);
      const habis = p.stock === 0 || p.soldOut.includes(item.size);
      let harga = "-", pesanHabis = "";
      if (habis) {
        adaMasalah = true;
        pesanHabis = '<p class="error">Ukuran ini sedang habis. Hapus dari keranjang untuk lanjut.</p>';
      } else {
        item.qty = Math.min(item.qty, 5, p.stock);  // jumlah tidak boleh lebih dari stok atau batas 5
        total += hargaAkhir(p) * item.qty;
        jumlah += item.qty;
        harga = rupiah(hargaAkhir(p) * item.qty);
      }
      return `
        <div class="cart-item">
          <a href="detail.php?id=${p.id}"><img src="${p.img}" alt="${p.brand} ${p.name}" width="120" height="90"></a>
          <div>
            <strong>${p.brand} ${p.name}</strong><br>
            <small>Ukuran ${item.size} &middot; ${rupiah(hargaAkhir(p))} per pasang</small>
            ${pesanHabis}
            <div class="cart-actions">
              <div class="qty">
                <button type="button" data-minus="${i}">&minus;</button>
                <output>${item.qty}</output>
                <button type="button" data-plus="${i}">+</button>
              </div>
              <button class="btn btn-sm" type="button" data-hapus="${i}">Hapus</button>
            </div>
          </div>
          <strong>${harga}</strong>
        </div>`;
    }).join("");

    $("cartJumlah").textContent = jumlah + " pasang";
    $("cartTotal").textContent = rupiah(total);
    $("cartWarn").textContent = adaMasalah ? "Ada barang yang stoknya habis. Hapus dulu sebelum lanjut." : "";
    $("checkoutBtn").disabled = adaMasalah || jumlah === 0;
    updateBadge();
  }

  // tombol kurang, tambah, dan hapus di tiap barang
  $("cartList").onclick = e => {
    const { minus, plus, hapus } = e.target.dataset;
    const cart = ambilKeranjang();
    if (minus !== undefined && cart[minus].qty > 1) cart[minus].qty--;
    if (plus !== undefined) {
      if (cart[plus].qty >= Math.min(5, cariProduk(cart[plus].id).stock)) toast("Jumlah maksimal sesuai stok (maks. 5 per barang).");
      else cart[plus].qty++;
    }
    if (hapus !== undefined) {
      cart.splice(hapus, 1);
      toast("Barang dihapus dari keranjang.");
    }
    simpanKeranjang();
    tampil();
  };

  $("clearBtn").onclick = () => {
    if (confirm("Kosongkan semua barang di keranjang?")) { keranjang = []; simpanKeranjang(); tampil(); }
  };

  // lanjut bayar: isi keranjang dijadikan 1 pesanan, lalu pindah ke bagian pembayaran
  $("checkoutBtn").onclick = async () => {
    const cart = ambilKeranjang();
    if (!cart.length) return;
    try {
      const id = await buatPesanan(cart, true);   // true = keranjang di database ikut dikosongkan
      keranjang = [];
      location.href = "belanja.php?id=" + id + "#bayar";
    } catch (err) { toast(err.message); }
  };

  tampil();
}

// barang di dalam pesanan (dipakai halaman pesanan pembeli dan admin)
const htmlBarang = (items, admin) => items.map(it => {
  const p = cariProduk(it.id);
  return `
    <div class="item">
      <img src="${p.img}" alt="${p.brand} ${p.name}" width="76" height="57">
      <div>
        <strong>${p.brand} ${p.name}</strong><br>
        <small>Ukuran ${it.size} &middot; ${it.qty} pasang &middot; ${admin ? "stok sekarang " + p.stock : rupiah(it.hargaAkhir)}</small>
      </div>
    </div>`;
}).join("");

// kartu satu pesanan (dipakai halaman pesanan pembeli dan admin)
const kartuPesanan = (o, sub, isi, aksi, kelasAksi) => `
  <article class="order">
    <div class="order-head">
      <strong>${o.id}</strong>
      <span class="muted">${sub}</span>
      <span class="status ${kelasStatus(o.status)}">${o.status}</span>
    </div>
    <div class="order-body">${isi}</div>
    <div class="order-foot">
      <strong>Total ${rupiah(totalPesanan(o))}</strong>
      <span class="${kelasAksi}">${aksi}</span>
    </div>
  </article>`;

// tab status di atas daftar pesanan (dipakai halaman pesanan pembeli dan admin)
function tampilTab(aktif, saatPilih) {
  $("statusTabs").innerHTML = daftarStatus.map(s => `<button class="chip" type="button" data-status="${s}" aria-pressed="${s === aktif}">${s}</button>`).join("");
  document.querySelectorAll("#statusTabs .chip").forEach(t => t.onclick = () => saatPilih(t.dataset.status));
}

function halamanPesanan() {
  const user = ambilSession();
  let statusAktif = "Semua";

  // info sisa waktu return (maksimal 14 hari setelah diterima)
  function infoReturn(o) {
    if (o.status === "Return Diajukan") return '<span class="muted">Pengajuan return menunggu ditinjau penjual</span>';
    if (o.status === "Return Disetujui") return '<span class="muted">Return disetujui. Penjual akan menghubungimu untuk pengiriman balik barang.</span>';
    if (o.returnRequest?.hasil === "Ditolak") return '<span class="muted">Pengajuan return ditolak penjual</span>';
    if (o.status !== "Selesai" || o.receivedAt === null) return "";
    const sisa = 14 - selisihHari(o.receivedAt);
    if (sisa < 0) return '<span class="muted">Masa pengajuan return sudah berakhir</span>';
    return `<span class="muted">Sisa ${sisa} hari untuk mengajukan return</span> <a class="btn btn-sm" href="return.php?id=${o.id}">Ajukan return</a>`;
  }

  function tampil() {
    const daftar = ambilPesanan().filter(o => o.email === user.email && (statusAktif === "Semua" || o.status === statusAktif));
    $("ordersBox").innerHTML = !daftar.length ? `
      <div class="empty">
        <h3>Belum ada pesanan di status ini</h3>
        <p>Pilih sepatu dari koleksi lalu tekan Pesan sekarang.</p>
        <a class="btn btn-yellow btn-sm" href="index.php#koleksi">Lihat koleksi</a>
      </div>` : daftar.map(o => {
      // keterangan tambahan (kurir, metode bayar, resi, tanggal diterima)
      const tambahan = [
        o.kurir && "Kurir " + o.kurir, o.metode && "Bayar via " + o.metode, o.resi && "No. resi " + esc(o.resi),
        o.receivedAt && "Diterima " + formatTanggal(o.receivedAt),
        o.returnRequest && "Return: " + esc(o.returnRequest.alasan) + " (" + esc(o.returnRequest.solusi) + ")",
        o.returnRequest?.catatan && "Catatan penjual: " + esc(o.returnRequest.catatan),
        o.catatanAdmin && "Catatan penjual: " + esc(o.catatanAdmin)
      ].filter(Boolean);
      // tombol bayar dan batal hanya untuk pesanan yang belum dibayar
      const tombol = o.status === "Menunggu Pembayaran"
        ? `<a class="btn btn-yellow btn-sm" href="belanja.php?id=${o.id}#bayar">Bayar sekarang</a> <button class="btn btn-sm" type="button" data-cancel="${o.id}">Batalkan pesanan</button>` : "";
      return kartuPesanan(o, formatTanggal(o.date), htmlBarang(o.items) + (tambahan.length ? `<small class="muted">${tambahan.join(" &middot; ")}</small>` : ""), tombol + infoReturn(o), "");
    }).join("");
  }

  const pilihStatus = s => { statusAktif = s; tampilTab(s, pilihStatus); tampil(); };

  // tombol batalkan pesanan
  $("ordersBox").onclick = async e => {
    const id = e.target.dataset.cancel;
    if (id === undefined || !confirm("Batalkan pesanan ini? Pesanan yang dibatalkan tidak bisa dipulihkan.")) return;
    try {
      await api("pesanan_batal", { id });
      await muatPesanan();
      toast("Pesanan dibatalkan.");
      tampil();
    } catch (err) { toast(err.message); }
  };

  pilihStatus("Semua");
}

function halamanPembayaran() {
  const id = new URLSearchParams(location.search).get("id");
  const semua = ambilPesanan();
  const pesanan = semua.find(o => o.id === id && o.email === ambilSession().email);

  // kalau pesanan tidak ada atau sudah dibayar, tampilkan pesan saja
  const bisaBayar = pesanan?.status === "Menunggu Pembayaran";
  $("payContent").hidden = !bisaBayar;
  $("payError").hidden = bisaBayar;
  $("orderId").textContent = id || "-";
  $("paySuccess").hidden = true;
  $("payBtn").disabled = false;
  if (!bisaBayar) return;

  // ringkasan pesanan di sebelah kanan, ongkir mengikuti kurir yang dipilih
  function tampilRingkasan() {
    $("summaryItems").innerHTML = pesanan.items.map(it => {
      const p = cariProduk(it.id);
      return `
        <div class="sum-item">
          <img src="${p.img}" alt="${p.brand} ${p.name}" width="60" height="45">
          <div><strong>${p.brand} ${p.name}</strong><br><small>Ukuran ${it.size} &middot; ${it.qty} pasang</small></div>
          <span>${rupiah(it.hargaAkhir * it.qty)}</span>
        </div>`;
    }).join("");
    const subtotal = subtotalPesanan(pesanan);
    const ongkir = ongkirKurir[$("kurir").value];
    $("sumSubtotal").textContent = rupiah(subtotal);
    $("sumOngkir").textContent = ongkir ? rupiah(ongkir) : "Pilih kurir dulu";
    $("sumTotal").textContent = rupiah(subtotal + (ongkir || 0));
  }

  // isi otomatis dari profil (nama, HP, alamat) kalau sudah pernah disimpan
  const akun = FT.profil || {};
  [["nama", "name"], ["hp", "phone"], ["alamat", "alamat"], ["kota", "kota"], ["pos", "pos"]].forEach(([kolom, kunci]) => $(kolom).value = akun[kunci] || "");
  $("kurir").value = "";
  tampilRingkasan();
  $("kurir").onchange = tampilRingkasan;

  // kalau metode bayar dipilih, tampilkan nomor rekeningnya
  document.querySelectorAll("input[name=metode]").forEach(radio => radio.onchange = () => {
    $("infoBayar").textContent = "Transfer ke " + rekening[radio.value] + ". Nominal harus sama dengan total bayar.";
    $("infoBayar").hidden = false;
  });

  $("payForm").onsubmit = async e => {
    e.preventDefault();
    const v = kolom => $(kolom).value.trim();
    const metode = document.querySelector("input[name=metode]:checked")?.value || "";
    const file = $("bukti").files[0];

    const valid = [
      tulis("nama", v("nama").length < 3 ? "Nama penerima minimal 3 huruf." : ""),
      tulis("hp", cekHp(bersih(v("hp"))) ? "" : pesanHp),
      tulis("alamat", v("alamat").length < 10 ? "Alamat terlalu pendek, tulis lengkap dengan nama jalan dan nomor rumah." : ""),
      tulis("kota", v("kota") ? "" : "Kota atau kabupaten wajib diisi."),
      tulis("pos", /^[0-9]{5}$/.test($("pos").value) ? "" : "Kode pos harus 5 digit angka."),
      tulis("kurir", $("kurir").value ? "" : "Pilih kurir pengiriman."),
      tulis("metode", metode ? "" : "Pilih metode pembayaran."),
      tulis("bukti", cekFile(file, ["image/jpeg", "image/png", "application/pdf"], "JPG, PNG, atau PDF", 2, "Unggah bukti transfer dulu."))
    ].every(Boolean);
    if (!valid) return toast("Masih ada isian yang perlu diperbaiki.");

    // semua sudah benar -> kirim ke database (termasuk file bukti transfer)
    const fd = new FormData();
    fd.append("id", id);
    ["nama", "hp", "alamat", "kota", "pos", "catatan"].forEach(k => fd.append(k, v(k)));
    fd.append("kurir", $("kurir").value);
    fd.append("metode", metode);
    fd.append("bukti", file);

    $("payBtn").disabled = true;
    try {
      await api("pesanan_bayar", fd);
      $("paySuccess").hidden = false;
      setTimeout(() => location.href = "belanja.php#pesanan", 1800);
    } catch (err) {
      $("payBtn").disabled = false;
      errorServer(err);
    }
  };
}

// ===== HALAMAN PENGAJUAN RETURN (return.php) =====

function halamanReturn() {
  const id = new URLSearchParams(location.search).get("id");
  const semua = ambilPesanan();
  const pesanan = semua.find(o => o.id === id && o.email === ambilSession().email);
  const alasanBebas = ["Barang rusak atau cacat", "Salah kirim"];  // alasan yang boleh untuk produk diskon

  // cek dulu apakah pesanan ini boleh direturn
  const pesanError = !pesanan ? "Pesanan tidak ditemukan."
    : pesanan.status === "Return Diajukan" ? "Pesanan ini sudah diajukan return dan sedang menunggu ditinjau admin."
    : pesanan.returnRequest ? "Pesanan ini sudah pernah diajukan return, jadi tidak bisa diajukan lagi."
    : pesanan.status !== "Selesai" ? "Return hanya bisa diajukan untuk pesanan yang sudah selesai (paket sudah diterima)."
    : selisihHari(pesanan.receivedAt) > 14 ? "Masa pengajuan return (14 hari setelah paket diterima) sudah berakhir." : "";

  $("returnContent").hidden = pesanError !== "";
  $("returnError").hidden = pesanError === "";
  $("returnErrorText").textContent = pesanError;
  $("orderId").textContent = id || "-";
  if (pesanError) return;

  // daftar barang di pesanan (pilih satu yang mau direturn)
  $("itemList").innerHTML = pesanan.items.map((it, i) => {
    const p = cariProduk(it.id);
    return `<label class="option"><input type="radio" name="barang" value="${i}" ${pesanan.items.length === 1 ? "checked" : ""}> ${p.brand} ${p.name}, ukuran ${it.size}${it.diskon > 0 ? " (diskon " + it.diskon + "%)" : ""}</label>`;
  }).join("");

  // info ongkir return berubah sesuai alasan yang dipilih
  $("alasan").onchange = () => {
    const alasan = $("alasan").value;
    $("infoAlasan").hidden = alasan === "";
    $("infoAlasan").textContent = alasanBebas.includes(alasan)
      ? "Ongkos kirim return ditanggung toko. Wajib unggah foto atau video unboxing."
      : "Ongkos kirim return ditanggung pembeli. Produk diskon tidak bisa direturn dengan alasan ini.";
  };

  $("returnForm").onsubmit = async e => {
    e.preventDefault();
    const pilihan = document.querySelector("input[name=barang]:checked");
    const barang = pilihan ? pesanan.items[Number(pilihan.value)] : null;
    const alasan = $("alasan").value;
    const keterangan = $("keterangan").value.trim();
    const solusi = $("solusi").value;
    const file = $("bukti").files[0];

    // alasan, termasuk aturan khusus produk diskon
    let pesanAlasan = alasan ? "" : "Pilih alasan return.";
    if (alasan && barang && barang.diskon > 0 && !alasanBebas.includes(alasan)) {
      pesanAlasan = "Produk diskon hanya bisa direturn jika rusak atau salah kirim.";
    }

    const valid = [
      tulis("barang", barang ? "" : "Pilih barang yang mau direturn."),
      tulis("alasan", pesanAlasan),
      tulis("keterangan", keterangan.length < 10 ? "Ceritakan masalahnya minimal 10 huruf." : ""),
      tulis("solusi", solusi ? "" : "Pilih penyelesaian yang kamu inginkan."),
      // bukti wajib kalau rusak atau salah kirim, selain itu boleh kosong
      tulis("bukti", cekFile(file, ["image/jpeg", "image/png", "video/mp4"], "JPG, PNG, atau MP4", 5, alasanBebas.includes(alasan) ? "Unggah foto atau video unboxing sebagai bukti." : ""))
    ].every(Boolean);
    if (!valid) return toast("Masih ada isian yang perlu diperbaiki.");

    const fd = new FormData();
    fd.append("id", id);
    fd.append("itemId", barang.itemId);
    fd.append("alasan", alasan);
    fd.append("keterangan", keterangan);
    fd.append("solusi", solusi);
    if (file) fd.append("bukti", file);

    $("returnBtn").disabled = true;
    try {
      await api("return_ajukan", fd);
      $("returnSuccess").hidden = false;
      setTimeout(() => location.href = "belanja.php#pesanan", 1800);
    } catch (err) {
      $("returnBtn").disabled = false;
      errorServer(err);
    }
  };
}

// ===== BAGIAN AKUN DI akun.php: MASUK, DAFTAR, PROFIL =====

function halamanDaftar() {
  $("successBox").hidden = true;
  $("registerForm").onsubmit = async e => {
    e.preventDefault();
    const nama = $("dNama").value.trim();
    const email = $("dEmail").value.trim().toLowerCase();
    const hp = bersih($("dHp").value);
    const sandi = $("dSandi").value;

    const valid = [
      tulis("dNama", nama.length < 3 ? "Nama lengkap minimal 3 huruf." : ""),
      tulis("dEmail", /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? "" : "Format email belum benar, contoh: nama@email.com."),
      tulis("dHp", cekHp(hp) ? "" : pesanHp),
      tulis("dSandi", cekSandi(sandi) ? "" : pesanSandi),
      tulis("dKonfirmasi", $("dKonfirmasi").value === sandi ? "" : "Konfirmasi kata sandi belum sama.")
    ].every(Boolean);
    if (!valid) return toast("Masih ada isian yang perlu diperbaiki.");

    try {
      await api("daftar", { nama, email, hp, sandi });
      $("registerForm").reset();
      $("successBox").hidden = false;
      $("successBox").scrollIntoView({ behavior: "smooth", block: "center" });
    } catch (err) { errorServer(err); }
  };
}

function halamanProfil() {
  const user = { ...(FT.profil || {}) };   // data dari tabel users
  if (!sesiAktif || !FT.profil) {  // akun sudah tidak ada, keluarkan
    location.href = "akun.php#masuk";
    return;
  }

  // ringkasan di sisi kiri
  function isiRingkasan() {
    $("profInisial").textContent = user.name.trim().charAt(0).toUpperCase();
    $("profNamaTampil").textContent = user.name;
    $("profEmailTampil").textContent = user.email;
    $("profPesanan").textContent = ambilPesanan().length;
    $("profBergabung").textContent = user.createdAt ? formatTanggal(user.createdAt) : "-";
  }
  isiRingkasan();

  // isi formulir dengan data yang tersimpan
  [["pNama", user.name], ["pEmail", user.email], ["pHp", user.phone], ["pAlamat", user.alamat], ["pKota", user.kota], ["pPos", user.pos]].forEach(([kolom, isi]) => $(kolom).value = isi || "");
  $("sandiForm").reset();

  // simpan data diri dan alamat
  $("profilForm").onsubmit = async e => {
    e.preventDefault();
    const [nama, alamat, kota, pos] = ["pNama", "pAlamat", "pKota", "pPos"].map(k => $(k).value.trim());
    const hp = bersih($("pHp").value);
    const isiAlamat = alamat || kota || pos;  // alamat boleh dikosongkan, tapi kalau diisi harus lengkap

    const valid = [
      tulis("pNama", nama.length < 3 ? "Nama lengkap minimal 3 huruf." : ""),
      tulis("pHp", cekHp(hp) ? "" : pesanHp),
      tulis("pAlamat", isiAlamat && alamat.length < 10 ? "Alamat terlalu pendek, tulis lengkap dengan nama jalan dan nomor rumah." : ""),
      tulis("pKota", isiAlamat && !kota ? "Kota atau kabupaten wajib diisi." : ""),
      tulis("pPos", isiAlamat && !/^[0-9]{5}$/.test(pos) ? "Kode pos harus 5 digit angka." : "")
    ].every(Boolean);
    if (!valid) return toast("Masih ada isian yang perlu diperbaiki.");

    try {
      await api("profil_simpan", { nama, hp, alamat, kota, pos });
      Object.assign(user, { name: nama, phone: hp, alamat, kota, pos });
      FT.profil = { ...user };
      sesiAktif = { ...sesiAktif, name: nama };
      isiRingkasan();
      tampilkanLayout("profil");
      toast("Profil berhasil disimpan.");
    } catch (err) { errorServer(err); }
  };

  // ganti kata sandi (kata sandi lama dicek di server)
  $("sandiForm").onsubmit = async e => {
    e.preventDefault();
    const [lama, baru, konfirmasi] = ["sLama", "sBaru", "sKonfirmasi"].map(k => $(k).value);
    const valid = [
      tulis("sLama", lama ? "" : "Kata sandi lama wajib diisi."),
      tulis("sBaru", cekSandi(baru) ? "" : pesanSandi),
      tulis("sKonfirmasi", konfirmasi === baru ? "" : "Konfirmasi kata sandi belum sama.")
    ].every(Boolean);
    if (!valid) return;

    try {
      await api("ganti_sandi", { lama, baru });
      $("sandiForm").reset();
      toast("Kata sandi berhasil diganti.");
    } catch (err) { errorServer(err); }
  };
}

function halamanLogin() {
  const params = new URLSearchParams(location.search);
  const next = params.get("next");
  if (next && !ambilSession()) toast("Silakan masuk dulu untuk melanjutkan.");
  $("loginInfo").hidden = !ambilSession();

  // tab: pelanggan (bawaan) atau penjual
  let peran = params.get("role") === "penjual" ? "admin" : "pembeli";
  const teks = {
    pembeli: ["Masuk sebagai pelanggan", "Lanjutkan belanja, pantau pesanan, dan ajukan return dari satu akun.", "Masuk sebagai pelanggan"],
    admin: ["Masuk sebagai penjual", "Kelola pesanan, stok, dan diskon produk dari panel admin.", "Masuk ke panel admin"]
  };

  function pilihTab(p) {
    peran = p;
    $("tabPembeli").setAttribute("aria-selected", p === "pembeli");
    $("tabAdmin").setAttribute("aria-selected", p === "admin");
    $("err-login").textContent = "";
    $("authTitle").textContent = teks[p][0];
    $("authDesc").textContent = teks[p][1];
    $("loginBtn").textContent = teks[p][2];
    $("authHint").hidden = $("daftarHint").hidden = p === "admin";
  }

  // tampilkan form lupa kata sandi (true) atau form masuk (false)
  function tampilReset(buka) {
    $("loginForm").hidden = buka;
    $("resetForm").hidden = !buka;
    if (!buka) return pilihTab(peran);
    $("authTitle").textContent = "Atur ulang kata sandi";
    $("authDesc").textContent = "Isi email dan nomor HP yang kamu pakai saat daftar, lalu buat kata sandi baru.";
    $("authHint").hidden = true;
  }

  $("tabPembeli").onclick = () => pilihTab("pembeli");
  $("tabAdmin").onclick = () => pilihTab("admin");
  $("forgotLink").onclick = e => { e.preventDefault(); tampilReset(true); };
  $("kembaliLogin").onclick = e => { e.preventDefault(); tampilReset(false); };
  tampilReset(false);

  // lupa kata sandi: email + nomor HP dicocokkan dengan tabel users di server
  $("resetForm").onsubmit = async e => {
    e.preventDefault();
    const email = $("rEmail").value.trim().toLowerCase();
    const hp = bersih($("rHp").value);
    const baru = $("rBaru").value;

    let err = !cekSandi(baru) ? "Kata sandi baru minimal 8 karakter, berisi huruf dan angka."
      : $("rKonfirmasi").value !== baru ? "Konfirmasi kata sandi belum sama." : "";
    $("err-reset").textContent = err;
    if (err) return;

    try {
      await api("reset_sandi", { email, hp, baru });
      $("resetForm").reset();
      tampilReset(false);
      toast("Kata sandi berhasil diganti. Silakan masuk.");
    } catch (ex) { $("err-reset").textContent = ex.message; }
  };

  $("loginForm").onsubmit = async e => {
    e.preventDefault();
    const email = $("email").value.trim().toLowerCase();
    const sandi = $("password").value;
    $("err-login").textContent = "";
    if (![tulis("email", email ? "" : "Email wajib diisi."), tulis("password", sandi ? "" : "Kata sandi wajib diisi.")].every(Boolean)) return;

    try {
      // email + kata sandi dicek di server (tabel users), session PHP dibuat kalau cocok
      const hasil = await api("masuk", { email, sandi, peran });
      toast("Selamat datang, " + hasil.nama.split(" ")[0] + ".");

      // kembali ke halaman tujuan, kalau tidak ada atau tidak valid ke landing (penjual ke panel admin)
      const tujuanAman = /^[a-z-]+\.php(\?[A-Za-z0-9=&%._-]*)?(#[a-z]+)?$/.test(next);
      const tujuan = tujuanAman ? next : hasil.role === "admin" ? "admin.php" : "landing.php";
      setTimeout(() => location.href = tujuan, 700);
    } catch (err) { $("err-login").textContent = err.message; }
  };
}

// ===== BAGIAN PENJUAL DI admin.php: DASHBOARD, PESANAN, PRODUK =====
const sembunyikanDemo = true;

// pesanan untuk panel admin, dari yang terbaru
const pesananTerbaru = () => ambilPesanan()
  .filter(o => !(sembunyikanDemo && o.email === emailDemo))
  .sort((a, b) => new Date(b.date) - new Date(a.date));

const namaPembeli = o => o.namaPembeli || o.email;

function halamanAdmin() {
  const semua = pesananTerbaru();
  const jumlahStatus = s => semua.filter(o => o.status === s).length;
  // pendapatan dihitung dari pesanan yang pembayarannya sudah dikonfirmasi
  const pendapatan = semua.filter(o => ["Dikirim", "Selesai", "Return Diajukan"].includes(o.status)).reduce((t, o) => t + totalPesanan(o), 0);
  const jumlahPembeli = jumlahPembeliAdmin;

  $("statGrid").innerHTML = `
    <a class="stat perlu" href="admin.php?status=Diproses#pesanan"><span>Perlu dikonfirmasi</span><strong>${jumlahStatus("Diproses")}</strong><small>bukti bayar sudah masuk</small></a>
    <a class="stat perlu" href="admin.php?status=Return%20Diajukan#pesanan"><span>Return perlu ditinjau</span><strong>${jumlahStatus("Return Diajukan")}</strong><small>menunggu keputusan</small></a>
    <a class="stat" href="admin.php?status=Menunggu%20Pembayaran#pesanan"><span>Menunggu pembayaran</span><strong>${jumlahStatus("Menunggu Pembayaran")}</strong><small>belum bayar</small></a>
    <div class="stat"><span>Pendapatan</span><strong>${rupiah(pendapatan)}</strong><small>${semua.length} pesanan, ${jumlahPembeli} pembeli</small></div>`;

  // 5 pesanan terbaru
  const baris = semua.slice(0, 5).map(o => `<tr><td>${o.id}</td><td>${esc(namaPembeli(o))}</td><td>${formatTanggal(o.date)}</td><td>${rupiah(totalPesanan(o))}</td><td><span class="status ${kelasStatus(o.status)}">${o.status}</span></td></tr>`).join("");
  $("pesananTerbaru").innerHTML = !semua.length ? '<div class="empty"><h3>Belum ada pesanan</h3><p>Pesanan dari pelanggan akan muncul di sini.</p></div>' : '<table class="tabel"><thead><tr><th>No. pesanan</th><th>Pembeli</th><th>Tanggal</th><th>Total</th><th>Status</th></tr></thead><tbody>' + baris + "</tbody></table>";

  // produk yang stoknya tinggal sedikit atau habis
  const menipis = products.filter(p => p.stock <= 5).map(p => `<li><span>${p.brand} ${p.name}</span><strong>${p.stock === 0 ? "Habis" : "Tinggal " + p.stock}</strong></li>`).join("");
  $("stokMenipis").innerHTML = '<ul class="daftar-stok">' + (menipis || "<li><span>Semua stok masih aman.</span></li>") + '</ul><a class="btn btn-sm" href="admin.php#produk">Kelola stok</a>';
}

function halamanAdminPesanan() {
  // status awal bisa dikirim lewat alamat, contoh admin.php?status=Diproses#pesanan
  const dariUrl = new URLSearchParams(location.search).get("status");
  let statusAktif = daftarStatus.includes(dariUrl) ? dariUrl : "Semua";
  let kata = "";

  // alasan yang diisi penjual saat menolak (akan dilihat pembeli)
  function mintaAlasan(judul) {
    const alasan = (prompt(judul) || "").trim();
    if (!alasan) toast("Alasan penolakan wajib diisi.");
    return alasan;
  }

  function tampil() {
    const daftar = pesananTerbaru().filter(o =>
      (statusAktif === "Semua" || o.status === statusAktif) &&
      (o.id + " " + namaPembeli(o) + " " + o.email).toLowerCase().includes(kata));  // cari nomor pesanan, nama, atau email

    $("adminOrdersBox").innerHTML = !daftar.length
      ? '<div class="empty"><h3>Tidak ada pesanan</h3><p>Belum ada pesanan yang cocok dengan filter atau kata pencarian.</p></div>'
      : daftar.map(o => {
        // data pembeli, pengiriman, dan pembayaran
        let infoKirim = '<p class="muted" style="margin:0">Pembeli belum mengisi alamat dan pembayaran.</p>';
        if (o.alamat) {
          const a = o.alamat;
          const linkBukti = o.bukti ? `<a href="uploads/${encodeURIComponent(o.bukti)}" target="_blank" rel="noopener"><u>${esc(o.bukti)}</u></a>` : "<u>belum ada</u>";
          infoKirim = `<p><strong>Dikirim ke</strong><br>${esc(a.nama)} (${esc(a.hp)})<br>${esc(a.alamat)}, ${esc(a.kota)} ${esc(a.pos)}${a.catatan ? "<br><em>Catatan: " + esc(a.catatan) + "</em>" : ""}</p>` +
            `<p><strong>Pembayaran</strong><br>${esc(o.metode)}, kurir ${esc(o.kurir)} (ongkir ${rupiah(o.ongkir)})<br>Bukti transfer: ${linkBukti}</p>`;
        }

        // data pengajuan return
        let infoReturn = "";
        if (o.returnRequest) {
          const r = o.returnRequest, p = cariProduk(r.barang.id);
          infoReturn = `<div class="return-box"><h3>Pengajuan return</h3><p style="margin:0">${p.brand} ${p.name} ukuran ${r.barang.size}<br>Alasan: <strong>${esc(r.alasan)}</strong><br>Cerita pembeli: ${esc(r.keterangan)}<br>Diinginkan: ${esc(r.solusi)}` +
            (r.bukti ? '<br>Bukti: <a href="uploads/' + encodeURIComponent(r.bukti) + '" target="_blank" rel="noopener"><u>' + esc(r.bukti) + "</u></a>" : "") + (r.hasil ? "<br>Keputusan: <strong>" + esc(r.hasil) + "</strong>" : "") + "</p></div>";
        }

        // tombol aksi tergantung status pesanan
        const tombol = (aksi, teks, kuning) => ` <button class="btn ${kuning ? "btn-yellow " : ""}btn-sm" type="button" data-aksi="${aksi}" data-id="${o.id}">${teks}</button>`;
        let aksi = "";
        if (o.status === "Menunggu Pembayaran") aksi = tombol("batal", "Batalkan pesanan");
        if (o.status === "Diproses") aksi = `<input class="input input-resi" id="resi-${o.id}" type="text" placeholder="Nomor resi" aria-label="Nomor resi">` + tombol("kirim", "Konfirmasi dan kirim", true) + tombol("tolakbayar", "Tolak bukti bayar");
        if (o.status === "Dikirim") aksi = `<span class="muted">Resi ${esc(o.resi)}</span>` + tombol("diterima", "Tandai sudah diterima", true);
        if (o.status === "Return Diajukan") aksi = tombol("setujui", "Setujui return", true) + tombol("tolakreturn", "Tolak return");

        return kartuPesanan(o, esc(namaPembeli(o)) + " &middot; " + formatTanggal(o.date), htmlBarang(o.items, true) + `<div class="info-kirim">${infoKirim}</div>` + infoReturn, aksi, "aksi-admin");
      }).join("");
  }

  const pilihStatus = s => { statusAktif = s; tampilTab(s, pilihStatus); tampil(); };

  $("adminSearch").value = "";
  $("adminSearch").oninput = e => { kata = e.target.value.trim().toLowerCase(); tampil(); };

  // semua tombol aksi di kartu pesanan
  $("adminOrdersBox").onclick = async e => {
    const { aksi, id } = e.target.dataset;
    if (aksi === undefined) return;
    const o = ambilPesanan().find(x => x.id === id);
    if (!o) return;

    const kirim = { aksi, id };
    let pesan = "";
    if (aksi === "kirim") {
      const resi = $("resi-" + id).value.trim();  // resi wajib diisi (huruf dan angka, 6-20 karakter)
      if (!/^[A-Za-z0-9]{6,20}$/.test(resi)) return toast("Isi nomor resi dulu (huruf dan angka, 6-20 karakter).");
      kirim.resi = resi;
      pesan = "Pembayaran dikonfirmasi, pesanan " + id + " dikirim.";
    }
    if (aksi === "tolakbayar") {
      const alasan = mintaAlasan("Alasan menolak bukti pembayaran (akan dilihat pembeli):");
      if (!alasan) return;
      kirim.alasan = alasan;
      pesan = "Bukti pembayaran ditolak.";
    }
    if (aksi === "batal") {
      if (!confirm("Batalkan pesanan " + id + "?")) return;
      pesan = "Pesanan dibatalkan.";
    }
    if (aksi === "diterima") pesan = "Pesanan ditandai sudah diterima. Masa return 14 hari dimulai.";
    if (aksi === "setujui") pesan = "Return disetujui.";
    if (aksi === "tolakreturn") {
      const alasan = mintaAlasan("Alasan menolak return (akan dilihat pembeli):");
      if (!alasan) return;
      kirim.alasan = alasan;
      pesan = "Return ditolak.";
    }

    try {
      await api("admin_aksi", kirim);
      if (aksi === "kirim") {
        // stok di database sudah berkurang, samakan juga tampilan di halaman ini
        o.items.forEach(it => { const p = cariProduk(it.id); if (p) p.stock = Math.max(0, p.stock - it.qty); });
      }
      await muatPesanan();
      toast(pesan);
      tampil();
    } catch (err) { toast(err.message); }
  };

  pilihStatus(statusAktif);
}

function halamanAdminProduk() {
  $("tabelProduk").innerHTML = "<thead><tr><th>Produk</th><th>Stok</th><th>Diskon (%)</th><th>Ukuran habis</th><th></th></tr></thead><tbody>" +
    products.map(p => `
      <tr>
        <td class="sel-produk"><img src="${p.img}" alt="" width="64" height="48"><span><strong>${p.name}</strong><br><small>${p.brand} &middot; ${rupiah(p.price)}</small></span></td>
        <td><input class="input input-angka" id="stok-${p.id}" type="number" min="0" max="999" value="${p.stock}" aria-label="Stok ${p.name}"></td>
        <td><input class="input input-angka" id="diskon-${p.id}" type="number" min="0" max="90" value="${p.discount}" aria-label="Diskon ${p.name}"></td>
        <td>${ukuranList.map(u => `<label class="cek"><input type="checkbox" data-habis="${p.id}" value="${u}" ${p.soldOut.includes(u) ? "checked" : ""}> ${u}</label>`).join("")}</td>
        <td><button class="btn btn-yellow btn-sm" type="button" data-simpan="${p.id}">Simpan</button></td>
      </tr>`).join("") + "</tbody>";

  $("tabelProduk").onclick = async e => {
    const id = e.target.dataset.simpan;
    if (id === undefined) return;
    const p = cariProduk(id);
    const stok = Number($("stok-" + id).value);
    const diskon = Number($("diskon-" + id).value);
    if (!Number.isInteger(stok) || stok < 0 || stok > 999) return toast("Stok harus angka bulat 0 sampai 999.");
    if (!Number.isInteger(diskon) || diskon < 0 || diskon > 90) return toast("Diskon harus angka bulat 0 sampai 90.");

    // ukuran yang dicentang = habis
    const habis = [...document.querySelectorAll(`input[data-habis="${id}"]:checked`)].map(c => Number(c.value));
    try {
      await api("produk_simpan", { id: p.id, stok, diskon, habis });
      Object.assign(p, { stock: stok, discount: diskon, soldOut: habis });
      toast(p.brand + " " + p.name + " disimpan ke database.");
    } catch (err) { toast(err.message); }
  };
}

// ===== MULAI =====
const bagianHalaman = {
  belanja: { keranjang: halamanKeranjang, pesanan: halamanPesanan, bayar: halamanPembayaran },
  akun: { masuk: halamanLogin, daftar: halamanDaftar, profil: halamanProfil },
  admin: { dashboard: halamanAdmin, pesanan: halamanAdminPesanan, produk: halamanAdminProduk }
};
const halamanBiasa = { landing: halamanLanding, home: halamanKoleksi, detail: halamanDetail, return: halamanReturn };

document.addEventListener("DOMContentLoaded", async () => {
  const halaman = document.body.dataset.page;
  const user = ambilSession();
  const sekarang = location.pathname.split("/").pop() + location.search + location.hash;

  // halaman ini wajib login dulu
  if (["belanja", "return", "admin"].includes(halaman) && !user) return arahkanKeLogin(sekarang);

  // halaman admin hanya boleh dibuka akun penjual, dan penjual tidak memakai halaman belanja pembeli
  if (halaman === "admin" && user.role !== "admin") {
    alert("Halaman ini khusus penjual.");
    location.href = "landing.php";
    return;
  }
  if (halaman === "belanja" && user.role === "admin") {
    location.href = "admin.php#pesanan";
    return;
  }

  // pesanan dimuat dulu dari database untuk halaman yang memerlukannya
  if (user && (["belanja", "return", "admin"].includes(halaman) || (halaman === "akun" && user.role === "pembeli"))) {
    try { await muatPesanan(); } catch (err) { toast(err.message); }
  }

  if (!bagianHalaman[halaman]) {
    tampilkanLayout(halaman);
    halamanBiasa[halaman]();
    return;
  }

  const bagian = bagianHalaman[halaman];
  function tampilBagian() {
    const hash = location.hash.slice(1);
    let nama = bagian[hash] ? hash : Object.keys(bagian)[0];
    if (halaman === "akun" && !bagian[hash]) nama = ambilSession() ? "profil" : "masuk";

    // bagian profil khusus pembeli yang sudah login
    if (halaman === "akun" && nama === "profil") {
      if (!ambilSession()) return arahkanKeLogin("akun.php#profil");
      if (adalahAdmin()) { location.href = "admin.php"; return; }
    }

    document.querySelectorAll("[data-view]").forEach(s => {
      s.hidden = s.dataset.view !== nama;
      if (!s.hidden) document.title = s.dataset.judul + " | FootTokzz";
    });
    tampilkanLayout(nama, halaman === "admin");
    bagian[nama]();
    window.scrollTo(0, 0);
  }
  window.onhashchange = tampilBagian;
  tampilBagian();
});

// Fungsi Membuka Modal Retur
function openReturnModal(orderId = '') {
  const modal = document.getElementById('modalReturn');
  if (modal) {
    modal.style.display = 'flex';
    if (orderId) {
      document.getElementById('orderId').value = orderId;
    }
  }
}

// Fungsi Menutup Modal Retur
function closeReturnModal() {
  const modal = document.getElementById('modalReturn');
  if (modal) {
    modal.style.display = 'none';
  }
}

// Fungsi Menangani Submit Retur
function handleReturnSubmit(event) {
  event.preventDefault();
  
  const orderId = document.getElementById('orderId').value;
  const reason = document.getElementById('returnReason').value;

  alert(`Pengajuan retur untuk pesanan ${orderId} dengan alasan "${reason}" berhasil dikirim!`);
  
  // Reset form & tutup modal
  document.getElementById('formReturn').reset();
  closeReturnModal();
}

// Menutup modal jika pengguna mengklik area luar modal
window.addEventListener('click', function(event) {
  const modal = document.getElementById('modalReturn');
  if (event.target === modal) {
    closeReturnModal();
  }
});
