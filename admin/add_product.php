<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pageTitle = "Add New Product";

// Fetch categories for selection
try {
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        header('Location: add_product.php');
        exit;
    }

    $title       = sanitize_input($_POST['title'] ?? '');
    $categoryId  = isset($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $description = sanitize_input($_POST['description'] ?? '');
    $price       = isset($_POST['price']) ? (float)$_POST['price'] : 0.0;
    $stock       = isset($_POST['stock_quantity']) ? (int)$_POST['stock_quantity'] : 0;
    $imageUrl    = sanitize_input($_POST['image_url'] ?? '');

    if (empty($title) || $price <= 0) {
        set_flash('danger', 'Product Title and a valid Price are required.');
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO products (category_id, title, description, price, stock_quantity, image_url) 
                                   VALUES (:category_id, :title, :description, :price, :stock_quantity, :image_url)");
            $stmt->execute([
                ':category_id'    => $categoryId,
                ':title'          => $title,
                ':description'    => $description,
                ':price'          => $price,
                ':stock_quantity' => $stock,
                ':image_url'      => $imageUrl
            ]);

            set_flash('success', "Product '" . htmlspecialchars($title) . "' created successfully!");
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            set_flash('danger', 'Database error creating product: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add Product - NovaStore Admin</title>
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
      <a href="index.php" class="btn btn-outline-light btn-sm rounded-pill">
        <i class="bi bi-arrow-left me-1"></i> Back to Inventory
      </a>
    </div>
  </nav>

  <div class="container my-4" style="max-width: 800px;">
    <?php display_flash_messages(); ?>

    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
      <h3 class="fw-bold mb-4"><i class="bi bi-plus-circle text-primary me-2"></i> Add New Inventory Item</h3>

      <form action="add_product.php" method="POST">
        <?php echo csrf_field(); ?>

        <div class="row g-3">
          <div class="col-md-8">
            <label for="title" class="form-label fw-semibold">Product Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="title" name="title" required placeholder="e.g. Wireless Noise-Canceling Headphones">
          </div>

          <div class="col-md-4">
            <label for="category_id" class="form-label fw-semibold">Category</label>
            <select class="form-select" id="category_id" name="category_id">
              <option value="">Select Category...</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>">
                  <?php echo htmlspecialchars($cat['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6">
            <label for="price" class="form-label fw-semibold">Price ($) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0.01" class="form-control" id="price" name="price" required placeholder="99.99">
          </div>

          <div class="col-md-6">
            <label for="stock_quantity" class="form-label fw-semibold">Stock Quantity <span class="text-danger">*</span></label>
            <input type="number" min="0" class="form-control" id="stock_quantity" name="stock_quantity" value="10" required>
          </div>

          <div class="col-12">
            <label for="image_url" class="form-label fw-semibold">Image URL</label>
            <input type="url" class="form-control" id="image_url" name="image_url" placeholder="https://images.unsplash.com/photo-...">
            <div class="form-text">Provide an absolute HTTP/HTTPS image URL.</div>
          </div>

          <div class="col-12">
            <label for="description" class="form-label fw-semibold">Description</label>
            <textarea class="form-control" id="description" name="description" rows="4" placeholder="Detailed product specification and feature overview..."></textarea>
          </div>

          <div class="col-12 mt-4 d-flex gap-3">
            <button type="submit" class="btn btn-primary-custom px-4 py-2">
              <i class="bi bi-check-circle me-1"></i> Save Product
            </button>
            <a href="index.php" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
          </div>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
