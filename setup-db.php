<?php
/**
 * Auto-installer and database schema migration for Sorini Georgia
 */
$host = "localhost";
$user = "root";
$pass = "mysql";
$db   = "sorini_shop";

$conn = @new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Connection to MySQL failed: " . $conn->connect_error . "\nMake sure your MySQL server is running.");
}

// 1. Create database
$conn->query("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db($db);

// 2. Users table
$conn->query("CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `phone` VARCHAR(50) DEFAULT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// 3. Products table
$conn->query("CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `description` TEXT DEFAULT NULL,
    `image_url` VARCHAR(255) DEFAULT NULL,
    `category` VARCHAR(100) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// 4. Orders table
$conn->query("CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `status` VARCHAR(50) NOT NULL DEFAULT 'pending',
    `total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `ship_name` VARCHAR(255) DEFAULT NULL,
    `ship_phone` VARCHAR(50) DEFAULT NULL,
    `ship_street` VARCHAR(255) DEFAULT NULL,
    `ship_city` VARCHAR(100) DEFAULT NULL,
    `ship_zip` VARCHAR(20) DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `delivery_type` ENUM('delivery', 'pickup') NOT NULL DEFAULT 'delivery',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// 5. Order items table
$conn->query("CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `product_name` VARCHAR(255) NOT NULL,
    `qty` INT NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT `fk_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// 6. Seed sample products if none exist
$check = $conn->query("SELECT COUNT(*) AS c FROM `products`");
if ($check && ($row = $check->fetch_assoc())) {
    if ((int)$row['c'] === 0) {
        $conn->query("INSERT INTO `products` (`name`, `price`, `description`, `image_url`, `category`) VALUES
        ('Sorini Creamo', 14.50, 'იტალიური შოკოლადის კანფეტები ნაზი კრემის შიგთავსით.', 'product_images/creamo.jpg', 'კანფეტი'),
        ('Sorini Florens Red', 18.00, 'დახვეწილი სასაჩუქრე შოკოლადის ნაკრები.', 'product_images/florens_red.jpg', 'სასაჩუქრე და შოკოლადის ნაკრები')");
    }
}

if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    echo "<h2>Success! Database 'sorini_shop' and tables created successfully.</h2>";
    echo "<p><a href='index.php'>Go to Website Home Page &rarr;</a></p>";
}

