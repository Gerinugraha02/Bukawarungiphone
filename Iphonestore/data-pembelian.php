<?php
error_reporting(0);
session_start();
include 'db.php';
if($_SESSION['status_login'] != true){
	echo '<script>window.location="login.php"</script>';
}

function esc($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

// admin email for notifications
$admQ = mysqli_query($conn, "SELECT admin_email FROM tb_admin WHERE admin_id = 1 LIMIT 1");
$adm = mysqli_fetch_assoc($admQ);
$admin_email = $adm['admin_email'] ?? null;

/*
 Handle POST actions: delete order, update status
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Delete all (filtered) orders
    if (!empty($_POST['delete_all'])) {
        // build filters from POST to match view
        $q_post = trim($_POST['q'] ?? '');
        $from_post = trim($_POST['from'] ?? '');
        $to_post = trim($_POST['to'] ?? '');
        $where_del = "1=1";
        if ($q_post !== '') {
            $s = mysqli_real_escape_string($conn, $q_post);
            $where_del .= " AND (nama LIKE '%{$s}%' OR buyer_phone LIKE '%{$s}%' )";
        }
        if ($from_post !== '') {
            $f = mysqli_real_escape_string($conn, $from_post);
            $where_del .= " AND order_date >= '{$f} 00:00:00'";
        }
        if ($to_post !== '') {
            $t = mysqli_real_escape_string($conn, $to_post);
            $where_del .= " AND order_date <= '{$t} 23:59:59'";
        }
        mysqli_query($conn, "DELETE FROM tb_order WHERE {$where_del}");
        header('Location: data-pembelian.php?deleted=1');
        exit;
    }

    if (!empty($_POST['delete_id'])) {
        $id = (int)$_POST['delete_id'];
        if ($id > 0) {
            mysqli_query($conn, "DELETE FROM tb_order WHERE order_id = {$id} LIMIT 1");
            header('Location: data-pembelian.php');
            exit;
        }
    }
    if (!empty($_POST['update_status']) && !empty($_POST['order_id'])) {
        $id = (int)$_POST['order_id'];
        $status = mysqli_real_escape_string($conn, $_POST['update_status']);
        if ($id > 0) {
            mysqli_query($conn, "UPDATE tb_order SET order_status = '{$status}' WHERE order_id = {$id} LIMIT 1");

            // send simple email notification to admin
            if (!empty($admin_email) && filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
                $subject = "Status Pesanan #{$id} berubah menjadi {$status}";
                $msg = "Status pesanan dengan ID #{$id} telah diubah menjadi: {$status}\n\nSilakan cek panel admin untuk detail.";
                @mail($admin_email, $subject, $msg, "From: no-reply@".$_SERVER['SERVER_NAME']);
            }

            header('Location: data-pembelian.php');
            exit;
        }
    }
}

/*
 Filters / pagination
*/
$q        = trim($_GET['q'] ?? '');
$from     = trim($_GET['from'] ?? '');
$to       = trim($_GET['to'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 15;
$offset   = ($page - 1) * $perPage;

$where = "WHERE 1=1";
if ($q !== '') {
    $s = mysqli_real_escape_string($conn, $q);
    $where .= " AND (o.nama LIKE '%{$s}%' OR p.product_name LIKE '%{$s}%' OR o.buyer_phone LIKE '%{$s}%')";
}
if ($from !== '') {
    $f = mysqli_real_escape_string($conn, $from);
    $where .= " AND o.order_date >= '{$f} 00:00:00'";
}
if ($to !== '') {
    $t = mysqli_real_escape_string($conn, $to);
    $where .= " AND o.order_date <= '{$t} 23:59:59'";
}

/* export CSV (same filters, no limit) */
if (isset($_GET['export']) && $_GET['export'] == '1') {
    $sqlExport = "SELECT o.order_id, o.order_date, o.nama, o.buyer_phone, o.buyer_email, o.alamat, o.jumlah, o.harga, o.order_status, o.pembayaran, p.product_name
        FROM tb_order o
        LEFT JOIN tb_product p ON o.product_id = p.product_id
        {$where}
        ORDER BY o.order_date DESC";
    $resExp = mysqli_query($conn, $sqlExport);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=data_pembelian.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Order ID','Tanggal','Nama','Email','Produk','Jumlah','Harga','Total','No. HP','Alamat','Pembayaran','Status']);
    while($r = mysqli_fetch_assoc($resExp)){
        fputcsv($out, [
            $r['order_id'],
            $r['order_date'],
            $r['nama'],
            $r['buyer_email'] ?? '-',
            $r['product_name'] ?? '-',
            (int)$r['jumlah'],
            (int)$r['harga'],
            ((int)$r['jumlah']) * ((int)$r['harga']),
            $r['buyer_phone'],
            $r['alamat'],
            $r['pembayaran'],
            $r['order_status'] ?? 'pending'
        ]);
    }
    fclose($out);
    exit;
}

/* count total */
$countQ = mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_order o LEFT JOIN tb_product p ON o.product_id = p.product_id {$where}");
$total = 0;
if ($countQ && $r = mysqli_fetch_assoc($countQ)) $total = (int)$r['total'];
$pages = max(1, ceil($total / $perPage));

$sql = "SELECT o.order_id, o.order_date, o.nama, o.buyer_phone, o.buyer_email, o.alamat, o.jumlah, o.harga, o.pembayaran, o.order_status,
               p.product_name
        FROM tb_order o
        LEFT JOIN tb_product p ON o.product_id = p.product_id
        {$where}
        ORDER BY o.order_date DESC
        LIMIT {$offset}, {$perPage}";
$orders = mysqli_query($conn, $sql);

/* compute total revenue for filtered set (without limit) */
$sumQ = mysqli_query($conn, "SELECT SUM(o.harga * o.jumlah) AS total_rev FROM tb_order o LEFT JOIN tb_product p ON o.product_id = p.product_id {$where}");
$total_rev = 0;
if ($sumQ && $rs = mysqli_fetch_assoc($sumQ)) $total_rev = (int)$rs['total_rev'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Data Pembelian — iPhone Store</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root{
            --bg: linear-gradient(135deg, #8b8b8b 0%, #cacaca 100%);
            --card: rgba(255, 255, 255, 0.95);
            --accent: #6366f1;
            --accent-hover: #4f46e5;
            --muted: #64748b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --text: #1e293b;
            --shadow: 0 10px 40px rgba(0,0,0,0.1);
            --border-radius: 16px;
        }
        *{box-sizing:border-box}
        body{
            font-family:'Quicksand',system-ui,Arial;
            margin:0;
            background: var(--bg);
            background-attachment: fixed;
            color: var(--text);
            min-height: 100vh;
        }
        header{
            background: rgba(0,0,0,0.8);
            backdrop-filter: blur(10px);
            padding:20px 0;
            color:#fff;
            box-shadow: var(--shadow);
        }
        .container{max-width:1200px;margin:40px auto;padding:24px}
        .card{
            background: var(--card);
            backdrop-filter: blur(20px);
            padding:24px;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.2);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .card:hover{
            transform: translateY(-5px);
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }
        h1{margin:0 0 8px 0;font-size:28px;font-weight:700}
        .toolbar{
            display:flex;
            gap:12px;
            align-items:center;
            margin-bottom:16px;
            flex-wrap:wrap;
            background: rgba(255,255,255,0.1);
            padding:16px;
            border-radius: var(--border-radius);
        }
        .input, .btn, .select {
            padding:12px 16px;
            border-radius:12px;
            border:1px solid rgba(255,255,255,0.2);
            font-size:15px;
            transition: all 0.3s ease;
        }
        .input{
            min-width:240px;
            background: rgba(255,255,255,0.9);
            color: var(--text);
        }
        .input:focus{
            outline:none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(99,102,241,0.2);
            background: #fff;
        }
        .btn{
            background: var(--accent);
            color:#fff;
            border:none;
            cursor:pointer;
            font-weight:600;
        }
        .btn:hover{
            background: var(--accent-hover);
            transform: translateY(-2px);
        }
        .btn.ghost{
            background: rgba(255,255,255,0.1);
            color:#fff;
            border:1px solid rgba(255,255,255,0.3);
        }
        .btn.ghost:hover{
            background: rgba(255,255,255,0.2);
            color:#fff;
        }
        table{
            width:100%;
            border-collapse:collapse;
            margin-top:16px;
            background: #fff;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
        }
        th,td{
            padding:14px;
            border-bottom:1px solid #f1f5f9;
            text-align:left;
            font-size:14px;
        }
        th{
            background: linear-gradient(135deg, #f8fafc, #e2e8f0);
            font-weight:700;
            color: var(--text);
        }
        tr:hover{
            background: rgba(99,102,241,0.05);
            transition: background 0.2s ease;
        }
        .muted{color:var(--muted)}
        .actions button{
            background: rgba(99,102,241,0.1);
            border:none;
            color: var(--accent);
            cursor:pointer;
            font-weight:600;
            padding:8px 12px;
            border-radius:8px;
            transition: all 0.2s ease;
        }
        .actions button:hover{
            background: var(--accent);
            color:#fff;
            transform: scale(1.05);
        }
        .empty{
            padding:60px;
            text-align:center;
            color:var(--muted);
            font-size:18px;
        }
        .summary{
            display:flex;
            gap:16px;
            align-items:center;
            margin-left:auto;
            flex-wrap:wrap;
        }
        .summary .chip{
            background: linear-gradient(135deg, #10b981, #059669);
            color:#fff;
            padding:10px 16px;
            border-radius:20px;
            font-weight:700;
            box-shadow: 0 4px 12px rgba(16,185,129,0.3);
        }
        .pagination{
            display:flex;
            gap:8px;
            justify-content:center;
            margin-top:20px;
        }
        .page{
            padding:10px 14px;
            border-radius:10px;
            background: var(--card);
            border:1px solid rgba(255,255,255,0.3);
            text-decoration:none;
            color: var(--text);
            transition: all 0.3s ease;
        }
        .page:hover{
            background: var(--accent);
            color:#fff;
            transform: translateY(-2px);
        }
        .page.active{
            background: var(--accent);
            color:#fff;
            border-color: var(--accent);
        }
        /* modal */
        .modal{
            position:fixed;
            inset:0;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(5px);
            display:none;
            align-items:center;
            justify-content:center;
            z-index:60;
        }
        .modal .inner{
            background: var(--card);
            backdrop-filter: blur(20px);
            padding:24px;
            border-radius: var(--border-radius);
            max-width:800px;
            width:95%;
            box-shadow: var(--shadow);
            border: 1px solid rgba(255,255,255,0.2);
            animation: fadeIn 0.4s ease;
        }
        @keyframes fadeIn{
            from{opacity:0;transform:scale(0.9)}
            to{opacity:1;transform:scale(1)}
        }
        .close{
            float:right;
            background: var(--danger);
            border:0;
            font-weight:700;
            cursor:pointer;
            padding:8px 12px;
            border-radius:8px;
            color:#fff;
            transition: background 0.2s;
        }
        .close:hover{background: #dc2626;}
        .status-badge{
            padding:8px 14px;
            border-radius:20px;
            font-weight:700;
            font-size:13px;
        }
        .s-pending{background: linear-gradient(135deg, #fef3c7, #fde68a);color:#92400e}
        .s-kirim{background: linear-gradient(135deg, #bfdbfe, #93c5fd);color:#1e3a8a}
        .s-selesai{background: linear-gradient(135deg, #d1fae5, #a7f3d0);color:#065f46}
        .s-batal{background: linear-gradient(135deg, #fee2e2, #fecaca);color:#7f1d1d}
        @media(max-width:768px){
            .toolbar{flex-direction:column;align-items:stretch}
            table th:nth-child(4), table td:nth-child(4){display:none}
            .summary{justify-content:center;margin:16px 0}
        }
    </style>
</head>
<body>
	<!-- header -->
	<header>
		<div class="container header-inner" style="display:flex;justify-content:space-between;align-items:center;padding:0 5%">
			<h1><a href="dashboard.php" style="color:#fff;text-decoration:none;font-size:28px;text-shadow:2px 2px 4px rgba(0,0,0,0.5)">iPhone Store</a></h1>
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
    <div class="card" role="region" aria-label="Data Pembelian">
        <div style="display:flex;align-items:center;gap:12px">
            <div>
                <h1>📊 Data Pembelian</h1>
                <div class="muted">Daftar pesanan masuk — terlihat otomatis saat pembeli menyelesaikan checkout.</div>
            </div>
            <div class="summary" style="margin-left:auto">
                <div class="chip">📦 Total Pesanan: <?php echo $total; ?></div>
                <div class="chip">💰 Pendapatan: Rp <?php echo number_format($total_rev); ?></div>
            </div>
        </div>

        <form method="GET" class="toolbar" style="margin-top:12px">
            <input class="input" type="text" name="q" placeholder="Cari nama, produk, atau telepon..." value="<?php echo esc($q); ?>">
            <input class="input" type="date" name="from" value="<?php echo esc($from); ?>">
            <input class="input" type="date" name="to" value="<?php echo esc($to); ?>">
            <button class="btn" type="submit">Filter</button>
            <a class="btn ghost" href="data-pembelian.php">Reset</a>
            <a class="btn ghost" style="margin-left:auto" href="data-pembelian.php?export=1<?php echo ($q||$from||$to)? '&q='.urlencode($q):''; echo $from? '&from='.urlencode($from):''; echo $to? '&to='.urlencode($to):''; ?>">Export CSV</a>
            <!-- Delete All (filtered) -->
            <button type="button" class="btn" style="margin-left:8px;background:#ef4444;border:none" onclick="confirmDeleteAll()">Hapus Semua</button>
        </form>

        <!-- hidden form to submit delete_all POST (keeps filters) -->
        <form id="deleteAllForm" method="POST" style="display:none">
            <input type="hidden" name="delete_all" value="1">
            <input type="hidden" name="q" value="<?php echo esc($q); ?>">
            <input type="hidden" name="from" value="<?php echo esc($from); ?>">
            <input type="hidden" name="to" value="<?php echo esc($to); ?>">        </form>

        <?php if (isset($_GET['deleted']) && $_GET['deleted'] == '1'): ?>
            <div style="margin-top:12px;padding:12px;border-radius:8px;background:linear-gradient(90deg,#ecfdf5,#d1fae5);border:1px solid #34d399;color:#065f46;font-weight:700">Semua pesanan pada filter berhasil dihapus.</div>
        <?php endif; ?>
        <?php if ($orders && mysqli_num_rows($orders) > 0): ?>
        <table aria-label="Tabel pesanan">
            <thead>
                <tr>
                    <th style="width:48px">#</th>
                    <th>Tanggal</th>
                    <th>Nama / Kontak</th>
                    <th>Produk</th>
                    <th style="width:90px">Jumlah</th>
                    <th>Harga</th>
                    <th>Total</th>
                    <th>Metode Bayar</th>
                    <th>Status</th>
                    <th style="width:160px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = $offset + 1; while($r = mysqli_fetch_assoc($orders)): 
                    $status = $r['order_status'] ?? 'pending';
                    $badgeClass = 's-pending';
                    if (strtolower($status) === 'kirim') $badgeClass = 's-kirim';
                    if (strtolower($status) === 'selesai') $badgeClass = 's-selesai';
                    if (strtolower($status) === 'batal') $badgeClass = 's-batal';
                ?>
                <tr>
                    <td><?php echo $no++; ?></td>
                    <td><?php echo esc(date('d-m-Y H:i', strtotime($r['order_date']))); ?></td>
                    <td>
                        <div style="font-weight:700"><?php echo esc($r['nama']); ?></div>
                        <div class="muted"><?php echo esc($r['buyer_phone']); ?><?php if(!empty($r['buyer_email'])): ?> • <?php echo esc($r['buyer_email']); ?><?php endif; ?></div>
                    </td>
                    <td>
                        <div style="font-weight:700"><?php echo esc($r['product_name'] ?? '-'); ?></div>
                        <div class="muted" style="max-width:240px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo nl2br(esc(mb_strimwidth($r['alamat'] ?? '',0,80,'...'))); ?></div>
                    </td>
                    <td><?php echo (int)$r['jumlah']; ?></td>
                    <td>Rp <?php echo number_format((int)$r['harga']); ?></td>
                    <td>Rp <?php echo number_format(((int)$r['harga']) * ((int)$r['jumlah'])); ?></td>
                    <td><?php echo esc($r['pembayaran']); ?></td>
                    <td><span class="status-badge <?php echo $badgeClass; ?>"><?php echo esc(ucfirst($status)); ?></span></td>
                    <td class="actions">
                        <button type="button" onclick="showDetail(<?php echo htmlspecialchars(json_encode($r), ENT_QUOTES, 'UTF-8'); ?>)" title="Lihat detail">👁️ Lihat</button>

                        <form method="POST" style="display:inline">
                            <input type="hidden" name="order_id" value="<?php echo (int)$r['order_id']; ?>">
                            <select name="update_status" onchange="this.form.submit()" style="padding:6px;border-radius:6px;border:1px solid #e6e9ef">
                                <option value="">🔄 Ubah status...</option>
                                <option value="Pending">⏳ Pending</option>
                                <option value="Kirim">🚚 Kirim</option>
                                <option value="Selesai">✅ Selesai</option>
                                <option value="Batal">❌ Batal</option>
                            </select>
                        </form>

                        <form method="POST" style="display:inline" onsubmit="return confirm('Hapus pesanan ini?');">
                            <input type="hidden" name="delete_id" value="<?php echo (int)$r['order_id']; ?>">
                            <button type="submit" style="color:#ef4444">🗑️ Hapus</button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="pagination" role="navigation" aria-label="Pagination" style="margin-top:12px">
            <?php for($i=1;$i<=$pages;$i++):
                $qstr = $_GET; $qstr['page'] = $i; $link = strtok($_SERVER["REQUEST_URI"],'?') . '?' . http_build_query($qstr);
            ?>
                <a class="page <?php echo $i === $page ? 'active':''; ?>" href="<?php echo esc($link); ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>

        <?php else: ?>
            <div class="empty">Belum ada data pembelian pada filter ini.</div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal detail -->
<div class="modal" id="modal" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="inner" role="document">
        <button class="close" onclick="closeModal()">✕</button>
        <h3 id="m_title">Detail Pesanan</h3>
        <div id="m_body" style="margin-top:8px"></div>
    </div>
</div>

<script>
function showDetail(data){
    var obj = data;
    var html = '';
    html += '<table style="width:100%;border-collapse:collapse">';
    html += '<tr><td style="padding:8px;border-bottom:1px solid #f1f5f9;width:150px"><strong>Order ID</strong></td><td style="padding:8px;border-bottom:1px solid #f1f5f9">' + escapeHtml(obj.order_id) + '</td></tr>';
    html += '<tr><td style="padding:8px;border-bottom:1px solid #f1f5f9"><strong>Tanggal</strong></td><td style="padding:8px;border-bottom:1px solid #f1f5f9">' + escapeHtml(obj.order_date) + '</td></tr>';
    html += '<tr><td style="padding:8px;border-bottom:1px solid #f1f5f9"><strong>Nama</strong></td><td style="padding:8px;border-bottom:1px solid #f1f5f9">' + escapeHtml(obj.nama) + '</td></tr>';
    html += '<tr><td style="padding:8px;border-bottom:1px solid #f1f5f9"><strong>No. HP</strong></td><td style="padding:8px;border-bottom:1px solid #f1f5f9">' + escapeHtml(obj.buyer_phone) + '</td></tr>';
    if (obj.buyer_email) html += '<tr><td style="padding:8px;border-bottom:1px solid #f1f5f9"><strong>Email</strong></td><td style="padding:8px;border-bottom:1px solid #f1f5f9">' + escapeHtml(obj.buyer_email) + '</td></tr>';
    html += '<tr><td style="padding:8px;border-bottom:1px solid #f1f5f9"><strong>Produk</strong></td><td style="padding:8px;border-bottom:1px solid #f1f5f9">' + escapeHtml(obj.product_name || '-') + '</td></tr>';
    html += '<tr><td style="padding:8px;border-bottom:1px solid #f1f5f9"><strong>Jumlah</strong></td><td style="padding:8px;border-bottom:1px solid #f1f5f9">' + escapeHtml(obj.jumlah) + '</td></tr>';
    html += '<tr><td style="padding:8px;border-bottom:1px solid #f1f5f9"><strong>Harga</strong></td><td style="padding:8px;border-bottom:1px solid #f1f5f9">Rp ' + numberWithCommas(obj.harga) + '</td></tr>';
    html += '<tr><td style="padding:8px;border-bottom:1px solid #f1f5f9"><strong>Total</strong></td><td style="padding:8px;border-bottom:1px solid #f1f5f9">Rp ' + numberWithCommas(obj.harga * obj.jumlah) + '</td></tr>';
    html += '<tr><td style="padding:8px;vertical-align:top"><strong>Alamat</strong></td><td style="padding:8px;white-space:pre-wrap">' + escapeHtml(obj.alamat || '') + '</td></tr>';
    html += '<tr><td style="padding:8px"><strong>Pembayaran</strong></td><td style="padding:8px">' + escapeHtml(obj.pembayaran || '-') + '</td></tr>';
    html += '<tr><td style="padding:8px"><strong>Status</strong></td><td style="padding:8px">' + escapeHtml(obj.order_status || 'pending') + '</td></tr>';
    html += '</table>';

    document.getElementById('m_body').innerHTML = html;
    var modal = document.getElementById('modal');
    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden','false');
}

function closeModal(){
    var modal = document.getElementById('modal');
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden','true');
}

function numberWithCommas(x){ return (x||0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, "."); }
function escapeHtml(s){ return String(s||'').replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }

function confirmDeleteAll(){
    if (!confirm('Anda yakin ingin menghapus semua pesanan yang sesuai filter saat ini? Tindakan ini tidak dapat dibatalkan.')) return;
    document.getElementById('deleteAllForm').submit();
}
</script>
</body>
</html>