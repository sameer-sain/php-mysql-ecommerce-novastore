<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit;
}

// Verify CSRF Token
$token = $_POST['csrf_token'] ?? '';
if (!verify_csrf_token($token)) {
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'cart.php'));
    exit;
}

$action    = $_POST['action'] ?? '';
$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity  = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

switch ($action) {
    case 'add':
        if ($productId <= 0) {
            set_flash('danger', 'Invalid product selected.');
            break;
        }

        // Fetch product stock from DB
        try {
            $stmt = $pdo->prepare("SELECT title, stock_quantity FROM products WHERE id = :id");
            $stmt->execute([':id' => $productId]);
            $product = $stmt->fetch();

            if (!$product) {
                set_flash('danger', 'Product does not exist.');
                break;
            }

            $currentQtyInCart = $_SESSION['cart'][$productId] ?? 0;
            $newTotalQty = $currentQtyInCart + $quantity;

            if ($newTotalQty > $product['stock_quantity']) {
                set_flash('warning', "Cannot add {$quantity} items. Only " . ($product['stock_quantity'] - $currentQtyInCart) . " more in stock for '{$product['title']}'.");
            } else {
                $_SESSION['cart'][$productId] = $newTotalQty;
                set_flash('success', "Added " . htmlspecialchars($product['title']) . " to your shopping cart!");
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Error adding item to cart.');
        }
        break;

    case 'update':
        if ($productId <= 0) break;

        try {
            $stmt = $pdo->prepare("SELECT title, stock_quantity FROM products WHERE id = :id");
            $stmt->execute([':id' => $productId]);
            $product = $stmt->fetch();

            if ($product) {
                if ($quantity > $product['stock_quantity']) {
                    $_SESSION['cart'][$productId] = (int)$product['stock_quantity'];
                    set_flash('warning', "Adjusted quantity of '{$product['title']}' to max available stock ({$product['stock_quantity']}).");
                } else {
                    $_SESSION['cart'][$productId] = $quantity;
                    set_flash('info', "Cart updated successfully.");
                }
            }
        } catch (PDOException $e) {
            set_flash('danger', 'Error updating cart.');
        }
        break;

    case 'remove':
        if ($productId > 0 && isset($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId]);
            set_flash('info', 'Item removed from cart.');
        }
        break;

    case 'clear':
        $_SESSION['cart'] = [];
        set_flash('info', 'Shopping cart cleared.');
        break;

    default:
        set_flash('danger', 'Invalid action.');
        break;
}

$redirectTo = $_POST['redirect_to'] ?? ($_SERVER['HTTP_REFERER'] ?? 'cart.php');
header('Location: ' . $redirectTo);
exit;
