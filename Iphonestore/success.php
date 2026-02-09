<?php
session_start();
include 'db.php';
$data = $_SESSION['checkout_data'] ?? null;
if (!$data) {
    header('Location: index.php');
    exit;
}
function esc($v){ return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }

// Ambil data tambahan dari POST (alamat, dll.)
$nama_depan = esc($_POST['nama_depan'] ?? '');
$nama_belakang = esc($_POST['nama_belakang'] ?? '');
$alamat = esc($_POST['alamat'] ?? '');
$kota = esc($_POST['kota'] ?? '');
$provinsi = esc($_POST['provinsi'] ?? '');
$kodepos = esc($_POST['kodepos'] ?? '');
$telepon = esc($_POST['telepon'] ?? '');
$alamat_lengkap = $alamat . ', ' . $kota . ', ' . $provinsi . ' ' . $kodepos;

// normalize
$order_id = esc($data['order_id'] ?? (time() + rand(100,999)));
$customer = esc($data['nama'] ?? $data['name'] ?? 'Pembeli');
$time     = esc($data['time'] ?? date('Y-m-d H:i:s'));

// Prefer POST value from final form if user selected a payment method there
$pembayaran_raw = trim($_POST['pembayaran'] ?? $data['pembayaran'] ?? $data['payment'] ?? '-');
$payment  = esc($pembayaran_raw);
$shipping = esc($data['shipping_method'] ?? '-');

// Friendly messages based on payment method
$payment_msg = 'Pembayaran Anda telah diterima. Kami akan memproses pesanan dan memberi tahu statusnya lewat telepon/email.';
$payment_badge = '✔ Pembayaran sukses';
if (stripos($pembayaran_raw, 'bank') !== false) {
    $payment_msg = 'Silakan transfer ke Bank BCA 123-456-789 a.n Bukawarung. Setelah transfer, konfirmasi via Kontak Kami.';
    $payment_badge = '⏳ Menunggu pembayaran';
} elseif (stripos($pembayaran_raw, 'midtrans') !== false) {
    $payment_msg = 'Anda akan diarahkan ke Midtrans untuk menyelesaikan pembayaran.';
    $payment_badge = '🔁 Proses pembayaran';
} elseif (stripos($pembayaran_raw, 'cod') !== false || stripos($pembayaran_raw,'tunai') !== false) {
    $payment_msg = 'Pembayaran akan dilakukan saat pengiriman (COD/Tunai).';
    $payment_badge = '📦 Bayar saat pengiriman';
} 
$subtotal = (int)($data['subtotal'] ?? 0);
$ship_cost = (int)($data['shipping_cost'] ?? 0);
$total    = (int)($data['total'] ?? ($subtotal + $ship_cost));
$items    = is_array($data['items'] ?? null) ? $data['items'] : null;
$productLabel = esc($data['produk'] ?? $data['product_name'] ?? 'Produk');

// Determine product image(s)
$product_image_src = '';
if ($items && count($items) > 0) {
    // normalize item image paths
    foreach ($items as &$it) {
        $img = $it['image'] ?? ($it['product_image'] ?? '');
        if (!empty($img) && file_exists(__DIR__ . '/produk/' . $img)) {
            $it['image'] = 'produk/' . esc($img);
        } else {
            $it['image'] = '';
        }
    }
    unset($it);
} else {
    // try to fetch image using product_id or product name
    $pid = isset($_POST['product_id']) ? (int)$_POST['product_id'] : (int)($data['product_id'] ?? 0);
    if ($pid > 0) {
        $q = mysqli_query($conn, "SELECT product_image FROM tb_product WHERE product_id = {$pid} LIMIT 1");
        if ($q && mysqli_num_rows($q) > 0) {
            $r = mysqli_fetch_assoc($q);
            if (!empty($r['product_image']) && file_exists(__DIR__ . '/produk/' . $r['product_image'])) {
                $product_image_src = 'produk/' . esc($r['product_image']);
            }
        }
    } elseif (!empty($data['produk'])) {
        $pn = mysqli_real_escape_string($conn, $data['produk']);
        $q = mysqli_query($conn, "SELECT product_image FROM tb_product WHERE product_name = '{$pn}' LIMIT 1");
        if ($q && mysqli_num_rows($q) > 0) {
            $r = mysqli_fetch_assoc($q);
            if (!empty($r['product_image']) && file_exists(__DIR__ . '/produk/' . $r['product_image'])) {
                $product_image_src = 'produk/' . esc($r['product_image']);
            }
        }
    }
}

