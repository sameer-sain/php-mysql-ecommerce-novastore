<?php
$pageTitle = "Checkout & Shipping Details";
require_once __DIR__ . '/includes/header.php';

if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    set_flash('warning', 'Your shopping cart is empty. Please add items before checking out.');
    header('Location: index.php');
    exit;
}

// Fetch Cart Products
$cartItems = [];
$grandTotal = 0.0;

$productIds = array_keys($_SESSION['cart']);
if (!empty($productIds)) {
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders)");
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
        set_flash('danger', 'Error loading checkout items.');
        header('Location: cart.php');
        exit;
    }
}

// Default user data if logged in
$defaultName  = $_SESSION['user_name'] ?? '';
$defaultEmail = $_SESSION['user_email'] ?? '';
?>

<div class="row g-4">
  <!-- Shipping Form -->
  <div class="col-lg-7">
    <div class="glass-panel p-4 p-md-5">
      <h3 class="fw-bold mb-4">
        <i class="bi bi-truck text-primary me-2"></i> Shipping & Billing Details
      </h3>

      <?php if (!is_logged_in()): ?>
        <div class="alert alert-info border-0 rounded-3 mb-4">
          <i class="bi bi-info-circle me-1"></i> Already have an account? <a href="login.php" class="alert-link">Log in here</a> for faster checkout.
        </div>
      <?php endif; ?>

      <form action="process_order.php" method="POST">
        <?php echo csrf_field(); ?>

        <div class="row g-3">
          <div class="col-12">
            <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo htmlspecialchars($defaultName); ?>" required placeholder="John Doe">
          </div>

          <div class="col-12">
            <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
            <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($defaultEmail); ?>" required placeholder="john@example.com">
          </div>

          <div class="col-12">
            <label for="address" class="form-label fw-semibold">Shipping Street Address <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="address" name="address" required placeholder="123 Main Street, Apt 4B">
          </div>

          <div class="col-md-6">
            <label for="city" class="form-label fw-semibold">City <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="city" name="city" required placeholder="New York">
          </div>

          <div class="col-md-6">
            <label for="zip" class="form-label fw-semibold">Postal / Zip Code <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="zip" name="zip" required placeholder="10001">
          </div>

          <div class="col-12">
            <label for="phone" class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
            <input type="tel" class="form-control" id="phone" name="phone" required placeholder="+1 (555) 000-0000">
          </div>

          <hr class="my-4">

          <h5 class="fw-bold mb-3"><i class="bi bi-credit-card text-success me-2"></i> Payment Method</h5>

          <div class="col-12">
            <div class="form-check p-3 border rounded-3 bg-light mb-2">
              <input class="form-check-input" type="radio" name="payment_method" id="pay_cod" value="cod" checked>
              <label class="form-check-label fw-semibold ms-2" for="pay_cod">
                <i class="bi bi-cash-stack text-success me-1"></i> Cash on Delivery (COD) / Test Checkout
              </label>
              <div class="text-muted small ms-4">Pay safely upon receipt of your order package.</div>
            </div>

            <div class="form-check p-3 border rounded-3 bg-light">
              <input class="form-check-input" type="radio" name="payment_method" id="pay_card" value="card">
              <label class="form-check-label fw-semibold ms-2" for="pay_card">
                <i class="bi bi-credit-card-2-front text-primary me-1"></i> Credit / Debit Card (Simulated)
              </label>
            </div>
          </div>

          <div class="col-12 mt-4">
            <button type="submit" class="btn btn-primary-custom btn-lg w-100 py-3 d-flex align-items-center justify-content-center gap-2">
              <i class="bi bi-shield-check"></i> Place Order Now (<?php echo format_price($grandTotal); ?>)
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Order Summary Sidebar -->
  <div class="col-lg-5">
    <div class="glass-panel p-4 sticky-top" style="top: 100px;">
      <h4 class="fw-bold mb-3">Order Items (<?php echo count($cartItems); ?>)</h4>

      <ul class="list-group list-group-flush mb-3">
        <?php foreach ($cartItems as $item): ?>
          <?php $p = $item['product']; ?>
          <li class="list-group-item bg-transparent d-flex justify-content-between align-items-center px-0 py-3">
            <div class="d-flex align-items-center gap-3">
              <img src="<?php echo htmlspecialchars($p['image_url'] ?? 'https://images.unsplash.com/photo-1560343090-f0409e92791a?w=600&auto=format&fit=crop&q=80'); ?>" 
                   alt="<?php echo htmlspecialchars($p['title']); ?>" 
                   class="rounded-3 shadow-sm" style="width: 50px; height: 50px; object-fit: cover;">
              <div>
                <span class="fw-bold text-dark d-block"><?php echo htmlspecialchars($p['title']); ?></span>
                <span class="text-muted small">Qty: <?php echo $item['quantity']; ?> &times; <?php echo format_price($p['price']); ?></span>
              </div>
            </div>
            <span class="fw-bold text-primary"><?php echo format_price($item['subtotal']); ?></span>
          </li>
        <?php endforeach; ?>
      </ul>

      <hr>

      <div class="d-flex justify-content-between mb-2">
        <span class="text-muted">Subtotal</span>
        <span class="fw-semibold"><?php echo format_price($grandTotal); ?></span>
      </div>

      <div class="d-flex justify-content-between mb-2">
        <span class="text-muted">Shipping</span>
        <span class="text-success fw-semibold">FREE</span>
      </div>

      <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="h5 fw-bold mb-0">Total Due</span>
        <span class="h4 fw-bold text-primary mb-0"><?php echo format_price($grandTotal); ?></span>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
