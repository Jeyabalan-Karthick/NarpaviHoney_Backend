<?php
require_once '../../../config/db.php';

// Set CORS headers
header('Access-Control-Allow-Origin: http://127.0.0.1:5500');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');
header('Content-Type: application/json');

${basename(__FILE__, '.php')} = function () {
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        echo json_encode(["success" => false, "message" => "Invalid request method"]);
        exit;
    }

         // $conn = Database::getConnection();

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;

if ($user_id === 0) {
    echo json_encode(["success" => false, "message" => "user_id is required"]);
    exit;
}

// Fetch cart items with product details
$stmt = $conn->prepare("
    SELECT c.id AS cart_id, c.quantity, 
           p.id AS product_id, p.name, p.price, p.stock, p.is_new_arrival, 
           (p.price * c.quantity) AS subtotal
    FROM cart c
    INNER JOIN products p ON c.product_id = p.id
    WHERE c.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$cart_items = [];
$total = 0;

while ($row = $result->fetch_assoc()) {
    // Fetch main image for each product
    $img_stmt = $conn->prepare("SELECT image_path FROM product_images WHERE product_id = ? LIMIT 1");
    $img_stmt->bind_param("i", $row['product_id']);
    $img_stmt->execute();
    $img_result = $img_stmt->get_result();
    $img_row = $img_result->fetch_assoc();
    $row['image'] = $img_row ? $img_row['image_path'] : null;
    $img_stmt->close();

    $total += $row['subtotal'];
    $cart_items[] = $row;
}

if (count($cart_items) > 0) {
    echo json_encode([
        "success" => true,
        "cart" => $cart_items,
        "total_amount" => $total
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Cart is empty"]);
}

$stmt->close();
$conn->close();
};
