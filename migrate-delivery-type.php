<?php
/* Run once on each database before deploying the updated checkout/admin:
 * php migrate-delivery-type.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/db.php';

$column = $conn->query("SHOW COLUMNS FROM orders LIKE 'delivery_type'");
if ($column->num_rows === 0) {
    $conn->query(
        "ALTER TABLE orders ADD COLUMN delivery_type ENUM('delivery', 'pickup') NOT NULL DEFAULT 'delivery'"
    );
    echo "Added orders.delivery_type; existing orders remain delivery.\n";
} else {
    echo "orders.delivery_type already exists.\n";
}