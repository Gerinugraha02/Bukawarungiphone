<?php
session_start();
error_reporting(0);
include 'db.php';

function esc($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

// helper to safely decode cart JSON
function decode_cart($raw){
    $arr = json_decode($raw, true);
    if (!is_array($arr)) return [];
    $out = [];
    foreach ($arr as $it){
        $id = (int)($it['id'] ?? 0);
        $qty = max(0, (int)($it['qty'] ?? ($it['quantity'] ?? 0)));
        if ($id > 0 && $qty > 0) $out[$id] = ($out[$id] ?? 0) + $qty;
    }
    return $out; // [product_id => qty, ...]
}

$errors = [];
$summary_items = [];
$subtotal = 0;
$total = 0;
$shipping_cost = (int)($_POST['shipping_cost'] ?? 0);
$shipping_method = trim($_POST['shipping_method'] ?? '');
$pembayaran = trim($_POST['pembayaran'] ?? '');

// If coming from cart (index) or returning from this page, a 'cart' POST is expected
$rawCart = trim($_POST['cart'] ?? '');
$cart = [];
if ($rawCart !== '') {
    $cart = decode_cart($rawCart);
    if (count($cart) === 0) $errors[] = 'Keranjang kosong atau format tidak valid.';
} else {
    // Support selected_products[] (from produk.php) or single id via GET/POST
    if (isset($_POST['selected_products']) && is_array($_POST['selected_products']) && count($_POST['selected_products'])>0) {
        // build cart with qty=1 per selected product
        foreach ($_POST['selected_products'] as $pid) {
            $pid = (int)$pid;
            if ($pid > 0) $cart[$pid] = ($cart[$pid] ?? 0) + 1;
        }
        // set rawCart for consistency when re-posting
        $rawArr = [];
        foreach ($cart as $pid=>$qty) $rawArr[] = ['id'=>$pid,'qty'=>$qty];
        $rawCart = json_encode($rawArr);
    } elseif (!empty($_REQUEST['id'])) {
        // single product passed via ?id= or POST id
        $pid = (int)($_REQUEST['id']);
        $qty = max(1, (int)($_REQUEST['qty'] ?? 1));
        if ($pid > 0) {
            $cart[$pid] = $qty;
            $rawCart = json_encode([['id'=>$pid,'qty'=>$qty]]);
        }
    } else {
        // If user visits page directly without cart, redirect back
        if (!isset($_POST['place_order'])) {
            header('Location: index.php');
            exit;
        }
    }
}


/* If user submits final place_order, create order records */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order']) && empty($errors)) {
    // decode cart again (should be passed in hidden input)
    $cart = decode_cart($_POST['cart'] ?? '');
    if (count($cart) === 0) {
        $errors[] = 'Keranjang kosong.';
    } else {
        // validate buyer info
        $name  = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $addr  = trim($_POST['address'] ?? '');
        $pay   = trim($_POST['payment'] ?? $pembayaran);
        $ship_method = trim($_POST['shipping_method'] ?? $shipping_method);
        $ship_cost = (int)($_POST['shipping_cost'] ?? $shipping_cost);

        if ($name === '' || $phone === '' || $addr === '') {
            $errors[] = 'Nama, telepon, dan alamat wajib diisi.';
        } else {
            // fetch product data for items
            $ids = array_map('intval', array_keys($cart));
            $ids_list = implode(',', $ids);
            $sql = "SELECT product_id, product_name, product_price, product_status FROM tb_product WHERE product_id IN ({$ids_list})";
            $res = mysqli_query($conn, $sql);
            $products = [];
            while ($r = mysqli_fetch_assoc($res)) $products[(int)$r['product_id']] = $r;

            // validate all exist
            foreach ($cart as $pid => $qty) {
                if (!isset($products[$pid]) || ((int)$products[$pid]['product_status'] ?? 1) != 1) {
                    $errors[] = "Produk ID {$pid} tidak tersedia.";
                }
            }
        }

        // if still ok, insert orders (one row per product)
        if (empty($errors)) {
            $now = date('Y-m-d H:i:s');
            $inserts = 0;
            foreach ($cart as $pid => $qty) {
                $pid = (int)$pid; $qty = max(1, (int)$qty);
                $price = (int)($products[$pid]['product_price'] ?? 0);

                $name_db = mysqli_real_escape_string($conn, $name);
                $phone_db = mysqli_real_escape_string($conn, $phone);
                $addr_db = mysqli_real_escape_string($conn, $addr);
                $pay_db = mysqli_real_escape_string($conn, $pay);
                $email_db = mysqli_real_escape_string($conn, $email);

                $sql = "INSERT INTO tb_order (product_id, jumlah, harga, nama, buyer_phone, buyer_email, alamat, pembayaran, order_date, order_status)
                        VALUES ('{$pid}', '{$qty}', '{$price}', '{$name_db}', '{$phone_db}', '{$email_db}', '{$addr_db}', '{$pay_db}', '{$now}', 'pending')";
                if (mysqli_query($conn, $sql)) $inserts++;
            }

            if ($inserts > 0) {
                // prepare session data for success page (include items and images)
                $items_for_session = [];
                foreach ($summary_items as $it) {
                    $items_for_session[] = [
                        'product_id' => (int)$it['id'],
                        'name' => $it['name'],
                        'price' => (int)$it['price'],
                        'qty' => (int)$it['qty'],
                        'image' => $it['image'] // already normalized to 'produk/... ' or empty
                    ];
                }

                $_SESSION['checkout_data'] = [
                    'nama' => $name,
                    'produk' => count($cart) === 1 ? ($products[array_keys($cart)[0]]['product_name'] ?? '-') : (count($cart).' item'),
                    'items' => $items_for_session,
                    'subtotal' => array_reduce(array_keys($cart), function($s,$pid) use($cart,$products){ return $s + ($products[$pid]['product_price'] * $cart[$pid]); }, 0),
                    'shipping_cost' => $ship_cost,
                    'total' => array_reduce(array_keys($cart), function($s,$pid) use($cart,$products){ return $s + ($products[$pid]['product_price'] * $cart[$pid]); }, 0) + $ship_cost,
                    'pembayaran' => $pay,
                    'shipping_method' => $ship_method,
                    'order_id' => time() + rand(100,999),
                    'time' => $now
                ];

                // clear client cart instruction will be on success page JS
                header('Location: sukses-pesan.php');
                exit;
            } else {
                $errors[] = 'Gagal menyimpan pesanan. Silakan coba lagi.';
            }
        }
    }
}