// Simpan pesanan ke database
if ($data) {
    // Prefer product_id passed from form, fallback to lookup by product name
    $product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : (int)($data['product_id'] ?? 0);
    if ($product_id <= 0 && !empty($data['produk'])) {
        $product_name = mysqli_real_escape_string($conn, $data['produk']);
        $product_query = mysqli_query($conn, "SELECT product_id FROM tb_product WHERE product_name = '$product_name' LIMIT 1");
        $product = mysqli_fetch_assoc($product_query);
        $product_id = $product ? (int)$product['product_id'] : 0;
    }

    if ($product_id > 0) {
        $nama = mysqli_real_escape_string($conn, trim($nama_depan . ' ' . $nama_belakang));
        $buyer_phone = mysqli_real_escape_string($conn, trim($telepon ?: $data['telepon'] ?? ''));
        $buyer_email = mysqli_real_escape_string($conn, trim($data['buyer_email'] ?? ''));
        $jumlah = isset($_POST['jumlah']) ? (int)$_POST['jumlah'] : (int)($data['jumlah'] ?? 1);
        $harga = isset($_POST['harga']) ? (int)$_POST['harga'] : (int)($data['harga'] ?? 0);
        $pembayaran_insert = mysqli_real_escape_string($conn, $pembayaran_raw);
        $alamat_db = mysqli_real_escape_string($conn, $alamat_lengkap);

        // basic validation
        if ($nama !== '' && $buyer_phone !== '' && $alamat_db !== '') {
            $now = date('Y-m-d H:i:s');
            $insert_query = "INSERT INTO tb_order (nama, buyer_phone, buyer_email, alamat, jumlah, harga, pembayaran, product_id, order_date, order_status) 
                             VALUES ('$nama', '$buyer_phone', '$buyer_email', '$alamat_db', $jumlah, $harga, '$pembayaran_insert', $product_id, '$now', 'pending')";
            mysqli_query($conn, $insert_query);
            // if no order id was provided in session, we can set it to the inserted id for reference
            if (empty($data['order_id'])) {
                $insert_id = mysqli_insert_id($conn);
                if ($insert_id) $order_id = esc($insert_id);
            }
        }
    }
}

