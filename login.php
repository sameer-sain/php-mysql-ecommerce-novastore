<?php
$pageTitle = "Account Login";
require_once __DIR__ . '/includes/header.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        header('Location: login.php');
        exit;
    }

    $email    = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        set_flash('danger', 'Please provide both email and password.');
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_name']  = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role']  = $user['role'];

                set_flash('success', "Welcome back, " . htmlspecialchars($user['full_name']) . "!");
                
                if ($user['role'] === 'admin') {
                    header('Location: admin/index.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            } else {
                set_flash('danger', 'Invalid email address or password.');
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Database login error.');
        }
    }
}
?>

<div class="row justify-content-center my-4">
  <div class="col-md-6 col-lg-5">
    <div class="glass-panel p-4 p-md-5">
      <div class="text-center mb-4">
        <div class="d-inline-flex p-3 bg-primary-subtle text-primary rounded-circle mb-2">
          <i class="bi bi-person-fill fs-2"></i>
        </div>
        <h3 class="fw-bold">Sign In to NovaStore</h3>
        <p class="text-muted small">Enter your credentials to manage orders and access your account</p>
      </div>

      <!-- Quick Test Login Helper Badge -->
      <div class="alert alert-secondary border-0 small mb-4">
        <strong>Demo Login Credentials:</strong><br>
        &bull; <strong>Admin:</strong> <code>admin@example.com</code> / <code>admin123</code><br>
        &bull; <strong>Customer:</strong> <code>customer@example.com</code> / <code>customer123</code>
      </div>

      <form action="login.php" method="POST">
        <?php echo csrf_field(); ?>

        <div class="mb-3">
          <label for="email" class="form-label fw-semibold">Email Address</label>
          <div class="input-group">
            <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
            <input type="email" class="form-control" id="email" name="email" required placeholder="admin@example.com">
          </div>
        </div>

        <div class="mb-4">
          <label for="password" class="form-label fw-semibold">Password</label>
          <div class="input-group">
            <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
            <input type="password" class="form-control" id="password" name="password" required placeholder="••••••••">
          </div>
        </div>

        <button type="submit" class="btn btn-primary-custom btn-lg w-100 py-2 fw-semibold">
          Sign In
        </button>
      </form>

      <div class="text-center mt-4 text-muted small">
        Don't have an account? <a href="register.php" class="text-primary fw-semibold">Create one here</a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
