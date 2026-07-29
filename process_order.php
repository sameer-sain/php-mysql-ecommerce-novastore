<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit;
}

// 1. Verify CSRF Token
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    header('Location: checkout.php');
    exit;
}

// 2. Validate Cart state
if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    set_flash('danger', 'Your cart is empty. Cannot process order.');
    header('Location: index.php');
    exit;
}

// 3. Sanitize Input Fields
$fullName = sanitize_input($_POST['full_name'] ?? '');
$email    = sanitize_input($_POST['email'] ?? '');
$address  = sanitize_input($_POST['address'] ?? '');
$city     = sanitize_input($_POST['city'] ?? '');
$zip      = sanitize_input($_POST['zip'] ?? '');
$phone    = sanitize_input($_POST['phone'] ?? '');

if (empty($fullName) || empty($email) || empty($address) || empty($city) || empty($zip)) {
    set_flash('danger', 'Please fill in all required shipping fields.');
    header('Location: checkout.php');
    exit;
}

$shippingAddress = "{$fullName}\n{$address}\n{$city}, {$zip}\nPhone: {$phone}\nEmail: {$email}";

try {
    // 4. Resolve or Create User ID (Supports Guest & Registered Users)
    if (is_logged_in()) {
        $userId = (int)$_SESSION['user_id'];
    } else {
        // Check if user with this email already exists
        $userStmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $userStmt->execute([':email' => $email]);
        $existingUser = $userStmt->fetch();

        if ($existingUser) {
            $userId = (int)$existingUser['id'];
        } else {
            // Create guest customer record
            $randomPass = bin2hex(random_bytes(8));
            $passHash = password_hash($randomPass, PASSWORD_DEFAULT);
            $newUserStmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, role) VALUES (:name, :email, :pass, 'customer')");
            $newUserStmt->execute([
                ':name'  => $fullName,
                ':email' => $email,
                ':pass'  => $passHash
            ]);
            $userId = (int)$pdo->lastInsertId();
        }
    }

    // 5. BEGIN PDO ATOMIC TRANSACTION
    $pdo->beginTransaction();

    $productIds = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));

    // Lock product rows for update to prevent race conditions
    $stmt = $pdo->prepare("SELECT id, title, price, stock_quantity FROM products WHERE id IN ($placeholders) FOR UPDATE");
    $stmt->execute($productIds);
    $products = $stmt->fetchAll();

    $productMap = [];
    foreach ($products as $p) {
        $productMap[$p['id']] = $p;
    }

    $totalAmount = 0.0;
    $orderItemsData = [];

    // Verify Stock Availability & Calculate Total
    foreach ($_SESSION['cart'] as $pId => $qty) {
        $qty = (int)$qty;
        if (!isset($productMap[$pId])) {
            throw new Exception("Product ID {$pId} is no longer available.");
        }

        $p = $productMap[$pId];
        if ($qty > $p['stock_quantity']) {
            throw new Exception("Insufficient stock for '{$p['title']}'. Only {$p['stock_quantity']} left in inventory.");
        }

        $lineTotal = $p['price'] * $qty;
        $totalAmount += $lineTotal;

        $orderItemsData[] = [
            'product_id' => $pId,
            'quantity'   => $qty,
            'price'      => $p['price']
        ];
    }

    // Insert Order Header
    $orderStmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, status) VALUES (:user_id, :total_amount, :shipping_address, 'pending')");
    $orderStmt->execute([
        ':user_id'          => $userId,
        ':total_amount'     => $totalAmount,
        ':shipping_address' => $shippingAddress
    ]);
    $orderId = (int)$pdo->lastInsertId();

    // Insert Order Items & Update Inventory Stock
    $itemStmt  = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (:order_id, :product_id, :quantity, :price)");
    $stockStmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - :qty WHERE id = :id");

    foreach ($orderItemsData as $item) {
        // Insert line item
        $itemStmt->execute([
            ':order_id'   => $orderId,
            ':product_id' => $item['product_id'],
            ':quantity'   => $item['quantity'],
            ':price'      => $item['price']
        ]);

        // Deduct inventory
        $stockStmt->execute([
            ':qty' => $item['quantity'],
            ':id'  => $item['product_id']
        ]);
    }

    // COMMIT TRANSACTION
    $pdo->commit();

    // Clear Cart Session
    unset($_SESSION['cart']);

    set_flash('success', "Order #{$orderId} placed successfully! Thank you for your purchase.");
    header("Location: order_success.php?id={$orderId}");
    exit;

} catch (Exception $e) {
    // ROLLBACK ON ERROR
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Order Processing Error: ' . $e->getMessage());
    header('Location: checkout.php');
    exit;
}