unset($_SESSION['checkout_data']); // one-time
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pesanan Berhasil — iPhone Store</title>
<link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600&display=swap" rel="stylesheet">
<style>
  :root{--bg:#f8fbff;--card:#ffffff;--accent:#2563eb;--green:#16a34a;--muted:#6b7280}
  *{box-sizing:border-box}
  body{margin:0;font-family:'Quicksand',system-ui,Arial;background:var(--bg);color:#0b1220;display:flex;align-items:center;justify-content:center;padding:28px}
  .wrap{width:100%;max-width:900px}
  .card{background:var(--card);border-radius:14px;padding:20px;box-shadow:0 10px 30px rgba(2,6,23,0.06);display:grid;grid-template-columns:1fr 320px;gap:18px}
  @media(max-width:880px){.card{grid-template-columns:1fr;padding:16px}}
  .hero{display:flex;gap:14px;align-items:center}
  .badge{width:64px;height:64px;border-radius:12px;background:linear-gradient(135deg,var(--accent),#3b82f6);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:22px}
  h1{margin:0;font-size:20px}
  p.lead{margin:6px 0 0;color:var(--muted);font-size:14px}
  .success{margin-top:12px;display:inline-flex;gap:8px;align-items:center;background:rgba(22,163,74,0.12);color:var(--green);padding:8px 12px;border-radius:999px;font-weight:700}
  .items{margin-top:14px}
  .item{display:flex;gap:12px;align-items:center;padding:10px;border-radius:10px;border:1px solid #f1f5f9;background:#fff;margin-bottom:10px}
  .thumb{width:72px;height:72px;border-radius:8px;object-fit:cover;background:#f8fafc}
  .thumb-lg{width:120px;height:120px;border-radius:10px;object-fit:cover;margin-right:12px} 
  .info{flex:1}
  .name{font-weight:700}
  .meta{color:var(--muted);font-size:13px;margin-top:6px}
  .price{font-weight:800}
  .summary{padding:12px;border-radius:10px;background:linear-gradient(180deg,#fff,#fbfdff);border:1px solid #f1f5f9;margin-top:8px}
  .row{display:flex;justify-content:space-between;align-items:center;padding:6px 0}
  .total{font-weight:900;font-size:18px;color:var(--green)}
  .actions{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap}
  .btn{background:var(--accent);color:#fff;padding:10px 14px;border-radius:10px;border:0;font-weight:700;text-decoration:none;cursor:pointer}
  .btn.ghost{background:transparent;border:1px solid #e6eefc;color:var(--accent)}
  .note{color:var(--muted);font-size:13px;margin-top:10px}
  .aside-card{background:linear-gradient(180deg,#fff,#fbfdff);padding:16px;border-radius:12px;border:1px solid #f1f5f9}
  .small{font-size:13px;color:var(--muted)}
</style>
</head>
<body>
  <div class="wrap">
    <div class="card" role="article" aria-labelledby="succ-title">
      <div>
        <div class="hero">
          <div class="badge">BW</div>
          <div>
            <h1 id="succ-title">Terima kasih — Pesanan diterima</h1>
            <p class="lead"><?php echo esc($payment_msg); ?></p>
            <div class="success" aria-hidden="true"><?php echo esc($payment_badge); ?></div>
            <?php if (stripos($pembayaran_raw,'midtrans') !== false): ?>
              <div style="margin-top:8px"><a class="btn" href="#" onclick="alert('Redirect to Midtrans placeholder');return false;">Bayar via Midtrans</a></div>
            <?php endif; ?>
          </div>
        </div>

        <div style="margin-top:12px" class="small">
          Nomor Pesanan: <strong>#<?php echo $order_id; ?></strong> • Waktu: <?php echo $time; ?>
        </div>

        <div class="items" aria-label="Daftar produk">
          <?php
            $placeholder = 'data:image/svg+xml;charset=UTF-8,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="320" height="240"><rect width="100%" height="100%" fill="#f1f5f9"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#9ca3af" font-family="Arial" font-size="16">No Image</text></svg>');
          ?>
          <?php if ($items && count($items) > 0): ?>
            <?php foreach($items as $it):
              $iname = esc($it['name'] ?? $it['product_name'] ?? 'Produk');
              $iqty  = (int)($it['qty'] ?? $it['quantity'] ?? 1);
              $iprice= (int)($it['price'] ?? $it['product_price'] ?? 0);
              $isrc  = esc($it['image'] ?? $it['product_image'] ?? '');
            ?>
              <div class="item">
                <img class="thumb" src="<?php echo $isrc ?: $placeholder; ?>" alt="<?php echo $iname; ?>">
                <div class="info">
                  <div class="name"><?php echo $iname; ?></div>
                  <div class="meta">Qty: <?php echo $iqty; ?> • Metode: <?php echo $payment; ?></div>
                </div>
                <div class="price">Rp <?php echo number_format($iprice * $iqty,0,',','.'); ?></div>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="item">
              <img class="thumb thumb-lg" src="<?php echo $product_image_src ?: $placeholder; ?>" alt="<?php echo esc($productLabel); ?>">
              <div class="info">
                <div class="name"><?php echo $productLabel; ?></div>
                <div class="meta">Detail akan dikonfirmasi admin</div>
              </div>
              <div class="price">Rp <?php echo number_format($total,0,',','.'); ?></div>
            </div>
          <?php endif; ?>
        </div>

        <div class="summary" aria-label="Ringkasan pembayaran">
          <div class="row"><div class="small">Subtotal</div><div>Rp <?php echo number_format($subtotal,0,',','.'); ?></div></div>
          <div class="row"><div class="small">Ongkos kirim</div><div>Rp <?php echo number_format($ship_cost,0,',','.'); ?></div></div>
          <div class="row" style="margin-top:6px"><div style="font-weight:800">Total</div><div class="total">Rp <?php echo number_format($total,0,',','.'); ?></div></div>
          <div class="note">Simpan nomor pesanan untuk referensi. Kami akan menghubungi Anda untuk konfirmasi pengiriman.</div>

          <div class="actions" role="group" aria-label="Tindakan">
            <button class="btn" onclick="printInvoice()">Cetak / Simpan Struk</button>
            <a class="btn ghost" href="riwayat-pesanan.php">Lihat Riwayat Pesanan</a>
            <a class="btn ghost" href="index.php">Kembali Belanja</a>
          </div>
        </div>
      </div>

      <aside>
        <div class="aside-card" aria-label="Ringkasan singkat">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <div>
              <div class="small">Ringkasan</div>
              <div style="font-weight:800;margin-top:6px">#<?php echo $order_id; ?></div>
            </div>
            <div style="text-align:right">
              <div class="small">Total</div>
              <div style="font-weight:800">Rp <?php echo number_format($total,0,',','.'); ?></div>
            </div>
          </div>

          <hr style="border:none;border-top:1px solid #eef6ff;margin:12px 0">

          <div class="small">Estimasi konfirmasi</div>
          <div style="font-weight:700;margin-top:6px">1 - 24 jam kerja</div>
          <div class="note">Jika belum dikonfirmasi, hubungi admin melalui <a href="kontak.php">halaman kontak</a>.</div>
        </div>
      </aside>
    </div>

    <div class="footer" style="text-align:center;margin-top:12px;color:#6b7280;font-size:13px">
      Butuh bantuan? Hubungi admin — <a href="kontak.php">Kontak Kami</a>
    </div>
  </div>

<script>
function printInvoice(){
  var w = window.open('', '_blank', 'width=800,height=900,scrollbars=yes');
  if(!w){ alert('Pop-up diblokir. Izinkan pop-up untuk mencetak.'); return; }
  var html = '<!doctype html><html><head><meta charset="utf-8"><title>Struk #<?php echo $order_id; ?></title>';
  html += '<link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600&display=swap" rel="stylesheet">';
  html += '<style>body{font-family:Quicksand,Arial;padding:20px;color:#111} .row{display:flex;justify-content:space-between;margin:8px 0}</style>';
  html += '</head><body>';
  html += '<h2>iPhone Store — Bukti Pesanan</h2>';
  html += '<p>Nomor Pesanan: <strong>#<?php echo $order_id; ?></strong><br>Tanggal: <?php echo $time; ?></p>';
  <?php if ($items && count($items) > 0): foreach($items as $it):
    $iname = esc($it['name'] ?? $it['product_name'] ?? 'Produk');
    $iqty  = (int)($it['qty'] ?? $it['quantity'] ?? 1);
    $iprice= (int)($it['price'] ?? $it['product_price'] ?? 0);
  ?>
  html += '<div class="row"><div><?php echo addslashes($iname); ?> ×<?php echo $iqty; ?></div><div>Rp <?php echo number_format($iprice*$iqty,0,',','.'); ?></div></div>';
  <?php endforeach; else: ?>
  html += '<div class="row"><div><?php echo addslashes($productLabel); ?></div><div>Rp <?php echo number_format($total,0,',','.'); ?></div></div>';
  <?php endif; ?>
  html += '<hr>';
  html += '<div class="row"><div>Ongkos kirim</div><div>Rp <?php echo number_format($ship_cost,0,',','.'); ?></div></div>';
  html += '<div class="row"><div><strong>Total</strong></div><div><strong>Rp <?php echo number_format($total,0,',','.'); ?></strong></div></div>';
  html += '<p>Terima kasih telah berbelanja di iPhone Store.</p>';
  html += '</body></html>';
  w.document.write(html);
  w.document.close();
  w.focus();
  setTimeout(()=>w.print(),500);
}
// clear client-side cart
try{ localStorage.removeItem('iphone_store_cart'); }catch(e){}
</script>
</body>
</html>