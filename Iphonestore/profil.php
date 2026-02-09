<?php 
    session_start();
    include 'db.php';
    if(!isset($_SESSION['status_login']) || $_SESSION['status_login'] != true){
        echo '<script>window.location="login.php"</script>';
        exit;
    }

    // ambil data admin
    $admin_id = (int)($_SESSION['id'] ?? 0);
    $q = mysqli_query($conn, "SELECT * FROM tb_admin WHERE admin_id = '{$admin_id}' LIMIT 1");
    $d = mysqli_fetch_object($q);

    // proses update profil
    if(isset($_POST['submit'])){
        $nama   = mysqli_real_escape_string($conn, ucwords(trim($_POST['nama'])));
        $user   = mysqli_real_escape_string($conn, trim($_POST['user']));
        $hp     = mysqli_real_escape_string($conn, trim($_POST['hp']));
        $email  = mysqli_real_escape_string($conn, trim($_POST['email']));
        $alamat = mysqli_real_escape_string($conn, ucwords(trim($_POST['alamat'])));

        $update = mysqli_query($conn, "UPDATE tb_admin SET 
                        admin_name = '{$nama}',
                        username = '{$user}',
                        admin_telp = '{$hp}',
                        admin_email = '{$email}',
                        admin_address = '{$alamat}'
                        WHERE admin_id = '{$d->admin_id}' ");
        if($update){
            echo '<script>alert("Ubah data berhasil")</script>';
            echo '<script>window.location="profil.php"</script>';
            exit;
        }else{
            $err_msg = 'Gagal: '.mysqli_error($conn);
        }
    }

    // proses ubah password
    if(isset($_POST['ubah_password'])){
        $pass1 = trim($_POST['pass1'] ?? '');
        $pass2 = trim($_POST['pass2'] ?? '');

        if($pass1 === '' || $pass2 === ''){
            $err_msg = 'Password tidak boleh kosong.';
        } elseif($pass1 !== $pass2){
            $err_msg = 'Konfirmasi Password Baru tidak sesuai.';
        } else {
            $h = md5($pass1);
            $u_pass = mysqli_query($conn, "UPDATE tb_admin SET password = '{$h}' WHERE admin_id = '".$d->admin_id."' ");
            if($u_pass){
                echo '<script>alert("Ubah password berhasil")</script>';
                echo '<script>window.location="profil.php"</script>';
                exit;
            }else{
                $err_msg = 'Gagal: '.mysqli_error($conn);
            }
        }
    }

    function esc($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil — iPhone Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
    :root{
        --bg:#f5f7fb; --card:#ffffff; --muted:#6b7280; --primary:#2563eb; --accent:#27ae60; --radius:12px;
    }
    *{box-sizing:border-box}
    body{font-family:'Quicksand',system-ui,Arial, sans-serif;margin:0;background:var(--bg);color:#111}
    .container{max-width:1100px;margin:28px auto;padding:20px}
    /* header: full width bar like dashboard */
    header{background:#353535;color:#fff;padding:20px 0} /* lebih tinggi untuk background lebih tegas */
    .header-inner{max-width:1100px;margin:0 auto;padding:0 24px;display:flex;align-items:center;justify-content:space-between}
    header h1{margin:0;font-size:26px;font-weight:800;letter-spacing:0.4px} /* ukuran dan bobot seperti dashboard */
    .header-actions{display:flex;gap:10px}
    .header-actions a{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:8px;background:rgba(255,255,255,0.06);color:#fff;text-decoration:none;font-weight:700;border:1px solid rgba(255,255,255,0.04)}
    /* page layout */
    .grid{display:grid;grid-template-columns:320px 1fr;gap:20px;margin-top:26px}
    @media(max-width:880px){ .grid{grid-template-columns:1fr} .header-actions{position:static;transform:none;margin-top:8px} header{height:auto;padding:18px 0} }
    .card{background:var(--card);padding:18px;border-radius:var(--radius);box-shadow:0 10px 30px rgba(2,6,23,0.06)}
    .profile-summary{text-align:center;padding:24px}
    .avatar{width:110px;height:110px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:42px;font-weight:800;box-shadow:0 10px 24px rgba(37,99,235,0.12)}
    .meta{color:var(--muted);margin-top:10px;font-size:14px}
    .info-list{margin-top:18px;text-align:left}
    .info-item{display:flex;justify-content:space-between;padding:10px 0;border-top:1px solid #f1f5f9}
    .info-item:first-child{border-top:0}
    /* forms */
    form .input-control{width:100%;padding:12px 14px;border:1px solid #eef2f7;border-radius:10px;margin-top:10px;font-size:15px}
    .form-row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    @media(max-width:520px){.form-row{grid-template-columns:1fr}}
    .btn{display:inline-block;padding:10px 14px;border-radius:10px;border:none;background:var(--primary);color:#fff;font-weight:700;cursor:pointer}
    .btn.ghost{background:transparent;border:1px solid #e6e9ef;color:#111}
    .section-title{margin:0 0 12px 0;font-size:18px}
    .note{font-size:13px;color:var(--muted);margin-top:8px}
    .err{background:#fee2e2;color:#7f1d1d;padding:10px;border-radius:8px;margin-bottom:12px}
    .success{background:#ecfdf3;color:#065f46;padding:10px;border-radius:8px;margin-bottom:12px}
    .footer{margin-top:20px;text-align:center;color:var(--muted);font-size:13px}
    </style>
</head>
<body>
    <!-- header moved OUTSIDE .container to allow full-width background -->
    <header role="banner" aria-label="Site header">
        <div class="header-inner">
            <h1 style="margin-left:10px;">iPhone Store</h1>
            <nav class="header-actions" role="navigation" aria-label="menu">
                <a href="dashboard.php">Dashboard</a>
                <a href="profil.php">Profil</a>
                <a href="data-kategori.php">Kategori</a>
                <a href="data-produk.php">Produk</a>
                <a href="keluar.php">Keluar</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <?php if(!empty($err_msg)): ?>
            <div style="margin-top:16px" class="err"><?php echo esc($err_msg); ?></div>
        <?php endif; ?>

        <div class="grid" role="main">
            <div class="card profile-summary" aria-labelledby="profile-title">
                <div class="avatar" aria-hidden="true">
                    <?php
                        $initial = '';
                        if(!empty($d->admin_name)) $initial = strtoupper(substr($d->admin_name,0,1));
                        echo esc($initial);
                    ?>
                </div>
                <h2 id="profile-title" style="margin:12px 0 0 0"><?php echo esc($d->admin_name); ?></h2>
                <div class="meta"><?php echo esc($d->username); ?></div>

                <div class="info-list" aria-label="Informasi akun">
                    <div class="info-item"><div>Email</div><div><?php echo esc($d->admin_email); ?></div></div>
                    <div class="info-item"><div>No. HP</div><div><?php echo esc($d->admin_telp); ?></div></div>
                    <div class="info-item"><div>Alamat</div><div><?php echo esc($d->admin_address); ?></div></div>
                </div>

                <div style="margin-top:18px">
                    <a href="data-produk.php" class="btn" style="width:100%;display:inline-block">Kelola Produk</a>
                </div>
            </div>

            <div>
                <div class="card" style="margin-bottom:18px">
                    <h3 class="section-title">Ubah Profil</h3>
                    <form action="" method="POST" novalidate>
                        <label class="note">Nama Lengkap</label>
                        <input class="input-control" type="text" name="nama" value="<?php echo esc($d->admin_name); ?>" required>

                        <div class="form-row">
                            <div>
                                <label class="note">Username</label>
                                <input class="input-control" type="text" name="user" value="<?php echo esc($d->username); ?>" required>
                            </div>
                            <div>
                                <label class="note">No. HP</label>
                                <input class="input-control" type="text" name="hp" value="<?php echo esc($d->admin_telp); ?>" required>
                            </div>
                        </div>

                        <label class="note">Email</label>
                        <input class="input-control" type="email" name="email" value="<?php echo esc($d->admin_email); ?>" required>

                        <label class="note">Alamat</label>
                        <input class="input-control" type="text" name="alamat" value="<?php echo esc($d->admin_address); ?>" required>

                        <div style="margin-top:12px;display:flex;gap:10px">
                            <button class="btn" type="submit" name="submit">Simpan Perubahan</button>
                            <a class="btn ghost" href="dashboard.php" style="text-decoration:none;color:inherit;display:inline-flex;align-items:center;justify-content:center">Batal</a>
                        </div>
                    </form>
                </div>

                <div class="card">
                    <h3 class="section-title">Ubah Password</h3>
                    <form action="" method="POST" novalidate>
                        <label class="note">Password Baru</label>
                        <input class="input-control" type="password" name="pass1" required>
                        <label class="note">Konfirmasi Password</label>
                        <input class="input-control" type="password" name="pass2" required>

                        <div style="margin-top:12px;display:flex;gap:10px">
                            <button class="btn" type="submit" name="ubah_password">Ubah Password</button>
                            <a class="btn ghost" href="profil.php" style="text-decoration:none;color:inherit;display:inline-flex;align-items:center;justify-content:center">Reset</a>
                        </div>
                        <div class="note">Gunakan password yang kuat untuk keamanan akun Anda.</div>
                    </form>
                </div>
            </div>
        </div>

        <div class="footer">
            <small>Copyright &copy; <?php echo date('Y'); ?> - iPhone Store.</small>
        </div>
    </div>
</body>
</html>