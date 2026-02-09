<?php 
	session_start();
	include 'db.php';
	if($_SESSION['status_login'] != true){
		echo '<script>window.location="login.php"</script>';
	}
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - iPhone Store</title>
    <link rel="stylesheet" type="text/css" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand&display=swap" rel="stylesheet">
    <style>
        /* tambahan ringan khusus dashboard */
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
	<!-- header -->
	<header style="background:#353535;color:#fff;padding:16px 0">
    <div class="container header-inner">
<h1 style="margin:0;margin-left:10px;"><a href="dashboard.php" style="color:#fff;text-decoration:none">iPhone Store</a></h1>

        <nav class="site-nav" aria-label="Main navigation">
            <a href="dashboard.php">Dashboard</a>
            <a href="profil.php">Profil</a>
            <a href="data-kategori.php" class="active">Kategori</a>
            <a href="data-produk.php">Produk</a>
            <a href="data-pembelian.php">Pesanan</a>
            <a href="keluar.php">Keluar</a>
        </nav>
    </div>
</header>

	<!-- content -->
	<div class="section">
		<div class="container">
			<h3>Tambah Data Kategori</h3>
			<div class="box">
				<form action="" method="POST">
					<input type="text" name="nama" placeholder="Nama Kategori" class="input-control" required>
					<input type="submit" name="submit" value="Submit" class="btn">
				</form>
				<?php 
					if(isset($_POST['submit'])){

						$nama = ucwords($_POST['nama']);

						$insert = mysqli_query($conn, "INSERT INTO tb_category VALUES (
											null,
											'".$nama."') ");
						if($insert){
							echo '<script>alert("Tambah data berhasil")</script>';
							echo '<script>window.location="data-kategori.php"</script>';
						}else{
							echo 'gagal '.mysqli_error($conn);
						}

					}
				?>
			</div>
		</div>
	</div>

	<!-- footer -->
	<footer>
		<div class="container">
			<small>Copyright &copy; 2026 - iPhone Store.</small>
		</div>
	</footer>
</body>
</html>