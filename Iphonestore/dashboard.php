<?php 
session_start();
if(!isset($_SESSION['status_login']) || $_SESSION['status_login'] != true){
    echo '<script>window.location="login.php"</script>';
    exit;
}
include 'db.php';

function esc($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

// helper: cek keberadaan tabel dan jalankan query dengan aman
function table_exists($conn, $table){
    try{
        $t = mysqli_real_escape_string($conn, $table);
        $res = mysqli_query($conn, "SHOW TABLES LIKE '{$t}'");
        return $res && mysqli_num_rows($res) > 0;
    } catch (Throwable $e){
        return false;
    }
}

function safe_count($conn, $table){
    if (!table_exists($conn, $table)) return 0;
    try{
        $q = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM `{$table}`");
        $r = mysqli_fetch_assoc($q);
        return (int) ($r['cnt'] ?? 0);
    } catch (Throwable $e){
        return 0;
    }
}

// ambil data ringkasan (aman jika tabel belum ada)
$pcount = safe_count($conn, 'tb_product');
$kcount = safe_count($conn, 'tb_category');
$ocount = safe_count($conn, 'tb_order');
$acount = safe_count($conn, 'tb_admin');

// 5 pesanan terbaru (cek tabel sebelum query)
$recent = false;
if (table_exists($conn, 'tb_order') && table_exists($conn, 'tb_product')) {
    try{
        $recent = mysqli_query($conn, "SELECT o.order_id, o.order_date, o.nama, p.product_name FROM tb_order o LEFT JOIN tb_product p ON o.product_id=p.product_id ORDER BY o.order_date DESC LIMIT 5");
    } catch (Throwable $e){
        $recent = false;
    }
} else {
    $recent = false;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - iPhone Store </title>
    <link rel="stylesheet" type="text/css" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand&display=swap" rel="stylesheet">
    <style>
        /* tambahan ringan khusus dashboard */
        header{background: linear-gradient(135deg, #353535ff, #555);padding:15px 0;color:#fff}
        .container{max-width:1100px;margin:0 auto;padding:18px}
        .header-inner{display:flex;align-items:center;justify-content:space-between}
        .site-nav a{margin-left:14px;color:#fff;text-decoration:none;padding:8px 10px;border-radius:6px}
        .site-nav a.active{background:rgba(255,255,255,0.08)}
        .dashboard-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:14px}
        @media(max-width:1000px){ .dashboard-grid{grid-template-columns:repeat(2,1fr)} }
        @media(max-width:520px){ .dashboard-grid{grid-template-columns:1fr} }
        .card{background:#fff;border-radius:10px;padding:18px;box-shadow:0 8px 24px rgba(0,0,0,0.04)}
        .card h3{margin:0;font-size:16px}
        .card .num{font-size:28px;font-weight:800;color:#27ae60;margin-top:8px}
        .recent-list{margin-top:12px}
        .recent-item{display:flex;justify-content:space-between;padding:10px;border-bottom:1px solid #f1f5f9}
        .recent-item:last-child{border-bottom:none}
        .box-welcome{background:#fff;padding:18px;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,0.04)}
        .btn{display:inline-block;padding:8px 12px;border-radius:8px;text-decoration:none;font-weight:700}
        .btn-primary{background:#27ae60;color:#fff}
        .btn-outline{background:#fff;border:1px solid #e6e9ef;color:#111}
    </style>
</head>
<body>
    <header>
        <div class="container header-inner" style="display:flex;justify-content:space-between;align-items:center;padding:0 5%">
            <h1><a href="dashboard.php" style="color:#fff;text-decoration:none;font-size:28px;text-shadow:2px 2px 4px rgba(0,0,0,0.5)">iPhoneStore</a></h1>
            <ul style="list-style:none;margin:0;padding:0;display:flex;align-items:center;font-size:16px">
                <li><a href="dashboard.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:20px">Dashboard</a></li>
                <li><a href="profil.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:20px">Profil</a></li>
                <li><a href="data-kategori.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:20px">Kategori</a></li>
                <li><a href="data-produk.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:20px">Produk</a></li>
                <li><a href="data-pembelian.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:20px">Pesanan</a></li>
                <li><a href="keluar.php" style="color:#fff;text-decoration:none;font-weight:bold">Keluar</a></li>
        </div>
    </header>

    <div class="section">
        <div class="container">
            <h3>Dashboard</h3>

            <div class="box-welcome" style="margin-top:12px">
                <h3>Selamat Datang, <?php echo esc($_SESSION['a_global']->admin_name ?? 'Admin'); ?></h3>
                <p style="color:#666;margin-top:6px">Ringkasan singkat toko Anda.</p>
            </div>

            <div class="dashboard-grid">
                <div class="card">
                    <h3>Produk</h3>
                    <div class="num"><?php echo $pcount; ?></div>
                    <p style="color:#666;margin-top:8px">Total produk</p>
                </div>

                <div class="card">
                    <h3>Kategori</h3>
                    <div class="num"><?php echo $kcount; ?></div>
                    <p style="color:#666;margin-top:8px">Total kategori</p>
                </div>

                <div class="card">
                    <h3>Pesanan</h3>
                    <div class="num"><?php echo $ocount; ?></div>
                    <p style="color:#666;margin-top:8px">Total pesanan</p>
                </div>

                <div class="card">
                    <h3>Admin</h3>
                    <div class="num"><?php echo $acount; ?></div>
                    <p style="color:#666;margin-top:8px">Akun admin</p>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 360px;gap:18px;margin-top:18px">
                <div class="card">
                    <h3>Pesanan Terbaru</h3>
                    <div class="recent-list">
                        <?php if ($recent && mysqli_num_rows($recent) > 0): ?>
                            <?php while($r = mysqli_fetch_assoc($recent)): ?>
                                <div class="recent-item">
                                    <div>
                                        <div style="font-weight:700">#<?php echo (int)$r['order_id']; ?> — <?php echo esc($r['nama']); ?></div>
                                        <div style="color:#666;font-size:13px;margin-top:4px"><?php echo esc($r['product_name'] ?? '-'); ?></div>
                                    </div>
                                    <div style="color:#666;font-size:13px"><?php echo date('d-m-Y', strtotime($r['order_date'])); ?></div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p style="color:#666">Belum ada pesanan.</p>
                        <?php endif; ?>
                    </div>
                    <p style="margin-top:12px"><a class="btn btn-primary" href="data-pembelian.php">Lihat Semua Pesanan</a></p>
                </div>

                <div class="card">
                    <h3>Info Akun</h3>
                    <p style="color:#666"><strong>Nama:</strong> <?php echo esc($_SESSION['a_global']->admin_name ?? ''); ?></p>
                    <p style="color:#666"><strong>Email:</strong> <?php echo esc($_SESSION['a_global']->admin_email ?? ''); ?></p>
                    <p style="margin-top:12px"><a class="btn btn-outline" href="profil.php">Edit Profil</a> <a class="btn btn-primary" href="data-produk.php" style="margin-left:8px">Kelola Produk</a></p>
                </div>
            </div>

        </div>
    </div>

    <footer style="background:#353535;color:#fff;padding:20px 0;margin-top:28px">
        <div class="container" style="display:flex;justify-content:space-between;align-items:center">
            <small>Copyright &copy; <?php echo date('Y'); ?> - iPhone Store .</small>
            <a href="keluar.php" style="color:#fff;text-decoration:none;border:1px solid rgba(255,255,255,0.08);padding:8px 10px;border-radius:6px">Keluar</a>
        </div>
    </footer>
</body>
</html>