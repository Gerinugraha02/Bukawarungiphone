<?php 
session_start();
include 'db.php';
if(!isset($_SESSION['status_login']) || $_SESSION['status_login'] != true){
    echo '<script>window.location="login.php"</script>';
    exit;
}

function esc($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$cat    = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$where = "WHERE 1=1";
if ($search !== '') {
    $s = mysqli_real_escape_string($conn, $search);
    $where .= " AND p.product_name LIKE '%{$s}%'";
}
if ($cat > 0) {
    $where .= " AND p.category_id = " . $cat;
}

$countQ = mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_product p LEFT JOIN tb_category c ON p.category_id = c.category_id $where");
$total = 0;
if ($countQ && $r = mysqli_fetch_assoc($countQ)) $total = (int)$r['total'];
$pages = max(1, ceil($total / $perPage));

$sql = "SELECT p.*, c.category_name
        FROM tb_product p
        LEFT JOIN tb_category c ON p.category_id = c.category_id
        $where
        ORDER BY p.product_id DESC
        LIMIT $offset, $perPage";
$produk = mysqli_query($conn, $sql);

$cats = mysqli_query($conn, "SELECT category_id, category_name FROM tb_category ORDER BY category_name ASC");
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Data Produk — Minimal</title>
<link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600&display=swap" rel="stylesheet">
<style>
:root{--bg:#f7f8fb;--card:#fff;--muted:#6b7280;--accent:#2563eb;--success:#27ae60}
*{box-sizing:border-box}
body{font-family:'Quicksand',system-ui,Arial;background:var(--bg);margin:0;color:#111}
header{background: linear-gradient(135deg, #353535ff, #555);padding:15px 0;color:#fff}
.container{max-width:1000px;margin:28px auto;padding:16px}
.header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
.header h1{font-size:18px;margin:0}
.tools{display:flex;gap:8px;align-items:center}
.btn{padding:8px 12px;border-radius:8px;text-decoration:none;font-weight:600;border:1px solid transparent;display:inline-block}
.btn.primary{background:var(--accent);color:#fff}
.btn.ghost{background:transparent;border:1px solid rgba(0,0,0,0.06);color:#111}
.card{background:var(--card);padding:14px;border-radius:10px;box-shadow:0 6px 18px rgba(2,6,23,0.04)}
.form-row{display:flex;gap:8px;align-items:center;margin-bottom:12px}
.input, select{padding:10px 12px;border:1px solid #e6e9ef;border-radius:8px;font-size:14px}
.input{flex:1}
.table{width:100%;border-collapse:collapse;font-size:14px}
.table th, .table td{padding:10px;border-bottom:1px solid #f1f5f9;text-align:left}
.table th{background:#fbfdff;font-weight:600;color:#333}
.thumb{width:64px;height:64px;object-fit:cover;border-radius:8px;border:1px solid #eee}
.badge{padding:6px 10px;border-radius:999px;font-weight:700;font-size:12px}
.badge.on{background:#ecfdf3;color:#065f46}
.badge.off{background:#fff1f2;color:#7f1d1d;border:1px solid #ffe4e6}
.actions a{margin-right:8px;color:var(--muted);text-decoration:none;font-weight:600}
.empty{padding:40px;text-align:center;color:var(--muted)}
.pagination{display:flex;gap:6px;justify-content:center;margin-top:12px}
.page{padding:8px 10px;border-radius:8px;background:#fff;border:1px solid #e6e9ef;text-decoration:none;color:#111}
.page.active{background:var(--accent);color:#fff;border-color:var(--accent)}
@media(max-width:720px){
    .form-row{flex-direction:column;align-items:stretch}
    .tools{flex-direction:column;align-items:stretch;width:100%}
}
</style>
</head>
<body>
	<!-- header -->
	<header>
		<div class="container header-inner" style="display:flex;justify-content:space-between;align-items:center;padding:0 5%">
			<h1 style="margin-left:10px;"><a href="dashboard.php" style="color:#fff;text-decoration:none;font-size:28px;text-shadow:2px 2px 4px rgba(0,0,0,0.5)">iPhone Store</a></h1>
			<ul style="list-style:none;margin:0;padding:0;display:flex;align-items:center;font-size:16px">
				<li><a href="dashboard.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:12px">Dashboard</a></li>
				<li><a href="profil.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:12px">Profil</a></li>
				<li><a href="data-kategori.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:12px">Kategori</a></li>
				<li><a href="data-produk.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:12px">Produk</a></li>
				<li><a href="data-pembelian.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:12px">Pesanan</a></li>
				<li><a href="keluar.php" style="color:#fff;text-decoration:none;font-weight:bold">Keluar</a></li>
			</ul>
		</div>
	</header>

<div class="container">
    <div class="card">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">
            <h1 style="margin:0;font-size:20px">📦 Data Produk</h1>
            <div class="tools" style="margin-left:auto">
                <a href="tambah-produk.php" class="btn primary">+ Tambah</a>
                <a href="dashboard.php" class="btn ghost">Kembali</a>
            </div>
        </div>

        <form method="GET" class="form-row" onsubmit="">
            <input class="input" type="text" name="search" placeholder="Cari produk..." value="<?php echo esc($search); ?>">
            <select name="cat" class="" style="padding:10px;border-radius:8px;border:1px solid #e6e9ef">
                <option value="0">Semua Kategori</option>
                <?php while($c = mysqli_fetch_assoc($cats)): ?>
                    <option value="<?php echo (int)$c['category_id']; ?>" <?php echo $cat === (int)$c['category_id'] ? 'selected':''; ?>><?php echo esc($c['category_name']); ?></option>
                <?php endwhile; ?>
            </select>
            <button class="btn primary" type="submit">Filter</button>
            <div style="margin-left:auto;color:var(--muted);font-weight:600">Total: <?php echo $total; ?></div>
        </form>

        <?php if ($produk && mysqli_num_rows($produk) > 0): ?>
            <table class="table" role="table" aria-label="Daftar produk">
                <thead>
                    <tr>
                        <th style="width:48px">No</th>
                        <th>SKU</th>
                        <th>Gambar</th>
                        <th>Nama</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th style="width:140px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = $offset + 1; while($row = mysqli_fetch_assoc($produk)): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo esc($row['product_id']); ?></td>
                        <td>
                            <?php if (!empty($row['product_image'])): ?>
                                <img class="thumb" src="produk/<?php echo esc($row['product_image']); ?>" alt="">
                            <?php else: ?>
                                <div style="width:64px;height:64px;border-radius:8px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;color:#999">No</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:700"><?php echo esc(mb_strimwidth($row['product_name'],0,60,'...')); ?></div>
                            <?php if (!empty($row['product_description'])): ?>
                                <div style="color:var(--muted);font-size:13px;margin-top:6px"><?php echo esc(mb_strimwidth($row['product_description'],0,80,'...')); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>Rp <?php echo number_format((int)$row['product_price']); ?></td>
                        <td>
                            <?php if ((int)$row['product_status'] === 1): ?>
                                <span class="badge on">Aktif</span>
                            <?php else: ?>
                                <span class="badge off">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <a href="edit-produk.php?id=<?php echo (int)$row['product_id']; ?>">Edit</a>
                            <a href="proses-hapus.php?idp=<?php echo (int)$row['product_id']; ?>" onclick="return confirm('Yakin ingin menghapus?')">Hapus</a>
                            <a href="detail-produk.php?id=<?php echo (int)$row['product_id']; ?>">Lihat</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="pagination" role="navigation" aria-label="Pagination">
                <?php for($i=1;$i<=$pages;$i++): 
                    $qstr = $_GET; $qstr['page'] = $i;
                    $link = strtok($_SERVER["REQUEST_URI"],'?') . '?' . http_build_query($qstr);
                ?>
                    <a class="page <?php echo $i === $page ? 'active':''; ?>" href="<?php echo esc($link); ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
            </div>

        <?php else: ?>
            <div class="empty">
                Belum ada produk. <a href="tambah-produk.php" class="btn primary" style="margin-left:8px">Tambah Produk</a>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>