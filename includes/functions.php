<?php
/**
 * Global Helper Functions & Security Utilities
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Sanitize User Input
 */
function sanitize_input($data) {
    if (is_array($data)) {
        return array_map('sanitize_input', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF Token
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output CSRF Hidden Input Field
 */
function csrf_field() {
    $token = generate_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify CSRF Token
 */
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)$token)) {
        set_flash('danger', 'Invalid security token (CSRF). Please try again.');
        return false;
    }
    return true;
}

/**
 * Set Flash Message
 */
function set_flash($type, $message) {
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    $_SESSION['flash_messages'][] = [
        'type'    => $type, // success, danger, warning, info
        'message' => $message
    ];
}

/**
 * Display & Clear Flash Messages
 */
function display_flash_messages() {
    if (!empty($_SESSION['flash_messages'])) {
        foreach ($_SESSION['flash_messages'] as $flash) {
            $type = htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8');
            $msg = htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8');
            echo "<div class='alert alert-{$type} alert-dismissible fade show my-3 shadow-sm custom-alert' role='alert'>
                    <span>{$msg}</span>
                    <button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button>
                  </div>";
        }
        unset($_SESSION['flash_messages']);
    }
}

/**
 * Authentication Helpers
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return is_logged_in() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function require_login() {
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to access this page.');
        header('Location: login.php');
        exit;
    }
}

function require_admin() {
    if (!is_admin()) {
        set_flash('danger', 'Access denied. Administrator privileges required.');
        header('Location: ../index.php');
        exit;
    }
}

/**
 * Cart Counter & Subtotal Calculation
 */
function get_cart_count() {
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    return array_sum($_SESSION['cart']);
}

function format_price($price) {
    return '$' . number_format((float)$price, 2);
}
