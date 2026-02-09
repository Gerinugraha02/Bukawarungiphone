<?php
session_start();
include 'db.php';
error_reporting(0);

// Pastikan form dikirim dari halaman produk
if (!isset($_POST['checkout'])) {
    header('Location: produk.php');
    exit;
}

// Ambil data dari POST
$id_produk = (int)$_POST['product_id'];
$jumlah = (int)$_POST['jumlah'];
$nama = htmlspecialchars($_POST['nama']);
$telepon = htmlspecialchars($_POST['phone']);
$pembayaran = htmlspecialchars($_POST['pembayaran']);

// Ambil detail produk dari database
$stmt = mysqli_prepare($conn, "SELECT product_name, product_price, product_image FROM tb_product WHERE product_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id_produk);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$produk = mysqli_fetch_assoc($res);

if (!$produk) {
    die("Produk tidak ditemukan!");
}

// Hitung total harga
$total = $produk['product_price'] * $jumlah;

// Simpan ke session (sementara) — sertakan id & gambar agar halaman sukses dapat menampilkannya
$_SESSION['checkout_data'] = [
    'product_id' => $id_produk,
    'produk' => $produk['product_name'],
    'harga' => $produk['product_price'],
    'product_image' => $produk['product_image'],
    'jumlah' => $jumlah,
    'subtotal' => $produk['product_price'] * $jumlah,
    'total' => $total,
    'nama' => $nama,
    'telepon' => $telepon,
    'pembayaran' => $pembayaran,
    'items' => [
        [
            'product_id' => $id_produk,
            'name' => $produk['product_name'],
            'price' => $produk['product_price'],
            'qty' => $jumlah,
            'image' => $produk['product_image']
        ]
    ]
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Checkout - <?= htmlspecialchars($produk['product_name']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        *{font-family:'Quicksand',sans-serif;box-sizing:border-box}
        body{background:#f9fbff;margin:0;padding:0;}
        .container{display:flex;justify-content:space-between;max-width:1200px;margin:40px auto;background:#fff;padding:30px;border-radius:10px;box-shadow:0 0 15px rgba(0,0,0,0.1);gap:40px;}
        .left{width:60%;}
        .right{width:35%;background:#fafafa;padding:20px;border-radius:10px;border:1px solid #eee;}
        h2,h3{color:#333;}
        input,select,button{width:100%;padding:10px;margin:6px 0 15px 0;border:1px solid #ccc;border-radius:6px;font-size:14px;}
        .input-row{display:flex;gap:10px;}
        .checkbox{font-size:14px;margin:10px 0;}
        .note{color:#555;font-size:13px;}
        .btn{background:#0070f3;color:#fff;border:none;padding:12px;font-weight:bold;border-radius:6px;cursor:pointer;width:100%;margin-top:10px;}
        .btn:hover{background:#0059c9;}
        .product{display:flex;align-items:center;gap:15px;}
        .product img{width:80px;border-radius:8px;}
        .details p{margin:3px 0;}
        .price{color:#d60000;font-weight:bold;}
        .subtotal,.total{display:flex;justify-content:space-between;margin:10px 0;font-size:15px;}
        hr{border:0;border-top:1px solid #ddd;margin:15px 0;}
    </style>
</head>
<body>

<div class="container">
    <!-- Bagian kiri: Form alamat & pembayaran -->
    <div class="left">
        <h2>Pengantaran</h2>
        <form action="success.php" method="POST">
            <!-- Include important values so success.php can process reliably -->
            <input type="hidden" name="product_id" value="<?= $id_produk; ?>">
            <input type="hidden" name="jumlah" value="<?= $jumlah; ?>">
            <input type="hidden" name="harga" value="<?= $produk['product_price']; ?>">

            <label>Negara/Wilayah</label>
            <select name="country" required>
                <option>Indonesia</option>
            </select>

            <div class="input-row">
                <input type="text" name="nama_depan" placeholder="Nama depan" required>
                <input type="text" name="nama_belakang" placeholder="Nama belakang" required>
            </div>

            <input type="text" name="alamat" placeholder="Alamat lengkap" required>
            <input type="text" name="kota" placeholder="Kota" required>

            <div class="input-row">
                <select name="provinsi" required>
                    <option>DKI Jakarta</option>
                    <option>Jawa Barat</option>
                    <option>Jawa Tengah</option>
                    <option>Jawa Timur</option>
                    <option>Banten</option>
                </select>
                <input type="text" name="kodepos" placeholder="Kode pos" required>
            </div>

            <input type="tel" name="telepon" placeholder="Nomor telepon" required>

            <h3>Pembayaran</h3>
            <p class="note">Semua transaksi sudah diamankan dan dienkripsi.</p>

            <div style="border:1px solid #ddd;padding:10px;border-radius:8px;margin-bottom:15px;">
                <label>
                    <input type="radio" name="pembayaran" value="Midtrans" checked> Payments via Midtrans
                </label>
                <label style="display:block;margin-top:8px">
                    <input type="radio" name="pembayaran" value="Transfer Bank"> Transfer Bank (BCA/BNI/Mandiri)
                </label>
                <label style="display:block;margin-top:8px">
                    <input type="radio" name="pembayaran" value="COD"> Bayar di tempat (COD)
                </label>
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/8/88/Midtrans_Logo.svg/512px-Midtrans_Logo.svg.png" alt="Midtrans" style="height:30px;float:right;">
            </div>

            <p class="note">Setelah mengklik “Bayar sekarang”, Anda akan diarahkan ke halaman pembayaran (jika metode online dipilih) atau menerima instruksi pembayaran melalui kontak.</p>

            <button type="submit" class="btn">Bayar Sekarang</button>
        </form>
    </div>

    <!-- Bagian kanan: Ringkasan produk -->
    <div class="right">
        <div class="summary">
            <div class="product">
                <img src="produk/<?= htmlspecialchars($produk['product_image']); ?>" alt="<?= htmlspecialchars($produk['product_name']); ?>">
                <div class="details">
                    <p class="name"><?= htmlspecialchars($produk['product_name']); ?></p>
                    <p class="price">Rp <?= number_format($produk['product_price'], 0, ',', '.'); ?></p>
                    <p>Jumlah: <?= $jumlah; ?></p>
                </div>
            </div>
            <hr>
            <div class="subtotal">
                <span>Subtotal</span>
                <span>Rp <?= number_format($produk['product_price'], 0, ',', '.'); ?></span>
            </div>
            <div class="subtotal">
                <span>Pengiriman</span>
                <span>Masukkan alamat pengiriman</span>
            </div>
            <hr>
            <div class="total">
                <span><strong>Total</strong></span>
                <span><strong>Rp <?= number_format($total, 0, ',', '.'); ?></strong></span>
            </div>
        </div>
    </div>
</div>

</body>
</html>
