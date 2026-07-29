<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name, c.slug as category_slug 
                           FROM products p 
                           LEFT JOIN categories c ON p.category_id = c.id 
                           WHERE p.id = :id");
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();
} catch (PDOException $e) {
    $product = null;
}

if (!$product) {
    set_flash('danger', 'Product not found.');
    header('Location: index.php');
    exit;
}

$pageTitle = $product['title'];
require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs -->
<nav aria-label="breadcrumb" class="mb-4">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
    <?php if ($product['category_name']): ?>
      <li class="breadcrumb-item"><a href="index.php?category=<?php echo htmlspecialchars($product['category_slug']); ?>"><?php echo htmlspecialchars($product['category_name']); ?></a></li>
    <?php endif; ?>
    <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['title']); ?></li>
  </ol>
</nav>

<div class="glass-panel p-4 p-md-5">
  <div class="row g-5 align-items-center">
    <div class="col-lg-6 text-center">
      <div class="position-relative overflow-hidden rounded-4 shadow-sm bg-white p-3">
        <img src="<?php echo htmlspecialchars($product['image_url'] ?? 'https://images.unsplash.com/photo-1560343090-f0409e92791a?w=600&auto=format&fit=crop&q=80'); ?>" 
             alt="<?php echo htmlspecialchars($product['title']); ?>" 
             class="img-fluid rounded-3" 
             style="max-height: 450px; object-fit: contain;">
      </div>
    </div>

    <div class="col-lg-6">
      <?php if (!empty($product['category_name'])): ?>
        <span class="badge bg-primary text-uppercase px-3 py-2 rounded-pill fw-bold mb-3">
          <?php echo htmlspecialchars($product['category_name']); ?>
        </span>
      <?php endif; ?>

      <h1 class="fw-bold mb-3"><?php echo htmlspecialchars($product['title']); ?></h1>
      
      <div class="d-flex align-items-center gap-3 mb-4">
        <span class="display-6 fw-bold text-primary"><?php echo format_price($product['price']); ?></span>
        <?php if ($product['stock_quantity'] > 0): ?>
          <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill fs-6 px-3 py-2">
            <i class="bi bi-check-circle-fill me-1"></i> In Stock (<?php echo (int)$product['stock_quantity']; ?> left)
          </span>
        <?php else: ?>
          <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill fs-6 px-3 py-2">
            <i class="bi bi-x-circle-fill me-1"></i> Out of Stock
          </span>
        <?php endif; ?>
      </div>

      <p class="text-muted leading-relaxed mb-4">
        <?php echo nl2br(htmlspecialchars($product['description'])); ?>
      </p>

      <hr class="my-4">

      <!-- Add to Cart Form -->
      <form action="cart_action.php" method="POST" class="row g-3 align-items-center">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">

        <div class="col-auto">
          <label for="quantity" class="col-form-label fw-bold">Quantity:</label>
        </div>
        <div class="col-auto">
          <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?php echo max(1, (int)$product['stock_quantity']); ?>" class="form-control qty-input text-center" style="width: 90px;" <?php echo ($product['stock_quantity'] <= 0) ? 'disabled' : ''; ?>>
        </div>
        <div class="col-sm-6 col-12">
          <button type="submit" class="btn btn-primary-custom btn-lg w-100 d-flex align-items-center justify-content-center gap-2" <?php echo ($product['stock_quantity'] <= 0) ? 'disabled' : ''; ?>>
            <i class="bi bi-cart-plus-fill fs-5"></i> Add to Shopping Cart
          </button>
        </div>
      </form>

      <div class="mt-4 pt-3 border-top d-flex gap-4 text-muted small">
        <div><i class="bi bi-truck me-1 text-primary"></i> Fast Shipping</div>
        <div><i class="bi bi-arrow-counterclockwise me-1 text-success"></i> 30-Day Guarantee</div>
        <div><i class="bi bi-shield-lock me-1 text-info"></i> Secure Payment</div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
