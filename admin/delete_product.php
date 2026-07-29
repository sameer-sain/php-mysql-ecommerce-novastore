<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: index.php');
    exit;
}

$productId = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($productId > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = :id");
        $stmt->execute([':id' => $productId]);

        set_flash('info', "Product #{$productId} deleted successfully.");
    } catch (PDOException $e) {
        set_flash('danger', 'Error deleting product: ' . $e->getMessage());
    }
}

header('Location: index.php');
exit;
