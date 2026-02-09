<?php
session_start();
include 'db.php';
error_reporting(0);

function esc($v){ return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }

// Accept q = phone / email / order id
$q_raw = trim($_GET['q'] ?? '');
$q = mysqli_real_escape_string($conn, $q_raw);
$filter_status = trim($_GET['status'] ?? '');

$where = "1=1";
if ($q_raw !== '') {
    if (ctype_digit($q_raw)) {
        $where = "(o.order_id = " . (int)$q_raw . " OR o.buyer_phone LIKE '%{$q}%')";
    } else {
        $where = "(o.buyer_phone LIKE '%{$q}%' OR o.buyer_email LIKE '%{$q}%' OR p.product_name LIKE '%{$q}%')";
    }
}

if ($filter_status !== '') {
    $status_safe = mysqli_real_escape_string($conn, $filter_status);
    $where .= " AND LOWER(o.order_status) = '{$status_safe}'";
}

$sql = "SELECT o.order_id, o.order_date, o.nama, o.buyer_phone, o.buyer_email, o.alamat, o.jumlah, o.harga, o.pembayaran, o.order_status, p.product_name, p.product_image
        FROM tb_order o
        LEFT JOIN tb_product p ON o.product_id = p.product_id
        WHERE {$where}
        ORDER BY o.order_date DESC
        LIMIT 200";
$res = mysqli_query($conn, $sql);

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN LOWER(order_status) = 'pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN LOWER(order_status) = 'kirim' THEN 1 ELSE 0 END) as kirim_count,
    SUM(CASE WHEN LOWER(order_status) = 'selesai' THEN 1 ELSE 0 END) as selesai_count,
    SUM(CASE WHEN LOWER(order_status) = 'batal' THEN 1 ELSE 0 END) as batal_count
FROM tb_order";
$stats_res = mysqli_query($conn, $stats_sql);
$stats = mysqli_fetch_assoc($stats_res);
// Provide a simple AJAX endpoint to fetch latest stats (no extra file needed)
if (isset($_GET['ajax_stats'])) {
  header('Content-Type: application/json');
  // Build filters for stats based on GET params
  $q_ajax = trim($_GET['q'] ?? '');
  $status_ajax = trim($_GET['status'] ?? '');
  $where_stats = "1=1";
  if ($q_ajax !== '') {
    if (ctype_digit($q_ajax)) {
      $where_stats = "(order_id = " . (int)$q_ajax . " OR buyer_phone LIKE '%" . mysqli_real_escape_string($conn, $q_ajax) . "%')";
    } else {
      $where_stats = "(buyer_phone LIKE '%" . mysqli_real_escape_string($conn, $q_ajax) . "%' OR buyer_email LIKE '%" . mysqli_real_escape_string($conn, $q_ajax) . "%' OR product_name LIKE '%" . mysqli_real_escape_string($conn, $q_ajax) . "%')";
    }
  }
  if ($status_ajax !== '') {
    $status_safe_ajax = mysqli_real_escape_string($conn, $status_ajax);
    $where_stats .= " AND LOWER(order_status) = '{$status_safe_ajax}'";
  }
  $stats_sql_ajax = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN LOWER(order_status) = 'pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN LOWER(order_status) = 'kirim' THEN 1 ELSE 0 END) as kirim_count,
    SUM(CASE WHEN LOWER(order_status) = 'selesai' THEN 1 ELSE 0 END) as selesai_count,
    SUM(CASE WHEN LOWER(order_status) = 'batal' THEN 1 ELSE 0 END) as batal_count
  FROM tb_order o
  LEFT JOIN tb_product p ON o.product_id = p.product_id
  WHERE {$where_stats}";
  $stats_res_ajax = mysqli_query($conn, $stats_sql_ajax);
  $stats_ajax = mysqli_fetch_assoc($stats_res_ajax);
  echo json_encode([
    'total' => (int)($stats_ajax['total'] ?? 0),
    'pending' => (int)($stats_ajax['pending_count'] ?? 0),
    'kirim' => (int)($stats_ajax['kirim_count'] ?? 0),
    'selesai' => (int)($stats_ajax['selesai_count'] ?? 0),
    'batal' => (int)($stats_ajax['batal_count'] ?? 0),
  ]);
  exit;
}

