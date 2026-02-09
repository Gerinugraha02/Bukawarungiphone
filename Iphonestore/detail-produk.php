<?php
error_reporting(0);
include 'db.php';

function esc($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

// sanitasi deskripsi: izinkan tag dasar (p, br, strong, em, ul/ol/li, a) dan hapus atribut berbahaya
function sanitize_description($html){
    $allowed = '<p><br><strong><b><em><i><ul><ol><li><a>';
    $clean = strip_tags($html, $allowed);
    // hapus attribute on* (event handlers)
    $clean = preg_replace('/(<[a-z][^>]*?)on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^ >]+)/i', '$1', $clean);
    // sanitasi href pada <a>
    $clean = preg_replace_callback('/<a\s+([^>]*?)href=(\"|\')(.*?)\\2([^>]*)>/i', function($m){
        $attrs = $m[1];
        $href = $m[3];
        $rest = $m[4];
        if (preg_match('/^(javascript:|data:|vbscript:)/i', $href)){
            $href = '#';
        }
        return '<a '.trim($attrs).' href="'.htmlspecialchars($href).'"'.$rest.'>';
    }, $clean);
    return $clean;
}

// ambil kontak admin
$kontak = mysqli_query($conn, "SELECT admin_telp, admin_email, admin_address FROM tb_admin WHERE admin_id = 1 LIMIT 1");
$a = mysqli_fetch_object($kontak);

// ambil produk aman via prepared statement
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;
if ($id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT product_id, product_name, product_price, product_image, product_description, product_status FROM tb_product WHERE product_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_object($res);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $product ? esc($product->product_name) . ' – iPhone Store' : 'Detail Produk - iPhone Store'; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root{
            --bg:#f6f8fb; --card:#ffffff; --primary:#2563eb; --accent:#27ae60; --muted:#6b7280;
            --radius:12px; --max:1100px;
        }
        *{box-sizing:border-box}
        body{font-family:'Quicksand',system-ui,Arial; background:var(--bg); margin:0;color:#111}
        .container{max-width:var(--max);margin:28px auto;padding:16px}
        .breadcrumb{font-size:13px;color:var(--muted);margin-bottom:12px}
        .card{display:grid;grid-template-columns:1fr 420px;gap:24px;background:var(--card);padding:20px;border-radius:var(--radius);box-shadow:0 8px 30px rgba(2,6,23,.06)}
        @media(max-width:880px){ .card{grid-template-columns:1fr} .gallery{justify-content:center} }

        /* Gallery */
        .gallery{display:flex;flex-direction:column;gap:12px}
        .main-img{width:100%;height:420px;border-radius:10px;object-fit:cover;background:#f3f4f6}
        .thumbs{display:flex;gap:8px;margin-top:6px}
        .thumb{width:72px;height:72px;border-radius:8px;object-fit:cover;cursor:pointer;border:1px solid #eee}

        /* Info */
        .info h1{margin:0 0 8px 0;font-size:22px}
        .price{font-size:20px;color:var(--accent);font-weight:700;margin-top:6px}
        .desc{margin-top:12px;color:var(--muted);line-height:1.5}
        .meta{margin-top:12px;color:var(--muted);font-size:14px}

        /* Form */
        .actions{margin-top:18px;display:flex;gap:10px;align-items:center;flex-wrap:wrap}
        .input, select, textarea{padding:10px;border:1px solid #e6e9ef;border-radius:8px;width:100%;font-size:14px}
        .qty{width:110px}
        .btn-primary{background:var(--accent);color:#fff;padding:12px 16px;border-radius:10px;border:none;cursor:pointer;font-weight:700}
        .btn-ghost{background:#fff;border:1px solid #e6e9ef;padding:10px 14px;border-radius:10px;color:#111;text-decoration:none}

        /* sidebar */
        .side{background:#fafafa;padding:16px;border-radius:10px}
        .side .label{font-weight:700;color:var(--muted);font-size:13px;margin-bottom:6px}
        .contact a{color:var(--primary);text-decoration:none;font-weight:600}
        .stock{display:inline-block;padding:6px 10px;border-radius:8px;font-weight:700;font-size:13px}
        .in-stock{background:#ecfdf3;color:#065f46}
        .out-stock{background:#fff1f2;color:#991b1b}
    </style>
    <script>
        function changeMain(src){
            document.getElementById('mainImg').src = src;
        }
    </script>
</head>
<body>
<div class="container">
    <div class="breadcrumb"><a href="index.php">Beranda</a> › <a href="produk.php">Produk</a> <?php if($product): ?>› <?php echo esc($product->product_name); ?><?php endif; ?></div>

    <?php if (!$product): ?>
        <div style="background:#fff;padding:24px;border-radius:12px;box-shadow:0 8px 30px rgba(2,6,23,.04)">
            <h2>Produk tidak ditemukan</h2>
            <p class="meta">Pastikan link benar atau kembali ke <a href="produk.php">daftar produk</a>.</p>
        </div>
    <?php else: ?>
        <div class="card" role="main" aria-labelledby="product-title">
            <div class="gallery">
                <img id="mainImg" class="main-img" src="<?php echo esc($product->product_image ? 'produk/'. $product->product_image : ''); ?>" alt="<?php echo esc($product->product_name); ?>" loading="lazy">
                <div class="thumbs">
                    <?php if($product->product_image): ?>
                        <img class="thumb" src="<?php echo esc('produk/'. $product->product_image); ?>" alt="thumb" loading="lazy" onclick="changeMain(this.src)">
                    <?php endif; ?>
                </div>

                <div class="desc"><?php echo sanitize_description($product->product_description); ?></div>
            </div>

            <aside>
                <div class="info">
                    <h1 id="product-title"><?php echo esc($product->product_name); ?></h1>
                    <div class="price">Rp <?php echo number_format($product->product_price); ?></div>
                    <div class="meta">
                        <?php if($product->product_status == 1): ?>
                            <span class="stock in-stock">Tersedia</span>
                        <?php else: ?>
                            <span class="stock out-stock">Habis</span>
                        <?php endif; ?>
                    </div>

                    <!-- 🧾 Form checkout diperbarui -->
                    <form method="POST" action="proses-checkout.php" style="margin-top:16px">
                        <input type="hidden" name="product_id" value="<?php echo (int)$product->product_id; ?>">
                        <input type="hidden" name="price" value="<?php echo (int)$product->product_price; ?>">

                        <div style="display:flex;gap:8px;margin-top:12px">
                            <input class="input qty" type="number" name="jumlah" value="1" min="1" aria-label="Jumlah">
                            <select class="input" name="pembayaran" style="flex:1" required>
                                <option value="">Pilih Metode Pembayaran</option>
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="COD">COD (Bayar di Tempat)</option>
                                <option value="E-Wallet">E-Wallet (Dana, OVO, Gopay)</option>
                            </select>
                        </div>

                        <div style="margin-top:12px">
                            <label class="label">Nama Lengkap</label>
                            <input class="input" type="text" name="nama" required placeholder="Nama lengkap penerima">
                        </div>

                        <div style="margin-top:8px">
                            <label class="label">No. Telepon</label>
                            <input class="input" type="text" name="phone" required placeholder="08xxxxxxxxxx">
                        </div>

                        <div style="margin-top:8px">
                            <label class="label">Alamat Lengkap</label>
                            <textarea class="input" name="alamat" rows="3" required placeholder="Nama jalan, RT/RW, No. Rumah, Kelurahan"></textarea>
                        </div>

                        <div style="display:flex;gap:8px;margin-top:8px">
                            <input class="input" type="text" name="kota" required placeholder="Kota / Kabupaten">
                            <input class="input" type="text" name="kodepos" required placeholder="Kode Pos">
                        </div>

                        <div style="margin-top:8px">
                            <label class="label">Provinsi</label>
                            <select class="input" name="provinsi" required>
                                <option value="">Pilih Provinsi</option>
                                <option>DKI Jakarta</option>
                                <option>Jawa Barat</option>
                                <option>Jawa Tengah</option>
                                <option>Jawa Timur</option>
                                <option>Banten</option>
                                <option>Sumatera Utara</option>
                                <option>Yogyakarta</option>
                            </select>
                        </div>

                        <div class="actions">
                            <button class="btn-primary" type="submit" name="checkout" value="1">Proses Checkout</button>
                            <a class="btn-ghost" href="produk.php">Kembali ke Produk</a>
                            <a class="btn-ghost" target="_blank" href="https://api.whatsapp.com/send?phone=<?php echo esc($a->admin_telp); ?>&text=<?php echo rawurlencode('Halo, saya tertarik dengan produk: '.$product->product_name); ?>">Tanya via WhatsApp</a>
                        </div>
                    </form>

                    <div style="margin-top:14px" class="side">
                        <div class="label">Detail Produk</div>
                        <div class="muted">SKU: <?php echo esc($product->product_id); ?></div>
                        <div style="height:12px"></div>
                        <?php if($a): ?>
                            <div class="label">Kontak Penjual</div>
                            <div class="contact muted">Email: <a href="mailto:<?php echo esc($a->admin_email); ?>"><?php echo esc($a->admin_email); ?></a><br>WA: <a href="https://api.whatsapp.com/send?phone=<?php echo esc($a->admin_telp); ?>"><?php echo esc($a->admin_telp); ?></a></div>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
