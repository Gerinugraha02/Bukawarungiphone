<?php 
	session_start();
	include 'db.php';
	if($_SESSION['status_login'] != true){
		echo '<script>window.location="login.php"</script>';
	}

	$produk = mysqli_query($conn, "SELECT * FROM tb_product WHERE product_id = '".$_GET['id']."' ");
	if(mysqli_num_rows($produk) == 0){
		echo '<script>window.location="data-produk.php"</script>';
	}
	$p = mysqli_fetch_object($produk);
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
	    header{background: linear-gradient(135deg, #353535ff, #555);padding:15px 0;color:#fff}
	    .container{max-width:1100px;margin:0 auto;padding:18px}
	    .header-inner{display:flex;align-items:center;justify-content:space-between}
	    .site-nav a{margin-left:14px;color:#fff;text-decoration:none;padding:8px 10px;border-radius:6px}
	    .site-nav a.active{background:rgba(255,255,255,0.08)}
	    .site-nav a:hover{background:rgba(255,255,255,0.06)}
	    @media(max-width:520px){ .site-nav{flex-wrap:wrap} }
	</style>
	<script src="https://cdn.ckeditor.com/4.14.0/standard/ckeditor.js"></script>
</head>
<body>
	<!-- header -->
	<header>
		<div class="container header-inner" style="display:flex;justify-content:space-between;align-items:center;padding:0 5%">
			<h1 style="margin-left:10px;"><a href="dashboard.php" style="color:#fff;text-decoration:none;font-size:28px;text-shadow:2px 2px 4px rgba(0,0,0,0.5)">iPhone Store</a></h1>
			<ul class="site-nav" style="list-style:none;margin:0;padding:0;display:flex;align-items:center;font-size:16px">
				<li><a href="dashboard.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:12px">Dashboard</a></li>
				<li><a href="profil.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:12px">Profil</a></li>
				<li><a href="data-kategori.php" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:12px">Kategori</a></li>
				<li><a href="data-produk.php" class="active" style="color:#fff;text-decoration:none;font-weight:bold;margin-right:12px">Data Produk</a></li>
				<li><a href="keluar.php" style="color:#fff;text-decoration:none;font-weight:bold">Keluar</a></li>
			</ul>
		</div>
	</header>

	<!-- content -->
	<div class="section">
		<div class="container">
			<h3>Edit Data Produk</h3>
			<div class="box">
				<form action="" method="POST" enctype="multipart/form-data">
					<select class="input-control" name="kategori" required>
						<option value="">--Pilih--</option>
						<?php 
							$kategori = mysqli_query($conn, "SELECT * FROM tb_category ORDER BY category_id DESC");
							while($r = mysqli_fetch_array($kategori)){
						?>
						<option value="<?php echo $r['category_id'] ?>" <?php echo ($r['category_id'] == $p->category_id)? 'selected':''; ?>><?php echo $r['category_name'] ?></option>
						<?php } ?>
					</select>

					<input type="text" name="nama" class="input-control" placeholder="Nama Produk" value="<?php echo $p->product_name ?>" required>
					<input type="text" name="harga" class="input-control" placeholder="Harga" value="<?php echo $p->product_price ?>" required>
					
					<img src="produk/<?php echo $p->product_image ?>" width="100px">
					<input type="hidden" name="foto" value="<?php echo $p->product_image ?>">
					<input type="file" name="gambar" class="input-control">
			<label for="deskripsi" style="display:block;margin:8px 0 6px;font-weight:700">Deskripsi Produk</label>
			<textarea id="deskripsi" class="input-control" name="deskripsi" placeholder="Deskripsi"><?php echo $p->product_description; ?></textarea>
			<div style="display:flex;align-items:center;gap:12px;margin-top:8px">
				<div class="meta">Karakter: <span id="desc-count">0</span></div>
				<button type="button" id="togglePreview" class="btn btn-ghost" style="margin-left:auto">Tampilkan Preview</button>
			</div>
			<div id="deskripsi-preview" class="deskripsi-preview" style="display:none;margin-top:12px;background:#fff;padding:12px;border-radius:8px;box-shadow:0 8px 24px rgba(2,6,23,0.04);"></div>
					<select class="input-control" name="status">
						<option value="">--Pilih--</option>
						<option value="1" <?php echo ($p->product_status == 1)? 'selected':''; ?>>Aktif</option>
						<option value="0" <?php echo ($p->product_status == 0)? 'selected':''; ?>>Tidak Aktif</option>
					</select>
					<input type="submit" name="submit" value="Submit" class="btn">
				</form>
				<?php 
					if(isset($_POST['submit'])){

						// data inputan dari form
						$kategori 	= $_POST['kategori'];
				$nama 		= mysqli_real_escape_string($conn, $_POST['nama'] ?? '');
				$harga 		= mysqli_real_escape_string($conn, $_POST['harga'] ?? '');
				$deskripsi_raw = $_POST['deskripsi'] ?? '';
				$status 	= $_POST['status'];
				$foto 	 	= $_POST['foto'];

				// validate & sanitize deskripsi (minimal teks non-HTML 5 karakter)
				if (trim(strip_tags($deskripsi_raw)) == '' || strlen(trim(strip_tags($deskripsi_raw))) < 5) {
					echo '<script>alert("Deskripsi tidak boleh kosong dan harus lebih dari 5 karakter")</script>';
					$canUpdate = false;
				} else {
					$deskripsi = mysqli_real_escape_string($conn, $deskripsi_raw);
					$canUpdate = true;
				}
						$filename = $_FILES['gambar']['name'];
						$tmp_name = $_FILES['gambar']['tmp_name'];

						

						// jika admin ganti gambar
						if($filename != ''){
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
								unlink('./produk/'.$foto);
								move_uploaded_file($tmp_name, './produk/'.$newname);
								$namagambar = $newname;
							}

						}else{
							// jika admin tidak ganti gambar
							$namagambar = $foto;
							
						}

						// query update data produk (jalankan hanya jika valid)
						if (!empty($canUpdate) && $canUpdate) {
						$update = mysqli_query($conn, "UPDATE tb_product SET 
												category_id = '".$kategori."',
												product_name = '".$nama."',
												product_price = '".$harga."',
												product_description = '".$deskripsi."',
												product_image = '".$namagambar."',
												product_status = '".$status."'
												WHERE product_id = '".$p->product_id."'	");
						if($update){
							echo '<script>alert("Ubah data berhasil")</script>';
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
		CKEDITOR.replace('deskripsi', {
			height: 260,
			toolbarGroups: [
				{ name: 'clipboard', groups: ['clipboard', 'undo'] },
				{ name: 'basicstyles', groups: ['basicstyles', 'cleanup'] },
				{ name: 'paragraph', groups: ['list', 'indent', 'blocks', 'align'] },
				{ name: 'links' },
				{ name: 'insert' },
				{ name: 'styles' },
				{ name: 'colors' },
				{ name: 'tools' }
			],
			removePlugins: 'elementspath',
			resize_enabled: true,
			allowedContent: true
		});

		function updatePreviewAndCount(){
			var data = CKEDITOR.instances.deskripsi.getData();
			document.getElementById('deskripsi-preview').innerHTML = data;
			var text = data.replace(/<[^>]*>/g,'');
			document.getElementById('desc-count').textContent = text.length;
		}

		CKEDITOR.on('instanceReady', function(ev){
			updatePreviewAndCount();
			CKEDITOR.instances.deskripsi.on('change', function(){ updatePreviewAndCount(); });
		});

		document.getElementById('togglePreview').addEventListener('click', function(){
			var preview = document.getElementById('deskripsi-preview');
			if(preview.style.display === 'none' || preview.style.display === ''){
				preview.style.display = 'block';
				this.textContent = 'Sembunyikan Preview';
				updatePreviewAndCount();
			} else {
				preview.style.display = 'none';
				this.textContent = 'Tampilkan Preview';
			}
		});
	</script>
</body>
</html>