// AJAX endpoint for orders data
if (isset($_GET['ajax_orders'])) {
  header('Content-Type: application/json');
  $res = mysqli_query($conn, $sql);
  $orders = [];
  while($r = mysqli_fetch_assoc($res)) {
    $status = strtolower($r['order_status'] ?? 'pending');
    $badge = ($status === 'pending') ? 'pending' : (($status === 'kirim') ? 'kirim' : (($status === 'selesai') ? 'selesai' : 'batal'));
    $total = (int)$r['harga'] * (int)$r['jumlah'];
    $orders[] = [
      'id' => $r['order_id'],
      'date' => date('d M Y', strtotime($r['order_date'])),
      'product' => esc($r['product_name'] ?? '-'),
      'qty' => (int)$r['jumlah'],
      'total' => $total,
      'status' => $status,
      'badge' => $badge,
      'nama' => esc($r['nama']),
      'phone' => esc($r['buyer_phone']),
      'email' => esc($r['buyer_email']),
      'alamat' => esc($r['alamat']),
      'pembayaran' => esc($r['pembayaran']),
      'harga' => (int)$r['harga']
    ];
  }
  echo json_encode($orders);
  exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Riwayat Pesanan</title>
<link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:'Quicksand',Arial; background:#f5f7fa; color:#333; line-height:1.5; }
.container { max-width:1200px; margin:0 auto; padding:20px; }

h1 { font-size:26px; margin-bottom:24px; color:#111; font-weight:700; }

.search-bar { 
  display:flex; 
  gap:10px; 
  margin-bottom:24px;
  flex-wrap:wrap;
}
.search-bar input { 
  flex:1; 
  min-width:250px;
  padding:12px 16px; 
  border:2px solid #ddd; 
  border-radius:8px; 
  font-size:14px;
}
.search-bar input:focus { outline:none; border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,0.1); }
.search-bar button { 
  padding:12px 24px; 
  background:#2563eb; 
  color:white; 
  border:none; 
  border-radius:8px; 
  cursor:pointer; 
  font-weight:600;
  font-size:14px;
  transition:all 0.3s;
}
.search-bar button:hover { background:#1d4ed8; }

/* Stats Container */
.stats { 
  display:grid; 
  grid-template-columns:repeat(auto-fit, minmax(160px, 1fr));
  gap:16px; 
  margin-bottom:28px;
}
.stat-box { 
  background:white; 
  padding:20px; 
  border-radius:10px;
  text-align:center;
  cursor:pointer;
  transition:all 0.3s;
  border:2px solid transparent;
  box-shadow:0 2px 8px rgba(0,0,0,0.08);
  text-decoration:none;
  color:inherit;
}
.stat-box:hover { 
  transform:translateY(-4px);
  box-shadow:0 8px 16px rgba(0,0,0,0.12);
}
.stat-box.all {
  background:linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color:white;
  border-color:transparent;
}
.stat-box.pending { border-color:#ef4444; }
.stat-box.kirim { border-color:#f59e0b; }
.stat-box.selesai { border-color:#10b981; }
.stat-box.batal { border-color:#dc2626; }
.stat-num { font-size:32px; font-weight:700; margin-bottom:8px; }
.stat-label { font-size:13px; opacity:0.8; }

/* highlight when updated */
.stat-num.updated { background: rgba(37,99,235,0.08); transform: scale(1.06); border-radius:6px; padding:4px 8px; transition:transform .25s ease, background .4s ease; }

/* Orders Table */
.orders-table { 
  background:white;
  border-radius:10px;
  overflow:hidden;
  box-shadow:0 2px 8px rgba(0,0,0,0.08);
}
.orders-table table { 
  width:100%; 
  border-collapse:collapse;
}
.orders-table th { 
  background:#f8f9fa;
  padding:16px;
  text-align:left;
  font-weight:600;
  font-size:13px;
  border-bottom:2px solid #e5e7eb;
  color:#666;
}
.orders-table td { 
  padding:16px;
  border-bottom:1px solid #eee;
  font-size:13px;
}
.orders-table tr:hover { background:#f9fafb; }

.order-id { 
  font-weight:700;
  color:#2563eb;
}
.order-product { 
  max-width:200px;
  font-weight:500;
}
.order-date { color:#666; }
.order-total { 
  font-weight:700;
  color:#2563eb;
  font-size:15px;
}

.badge { 
  display:inline-block;
  padding:6px 12px;
  border-radius:20px;
  font-size:12px;
  font-weight:600;
}
.badge-pending { background:#fee2e2; color:#991b1b; }
.badge-kirim { background:#fef3c7; color:#92400e; }
.badge-selesai { background:#d1fae5; color:#065f46; }
.badge-batal { background:#fecaca; color:#7f1d1d; }

.btn-detail { 
  padding:8px 14px;
  background:#2563eb;
  color:white;
  border:none;
  border-radius:6px;
  cursor:pointer;
  font-size:12px;
  font-weight:600;
  transition:all 0.3s;
}
.btn-detail:hover { background:#1d4ed8; }

.empty-msg { 
  text-align:center;
  padding:50px 20px;
  background:white;
  border-radius:10px;
  color:#999;
}

/* Modal */
.modal { 
  display:none;
  position:fixed;
  top:0;
  left:0;
  right:0;
  bottom:0;
  background:rgba(0,0,0,0.5);
  z-index:999;
  align-items:center;
  justify-content:center;
  padding:20px;
}
.modal.show { display:flex; }
.modal-box { 
  background:white;
  padding:28px;
  border-radius:12px;
  max-width:600px;
  width:100%;
  max-height:80vh;
  overflow-y:auto;
  position:relative;
}
.modal-close { 
  position:absolute;
  top:12px;
  right:14px;
  background:none;
  border:none;
  font-size:24px;
  cursor:pointer;
  color:#999;
}

.detail-item { 
  display:grid;
  grid-template-columns:140px 1fr;
  gap:16px;
  margin-bottom:16px;
  padding-bottom:12px;
  border-bottom:1px solid #eee;
}
.detail-item:last-child { border-bottom:none; }
.detail-label { 
  font-weight:600;
  color:#666;
}
.detail-value { 
  color:#111;
  font-weight:500;
}

@media (max-width:768px) {
  .search-bar { flex-direction:column; }
  .search-bar input { min-width:100%; }
  .stats { grid-template-columns:repeat(2, 1fr); }
  .orders-table { overflow-x:auto; }
  .orders-table table { font-size:12px; }
  .orders-table th, .orders-table td { padding:12px; }
}

@media (max-width:480px) {
  .container { padding:12px; }
  h1 { font-size:20px; }
  .stats { grid-template-columns:1fr; }
  .orders-table th, .orders-table td { padding:10px 8px; }
  .order-product { max-width:100px; }
}
</style>
</head>
<body>
<div class="container">
  <h1>📦 Riwayat Pesanan Saya</h1>
  
  <form method="GET" class="search-bar">
    <input type="text" name="q" placeholder="Cari nomor pesanan, telepon, atau email..." value="<?php echo esc($q_raw); ?>">
    <button type="submit">🔍 Cari</button>
  </form>

  <!-- Stats -->
  <div class="stats">
    <a href="riwayat-pesanan.php" class="stat-box all">
      <div id="stat_total" class="stat-num"><?php echo $stats['total'] ?? 0; ?></div>
      <div class="stat-label">Total Pesanan</div>
    </a>
    <a href="?status=pending" class="stat-box pending">
      <div id="stat_pending" class="stat-num"><?php echo $stats['pending_count'] ?? 0; ?></div>
      <div class="stat-label">⏳ Pending</div>
    </a>
    <a href="?status=kirim" class="stat-box kirim">
      <div id="stat_kirim" class="stat-num"><?php echo $stats['kirim_count'] ?? 0; ?></div>
      <div class="stat-label">🚚 Kirim</div>
    </a>
    <a href="?status=selesai" class="stat-box selesai">
      <div id="stat_selesai" class="stat-num"><?php echo $stats['selesai_count'] ?? 0; ?></div>
      <div class="stat-label">✅ Selesai</div>
    </a>
    <a href="?status=batal" class="stat-box batal">
      <div id="stat_batal" class="stat-num"><?php echo $stats['batal_count'] ?? 0; ?></div>
      <div class="stat-label">❌ Batal</div>
    </a>
  </div>

  <!-- Orders Table -->
  <?php if ($res && mysqli_num_rows($res) > 0): ?>
  <div class="orders-table">
    <table>
      <thead>
        <tr>
          <th>No. Pesanan</th>
          <th>Produk</th>
          <th>Tanggal</th>
          <th>Qty</th>
          <th>Total</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php while($r = mysqli_fetch_assoc($res)): ?>
        <?php
          $status = strtolower($r['order_status'] ?? 'pending');
          $badge = ($status === 'pending') ? 'pending' : (($status === 'kirim') ? 'kirim' : (($status === 'selesai') ? 'selesai' : 'batal'));
          $total = (int)$r['harga'] * (int)$r['jumlah'];
        ?>
        <tr>
          <td class="order-id">#<?php echo $r['order_id']; ?></td>
          <td class="order-product"><?php echo esc($r['product_name'] ?? '-'); ?></td>
          <td class="order-date"><?php echo date('d M Y', strtotime($r['order_date'])); ?></td>
          <td><?php echo (int)$r['jumlah']; ?></td>
          <td class="order-total">Rp <?php echo number_format($total, 0, ',', '.'); ?></td>
          <td><span class="badge badge-<?php echo $badge; ?>"><?php echo ucfirst($status); ?></span></td>
          <td><button class="btn-detail" onclick="showDetail(<?php echo (int)$r['order_id']; ?>, '<?php echo esc(addslashes($r['product_name'])); ?>', '<?php echo esc($r['nama']); ?>', '<?php echo esc($r['buyer_phone']); ?>', '<?php echo esc($r['buyer_email']); ?>', '<?php echo esc($r['alamat']); ?>', '<?php echo esc($r['pembayaran']); ?>', <?php echo (int)$r['harga']; ?>, <?php echo (int)$r['jumlah']; ?>)">Lihat</button></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <div class="empty-msg">
    <p style="font-size:16px; margin-bottom:8px;">📦 Belum Ada Pesanan</p>
    <p>Masukkan nomor pesanan atau nomor telepon untuk mencari</p>
  </div>
  <?php endif; ?>
</div>

<!-- Detail Modal -->
<div id="modal" class="modal">
  <div class="modal-box">
    <button class="modal-close" onclick="closeModal()">✕</button>
    <div id="modalContent"></div>
  </div>
</div>

<script>
function showDetail(id, product, name, phone, email, address, payment, price, qty) {
  const total = price * qty;
  const html = `
    <h2 style="margin-bottom:20px; color:#111;">Detail Pesanan #${id}</h2>
    <div class="detail-item">
      <span class="detail-label">Produk</span>
      <span class="detail-value">${product}</span>
    </div>
    <div class="detail-item">
      <span class="detail-label">Nama Pembeli</span>
      <span class="detail-value">${name}</span>
    </div>
    <div class="detail-item">
      <span class="detail-label">Telepon</span>
      <span class="detail-value">${phone}</span>
    </div>
    <div class="detail-item">
      <span class="detail-label">Email</span>
      <span class="detail-value">${email}</span>
    </div>
    <div class="detail-item">
      <span class="detail-label">Alamat</span>
      <span class="detail-value">${address}</span>
    </div>
    <div class="detail-item">
      <span class="detail-label">Metode Bayar</span>
      <span class="detail-value">${payment}</span>
    </div>
    <div class="detail-item">
      <span class="detail-label">Harga Unit</span>
      <span class="detail-value">Rp ${price.toLocaleString('id-ID')}</span>
    </div>
    <div class="detail-item">
      <span class="detail-label">Jumlah</span>
      <span class="detail-value">${qty} pcs</span>
    </div>
    <div class="detail-item">
      <span class="detail-label">Total</span>
      <span class="detail-value" style="font-size:18px; color:#2563eb;">Rp ${total.toLocaleString('id-ID')}</span>
    </div>
  `;
  document.getElementById('modalContent').innerHTML = html;
  document.getElementById('modal').classList.add('show');
}

function closeModal() {
  document.getElementById('modal').classList.remove('show');
}

document.getElementById('modal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});

// Poll backend for updated stats every 5 seconds and update counters
(function pollStats(){
  const url = 'riwayat-pesanan.php?ajax_stats=1' + (<?php echo json_encode(!empty($q_raw)); ?> ? '&q=<?php echo urlencode($q_raw); ?>' : '');
  function update(){
    fetch(url).then(r => r.json()).then(data => {
      if (!data) return;
      // previous values stored to detect changes
      window._prevStats = window._prevStats || {};
      const prev = window._prevStats;
      const apply = (id, v) => {
        const el = document.getElementById(id);
        if (!el) return;
        if ((prev[id] || 0) !== v) {
          el.textContent = v || 0;
          el.classList.add('updated');
          setTimeout(()=> el.classList.remove('updated'), 900);
        } else {
          el.textContent = v || 0;
        }
        prev[id] = v || 0;
      };
      apply('stat_total', data.total);
      apply('stat_pending', data.pending);
      apply('stat_kirim', data.kirim);
      apply('stat_selesai', data.selesai);
      apply('stat_batal', data.batal);
    }).catch(()=>{});
  }
  update();
  setInterval(update, 5000);
})();

// Poll backend for updated orders every 5 seconds and update table
(function pollOrders(){
  const url = 'riwayat-pesanan.php?ajax_orders=1' + (<?php echo json_encode(!empty($q_raw)); ?> ? '&q=<?php echo urlencode($q_raw); ?>' : '');
  function update(){
    fetch(url).then(r => r.json()).then(data => {
      if (!data || !Array.isArray(data)) return;
      const tbody = document.querySelector('.orders-table tbody');
      if (!tbody) return;
      // Store previous data to detect changes
      window._prevOrders = window._prevOrders || [];
      const prev = window._prevOrders;
      // Check if data changed
      const dataStr = JSON.stringify(data);
      const prevStr = JSON.stringify(prev);
      if (dataStr === prevStr) return; // No change, skip update
      // Rebuild tbody
      let html = '';
      data.forEach(order => {
        html += `
          <tr>
            <td class="order-id">#${order.id}</td>
            <td class="order-product">${order.product}</td>
            <td class="order-date">${order.date}</td>
            <td>${order.qty}</td>
            <td class="order-total">Rp ${order.total.toLocaleString('id-ID')}</td>
            <td><span class="badge badge-${order.badge}">${order.status.charAt(0).toUpperCase() + order.status.slice(1)}</span></td>
            <td><button class="btn-detail" onclick="showDetail(${order.id}, '${order.product.replace(/'/g, "\\'")}', '${order.nama.replace(/'/g, "\\'")}', '${order.phone.replace(/'/g, "\\'")}', '${order.email.replace(/'/g, "\\'")}', '${order.alamat.replace(/'/g, "\\'")}', '${order.pembayaran.replace(/'/g, "\\'")}', ${order.harga}, ${order.qty})">Lihat</button></td>
          </tr>
        `;
      });
      tbody.innerHTML = html;
      window._prevOrders = data;
    }).catch(()=>{});
  }
  update();
  setInterval(update, 5000);
})();
</script>
</body>
</html>
