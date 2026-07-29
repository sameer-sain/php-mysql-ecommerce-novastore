<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/functions.php';

// Fetch Categories for Navbar Dropdown
try {
    $navCatStmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
    $navCategories = $navCatStmt->fetchAll();
} catch (PDOException $e) {
    $navCategories = [];
}

$cartCount = get_cart_count();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo isset($pageTitle) ? htmlspecialchars($pageTitle) . " - NovaStore" : "NovaStore - Modern E-Commerce"; ?></title>

  <!-- Bootstrap 5 CSS CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <!-- Custom CSS -->
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

  <!-- Navigation Bar -->
  <nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
        <i class="bi bi-bag-heart-fill fs-3 text-primary"></i>
        <span>NovaStore</span>
      </a>

      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse" id="navbarMain">
        <!-- Categories Dropdown & Home -->
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item">
            <a class="nav-link <?php echo (!isset($_GET['category']) && basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : ''; ?>" href="index.php">Home</a>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="categoryDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              Categories
            </a>
            <ul class="dropdown-menu shadow border-0" aria-labelledby="categoryDropdown">
              <li><a class="dropdown-item" href="index.php">All Categories</a></li>
              <li><hr class="dropdown-divider"></li>
              <?php foreach ($navCategories as $cat): ?>
                <li>
                  <a class="dropdown-item" href="index.php?category=<?php echo htmlspecialchars($cat['slug']); ?>">
                    <?php echo htmlspecialchars($cat['name']); ?>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </li>
        </ul>

        <!-- Search Bar -->
        <form class="d-flex me-lg-3 my-2 my-lg-0" action="index.php" method="GET">
          <div class="input-group input-group-sm">
            <input class="form-control bg-dark text-light border-secondary" type="search" name="search" placeholder="Search products..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" aria-label="Search">
            <button class="btn btn-outline-secondary text-light" type="submit">
              <i class="bi bi-search"></i>
            </button>
          </div>
        </form>

        <!-- Right User & Cart Links -->
        <ul class="navbar-nav align-items-lg-center gap-2">
          <li class="nav-item me-2">
            <a class="nav-link position-relative d-inline-block px-3 py-1 bg-dark rounded-pill border border-secondary" href="cart.php">
              <i class="bi bi-cart3 me-1 text-info"></i> Cart
              <?php if ($cartCount > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger shadow-sm">
                  <?php echo $cartCount; ?>
                </span>
              <?php else: ?>
                <span class="badge bg-secondary text-dark ms-1">0</span>
              <?php endif; ?>
            </a>
          </li>

          <?php if (is_logged_in()): ?>
            <?php if (is_admin()): ?>
              <li class="nav-item">
                <a class="btn btn-sm btn-outline-warning text-warning fw-semibold rounded-pill px-3" href="admin/index.php">
                  <i class="bi bi-speedometer2 me-1"></i> Admin Panel
                </a>
              </li>
            <?php endif; ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle text-light fw-medium" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-person-circle me-1 text-primary"></i> <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Account'); ?>
              </a>
              <ul class="dropdown-menu dropdown-menu-end shadow border-0" aria-labelledby="userDropdown">
                <li><span class="dropdown-item-text text-muted small">Logged in as <strong><?php echo htmlspecialchars($_SESSION['user_role'] ?? 'user'); ?></strong></span></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-1"></i> Logout</a></li>
              </ul>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="nav-link" href="login.php">Login</a>
            </li>
            <li class="nav-item">
              <a class="btn btn-sm btn-primary-custom" href="register.php">Register</a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Flash Messages & Main Content Container -->
  <main class="container my-4">
    <?php display_flash_messages(); ?>
