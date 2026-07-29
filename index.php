<?php
$pageTitle = "Storefront - Featured Products";
require_once __DIR__ . '/includes/header.php';

// Parse query params for search & category filtering
$categorySlug = isset($_GET['category']) ? trim($_GET['category']) : '';
$searchQuery  = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build parameterized query
$sql = "SELECT p.*, c.name as category_name, c.slug as category_slug 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE 1=1";
$params = [];

if (!empty($categorySlug)) {
    $sql .= " AND c.slug = :category_slug";
    $params[':category_slug'] = $categorySlug;
}

if (!empty($searchQuery)) {
    $sql .= " AND (p.title LIKE :search OR p.description LIKE :search)";
    $params[':search'] = '%' . $searchQuery . '%';
}

$sql .= " ORDER BY p.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    set_flash('danger', 'Failed to retrieve products.');
    $products = [];
}
?>

<!-- Hero Banner -->
<div class="hero-banner mb-5 text-center text-md-start">
  <div class="container position-relative" style="z-index: 2;">
    <div class="row align-items-center">
      <div class="col-lg-7">
        <span class="badge bg-primary text-wrap px-3 py-2 rounded-pill uppercase fw-bold mb-3">
          <i class="bi bi-stars me-1"></i> New Season Arrivals 2026
        </span>
        <h1 class="hero-title mb-3">
          Discover Next-Gen Products with <span class="hero-gradient-text">NovaStore</span>
        </h1>
        <p class="lead text-light opacity-75 mb-4">
          Upgrade your lifestyle with high-quality electronics, classic fashion, and home essentials. Fast, secure checkout guaranteed.
        </p>
        <div class="d-flex flex-wrap gap-3 justify-content-center justify-content-md-start">
          <a href="#products-section" class="btn btn-primary-custom btn-lg">
            <i class="bi bi-bag-fill me-2"></i> Shop Collection
          </a>
          <a href="index.php?category=electronics" class="btn btn-outline-light btn-lg rounded-pill px-4">
            Browse Tech
          </a>
        </div>
      </div>
      <div class="col-lg-5 d-none d-lg-block text-center position-relative">
        <img src="https://images.unsplash.com/photo-1498049860654-af1a5c566876?w=600&auto=format&fit=crop&q=80" alt="Hero Showcase" class="img-fluid rounded-4 shadow-lg border border-secondary" style="max-height: 340px; object-fit: cover;">
      </div>
    </div>
  </div>
</div>

<!-- Category & Search Bar Filter Header -->
<div id="products-section" class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
  <div>
    <h2 class="h3 fw-bold mb-1">
      <?php 
        if (!empty($categorySlug)) {
            echo "Category: " . htmlspecialchars(ucwords(str_replace('-', ' ', $categorySlug)));
        } elseif (!empty($searchQuery)) {
            echo "Search Results for: \"" . htmlspecialchars($searchQuery) . "\"";
        } else {
            echo "Featured Catalog";
        }
      ?>
    </h2>
    <p class="text-muted small mb-0">Showing <?php echo count($products); ?> available items</p>
  </div>

  <div class="d-flex flex-wrap gap-2">
    <a href="index.php" class="btn btn-sm <?php echo empty($categorySlug) && empty($searchQuery) ? 'btn-dark' : 'btn-outline-secondary'; ?> rounded-pill">
      All Items
    </a>
    <?php foreach ($navCategories as $cat): ?>
      <a href="index.php?category=<?php echo htmlspecialchars($cat['slug']); ?>" 
         class="btn btn-sm <?php echo ($categorySlug === $cat['slug']) ? 'btn-primary' : 'btn-outline-secondary'; ?> rounded-pill">
        <?php echo htmlspecialchars($cat['name']); ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<!-- Product Grid -->
<?php if (empty($products)): ?>
  <div class="glass-panel p-5 text-center my-5">
    <i class="bi bi-emoji-frown text-muted fs-1 mb-3 display-4"></i>
    <h4 class="fw-bold">No Products Found</h4>
    <p class="text-muted">We couldn't find any products matching your search criteria.</p>
    <a href="index.php" class="btn btn-primary-custom mt-2">Reset Filters</a>
  </div>
<?php else: ?>
  <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4 mb-5">
    <?php foreach ($products as $product): ?>
      <div class="col">
        <div class="card product-card">
          <div class="product-img-wrapper">
            <?php if (!empty($product['category_name'])): ?>
              <span class="badge-category">
                <?php echo htmlspecialchars($product['category_name']); ?>
              </span>
            <?php endif; ?>
            <img src="<?php echo htmlspecialchars($product['image_url'] ?? 'https://images.unsplash.com/photo-1560343090-f0409e92791a?w=600&auto=format&fit=crop&q=80'); ?>" 
                 class="product-img" 
                 alt="<?php echo htmlspecialchars($product['title']); ?>"
                 loading="lazy">
          </div>

          <div class="product-card-body">
            <a href="product.php?id=<?php echo $product['id']; ?>" class="product-title text-truncate" title="<?php echo htmlspecialchars($product['title']); ?>">
              <?php echo htmlspecialchars($product['title']); ?>
            </a>

            <p class="text-muted small mb-3 flex-grow-1" style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
              <?php echo htmlspecialchars($product['description']); ?>
            </p>

            <div class="d-flex align-items-center justify-content-between mb-3">
              <span class="product-price"><?php echo format_price($product['price']); ?></span>
              <?php if ($product['stock_quantity'] > 0): ?>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                  In Stock (<?php echo (int)$product['stock_quantity']; ?>)
                </span>
              <?php else: ?>
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">
                  Out of Stock
                </span>
              <?php endif; ?>
            </div>

            <!-- Add to Cart Form -->
            <form action="cart_action.php" method="POST">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
              
              <div class="row g-2">
                <div class="col-4">
                  <input type="number" name="quantity" value="1" min="1" max="<?php echo max(1, (int)$product['stock_quantity']); ?>" class="form-control form-control-sm qty-input text-center" <?php echo ($product['stock_quantity'] <= 0) ? 'disabled' : ''; ?>>
                </div>
                <div class="col-8">
                  <button type="submit" class="btn btn-primary-custom btn-sm w-100 d-flex align-items-center justify-content-center gap-1" <?php echo ($product['stock_quantity'] <= 0) ? 'disabled' : ''; ?>>
                    <i class="bi bi-cart-plus"></i> Add to Cart
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
