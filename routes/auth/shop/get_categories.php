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

// Check if shop_id is provided
if (!isset($_GET['shop_id'])) {
    echo json_encode(["success" => false, "message" => "shop_id is required"]);
    exit;
}

// Check database connection
if (!$conn) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

$shop_id = intval($_GET['shop_id']);

// Prepare statement to fetch categories
try {
    $stmt = $conn->prepare("SELECT id, name, slug FROM categories WHERE shop_id = ?");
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

$categories = [];
while ($row = $result->fetch_assoc()) {
    $categories[] = $row;
}

if (count($categories) > 0) {
    echo json_encode(["success" => true, "categories" => $categories]);
} else {
    echo json_encode(["success" => false, "message" => "No categories found"]);
}

$stmt->close();
$conn->close();
