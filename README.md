# 🛍️ NovaStore - Full-Stack PHP & MySQL E-Commerce Application

A responsive e-commerce web application built using **PHP 8+**, **MySQL PDO**, **Bootstrap 5**, **HTML5**, **CSS3**, and **Vanilla JavaScript**.

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)

---

## 📹 Video Demo
*(Drag and drop your demo video `.mp4` or `.gif` here in GitHub to display it)*

---

## ✨ Features

### 🛒 Customer Storefront
- **Dynamic Storefront (`index.php`)**: Hero banner, search bar, category filtering, and product grid with stock status badges.
- **Product Details (`product.php`)**: Full description, high-res image showcase, and instant cart additions.
- **Shopping Cart (`cart.php`)**: Live quantity adjusters, subtotals, item removal, and grand total calculations.
- **Checkout & PDO Transactions (`process_order.php`)**: Atomic database transactions (`beginTransaction`, `commit`, `rollBack`) to process orders, save line items, deduct stock, and clear session cart.
- **Order Receipt (`order_success.php`)**: Printable invoice with order ID reference and itemized receipt.
- **User Authentication (`login.php` / `register.php`)**: Secure authentication with `password_hash()` and `password_verify()`.

### 🛡️ Admin Management Panel (`/admin`)
- **Admin Dashboard (`admin/index.php`)**: Analytics overview showing total products, low-stock warnings (&le;5 items), total orders, and total revenue.
- **Product Inventory Management (`admin/add_product.php` / `admin/edit_product.php`)**: CRUD interface to add, update, or remove products and manage inventory stock levels.
- **Customer Orders Summary (`admin/orders.php`)**: View all customer orders and update fulfillment status (`pending` $\rightarrow$ `completed` / `cancelled`).

---

## 🔒 Security Architecture
- **PDO Prepared Statements**: Eliminates SQL Injection vulnerabilities across all queries.
- **CSRF Token Protection**: `bin2hex(random_bytes(32))` tokens verified via `hash_equals()` on all POST forms.
- **Input Sanitization**: Multi-layer sanitization with `htmlspecialchars()` and numeric type enforcement.
- **Protected Admin Routes**: Access control restricted strictly to `role = 'admin'`.

---

## 🛠️ Step-by-Step Local Setup (XAMPP / WAMP)

1. **Clone or Copy Files**: Place the project folder in your local web server root:
   ```text
   C:\xampp\htdocs\ecommerce\
   ```
2. **Start Services**: Open XAMPP Control Panel and start **Apache** and **MySQL**.
3. **Import Database**:
   - Open phpMyAdmin in browser: `http://localhost/phpmyadmin`
   - Create a new database named `ecommerce_db` (or simply click **Import**).
   - Choose file: `schema.sql` located inside the project root folder.
   - Click **Go** to execute.
4. **Launch Application**:
   - **Storefront**: `http://localhost/ecommerce/`
   - **Admin Panel**: `http://localhost/ecommerce/admin/`

---

## 🔑 Pre-configured Demo Accounts

| Role | Email | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@example.com` | `admin123` |
| **Customer** | `customer@example.com` | `customer123` |

---

## 📁 File Structure

```text
ecommerce/
├── config/
│   └── db.php                # PDO connection & error handling
├── includes/
│   ├── header.php            # Dynamic Navbar, search & cart badge
│   ├── footer.php            # Responsive footer & script links
│   └── functions.php         # Security, CSRF, flash messages & auth
├── admin/
│   ├── index.php             # Admin Dashboard & Inventory list
│   ├── add_product.php       # Add product form
│   ├── edit_product.php      # Edit product & stock level
│   ├── delete_product.php    # Delete product handler
│   └── orders.php            # Manage customer orders & statuses
├── assets/
│   ├── css/style.css         # Modern styling & micro-animations
│   └── js/app.js             # UI interactions & alert dismissal
├── schema.sql                # Complete MySQL DDL & seed data
├── index.php                 # Storefront homepage
├── product.php               # Product detail page
├── cart.php                  # Shopping cart page
├── cart_action.php           # Cart action handler
├── checkout.php              # Checkout form
├── process_order.php         # Order transaction handler
├── login.php                 # User login page
├── register.php              # Account registration
├── logout.php                # Logout session handler
├── order_success.php         # Printable order receipt
└── README.md                 # Project documentation
```
