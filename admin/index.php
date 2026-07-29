<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

// Enforce Admin Role Protection
require_admin();

$pageTitle = "Admin Dashboard";

// Fetch Dashboard Metrics
try {
    $totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $lowStockCount = $pdo->query("SELECT COUNT(*) FROM products WHERE stock_quantity <= 5")->fetchColumn();
    $totalOrders   = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $totalRevenue  = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status = 'completed'")->fetchColumn() ?: 0.00;

    // Fetch Products List
    $stmt = $pdo->query("SELECT p.*, c.name as category_name 
                         FROM products p 
                         LEFT JOIN categories c ON p.category_id = c.id 
                         ORDER BY p.id DESC");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    set_flash('danger', 'Error fetching admin metrics: ' . $e->getMessage());
    $products = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard - NovaStore</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">

  <!-- Admin Navigation Header -->
  <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm">
    <div class="container-fluid px-4">
      <a class="navbar-brand fw-bold text-warning d-flex align-items-center gap-2" href="index.php">
        <i class="bi bi-shield-lock-fill"></i> NovaStore Admin
      </a>
      <div class="d-flex align-items-center gap-3 ms-auto">
        <a href="../index.php" class="btn btn-outline-light btn-sm rounded-pill">
          <i class="bi bi-box-arrow-up-right me-1"></i> View Storefront
        </a>
        <a href="orders.php" class="btn btn-outline-info btn-sm rounded-pill">
          <i class="bi bi-receipt me-1"></i> Manage Orders
        </a>
        <a href="../logout.php" class="btn btn-danger btn-sm rounded-pill">
          <i class="bi bi-power"></i> Logout
        </a>
      </div>
    </div>
  </nav>

  <div class="container-fluid px-4 my-4">
    <?php display_flash_messages(); ?>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
      <div>
        <h1 class="h2 fw-bold mb-1">Product Inventory & Analytics</h1>
        <p class="text-muted small mb-0">Overview of current catalog items, stock levels, and store revenue</p>
      </div>
      <a href="add_product.php" class="btn btn-primary-custom px-4 py-2">
        <i class="bi bi-plus-lg me-1"></i> Add New Product
      </a>
    </div>

    <!-- Overview Stat Cards -->
    <div class="row g-3 mb-4">
      <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 bg-primary text-white p-3">
          <div class="d-flex align-items-center justify-content-between">
            <div>
              <span class="text-white-50 text-uppercase small fw-bold">Total Products</span>
              <h2 class="fw-bold mb-0 mt-1"><?php echo $totalProducts; ?></h2>
            </div>
            <i class="bi bi-box-seam display-5 text-white-50"></i>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 bg-warning text-dark p-3">
          <div class="d-flex align-items-center justify-content-between">
            <div>
              <span class="text-dark-50 text-uppercase small fw-bold">Low Stock Warning (&le;5)</span>
              <h2 class="fw-bold mb-0 mt-1"><?php echo $lowStockCount; ?></h2>
            </div>
            <i class="bi bi-exclamation-triangle display-5 text-dark-50"></i>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 bg-info text-white p-3">
          <div class="d-flex align-items-center justify-content-between">
            <div>
              <span class="text-white-50 text-uppercase small fw-bold">Total Orders</span>
              <h2 class="fw-bold mb-0 mt-1"><?php echo $totalOrders; ?></h2>
            </div>
            <i class="bi bi-cart-check display-5 text-white-50"></i>
          </div>
        </div>
      </div>

      <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 bg-success text-white p-3">
          <div class="d-flex align-items-center justify-content-between">
            <div>
              <span class="text-white-50 text-uppercase small fw-bold">Total Revenue</span>
              <h2 class="fw-bold mb-0 mt-1"><?php echo format_price($totalRevenue); ?></h2>
            </div>
            <i class="bi bi-currency-dollar display-5 text-white-50"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Products Table -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
      <div class="card-header bg-white py-3">
        <h5 class="fw-bold mb-0">Products Inventory</h5>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-custom align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4">ID</th>
                <th>Image</th>
                <th>Title</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Created At</th>
                <th class="text-end pe-4">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($products)): ?>
                <tr>
                  <td colspan="8" class="text-center py-4 text-muted">No products found in inventory.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($products as $p): ?>
                  <tr>
                    <td class="ps-4 fw-bold">#<?php echo $p['id']; ?></td>
                    <td>
                      <img src="<?php echo htmlspecialchars($p['image_url'] ?? 'https://images.unsplash.com/photo-1560343090-f0409e92791a?w=600&auto=format&fit=crop&q=80'); ?>" 
                           alt="<?php echo htmlspecialchars($p['title']); ?>" 
                           class="rounded-3" style="width: 48px; height: 48px; object-fit: cover;">
                    </td>
                    <td>
                      <a href="../product.php?id=<?php echo $p['id']; ?>" target="_blank" class="fw-semibold text-dark text-decoration-none">
                        <?php echo htmlspecialchars($p['title']); ?>
                      </a>
                    </td>
                    <td>
                      <span class="badge bg-secondary-subtle text-secondary">
                        <?php echo htmlspecialchars($p['category_name'] ?? 'Uncategorized'); ?>
                      </span>
                    </td>
                    <td class="fw-bold text-primary"><?php echo format_price($p['price']); ?></td>
                    <td>
                      <?php if ($p['stock_quantity'] <= 5): ?>
                        <span class="badge bg-danger shadow-sm">
                          Low: <?php echo (int)$p['stock_quantity']; ?> left
                        </span>
                      <?php else: ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                          <?php echo (int)$p['stock_quantity']; ?> in stock
                        </span>
                      <?php endif; ?>
                    </td>
                    <td class="small text-muted"><?php echo date('Y-m-d', strtotime($p['created_at'])); ?></td>
                    <td class="text-end pe-4">
                      <div class="d-inline-flex gap-1">
                        <a href="edit_product.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit Product">
                          <i class="bi bi-pencil-square"></i>
                        </a>
                        <form action="delete_product.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this product?');">
                          <?php echo csrf_field(); ?>
                          <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Product">
                            <i class="bi bi-trash"></i>
                          </button>
                        </form>
                      </div>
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
