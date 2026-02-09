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
    <title>iPhone Store</title>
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
    <header>
		<div class="container header-inner">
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

	<!-- content -->
	<div class="section">
		<div class="container">
			<h3>Tambah Data Produk</h3>
			<div class="box">
				<form action="" method="POST" enctype="multipart/form-data">
					<select class="input-control" name="kategori" required>
						<option value="">--Pilih--</option>
						<?php 
							$kategori = mysqli_query($conn, "SELECT * FROM tb_category ORDER BY category_id DESC");
							while($r = mysqli_fetch_array($kategori)){
						?>
						<option value="<?php echo $r['category_id'] ?>"><?php echo $r['category_name'] ?></option>
						<?php } ?>
					</select>

					<input type="text" name="nama" class="input-control" placeholder="Nama Produk" required>
					<input type="text" name="harga" class="input-control" placeholder="Harga" required>
					<input type="file" name="gambar" class="input-control" required>
					<textarea class="input-control" name="deskripsi" placeholder="Deskripsi"></textarea><br>
					<select class="input-control" name="status">
						<option value="">--Pilih--</option>
						<option value="1">Aktif</option>
						<option value="0">Tidak Aktif</option>
					</select>
					<input type="submit" name="submit" value="Submit" class="btn">
				</form>
				<?php 
					if(isset($_POST['submit'])){

						// print_r($_FILES['gambar']);
						// menampung inputan dari form
						$kategori 	= $_POST['kategori'];
						$nama 		= $_POST['nama'];
						$harga 		= $_POST['harga'];
						$deskripsi 	= $_POST['deskripsi'];
						$status 	= $_POST['status'];

						// menampung data file yang diupload
						$filename = $_FILES['gambar']['name'];
						$tmp_name = $_FILES['gambar']['tmp_name'];

						$type1 = explode('.', $filename);
						$type2 = $type1[1];

						$newname = 'produk'.time().'.'.$type2;

						// menampung data format file yang diizinkan
						$tipe_diizinkan = array('jpg', 'jpeg', 'png', 'gif');

						// validasi format file
						if(!in_array($type2, $tipe_diizinkan)){
							// jika format file tidak ada di dalam tipe diizinkan
							echo '<script>alert("Format file tidak diizinkan")</scrtip>';

						}else{
							// jika format file sesuai dengan yang ada di dalam array tipe diizinkan
							// proses upload file sekaligus insert ke database
							move_uploaded_file($tmp_name, './produk/'.$newname);

							$insert = mysqli_query($conn, "INSERT INTO tb_product VALUES (
										null,
										'".$kategori."',
										'".$nama."',
										'".$harga."',
										'".$deskripsi."',
										'".$newname."',
										'".$status."',
										null
											) ");

							if($insert){
								echo '<script>alert("Tambah data berhasil")</script>';
								echo '<script>window.location="data-produk.php"</script>';
							}else{
								echo 'gagal '.mysqli_error($conn);
							}

						}

						
						
					}
				?>
			</div>
		</div>
	</div>

	<!-- footer -->
	<footer>
		<div class="container">
			<small>Copyright &copy; 2020 - iPhone Store.</small>
		</div>
	</footer>
	<script>
        CKEDITOR.replace( 'deskripsi' );
    </script>
</body>
</html>