/* If we reached here and have a cart (from initial POST), prepare summary to show to user */
if (count($cart) > 0 && empty($summary_items)) {
    $ids = array_map('intval', array_keys($cart));
    $ids_list = implode(',', $ids);
    $sql = "SELECT product_id, product_name, product_price, product_image, product_status FROM tb_product WHERE product_id IN ({$ids_list})";
    $res = mysqli_query($conn, $sql);

    $products = [];
    while ($r = mysqli_fetch_assoc($res)) $products[(int)$r['product_id']] = $r;

    foreach ($cart as $pid => $qty) {
        if (!isset($products[$pid])) continue;
        $p = $products[$pid];
        $price = (int)($p['product_price'] ?? 0);
        $sub = $price * $qty;
        $image_path = (!empty($p['product_image']) && file_exists(__DIR__ . '/produk/' . $p['product_image'])) ? 'produk/' . esc($p['product_image']) : '';
        $summary_items[] = [
            'id' => $pid,
            'name' => $p['product_name'] ?? '-',
            'price' => $price,
            'qty' => $qty,
            'sub' => $sub,
            'image' => $image_path
        ];
        $subtotal += $sub;
    }
    $total = $subtotal + $shipping_cost;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Checkout — iPhone Store</title>
<link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#f6f8fb;--card:#fff;--accent:#2563eb;--muted:#6b7280}
body{font-family:'Quicksand',system-ui,Arial;margin:0;background:var(--bg);color:#111}
.container{max-width:920px;margin:28px auto;padding:18px}
.card{background:var(--card);padding:18px;border-radius:12px;box-shadow:0 10px 30px rgba(2,6,23,0.06)}
.grid{display:grid;grid-template-columns:1fr 360px;gap:18px}
@media(max-width:880px){.grid{grid-template-columns:1fr}}
.input{width:100%;padding:10px;border:1px solid #e6e9ef;border-radius:10px}
.btn{padding:10px 14px;border-radius:10px;background:var(--accent);color:#fff;border:none;cursor:pointer;font-weight:700;margin-top:12px}
.small{font-size:13px;color:var(--muted)}
.list-item{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px dashed #eee}
.err{background:#fee2e2;color:#7f1d1d;padding:10px;border-radius:8px;margin-bottom:12px}
.product-thumb{width:64px;height:64px;object-fit:cover;border-radius:8px;margin-right:10px}
</style>
</head>
<body>
<div class="container">
  <div class="card">
    <h2>Konfirmasi Pesanan</h2>
    <?php if (!empty($errors)): foreach ($errors as $e): ?>
      <div class="err"><?php echo esc($e); ?></div>
    <?php endforeach; endif; ?>

    <div class="grid" style="margin-top:12px">
      <div>
        <h3>Detail Pembeli</h3>
        <form method="POST">
          <input type="hidden" name="cart" value="<?php echo esc($rawCart); ?>">
          <label class="small">Nama lengkap</label>
          <input class="input" type="text" name="name" required value="<?php echo esc($_POST['name'] ?? ''); ?>">

          <label class="small" style="margin-top:8px">No. Telepon</label>
          <input class="input" type="text" name="phone" required value="<?php echo esc($_POST['phone'] ?? ''); ?>">

          <label class="small" style="margin-top:8px">Email (opsional)</label>
          <input class="input" type="email" name="email" value="<?php echo esc($_POST['email'] ?? ''); ?>">

          <label class="small" style="margin-top:8px">Alamat pengiriman</label>
          <textarea class="input" name="address" rows="4" required><?php echo esc($_POST['address'] ?? ''); ?></textarea>

          <label class="small" style="margin-top:8px">Metode Pembayaran</label>
          <select name="payment" class="input">
            <option value="Tunai" <?php echo (($_POST['payment'] ?? '')==='Tunai')?'selected':''; ?>>Tunai</option>
            <option value="Transfer Bank" <?php echo (($_POST['payment'] ?? '')==='Transfer Bank')?'selected':''; ?>>Transfer Bank</option>
            <option value="E-Wallet" <?php echo (($_POST['payment'] ?? '')==='E-Wallet')?'selected':''; ?>>E-Wallet</option>
            <option value="COD" <?php echo (($_POST['payment'] ?? '')==='COD')?'selected':''; ?>>COD</option>
          </select>

          <label class="small" style="margin-top:8px">Metode Pengiriman</label>
          <select name="shipping_method" class="input" onchange="updateShipCostFromSelect(this)">
            <option value="jne_reg" data-cost="15000" <?php echo ($shipping_method==='jne_reg')?'selected':''; ?>>JNE REG — Rp 15.000</option>
            <option value="jne_yes" data-cost="35000" <?php echo ($shipping_method==='jne_yes')?'selected':''; ?>>JNE YES — Rp 35.000</option>
            <option value="jnt" data-cost="18000" <?php echo ($shipping_method==='jnt')?'selected':''; ?>>J&T — Rp 18.000</option>
            <option value="sicepat" data-cost="20000" <?php echo ($shipping_method==='sicepat')?'selected':''; ?>>SiCepat — Rp 20.000</option>
          </select>

          <input type="hidden" name="shipping_cost" id="shipping_cost_input" value="<?php echo esc($shipping_cost ?: 15000); ?>">

          <input type="hidden" name="place_order" value="1">
          <div style="margin-top:12px">
            <button class="btn" type="submit">Selesaikan Pesanan — Rp <?php echo number_format($total ?: ($subtotal + $shipping_cost)); ?></button>
          </div>
        </form>

        <p class="small" style="margin-top:8px">Setelah tombol ditekan, pesanan akan tersimpan dan admin akan diberitahu. Setelah sukses, keranjang akan dikosongkan.</p>
      </div>

      <aside>
        <h3>Ringkasan Pesanan</h3>
        <div style="margin-top:10px">
          <?php if (count($summary_items)>0): foreach($summary_items as $it): ?>
            <div class="list-item">
              <div style="display:flex;align-items:center">
                <?php if(!empty($it['image'])): ?>
                  <img src="<?php echo esc($it['image']); ?>" alt="" class="product-thumb">
                <?php endif; ?>
                <div>
                  <div style="font-weight:700"><?php echo esc(mb_strimwidth($it['name'],0,40,'...')); ?></div>
                  <div class="small">x <?php echo (int)$it['qty']; ?> • Rp <?php echo number_format($it['price'],0,',','.'); ?></div>
                </div>
              </div>
              <div style="font-weight:700">Rp <?php echo number_format($it['sub'],0,',','.'); ?></div>
            </div>
          <?php endforeach; else: ?>
            <div class="small">Tidak ada item untuk ditampilkan.</div>
          <?php endif; ?>

          <div class="list-item" style="font-weight:800">
            <div>Total</div>
            <div>Rp <?php echo number_format($subtotal,0,',','.'); ?></div>
          </div>
          <div class="list-item">
            <div>Ongkos kirim</div>
            <div>Rp <span id="shippingDisplay"><?php echo number_format($shipping_cost,0,',','.'); ?></span></div>
          </div>
          <div class="list-item" style="font-weight:900">
            <div>Grand Total</div>
            <div>Rp <span id="grandTotal"><?php echo number_format($total,0,',','.'); ?></span></div>
          </div>
        </div>
      </aside>
    </div>
  </div>
</div>

<script>
(function(){
  function numberFormat(n){ return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, "."); }
  var shipInput = document.getElementById('shipping_cost_input');
  var shipSelect = document.querySelector('select[name="shipping_method"]');
  var shippingDisplay = document.getElementById('shippingDisplay');
  var grandTotal = document.getElementById('grandTotal');
  var subtotal = <?php echo (int)$subtotal; ?>;

  function updateTotals(cost){
    shipInput.value = parseInt(cost,10) || 0;
    shippingDisplay.textContent = numberFormat(shipInput.value);
    grandTotal.textContent = numberFormat(subtotal + parseInt(shipInput.value,10));
  }

  // initialize
  var opt = shipSelect.selectedOptions[0];
  var cost = opt ? (opt.dataset.cost || opt.getAttribute('data-cost')) : shipInput.value;
  updateTotals(cost);

  shipSelect.addEventListener('change', function(){
    var c = shipSelect.selectedOptions[0].dataset.cost || shipSelect.selectedOptions[0].getAttribute('data-cost') || 0;
    updateTotals(c);
  });
})();

</script>
</body>
</html> 