<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pageTitle = "Orders Management";

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $orderId   = (int)$_POST['order_id'];
        $newStatus = sanitize_input($_POST['status'] ?? 'pending');

        if (in_array($newStatus, ['pending', 'completed', 'cancelled'])) {
            try {
                $stmt = $pdo->prepare("UPDATE orders SET status = :status WHERE id = :id");
                $stmt->execute([':status' => $newStatus, ':id' => $orderId]);
                set_flash('success', "Order #{$orderId} status updated to '" . ucfirst($newStatus) . "'.");
            } catch (PDOException $e) {
                set_flash('danger', 'Error updating order status.');
            }
        }
    }
}

// Fetch all orders with customer details
try {
    $stmt = $pdo->query("SELECT o.*, u.full_name, u.email 
                         FROM orders o 
                         JOIN users u ON o.user_id = u.id 
                         ORDER BY o.created_at DESC");
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    $orders = [];
    set_flash('danger', 'Error fetching orders.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Orders - NovaStore Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">

  <nav class="navbar navbar-dark bg-dark sticky-top shadow-sm mb-4">
    <div class="container-fluid px-4">
      <a class="navbar-brand fw-bold text-warning" href="index.php">
        <i class="bi bi-shield-lock-fill"></i> NovaStore Admin
      </a>
      <div class="d-flex align-items-center gap-3">
        <a href="index.php" class="btn btn-outline-light btn-sm rounded-pill">
          <i class="bi bi-box-seam me-1"></i> Products Inventory
        </a>
        <a href="../index.php" class="btn btn-outline-info btn-sm rounded-pill">
          <i class="bi bi-shop me-1"></i> Storefront
        </a>
      </div>
    </div>
  </nav>

  <div class="container-fluid px-4 my-4">
    <?php display_flash_messages(); ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <h1 class="h2 fw-bold mb-1">Customer Orders Summary</h1>
        <p class="text-muted small mb-0">Track and update order fulfillment status</p>
      </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-custom align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4">Order ID</th>
                <th>Customer</th>
                <th>Date</th>
                <th>Total Amount</th>
                <th>Status</th>
                <th>Shipping Address</th>
                <th class="text-end pe-4">Update Status</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($orders)): ?>
                <tr>
                  <td colspan="7" class="text-center py-4 text-muted">No orders found.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($orders as $o): ?>
                  <tr>
                    <td class="ps-4 fw-bold">#<?php echo str_pad($o['id'], 6, '0', STR_PAD_LEFT); ?></td>
                    <td>
                      <span class="fw-semibold text-dark d-block"><?php echo htmlspecialchars($o['full_name']); ?></span>
                      <span class="small text-muted"><?php echo htmlspecialchars($o['email']); ?></span>
                    </td>
                    <td class="small text-muted"><?php echo date('M j, Y h:i A', strtotime($o['created_at'])); ?></td>
                    <td class="fw-bold text-primary"><?php echo format_price($o['total_amount']); ?></td>
                    <td>
                      <?php
                        $badgeClass = match($o['status']) {
                          'completed' => 'bg-success-subtle text-success border border-success-subtle',
                          'cancelled' => 'bg-danger-subtle text-danger border border-danger-subtle',
                          default     => 'bg-warning-subtle text-warning border border-warning-subtle'
                        };
                      ?>
                      <span class="badge rounded-pill text-capitalize <?php echo $badgeClass; ?>">
                        <?php echo htmlspecialchars($o['status']); ?>
                      </span>
                    </td>
                    <td class="small text-muted">
                      <div class="text-truncate" style="max-width: 250px;" title="<?php echo htmlspecialchars($o['shipping_address']); ?>">
                        <?php echo htmlspecialchars($o['shipping_address']); ?>
                      </div>
                    </td>
                    <td class="text-end pe-4">
                      <form action="orders.php" method="POST" class="d-inline-flex align-items-center gap-1">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="update_status" value="1">
                        <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                        
                        <select name="status" class="form-select form-select-sm" style="width: 130px;">
                          <option value="pending" <?php echo ($o['status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                          <option value="completed" <?php echo ($o['status'] === 'completed') ? 'selected' : ''; ?>>Completed</option>
                          <option value="cancelled" <?php echo ($o['status'] === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary" title="Save Status">
                          <i class="bi bi-check-lg"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
