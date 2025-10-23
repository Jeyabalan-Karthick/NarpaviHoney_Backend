<?php
require_once '../../../config/db.php';

// Set CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json');

${basename(__FILE__, '.php')} = function () {
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(200);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["success" => false, "message" => "Invalid request method"]);
        exit;
    }

         // $conn = Database::getConnection();

$user_id    = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$quantity   = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

if ($user_id === 0 || $product_id === 0) {
    echo json_encode(["success" => false, "message" => "user_id and product_id are required"]);
    exit;
}

// Check if product already in cart
$stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update quantity if already exists
    $row = $result->fetch_assoc();
    $new_quantity = $row['quantity'] + $quantity;

    $update_stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
    $update_stmt->bind_param("ii", $new_quantity, $row['id']);
    $update_stmt->execute();
    $update_stmt->close();

    echo json_encode(["success" => true, "message" => "Cart updated successfully"]);
} else {
    // Insert new cart item
    $insert_stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
    $insert_stmt->bind_param("iii", $user_id, $product_id, $quantity);

    if ($insert_stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Product added to cart"]);
    } else {
        echo json_encode(["success" => false, "message" => "Error: " . $insert_stmt->error]);
    }

    $insert_stmt->close();
}

$stmt->close();
$conn->close();
};
