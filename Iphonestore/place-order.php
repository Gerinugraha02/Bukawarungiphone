<?php
session_start();
error_reporting(0);
include 'db.php';

function esc($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

// get admin contact for notification
$admin_q = mysqli_query($conn, "SELECT admin_email, admin_name FROM tb_admin WHERE admin_id = 1 LIMIT 1");
$admin = mysqli_fetch_assoc($admin_q);

// load cart from session (set by checkout/produk pages)
$cart = $_SESSION['cart'] ?? [];

// normalize cart: [id => qty]
if (!$cart || !is_array($cart)) {
    // nothing to place
    header('Location: index.php');
    exit;
}

// if form submitted, validate and create order(s)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $addr  = trim($_POST['address'] ?? '');
    $pay   = trim($_POST['payment'] ?? 'Tunai');

    if ($name === '' || $phone === '' || $addr === '') {
        $err = 'Nama, telepon dan alamat wajib diisi.';
    } else {
        // fetch product details to validate price & existence
        $ids = array_keys($cart);
        foreach ($ids as &$v) { $v = (int)$v; }
        $ids_list = implode(',', $ids);

        $q = mysqli_query($conn, "SELECT product_id, product_name, product_price FROM tb_product WHERE product_id IN ({$ids_list})");
        $products = [];
        while ($r = mysqli_fetch_assoc($q)) $products[(int)$r['product_id']] = $r;

        // begin insert — one row per product (simple schema)
        $now = date('Y-m-d H:i:s');
        $inserts = 0;
        foreach ($cart as $pid => $qty) {
            $pid = (int)$pid; $qty = max(1, (int)$qty);
            if (!isset($products[$pid])) continue; // skip missing
            $price = (int)$products[$pid]['product_price'];

            // Insert order row. Ensure your tb_order has these columns:
            // (product_id, jumlah, harga, nama, buyer_phone, alamat, pembayaran, buyer_email, order_date, order_status)
            $nama_db = mysqli_real_escape_string($conn, $name);
            $phone_db = mysqli_real_escape_string($conn, $phone);
            $addr_db = mysqli_real_escape_string($conn, $addr);
            $pay_db = mysqli_real_escape_string($conn, $pay);
            $email_db = mysqli_real_escape_string($conn, $email);
            $sql = "INSERT INTO tb_order (product_id, jumlah, harga, nama, buyer_phone, alamat, pembayaran, buyer_email, order_date, order_status)
                    VALUES ('{$pid}', '{$qty}', '{$price}', '{$nama_db}', '{$phone_db}', '{$addr_db}', '{$pay_db}', '{$email_db}', '{$now}', 'pending')";
            if (mysqli_query($conn, $sql)) {
                $inserts++;
                echo "Inserted order for product {$pid}<br>";
            } else {
                echo "Failed to insert order for product {$pid}: " . mysqli_error($conn) . "<br>";
            }
        }

        if ($inserts > 0) {
            // clear cart
            unset($_SESSION['cart']);

            // notify admin by email (simple)
            if (!empty($admin['admin_email']) && filter_var($admin['admin_email'], FILTER_VALIDATE_EMAIL)) {
                $subject = "Pesanan Baru di iPhone Store ({$inserts} item)";
                $body  = "Anda menerima pesanan baru.\n\n";
                $body .= "Nama: {$name}\nTelepon: {$phone}\nAlamat: {$addr}\nPembayaran: {$pay}\n\n";
                $body .= "Ringkasan:\n";
                foreach ($cart as $pid => $qty) {
                    $pname = $products[$pid]['product_name'] ?? ('ID#'.$pid);
                    $price = (int)($products[$pid]['product_price'] ?? 0);
                    $body .= "- {$pname} x {$qty} @ Rp ".number_format($price)." = Rp ".number_format($price*$qty)."\n";
                }
                $body .= "\nWaktu: {$now}\n";
                @mail($admin['admin_email'], $subject, $body, "From: no-reply@".$_SERVER['SERVER_NAME']);
            }

            // redirect to success / data-pembelian
            header('Location: sukses-pesan.php');
            exit;
        } else {
            $err = 'Gagal menyimpan pesanan. Silakan coba lagi.';
        }
    }
}

// show simple confirmation / data entry form
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Konfirmasi Pesanan — iPhone Store</title>
<link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#f6f8fb;--card:#fff;--muted:#6b7280;--accent:#2563eb}
body{font-family:'Quicksand',system-ui,Arial;margin:0;background:var(--bg);color:#111}
.container{max-width:760px;margin:32px auto;padding:18px}
.card{background:var(--card);padding:18px;border-radius:12px;box-shadow:0 10px 30px rgba(2,6,23,0.06)}
.input{width:100%;padding:10px 12px;border:1px solid #e6e9ef;border-radius:10px;margin-top:8px}
.row{display:flex;gap:12px}
.btn{display:inline-block;padding:10px 14px;border-radius:10px;background:var(--accent);color:#fff;border:none;cursor:pointer;margin-top:10px}
.note{color:var(--muted);font-size:13px;margin-top:8px}
.err{background:#fee2e2;color:#7f1d1d;padding:10px;border-radius:8px}
</style>
</head>
<body>
<div class="container">
    <div class="card">
        <h2>Konfirmasi Pesanan</h2>

        <?php if (!empty($err)): ?><div class="err"><?php echo esc($err); ?></div><?php endif; ?>

        <div class="note">Ringkasan barang yang akan dipesan:</div>
        <ul>
            <?php
            $total = 0;
            foreach ($cart as $pid => $qty):
                $pid = (int)$pid;
                $qprod = mysqli_query($conn, "SELECT product_name, product_price FROM tb_product WHERE product_id = {$pid} LIMIT 1");
                $prod = mysqli_fetch_assoc($qprod);
                $pname = $prod['product_name'] ?? 'Produk (ID '.$pid.')';
                $price = (int)($prod['product_price'] ?? 0);
                $sub = $price * (int)$qty;
                $total += $sub;
            ?>
                <li><?php echo esc($pname); ?> — <?php echo (int)$qty; ?> × Rp <?php echo number_format($price); ?> = Rp <?php echo number_format($sub); ?></li>
            <?php endforeach; ?>
        </ul>

        <div style="font-weight:800;margin-top:8px">Total: Rp <?php echo number_format($total); ?></div>

        <form method="POST" style="margin-top:12px">
            <label>Nama Lengkap</label>
            <input class="input" type="text" name="name" required>

            <label>Telepon</label>
            <input class="input" type="text" name="phone" required>

            <label>Email (opsional)</label>
            <input class="input" type="email" name="email">

            <label>Alamat Pengiriman</label>
            <textarea class="input" name="address" rows="3" required></textarea>

            <label>Metode Pembayaran</label>
            <select class="input" name="payment">
                <option value="Tunai">Tunai</option>
                <option value="Transfer Bank">Transfer Bank</option>
                <option value="E-Wallet">E-Wallet</option>
            </select>

            <button class="btn" type="submit">Selesaikan Pesanan</button>
        </form>

        <div class="note">Setelah pembayaran, data pesanan akan terlihat pada halaman "Data Pembelian".</div>
    </div>
</div>
</body>
</html>