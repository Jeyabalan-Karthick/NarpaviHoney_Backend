<?php
// Disable error display to prevent HTML output
error_reporting(0);
ini_set('display_errors', 0);

require_once '../../../config/db.php';

// Set CORS headers
header('Access-Control-Allow-Origin: http://127.0.0.1:5500');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
    exit;
}

// Check database connection
if (!$conn) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$shop_id = isset($_GET['shop_id']) ? intval($_GET['shop_id']) : 0;

if ($user_id === 0 && $shop_id === 0) {
    echo json_encode(["success" => false, "message" => "user_id or shop_id is required"]);
    exit;
}

// Fetch orders - for user_id (customer view) or shop_id (admin view)
try {
    if ($user_id > 0) {
        // Customer view - get their orders
        $order_stmt = $conn->prepare("
            SELECT id AS order_id, total_amount, status, created_at
            FROM orders
            WHERE user_id = ?
            ORDER BY created_at DESC
        ");
        if (!$order_stmt) {
            echo json_encode(["success" => false, "message" => "Database error: " . $conn->error]);
            exit;
        }
        $order_stmt->bind_param("i", $user_id);
    } else {
        // Admin view - get all orders for this shop
        $order_stmt = $conn->prepare("
            SELECT o.id AS order_id, o.total_amount, o.status, o.created_at, 
                   u.name AS customer_name, u.email AS customer_email
            FROM orders o
            INNER JOIN order_items oi ON o.id = oi.order_id
            INNER JOIN products p ON oi.product_id = p.id
            INNER JOIN users u ON o.user_id = u.id
            WHERE p.shop_id = ?
            GROUP BY o.id
            ORDER BY o.created_at DESC
        ");
        if (!$order_stmt) {
            echo json_encode(["success" => false, "message" => "Database error: " . $conn->error]);
            exit;
        }
        $order_stmt->bind_param("i", $shop_id);
    }
    
    if (!$order_stmt->execute()) {
        echo json_encode(["success" => false, "message" => "Query execution failed: " . $order_stmt->error]);
        exit;
    }
    
    $order_result = $order_stmt->get_result();
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
    exit;
}

$orders = [];
while ($order = $order_result->fetch_assoc()) {
    $order_id = $order['order_id'];

    // Fetch items for this order
    try {
        $items_stmt = $conn->prepare("
            SELECT oi.product_id, oi.quantity, oi.price, p.name, p.slug
            FROM order_items oi
            INNER JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = ?
        ");
        if (!$items_stmt) {
            // If items query fails, continue with empty items
            $order['items'] = [];
            $order['items_count'] = 0;
            $orders[] = $order;
            continue;
        }
        
        $items_stmt->bind_param("i", $order_id);
        if (!$items_stmt->execute()) {
            // If execution fails, continue with empty items
            $order['items'] = [];
            $order['items_count'] = 0;
            $orders[] = $order;
            $items_stmt->close();
            continue;
        }
        
        $items_result = $items_stmt->get_result();

        $items = [];
        $items_count = 0;
        while ($item = $items_result->fetch_assoc()) {
            $items[] = $item;
            $items_count += $item['quantity'];
        }
        $items_stmt->close();

        $order['items'] = $items;
        $order['items_count'] = $items_count;
        $orders[] = $order;
    } catch (Exception $e) {
        // If items query fails, continue with empty items
        $order['items'] = [];
        $order['items_count'] = 0;
        $orders[] = $order;
    }
}

if (count($orders) > 0) {
    echo json_encode(["success" => true, "orders" => $orders]);
} else {
    echo json_encode(["success" => false, "message" => "No orders found"]);
}

$order_stmt->close();
$conn->close();
