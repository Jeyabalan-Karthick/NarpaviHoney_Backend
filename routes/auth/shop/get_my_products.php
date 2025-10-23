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

$shop_id = isset($_GET['shop_id']) ? intval($_GET['shop_id']) : 0;

if ($shop_id === 0) {
    echo json_encode(["success" => false, "message" => "shop_id is required"]);
    exit;
}

// Fetch products with main details
try {
    $stmt = $conn->prepare("
        SELECT p.id, p.name, p.slug, p.description, p.product_description, p.benefits, p.how_to_use, p.price, p.variations, p.stock, p.status, p.is_new_arrival, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.shop_id = ?
        ORDER BY p.created_at DESC
    ");
    if (!$stmt) {
        echo json_encode(["success" => false, "message" => "Database error: " . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("i", $shop_id);
    if (!$stmt->execute()) {
        echo json_encode(["success" => false, "message" => "Query execution failed: " . $stmt->error]);
        exit;
    }
    
    $result = $stmt->get_result();
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
    exit;
}

$products = [];
while ($row = $result->fetch_assoc()) {
    $product_id = $row['id'];

    // Parse variations JSON if it exists
    if (!empty($row['variations'])) {
        $decoded = json_decode($row['variations'], true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $row['variations'] = $decoded;
        } else {
            error_log("JSON decode error for product {$product_id}: " . json_last_error_msg());
            $row['variations'] = [];
        }
    } else {
        $row['variations'] = [];
    }

    // Fetch images for each product
    try {
        $img_stmt = $conn->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
        if ($img_stmt) {
            $img_stmt->bind_param("i", $product_id);
            if ($img_stmt->execute()) {
                $img_result = $img_stmt->get_result();
                $images = [];
                while ($img_row = $img_result->fetch_assoc()) {
                    $images[] = $img_row['image_path'];
                }
                $row['images'] = $images;
            } else {
                $row['images'] = [];
            }
            $img_stmt->close();
        } else {
            $row['images'] = [];
        }
    } catch (Exception $e) {
        $row['images'] = [];
    }

    $products[] = $row;
}

if (count($products) > 0) {
    echo json_encode(["success" => true, "products" => $products]);
} else {
    echo json_encode(["success" => false, "message" => "No products found"]);
}

$stmt->close();
$conn->close();
