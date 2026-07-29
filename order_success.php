<?php
$pageTitle = "Order Confirmation";
require_once __DIR__ . '/includes/header.php';

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $stmt = $pdo->prepare("SELECT o.*, u.full_name, u.email 
                           FROM orders o 
                           JOIN users u ON o.user_id = u.id 
                           WHERE o.id = :id");
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch();

    if ($order) {
        $itemsStmt = $pdo->prepare("SELECT oi.*, p.title, p.image_url 
                                    FROM order_items oi 
                                    LEFT JOIN products p ON oi.product_id = p.id 
                                    WHERE oi.order_id = :order_id");
        $itemsStmt->execute([':order_id' => $orderId]);
        $orderItems = $itemsStmt->fetchAll();
    }
} catch (PDOException $e) {
    $order = null;
}

if (!$order) {
    set_flash('danger', 'Order not found.');
    header('Location: index.php');
    exit;
}
?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="glass-panel p-4 p-md-5 text-center mb-4">
      <div class="d-inline-flex align-items-center justify-content-center bg-success text-white rounded-circle mb-3" style="width: 80px; height: 80px;">
        <i class="bi bi-check-lg display-4"></i>
      </div>
      
      <h1 class="fw-bold mb-2">Order Confirmed!</h1>
      <p class="text-muted lead mb-4">Thank you for your order. We've received your request and are preparing your shipment.</p>
      
      <div class="badge bg-primary fs-6 px-4 py-2 rounded-pill mb-4">
        Order Reference: #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?>
      </div>

      <div class="border rounded-4 p-4 text-start bg-white shadow-sm mb-4">
        <h5 class="fw-bold mb-3 border-bottom pb-2">Order Receipt</h5>

        <div class="table-responsive mb-3">
          <table class="table table-sm align-middle">
            <thead>
              <tr class="text-muted">
                <th>Product</th>
                <th class="text-center">Qty</th>
                <th class="text-end">Price</th>
                <th class="text-end">Total</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orderItems as $item): ?>
                <tr>
                  <td>
                    <span class="fw-semibold text-dark"><?php echo htmlspecialchars($item['title'] ?? 'Product Removed'); ?></span>
                  </td>
                  <td class="text-center"><?php echo $item['quantity']; ?></td>
                  <td class="text-end"><?php echo format_price($item['price']); ?></td>
                  <td class="text-end fw-bold"><?php echo format_price($item['price'] * $item['quantity']); ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="3" class="text-end fw-bold pt-3">Grand Total:</td>
                <td class="text-end fw-bold text-primary fs-5 pt-3"><?php echo format_price($order['total_amount']); ?></td>
              </tr>
            </tfoot>
          </table>
        </div>

        <div class="row g-3 small text-muted border-top pt-3">
          <div class="col-md-6">
            <strong class="text-dark d-block mb-1">Status:</strong>
            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill text-capitalize">
              <?php echo htmlspecialchars($order['status']); ?>
            </span>
          </div>
          <div class="col-md-6">
            <strong class="text-dark d-block mb-1">Date:</strong>
            <?php echo date('F j, Y - g:i A', strtotime($order['created_at'])); ?>
          </div>
          <div class="col-12 mt-2">
            <strong class="text-dark d-block mb-1">Shipping Address:</strong>
            <div class="bg-light p-3 rounded-3 text-dark font-monospace small">
              <?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?>
            </div>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-center gap-3">
        <a href="index.php" class="btn btn-primary-custom px-4">
          <i class="bi bi-shop me-1"></i> Continue Shopping
        </a>
        <button onclick="window.print();" class="btn btn-outline-secondary rounded-pill px-4">
          <i class="bi bi-printer me-1"></i> Print Receipt
        </button>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
