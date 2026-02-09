<?php
include 'db.php';

function esc($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

// kontak
$kontak = mysqli_query($conn, "SELECT admin_telp, admin_email, admin_address FROM tb_admin WHERE admin_id = 1 LIMIT 1");
$a = mysqli_fetch_object($kontak);

// data kategori & produk terbaru
$kategori = mysqli_query($conn, "SELECT category_id, category_name FROM tb_category ORDER BY category_name ASC");
$produk = mysqli_query($conn, "SELECT product_id, product_name, product_price, product_image FROM tb_product WHERE product_status = 1 ORDER BY product_id DESC LIMIT 12");
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>iPhone Store — Toko Online</title>
<link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<style>
:root{--accent:#2563eb;--accent2:#27ae60;--card:#fff;--muted:#6b7280}
body{font-family:'Quicksand',system-ui,Arial;margin:0;background:#f6f8fb;color:#111}
.container{max-width:1200px;margin:0 auto;padding:20px}
.site-header{background:#111827;color:#fff;border-radius:8px;margin:20px 20px 0 20px;padding:18px 24px;display:grid;grid-template-columns:1fr auto 1fr;align-items:center}
/* title centered using grid */
.site-header h1{margin:0;font-size:20px;white-space:nowrap;overflow:visible;text-overflow:clip;grid-column:2;justify-self:center}
.site-header h1 a{display:inline-block}
/* nav aligned to the right column */
.site-header nav{grid-column:3;justify-self:end;display:flex;gap:10px}

/* Ensure header title stays visible; on very small screens hide nav to preserve title */
@media(max-width:880px){
  .site-header h1{font-size:19px}
}
@media(max-width:520px){
  .site-header h1{font-size:18px}
  .site-header nav{display:none}
}
.site-header nav a{color:#fff;text-decoration:none;padding:8px 12px;border-radius:8px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.04);font-weight:700}

/* hero, categories & products (kept compact) */
.hero{display:flex;gap:18px;align-items:center;margin:20px 20px 0 20px}
.hero .banner{flex:1;border-radius:12px;color:#fff;padding:28px;min-height:140px;display:flex;flex-direction:column;justify-content:center;background:linear-gradient(180deg,#0f172a,#0b1220)}
.hero .controls{width:320px;display:flex;flex-direction:column;gap:10px}
.search-inline{display:flex;gap:8px}
.search-inline input{flex:1;padding:12px;border-radius:10px;border:1px solid #e6e9ef;font-size:14px}
.search-inline button{padding:12px;border-radius:10px;border:none;background:var(--accent);color:#fff;font-weight:700}

/* categories */
.section{margin:20px}
.section h3{margin:0 0 12px 0;font-size:18px}
.cat-grid{display:flex;flex-wrap:wrap;gap:12px}
.cat-item{background:var(--card);padding:12px 14px;border-radius:12px;display:flex;gap:12px;align-items:center;width:calc(20% - 12px);min-width:140px;text-decoration:none;color:inherit;box-shadow:0 10px 24px rgba(2,6,23,0.04)}
.cat-item img{width:44px;height:44px;object-fit:contain}
.cat-item p{margin:0;font-weight:700}

/* products grid */
.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:12px}
@media(max-width:1100px){.grid{grid-template-columns:repeat(3,1fr)}}
@media(max-width:800px){.grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:480px){.grid{grid-template-columns:1fr}}
.card{background:var(--card);border-radius:12px;overflow:hidden;box-shadow:0 12px 30px rgba(2,6,23,0.06);display:flex;flex-direction:column}
.thumb{height:180px;display:flex;align-items:center;justify-content:center;background:linear-gradient(180deg,#fbfdff,#f7f9fc);padding:12px}
.thumb img{max-width:100%;max-height:100%;object-fit:cover;border-radius:8px}
.card-body{padding:14px;display:flex;flex-direction:column;flex:1}
.title{font-weight:700;font-size:15px;margin-bottom:6px}
.price{color:var(--accent2);font-weight:800}
.card-foot{display:flex;justify-content:space-between;align-items:center;padding:12px;border-top:1px solid #f1f5f9}
.btn{padding:8px 12px;border-radius:8px;text-decoration:none;font-weight:700;cursor:pointer}
.btn-primary{background:var(--accent2);color:#fff}
.btn-outline{background:#fff;border:1px solid #e6e9ef;color:#111}

/* CART UI */
.cart-toggle{position:fixed;right:20px;bottom:20px;background:var(--accent);color:#fff;padding:12px 16px;border-radius:999px;box-shadow:0 12px 30px rgba(2,6,23,0.2);z-index:120;display:flex;gap:10px;align-items:center}
.cart-drawer{position:fixed;right:20px;bottom:80px;width:360px;max-height:70vh;background:#fff;border-radius:12px;box-shadow:0 24px 60px rgba(2,6,23,0.18);overflow:auto;z-index:120;padding:12px;display:none;flex-direction:column;gap:10px}
.cart-item{display:flex;gap:10px;align-items:center;padding:10px;border-radius:8px;border:1px solid #f1f5f9}
.cart-item img{width:56px;height:56px;object-fit:cover;border-radius:8px}
.qty-controls{display:flex;gap:6px;align-items:center}
.qty-controls button{padding:6px 8px;border-radius:6px;border:1px solid #e6e9ef;background:#fff;cursor:pointer}
.cart-footer{display:flex;justify-content:space-between;align-items:center;padding-top:8px;border-top:1px dashed #eee}
.empty{padding:24px;text-align:center;color:var(--muted);background:#fff;border-radius:10px}

/* small responsive */
@media(max-width:520px){.cart-drawer{right:10px;left:10px;width:auto;bottom:80px}}
</style>
</head>
<body>

<header class="site-header">
  <h1><a href="index.php" style="color:inherit;text-decoration:none">iPhone store</a></h1>
  <nav aria-label="Main menu">
    <a href="index.php">Beranda</a>
    <a href="produk.php">Produk</a>
    <a href="riwayat-pesanan.php">Riwayat Belanjaan</a>
  </nav>
</header>

<main class="container" role="main">

  <section class="hero" aria-labelledby="hero-title">
    <div class="banner" role="region" aria-label="Promo banner">
      <h2 id="hero-title">Belanja mudah, harga bersaing</h2>
      <p style="margin:0 0 12px;color:rgba(255,255,255,0.9)">Temukan produk berkualitas dari berbagai kategori.</p>
      <div style="display:flex;gap:8px">
        <a href="produk.php" class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,0.12)">Lihat Produk</a>
        <a href="riwayat-pesanan.php" class="btn btn-primary" style="background:rgba(255,255,255,0.12);color:#fff;border-color:rgba(255,255,255,0.12)">Riwayat Belanjaan</a>
      </div>
    </div>

    <div class="controls">
      <form action="produk.php" method="GET" class="search-inline" role="search" aria-label="Cari produk">
        <input type="text" name="search" placeholder="Cari produk iphone..." aria-label="kata kunci">
        <button type="submit">Cari</button>
      </form>
      <div style="background:#fff;padding:12px;border-radius:10px;box-shadow:0 8px 24px rgba(2,6,23,0.04);margin-top:10px">
        <strong style="display:block;margin-bottom:6px">Kontak</strong>
        <div style="color:var(--muted);font-size:14px">
          <div>Email: <?php echo esc($a->admin_email ?? '-'); ?></div>
          <div>Telepon: <?php echo esc($a->admin_telp ?? '-'); ?></div>
        </div>
      </div>
    </div>
  </section>

  <section class="section" aria-labelledby="cat-title">
    <h3 id="cat-title">Kategori</h3>
    <?php if ($kategori && mysqli_num_rows($kategori) > 0): ?>
      <div class="cat-grid" role="list">
        <?php while($k = mysqli_fetch_assoc($kategori)): ?>
          <a class="cat-item" role="listitem" href="produk.php?kat=<?php echo (int)$k['category_id']; ?>">
            <img src="img/icon-kategori.png" alt="">
            <p><?php echo esc($k['category_name']); ?></p>
          </a>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <div class="empty">Kategori belum tersedia.</div>
    <?php endif; ?>
  </section>

  <section class="section" aria-labelledby="new-title">
    <h3 id="new-title">Produk Terbaru</h3>
    <?php if ($produk && mysqli_num_rows($produk) > 0): ?>
      <div class="grid" role="list">
        <?php while($p = mysqli_fetch_assoc($produk)):
          $p_image = (!empty($p['product_image']) && file_exists(__DIR__ . '/produk/' . $p['product_image'])) ? 'produk/'.esc($p['product_image']) : 'img/no-image.png';
        ?>
          <article class="card" role="listitem">
            <div class="thumb" aria-hidden="true">
              <img src="<?php echo $p_image; ?>" alt="<?php echo esc($p['product_name']); ?>" loading="lazy">
            </div>
            <div class="card-body">
              <div class="title"><?php echo esc(mb_strimwidth($p['product_name'], 0, 60, '...')); ?></div>
              <div class="price">Rp <?php echo number_format((int)$p['product_price']); ?></div>
              <div style="margin-top:8px;flex:1;color:var(--muted);font-size:13px">Klik "Tambah ke Keranjang" untuk menyimpan produk.</div>
            </div>
            <div class="card-foot">
              <div>
                <button class="btn btn-outline" onclick="location.href='detail-produk.php?id=<?php echo (int)$p['product_id']; ?>'">Detail</button>
                <button class="btn btn-primary" onclick='cartAdd(<?php echo json_encode((int)$p['product_id']); ?>, <?php echo json_encode(esc($p['product_name'])); ?>, <?php echo json_encode((int)$p['product_price']); ?>, <?php echo json_encode($p_image); ?>)'>Tambah ke Keranjang</button>
              </div>
            </div>
          </article>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <div class="empty">Produk belum tersedia. <a href="tambah-produk.php" class="btn btn-primary" style="margin-left:8px">Tambah Produk</a></div>
    <?php endif; ?>
  </section>

</main>

<!-- Cart Toggle & Drawer -->
<button class="cart-toggle" id="cartToggle" aria-expanded="false" aria-controls="cartDrawer">
  <span id="cartCount">0</span> • Proses Checkout
</button>

<div class="cart-drawer" id="cartDrawer" role="region" aria-label="Keranjang belanja">
  <div style="display:flex;justify-content:space-between;align-items:center">
    <strong>Keranjang Anda</strong>
    <div style="display:flex;align-items:center;gap:8px">
      <label style="font-size:13px;color:#6b7280">
        <input type="checkbox" id="selectAllCart" aria-label="Pilih semua item" checked> Pilih semua
      </label>
      <button onclick="cartClose()" style="background:transparent;border:0;font-weight:700;cursor:pointer">Tutup ✕</button>
    </div>
  </div>
  <div id="cartItems" style="margin-top:8px;display:flex;flex-direction:column;gap:8px"></div>

  <div class="cart-footer">
    <div><strong>Total:</strong> <span id="cartTotal">Rp 0</span></div>
    <div style="display:flex;gap:8px;align-items:center">
      <button class="btn btn-outline" onclick="cartClear()">Bersihkan</button>
      <form id="checkoutForm" method="POST" action="checkout.php" style="margin:0">
        <input type="hidden" name="cart" id="checkoutCartInput" value="">
        <button class="btn btn-primary" type="submit" id="checkoutBtn">Checkout</button>
      </form>
    </div>
  </div>
</div>

<footer class="site-footer container" role="contentinfo">
  <div style="display:flex;gap:28px;flex-wrap:wrap;justify-content:space-between;align-items:flex-start">
    <div>
      <h4>Alamat</h4>
      <p><?php echo esc($a->admin_address ?? '-'); ?></p>
    </div>
    <div>
      <h4>Email</h4>
      <p><?php echo esc($a->admin_email ?? '-'); ?></p>
      <h4>No. Hp</h4>
      <p><?php echo esc($a->admin_telp ?? '-'); ?></p>
    </div>
    <div style="min-width:200px">
      <h4>Tentang iPhone Store</h4>
      <p style="color:var(--muted)">Platform jual beli sederhana. Kelola produk, kategori, dan pesanan melalui panel admin.</p>
    </div>
  </div>
  <div style="margin-top:14px;text-align:center;color:#6b7280">Copyright &copy; <?php echo date('Y'); ?> - iPhone Store.</div>
</footer>

<script>
/*
 Client-side cart using localStorage.
 Items structure: [{id, name, price, image, qty}]
*/
const CART_KEY = 'iphone_store_cart';

function cartLoad(){
  try{ return JSON.parse(localStorage.getItem(CART_KEY) || '[]'); }catch(e){ return []; }
}
function cartSave(items){
  localStorage.setItem(CART_KEY, JSON.stringify(items));
  renderCart();
}
function cartAdd(id, name, price, image){
  const items = cartLoad();
  const found = items.find(i=>i.id === id);
  if(found){ found.qty += 1; }
  else{ items.push({id, name, price, image, qty:1}); }
  cartSave(items);
  openCart();
}
function cartUpdate(id, qty){
  const items = cartLoad().map(i=> i.id === id ? {...i, qty: Math.max(0, qty)} : i).filter(i=>i.qty>0);
  cartSave(items);
}
function cartRemove(id){
  const items = cartLoad().filter(i=>i.id !== id);
  cartSave(items);
}
function cartClear(){
  localStorage.removeItem(CART_KEY);
  renderCart();
}
function cartCount(){
  return cartLoad().reduce((s,i)=>s+i.qty,0);
}
function cartTotal(){
  return cartLoad().reduce((s,i)=>s + (i.qty * i.price),0);
}

/* New: returns array of items that are selected (checked) in the cart drawer */
function getSelectedItems(){
  const items = cartLoad();
  if(items.length === 0) return [];
  // if checkboxes not rendered yet, fallback to full cart
  const selected = items.filter(it=>{
    const cb = document.querySelector('input.cart-select[data-id="'+it.id+'"]');
    return cb ? cb.checked : true;
  });
  return selected;
}

function updateCheckoutState(){
  const selected = getSelectedItems();
  const input = document.getElementById('checkoutCartInput');
  const btn = document.getElementById('checkoutBtn');
  input.value = JSON.stringify(selected);
  if(btn){
    btn.disabled = selected.length === 0;
    btn.style.opacity = selected.length === 0 ? 0.6 : 1;
    btn.title = selected.length === 0 ? 'Pilih minimal 1 item untuk checkout' : '';
  }
  // update selected count on cart toggle (optional)
  const countEl = document.getElementById('cartCount');
  if(countEl) countEl.textContent = selected.reduce((s,i)=>s+i.qty,0);
}

/* render cart items with per-item checkbox so user picks which to checkout */
function renderCart(){
  const items = cartLoad();
  const container = document.getElementById('cartItems');
  container.innerHTML = '';
  if(items.length === 0){
    container.innerHTML = '<div class="empty">Keranjang kosong.</div>';
    document.getElementById('cartTotal').textContent = 'Rp 0';
    document.getElementById('checkoutCartInput').value = '[]';
    const btn = document.getElementById('checkoutBtn');
    if(btn){ btn.disabled = true; btn.style.opacity = 0.6; }
    document.getElementById('cartCount').textContent = 0;
    document.getElementById('selectAllCart').checked = false;
    return;
  }

  items.forEach(it=>{
    const div = document.createElement('div');
    div.className = 'cart-item';
    div.innerHTML = `
      <label style="display:flex;align-items:center;gap:8px;flex:1">
        <input type="checkbox" class="cart-select" data-id="${it.id}" checked aria-label="Pilih ${escapeHtml(it.name)}">
        <img src="${it.image}" alt="${escapeHtml(it.name)}">
        <div style="flex:1">
          <div style="font-weight:700">${escapeHtml(it.name)}</div>
          <div style="color:#6b7280">Rp ${numberWithCommas(it.price)}</div>
        </div>
      </label>
      <div style="display:flex;flex-direction:column;align-items:center;gap:6px">
        <div class="qty-controls">
          <button onclick="cartUpdate(${it.id}, ${it.qty - 1})">−</button>
          <div style="min-width:26px;text-align:center;font-weight:700">${it.qty}</div>
          <button onclick="cartUpdate(${it.id}, ${it.qty + 1})">＋</button>
        </div>
        <button onclick="cartRemove(${it.id})" style="border:none;background:transparent;color:#ef4444;cursor:pointer">Hapus</button>
      </div>
    `;
    container.appendChild(div);
  });

  document.getElementById('cartTotal').textContent = 'Rp ' + numberWithCommas(cartTotal());
  document.getElementById('cartCount').textContent = cartCount();

  // set "select all" checkbox state and attach listeners
  const allCheckbox = document.getElementById('selectAllCart');
  const selects = document.querySelectorAll('input.cart-select');
  // if any selects and all checked -> selectAll checked, otherwise unchecked
  if(selects.length > 0){
    allCheckbox.checked = Array.from(selects).every(cb => cb.checked);
  } else {
    allCheckbox.checked = false;
  }

  selects.forEach(cb=>{
    cb.addEventListener('change', function(){
      // uncheck selectAll if any unchecked
      const selectsNow = document.querySelectorAll('input.cart-select');
      const all = Array.from(selectsNow).every(x=>x.checked);
      document.getElementById('selectAllCart').checked = all;
      updateCheckoutState();
    });
  });

  updateCheckoutState();
}

/* select-all toggle */
document.getElementById('selectAllCart').addEventListener('change', function(){
  const checked = this.checked;
  document.querySelectorAll('input.cart-select').forEach(cb=> cb.checked = checked);
  updateCheckoutState();
});

function openCart(){ document.getElementById('cartDrawer').style.display='flex'; document.getElementById('cartToggle').setAttribute('aria-expanded','true'); }
function cartClose(){ document.getElementById('cartDrawer').style.display='none'; document.getElementById('cartToggle').setAttribute('aria-expanded','false'); }

document.getElementById('cartToggle').addEventListener('click', ()=>{
  const drawer = document.getElementById('cartDrawer');
  if(drawer.style.display === 'flex') cartClose(); else openCart();
});

// helpers
function numberWithCommas(x){ return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, "."); }
function escapeHtml(s){ return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

// init
renderCart();

</script>
</body>
</html>