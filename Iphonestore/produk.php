<?php 
    error_reporting(0);
    include 'db.php';

    function esc($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

    // kontak
    $kontak = mysqli_query($conn, "SELECT admin_telp, admin_email, admin_address FROM tb_admin WHERE admin_id = 1");
    $a = mysqli_fetch_object($kontak);

    // filter pencarian aman
    $search_raw = trim($_GET['search'] ?? '');
    $kat_raw = trim($_GET['kat'] ?? '');
    $search = mysqli_real_escape_string($conn, $search_raw);
    $kat = mysqli_real_escape_string($conn, $kat_raw);

    $where = "WHERE product_status = 1";
    if ($search !== '') $where .= " AND product_name LIKE '%{$search}%'";
    if ($kat !== '') $where .= " AND category_id LIKE '%{$kat}%'";
    
    $produk = mysqli_query($conn, "SELECT * FROM tb_product {$where} ORDER BY product_id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>iPhone Store — Produk</title>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
    :root{
        --bg:#f6f8fb; --card:#fff; --muted:#6b7280; --primary:#2563eb; --accent:#27ae60; --radius:12px;
    }
    *{box-sizing:border-box}
    body{margin:0;font-family:'Quicksand',system-ui,Arial;background:var(--bg);color:#111}
    .container{max-width:1200px;margin:22px auto;padding:18px}
    /* header */
    header{position:relative;display:flex;align-items:center;justify-content:center;height:64px;padding:0 18px;background:#353535;color:#fff;border-radius:10px}
    header h1{margin:0;font-size:20px}
    header nav{position:absolute;right:18px;top:50%;transform:translateY(-50%);display:flex;gap:10px}
    header nav a{display:inline-flex;align-items:center;padding:8px 12px;border-radius:8px;background:rgba(255,255,255,0.06);color:#fff;text-decoration:none;font-weight:700;border:1px solid rgba(255,255,255,0.04)}
    /* hero / search */
    .hero{display:flex;align-items:center;gap:18px;margin:18px 0}
    .search-box{flex:1;display:flex;gap:8px}
    .search-box input[type="text"]{flex:1;padding:12px 14px;border-radius:10px;border:1px solid #e6e9ef}
    .search-box button{padding:12px 16px;border-radius:10px;border:none;background:var(--primary);color:#fff;font-weight:700}
    /* products grid */
    .grid{display:grid;grid-template-columns:repeat(4,1fr);gap:18px}
    @media(max-width:1080px){ .grid{grid-template-columns:repeat(3,1fr)} }
    @media(max-width:740px){ .grid{grid-template-columns:repeat(2,1fr)} }
    @media(max-width:420px){ .grid{grid-template-columns:1fr} }
    .card{background:var(--card);border-radius:12px;overflow:hidden;box-shadow:0 12px 30px rgba(2,6,23,0.06);display:flex;flex-direction:column;transition:transform .15s,box-shadow .15s}
    .card:hover{transform:translateY(-6px);box-shadow:0 20px 40px rgba(2,6,23,0.08)}
    .thumb-wrap{height:180px;display:flex;align-items:center;justify-content:center;background:linear-gradient(180deg,#fbfdff,#f7f9fc);padding:12px}
    .thumb{max-width:100%;max-height:100%;object-fit:contain;border-radius:8px}
    .card-body{padding:14px;flex:1;display:flex;flex-direction:column}
    .title{font-weight:700;font-size:15px;margin:0 0 8px;color:#111}
    .desc{color:var(--muted);font-size:13px;margin-top:6px;flex:1}
    .price{color:var(--accent);font-weight:800;margin-top:8px}
    .card-footer{display:flex;align-items:center;justify-content:space-between;padding:12px;border-top:1px solid #f1f5f9;background:#fbfdff}
    .btn{display:inline-block;padding:8px 12px;border-radius:8px;text-decoration:none;font-weight:700;cursor:pointer}
    .btn-primary{background:var(--accent);color:#fff;border:none}
    .btn-outline{background:#fff;border:1px solid #e6e9ef;color:#111}
    .select-checkbox{display:flex;align-items:center;gap:8px}
    /* sticky checkout bar */
    .checkout-bar{position:fixed;left:50%;transform:translateX(-50%);bottom:20px;background:#fff;padding:12px 18px;border-radius:999px;box-shadow:0 10px 30px rgba(2,6,23,0.12);display:flex;gap:12px;align-items:center;z-index:60}
    .checkout-bar .count{font-weight:800;color:#111}
    .checkout-bar .btn{padding:10px 14px}
    /* footer */
    .footer{margin-top:28px;padding:18px 0;text-align:center;color:var(--muted);font-size:14px}
    .empty{padding:40px;text-align:center;color:var(--muted);background:#fff;border-radius:12px;box-shadow:0 8px 24px rgba(2,6,23,0.04)}
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>iPhone Store</h1>
            <nav aria-label="menu">
                <a href="index.php">Beranda</a>
                <a href="produk.php">Produk</a>
            </nav>
        </header>

        <div class="hero">
            <form class="search-box" action="produk.php" method="GET" role="search" aria-label="Cari produk">
                <input type="text" name="search" placeholder="Cari produk iphone...." value="<?php echo esc($search_raw); ?>">
                <input type="hidden" name="kat" value="<?php echo esc($kat_raw); ?>">
                <button type="submit">Cari</button>
            </form>


        </div>

        <form method="POST" action="checkout.php" id="productsForm">
            <?php if ($produk && mysqli_num_rows($produk) > 0): ?>
                <div class="grid" role="list">
                    <?php while($p = mysqli_fetch_assoc($produk)): ?>
                        <article class="card" role="listitem">
                            <div class="thumb-wrap">
                                <?php if (!empty($p['product_image']) && file_exists(__DIR__ . '/produk/' . $p['product_image'])): ?>
                                    <img class="thumb" src="produk/<?php echo esc($p['product_image']); ?>" alt="<?php echo esc($p['product_name']); ?>">
                                <?php else: ?>
                                    <svg width="120" height="90" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect width="24" height="24" rx="3" fill="#f3f4f6"/><path d="M4 16c1.333-2 3-4 5-4s3 2 5 4 3 4 5 4" stroke="#d1d5db" stroke-width="1.2" stroke-linecap="round"/></svg>
                                <?php endif; ?>
                            </div>

                            <div class="card-body">
                                <div class="title"><?php echo esc(mb_strimwidth($p['product_name'], 0, 50, '...')); ?></div>
                                <div class="price">Rp <?php echo number_format((int)$p['product_price']); ?></div>
                                <div class="desc"><?php echo esc(mb_strimwidth(strip_tags($p['product_description'] ?? ''), 0, 100, '...')); ?></div>
                            </div>

                            <div class="card-footer">
                                <div class="select-checkbox">
                                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                                        <input type="checkbox" name="selected_products[]" value="<?php echo (int)$p['product_id']; ?>" class="select-item">
                                        <span style="font-weight:700;color:var(--muted);font-size:13px">Pilih</span>
                                    </label>
                                </div>
                                <div>
                                    <a class="btn btn-outline" href="detail-produk.php?id=<?php echo (int)$p['product_id']; ?>">Detail</a>
                                    <a class="btn btn-primary" href="checkout.php?id=<?php echo (int)$p['product_id']; ?>">Beli</a>
                                </div>
                            </div>
                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="empty">Produk tidak ditemukan.</div>
            <?php endif; ?>

            <!-- hidden submit target for multiple checkout -->
            <input type="hidden" name="checkout_selected" value="1">
        </form>

        <!-- sticky checkout -->
        <div class="checkout-bar" id="checkoutBar" style="display:none" role="status" aria-live="polite">
            <div><strong id="selectedCount">0</strong> dipilih</div>
            <form id="checkoutMini" method="POST" action="checkout.php" style="display:flex;gap:8px">
                <input type="hidden" name="checkout_selected" value="1">
                <!-- JS will clone selected inputs into this form -->
                <button type="button" class="btn btn-outline" id="clearSelection">Bersihkan</button>
                <button type="submit" class="btn btn-primary">Proses Checkout</button>
            </form>
        </div>

        <div class="footer">
            <h4>Alamat</h4>
            <p><?php echo esc($a->admin_address); ?></p>
            <h4>Email</h4>
            <p><?php echo esc($a->admin_email); ?></p>
            <h4>No. Hp</h4>
            <p><?php echo esc($a->admin_telp); ?></p>
            <small>Copyright &copy; <?php echo date('Y'); ?> - iPhone Store.</small>
        </div>
    </div>

    <script>
        // selection & checkout UI
        (function(){
            const checkboxes = document.querySelectorAll('.select-item');
            const bar = document.getElementById('checkoutBar');
            const countEl = document.getElementById('selectedCount');
            const clearBtn = document.getElementById('clearSelection');
            const checkoutMini = document.getElementById('checkoutMini');

            function update(){
                const selected = Array.from(document.querySelectorAll('.select-item:checked'));
                const n = selected.length;
                countEl.textContent = n;
                if(n>0){
                    bar.style.display = 'flex';
                    // clear previous cloned inputs
                    Array.from(checkoutMini.querySelectorAll('input[name="selected_products[]"]')).forEach(i=>i.remove());
                    // clone inputs
                    selected.forEach(ch=>{
                        const inp = document.createElement('input');
                        inp.type = 'hidden';
                        inp.name = 'selected_products[]';
                        inp.value = ch.value;
                        checkoutMini.appendChild(inp);
                    });
                }else{
                    bar.style.display = 'none';
                }
            }
            checkboxes.forEach(cb=>cb.addEventListener('change', update));
            clearBtn.addEventListener('click', ()=>{
                checkboxes.forEach(cb=>cb.checked = false);
                update();
            });
            // initial
            update();
        })();
    </script>
</body>
</html>