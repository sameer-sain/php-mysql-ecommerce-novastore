<?php
$pageTitle = "Create Customer Account";
require_once __DIR__ . '/includes/header.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        header('Location: register.php');
        exit;
    }

    $fullName        = sanitize_input($_POST['full_name'] ?? '');
    $email           = sanitize_input($_POST['email'] ?? '');
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($fullName) || empty($email) || empty($password)) {
        set_flash('danger', 'Please complete all required fields.');
    } elseif ($password !== $confirmPassword) {
        set_flash('danger', 'Passwords do not match. Please re-enter.');
    } elseif (strlen($password) < 6) {
        set_flash('danger', 'Password must be at least 6 characters long.');
    } else {
        try {
            // Check email uniqueness
            $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
            $checkStmt->execute([':email' => $email]);
            if ($checkStmt->fetch()) {
                set_flash('danger', 'An account with this email address already exists.');
            } else {
                $passHash = password_hash($password, PASSWORD_DEFAULT);
                $insertStmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (:name, :email, :pass, 'customer')");
                $insertStmt->execute([
                    ':name'  => $fullName,
                    ':email' => $email,
                    ':pass'  => $passHash
                ]);

                $newUserId = $pdo->lastInsertId();

                $_SESSION['user_id']    = $newUserId;
                $_SESSION['user_name']  = $fullName;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role']  = 'customer';

                set_flash('success', 'Account created successfully! Welcome to NovaStore.');
                header('Location: index.php');
                exit;
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Database registration error.');
        }
    }
}
?>

<div class="row justify-content-center my-4">
  <div class="col-md-7 col-lg-6">
    <div class="glass-panel p-4 p-md-5">
      <div class="text-center mb-4">
        <div class="d-inline-flex p-3 bg-primary-subtle text-primary rounded-circle mb-2">
          <i class="bi bi-person-plus-fill fs-2"></i>
        </div>
        <h3 class="fw-bold">Create an Account</h3>
        <p class="text-muted small">Join NovaStore for fast checkout and order tracking</p>
      </div>

      <form action="register.php" method="POST">
        <?php echo csrf_field(); ?>

        <div class="mb-3">
          <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
          <input type="text" class="form-control" id="full_name" name="full_name" required placeholder="Jane Smith" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
        </div>

        <div class="mb-3">
          <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
          <input type="email" class="form-control" id="email" name="email" required placeholder="jane@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
            <input type="password" class="form-control" id="password" name="password" required placeholder="Min 6 characters">
          </div>
          <div class="col-md-6">
            <label for="confirm_password" class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required placeholder="Re-enter password">
          </div>
        </div>

        <button type="submit" class="btn btn-primary-custom btn-lg w-100 py-2 fw-semibold">
          Create Account
        </button>
      </form>

      <div class="text-center mt-4 text-muted small">
        Already have an account? <a href="login.php" class="text-primary fw-semibold">Sign In</a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
