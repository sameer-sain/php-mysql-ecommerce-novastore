<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
    $stmt->execute([':id' => $productId]);
    $product = $stmt->fetch();

    $categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
} catch (PDOException $e) {
    $product = null;
}

if (!$product) {
    set_flash('danger', 'Product not found.');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        header("Location: edit_product.php?id={$productId}");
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
            $updateStmt = $pdo->prepare("UPDATE products 
                                         SET category_id = :category_id, 
                                             title = :title, 
                                             description = :description, 
                                             price = :price, 
                                             stock_quantity = :stock_quantity, 
                                             image_url = :image_url 
                                         WHERE id = :id");
            $updateStmt->execute([
                ':category_id'    => $categoryId,
                ':title'          => $title,
                ':description'    => $description,
                ':price'          => $price,
                ':stock_quantity' => $stock,
                ':image_url'      => $imageUrl,
                ':id'             => $productId
            ]);

            set_flash('success', "Product '" . htmlspecialchars($title) . "' updated successfully!");
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            set_flash('danger', 'Error updating product: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Product #<?php echo $product['id']; ?> - NovaStore Admin</title>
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
      <h3 class="fw-bold mb-4"><i class="bi bi-pencil-square text-primary me-2"></i> Edit Product #<?php echo $product['id']; ?></h3>

      <form action="edit_product.php?id=<?php echo $product['id']; ?>" method="POST">
        <?php echo csrf_field(); ?>

        <div class="row g-3">
          <div class="col-md-8">
            <label for="title" class="form-label fw-semibold">Product Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($product['title']); ?>" required>
          </div>

          <div class="col-md-4">
            <label for="category_id" class="form-label fw-semibold">Category</label>
            <select class="form-select" id="category_id" name="category_id">
              <option value="">Select Category...</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?php echo $cat['id']; ?>" <?php echo ($product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                  <?php echo htmlspecialchars($cat['name']); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-6">
            <label for="price" class="form-label fw-semibold">Price ($) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0.01" class="form-control" id="price" name="price" value="<?php echo htmlspecialchars($product['price']); ?>" required>
          </div>

          <div class="col-md-6">
            <label for="stock_quantity" class="form-label fw-semibold">Stock Quantity <span class="text-danger">*</span></label>
            <input type="number" min="0" class="form-control" id="stock_quantity" name="stock_quantity" value="<?php echo htmlspecialchars($product['stock_quantity']); ?>" required>
          </div>

          <div class="col-12">
            <label for="image_url" class="form-label fw-semibold">Image URL</label>
            <input type="url" class="form-control" id="image_url" name="image_url" value="<?php echo htmlspecialchars($product['image_url'] ?? ''); ?>">
          </div>

          <div class="col-12">
            <label for="description" class="form-label fw-semibold">Description</label>
            <textarea class="form-control" id="description" name="description" rows="4"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
          </div>

          <div class="col-12 mt-4 d-flex gap-3">
            <button type="submit" class="btn btn-primary-custom px-4 py-2">
              <i class="bi bi-check-circle me-1"></i> Update Changes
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
