<?php 
session_start();
include 'db.php';
if(!isset($_SESSION['status_login']) || $_SESSION['status_login'] != true){
    echo '<script>window.location="login.php"</script>';
    exit;
}

function esc($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

$kategori = mysqli_query($conn, "SELECT * FROM tb_category ORDER BY category_id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Kategori - iPhone Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
    :root{
        --bg:#f6f8fb; --card:#ffffff; --muted:#6b7280; --accent:#2563eb; --danger:#ef4444;
        --radius:12px; --container:1100px;
    }
    *{box-sizing:border-box}
    body{font-family:'Quicksand',system-ui,Arial;background:var(--bg);margin:0;color:#111}
    header{background: linear-gradient(135deg, #353535ff, #555);padding:10px 0;color:#fff;min-height:56px}
    .container{max-width:var(--container);margin:24px auto;padding:12px}
    .header-inner{display:flex;align-items:center;justify-content:space-between}
    header h1 a{font-size:22px;color:inherit;text-decoration:none;text-shadow:1px 1px 2px rgba(0,0,0,0.35)}
    .site-nav a{margin-left:12px;color:#fff;text-decoration:none;padding:6px 8px;border-radius:6px;font-size:15px}
    .site-nav a.active{background:rgba(255,255,255,0.06)}

    .btn{display:inline-block;padding:8px 12px;border-radius:10px;text-decoration:none;font-weight:700;font-size:14px}
    .btn-primary{background:var(--accent);color:#fff}
    .btn-ghost{background:#fff;border:1px solid #e6e9ef;color:#111}
    .card{background:var(--card);padding:16px;border-radius:var(--radius);box-shadow:0 8px 24px rgba(2,6,23,0.04)}
    .toolbar{display:flex;gap:12px;align-items:center;margin-bottom:12px}
    .search{flex:1;display:flex;gap:8px}
    .search input{flex:1;padding:10px 12px;border:1px solid #e6e9ef;border-radius:10px;font-size:14px}
    .table{width:100%;border-collapse:collapse;margin-top:10px;font-size:14px}
    .table thead th{background:#fbfdff;padding:12px;text-align:left;border-bottom:1px solid #eef2f7}
    .table tbody td{padding:12px;border-bottom:1px solid #f3f6f9;vertical-align:middle}
    .table tbody tr:hover{background:#fbfdff}
    .empty{padding:28px;text-align:center;color:var(--muted)}
    .actions a{margin-right:8px;padding:8px 10px;border-radius:8px;text-decoration:none;font-weight:700;font-size:13px}
    .actions a.edit{background:#f3f4f6;color:#111;border:1px solid #e6e9ef}
    .actions a.delete{background:var(--danger);color:#fff}
    .kategori-name{font-weight:700}
    .meta{color:var(--muted);font-size:13px}
    .footer{margin-top:18px;text-align:center;color:var(--muted);font-size:13px}
    @media(max-width:720px){
        .header-inner{flex-direction:column;align-items:stretch}
        header ul{justify-content:flex-start;flex-wrap:wrap}
        header h1 a{font-size:20px}
        .site-nav a{margin:6px 6px;padding:6px 8px}
        .table thead th:nth-child(2), .table tbody td:nth-child(2){display:none}
    }
    </style>
</head>
<body>	<!-- header -->
	<header>
		<div class="container header-inner" style="display:flex;justify-content:space-between;align-items:center;padding:0 5%">
			<h1 style="margin-left:10px;"><a href="dashboard.php" style="color:#fff;text-decoration:none">iPhone Store</a></h1>
			<ul style="list-style:none;margin:0;padding:0;display:flex;align-items:center">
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
        <div class="card" role="region" aria-label="Data kategori">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">
                <h1 style="margin:0;font-size:20px">📂 Data Kategori</h1>
                <div class="summary" style="margin-left:auto">
                    <a class="btn btn-ghost" href="dashboard.php" style="margin-right:8px">Kembali</a>
                    <a class="btn btn-primary" href="tambah-kategori.php">+ Tambah Kategori</a>
                </div>
            </div>

            <div class="toolbar">
                <div class="search" role="search" aria-label="Cari kategori">
                    <input type="text" id="search" placeholder="Cari kategori..." oninput="filterTable()" aria-label="Cari kategori">
                </div>
                <div class="meta" aria-hidden="true"><?php echo mysqli_num_rows($kategori); ?> kategori</div>
            </div>

            <?php if ($kategori && mysqli_num_rows($kategori) > 0): ?>
            <table class="table" id="kategoriTable">
                <thead>
                    <tr>
                        <th style="width:60px">No</th>
                        <th>Kategori</th>
                        <th style="width:160px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; while($row = mysqli_fetch_assoc($kategori)): ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td>
                                <div class="kategori-name"><?php echo esc($row['category_name']); ?></div>
                            </td>
                            <td class="actions" aria-label="Aksi untuk <?php echo esc($row['category_name']); ?>">
                                <a class="edit" href="edit-kategori.php?id=<?php echo (int)$row['category_id']; ?>">Edit</a>
                                <a class="delete" href="proses-hapus.php?idk=<?php echo (int)$row['category_id']; ?>" onclick="return confirm('Yakin ingin hapus kategori ini?')">Hapus</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty">Belum ada kategori. <a href="tambah-kategori.php" class="btn btn-primary" style="margin-left:8px">Tambah Kategori</a></div>
            <?php endif; ?>
        </div>

        <div class="footer">
            <small>Copyright &copy; <?php echo date('Y'); ?> - iPhone Store.</small>
        </div>
    </div>

    <script>
        function filterTable(){
            const q = document.getElementById('search').value.toLowerCase();
            const rows = document.querySelectorAll('#kategoriTable tbody tr');
            rows.forEach(r=>{
                const txt = r.querySelector('.kategori-name').textContent.toLowerCase();
                r.style.display = txt.indexOf(q) !== -1 ? '' : 'none';
            });
        }
    </script>
</body>
</html>