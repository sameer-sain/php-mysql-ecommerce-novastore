<?php
$pageTitle = "Your Shopping Cart";
require_once __DIR__ . '/includes/header.php';

$cartItems = [];
$grandTotal = 0.0;

if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $productIds = array_keys($_SESSION['cart']);
    
    if (!empty($productIds)) {
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        
        try {
            $stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                                   FROM products p 
                                   LEFT JOIN categories c ON p.category_id = c.id 
                                   WHERE p.id IN ($placeholders)");
            $stmt->execute($productIds);
            $fetchedProducts = $stmt->fetchAll();

            foreach ($fetchedProducts as $product) {
                $qty = (int)$_SESSION['cart'][$product['id']];
                $subtotal = $product['price'] * $qty;
                $grandTotal += $subtotal;

                $cartItems[] = [
                    'product'  => $product,
                    'quantity' => $qty,
                    'subtotal' => $subtotal
                ];
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Failed to retrieve cart details.');
        }
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <h1 class="h3 fw-bold mb-0">
    <i class="bi bi-cart3 text-primary me-2"></i> Shopping Cart
  </h1>
  <?php if (!empty($cartItems)): ?>
    <form action="cart_action.php" method="POST" onsubmit="return confirm('Are you sure you want to clear your cart?');">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="clear">
      <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill">
        <i class="bi bi-trash me-1"></i> Clear Cart
      </button>
    </form>
  <?php endif; ?>
</div>

<?php if (empty($cartItems)): ?>
  <div class="glass-panel p-5 text-center my-4">
    <i class="bi bi-cart-x text-muted display-1 mb-3"></i>
    <h3 class="fw-bold">Your Cart is Currently Empty</h3>
    <p class="text-muted">Explore our catalog and find something amazing to add!</p>
    <a href="index.php" class="btn btn-primary-custom btn-lg mt-3">
      <i class="bi bi-arrow-left me-2"></i> Continue Shopping
    </a>
  </div>
<?php else: ?>
  <div class="row g-4">
    <!-- Cart Items Table -->
    <div class="col-lg-8">
      <div class="glass-panel p-3 p-md-4">
        <div class="table-responsive">
          <table class="table table-hover table-custom align-middle mb-0">
            <thead>
              <tr>
                <th>Product</th>
                <th class="text-center">Price</th>
                <th class="text-center" style="width: 140px;">Quantity</th>
                <th class="text-end">Subtotal</th>
                <th class="text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($cartItems as $item): ?>
                <?php $p = $item['product']; ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-3">
                      <img src="<?php echo htmlspecialchars($p['image_url'] ?? 'https://images.unsplash.com/photo-1560343090-f0409e92791a?w=600&auto=format&fit=crop&q=80'); ?>" 
                           alt="<?php echo htmlspecialchars($p['title']); ?>" 
                           class="rounded-3 shadow-sm" 
                           style="width: 65px; height: 65px; object-fit: cover;">
                      <div>
                        <a href="product.php?id=<?php echo $p['id']; ?>" class="fw-bold text-decoration-none text-dark d-block">
                          <?php echo htmlspecialchars($p['title']); ?>
                        </a>
                        <span class="badge bg-secondary-subtle text-secondary small">
                          <?php echo htmlspecialchars($p['category_name'] ?? 'General'); ?>
                        </span>
                      </div>
                    </div>
                  </td>
                  <td class="text-center fw-semibold">
                    <?php echo format_price($p['price']); ?>
                  </td>
                  <td>
                    <form action="cart_action.php" method="POST" class="d-flex justify-content-center">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                      <div class="input-group input-group-sm" style="max-width: 110px;">
                        <input type="number" name="quantity" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo (int)$p['stock_quantity']; ?>" class="form-control qty-input text-center">
                        <button class="btn btn-outline-secondary" type="submit" title="Update Quantity">
                          <i class="bi bi-check-lg"></i>
                        </button>
                      </div>
                    </form>
                  </td>
                  <td class="text-end fw-bold text-primary">
                    <?php echo format_price($item['subtotal']); ?>
                  </td>
                  <td class="text-center">
                    <form action="cart_action.php" method="POST">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="remove">
                      <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                      <button type="submit" class="btn btn-link text-danger p-0 border-0" title="Remove Item">
                        <i class="bi bi-trash3 fs-5"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="mt-3">
        <a href="index.php" class="btn btn-outline-secondary rounded-pill">
          <i class="bi bi-arrow-left me-1"></i> Continue Shopping
        </a>
      </div>
    </div>

    <!-- Order Summary Sidebar -->
    <div class="col-lg-4">
      <div class="glass-panel p-4 sticky-top" style="top: 100px;">
        <h4 class="fw-bold mb-4">Order Summary</h4>
        
        <div class="d-flex justify-content-between mb-2">
          <span class="text-muted">Subtotal</span>
          <span class="fw-semibold"><?php echo format_price($grandTotal); ?></span>
        </div>

        <div class="d-flex justify-content-between mb-2">
          <span class="text-muted">Estimated Shipping</span>
          <span class="text-success fw-semibold">FREE</span>
        </div>

        <div class="d-flex justify-content-between mb-3">
          <span class="text-muted">Tax Estimate</span>
          <span class="fw-semibold"><?php echo format_price(0); ?></span>
        </div>

        <hr>

        <div class="d-flex justify-content-between align-items-center mb-4">
          <span class="h5 fw-bold mb-0">Total</span>
          <span class="h4 fw-bold text-primary mb-0"><?php echo format_price($grandTotal); ?></span>
        </div>

        <a href="checkout.php" class="btn btn-primary-custom btn-lg w-100 py-3 d-flex align-items-center justify-content-center gap-2">
          Proceed to Checkout <i class="bi bi-arrow-right"></i>
        </a>

        <div class="text-center mt-3 text-muted small">
          <i class="bi bi-lock-fill text-success me-1"></i> Encrypted 256-Bit SSL Checkout
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
