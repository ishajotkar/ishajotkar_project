<?php
// admin/dashboard.php
session_start();
include __DIR__ . '/../config.php';
if (!isset($_SESSION['admin_logged'])) {
    header('Location: login.php');
    exit;
}
?>
<?php include __DIR__ . '/../header.php'; ?>

<?php
// Gather stats (safe simple query)
$totalOrders = 0;
$paid = 0;
$pending = 0;
$revenue = 0.0;

$q = $mysqli->query("
    SELECT 
      COUNT(*) AS total_count,
      SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) AS paid_count,
      SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
      SUM(CASE WHEN payment_status = 'paid' THEN total ELSE 0 END) AS revenue_sum
    FROM orders
");
if ($q) {
    $r = $q->fetch_assoc();
    $totalOrders = (int)($r['total_count'] ?? 0);
    $paid = (int)($r['paid_count'] ?? 0);
    $pending = (int)($r['pending_count'] ?? 0);
    $revenue = (float)($r['revenue_sum'] ?? 0);
}

// Recent orders
$recentOrders = [];
$ro = $mysqli->query("
    SELECT o.id,o.created_at,o.total,o.payment_method,o.payment_status,u.username
    FROM orders o
    LEFT JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC
    LIMIT 10
");
if ($ro) {
    while ($row = $ro->fetch_assoc()) {
        $recentOrders[] = $row;
    }
}
?>

<div class="container my-4">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <div>
      <h1 class="mb-0">Admin Dashboard</h1>
      <div class="text-muted">Welcome, <?php echo htmlspecialchars($_SESSION['admin_user'] ?? 'admin'); ?> | <a href="logout.php">Logout</a></div>
    </div>
    <div>
      <a href="products.php" class="btn btn-outline-primary me-2">Manage Products</a>
      <a href="orders.php" class="btn btn-outline-primary">Orders</a>
    </div>
  </div>

  <!-- Stats row -->
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="card stat-card p-3 h-100">
        <div class="d-flex align-items-center">
          <div class="me-3 fs-2 text-primary"><i class="fa fa-shopping-cart"></i></div>
          <div>
            <div class="text-muted small">Total orders</div>
            <div class="h5 mb-0"><?php echo $totalOrders; ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-6 col-md-3">
      <div class="card stat-card p-3 h-100">
        <div class="d-flex align-items-center">
          <div class="me-3 fs-2 text-warning"><i class="fa fa-clock"></i></div>
          <div>
            <div class="text-muted small">Pending</div>
            <div class="h5 mb-0"><?php echo $pending; ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-6 col-md-3">
      <div class="card stat-card p-3 h-100">
        <div class="d-flex align-items-center">
          <div class="me-3 fs-2 text-success"><i class="fa fa-check-circle"></i></div>
          <div>
            <div class="text-muted small">Paid</div>
            <div class="h5 mb-0"><?php echo $paid; ?></div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-6 col-md-3">
      <div class="card stat-card p-3 h-100">
        <div class="d-flex align-items-center">
          <div class="me-3 fs-2 text-info"><i class="fa fa-rupee-sign"></i></div>
          <div>
            <div class="text-muted small">Revenue</div>
            <div class="h5 mb-0">₹<?php echo number_format($revenue, 2); ?></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Recent orders -->
  <div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
      <strong>Recent orders</strong>
      <div>
        <a href="orders.php" class="btn btn-sm btn-outline-primary">View all orders</a>
      </div>
    </div>

    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>When</th>
              <th>Customer</th>
              <th>Amount</th>
              <th>Method</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($recentOrders)): foreach ($recentOrders as $row): ?>
              <tr>
                <td><?php echo (int)$row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                <td><?php echo htmlspecialchars($row['username'] ?: '—'); ?></td>
                <td>₹<?php echo number_format($row['total'], 2); ?></td>
                <td><?php echo htmlspecialchars($row['payment_method']); ?></td>
                <td>
                  <?php
                    $ps = $row['payment_status'] ?: 'pending';
                    if ($ps === 'paid') {
                        $badge = 'badge bg-success';
                    } elseif ($ps === 'pending') {
                        $badge = 'badge bg-warning text-dark';
                    } else {
                        $badge = 'badge bg-secondary';
                    }
                    echo "<span class=\"$badge\">".htmlspecialchars($ps)."</span>";
                  ?>
                </td>
                <td class="text-end">
                  <a class="btn btn-sm btn-outline-secondary" href="order_view.php?id=<?php echo (int)$row['id']; ?>">View</a>
                  <a class="btn btn-sm btn-danger ms-1" href="delete_order.php?id=<?php echo (int)$row['id']; ?>" onclick="return confirm('Delete order #<?php echo (int)$row['id']; ?>?');">Delete</a>
                </td>
              </tr>
            <?php endforeach; else: ?>
              <tr><td colspan="7" class="text-center py-3">No recent orders found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Quick actions / tips -->
  <div class="row">
    <div class="col-md-4">
      <div class="card p-3 mb-3">
        <h6>Quick actions</h6>
        <a href="testimonials.php" class="btn btn-outline-primary btn-sm mb-2">Manage Testimonials</a><br>
        <a href="jobs.php" class="btn btn-outline-primary btn-sm mb-2">Manage Jobs</a><br>
        <a href="enquiries.php" class="btn btn-outline-primary btn-sm mb-2">Manage Enquiries</a><br>
        <a href="notices.php" class="btn btn-outline-primary btn-sm mb-2">Manage Notices</a><br>
        <a href="banners.php" class="btn btn-outline-primary btn-sm mb-2">Manage Banners</a><br>
      </div>
    </div>

    <div class="col-md-8">
      <div class="card p-3 mb-3">
        <h6>Notes</h6>
        <ul class="mb-0">
          <li>Click <strong>View</strong> to inspect order details and payment proof.</li>
          <li>Use <strong>Orders → View all</strong> for full filtering and export options.</li>
          <li>Delete action requires caution — make sure records are backed up before removing.</li>
        </ul>
      </div>
    </div>
  </div>

</div>

<!-- small inline styles to keep admin tidy (optional) -->
<style>
.stat-card { border: 0; box-shadow: 0 6px 18px rgba(28,40,80,0.06); border-radius: 10px; }
.card { border-radius: 10px; }
.table-hover tbody tr:hover { background: rgba(0,0,0,0.02); }
.badge { font-weight: 600; }
</style>

<?php include __DIR__ . '/../footer.php'; ?>
