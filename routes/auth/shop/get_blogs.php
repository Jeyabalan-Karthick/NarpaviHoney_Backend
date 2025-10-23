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

// Fetch all blogs
try {
    $stmt = $conn->prepare("SELECT id, title, slug, content, image, created_at FROM blogs ORDER BY created_at DESC");
    if (!$stmt) {
        echo json_encode(["success" => false, "message" => "Database error: " . $conn->error]);
        exit;
    }
    
    if (!$stmt->execute()) {
        echo json_encode(["success" => false, "message" => "Query execution failed: " . $stmt->error]);
        exit;
    }
    
    $result = $stmt->get_result();
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Database error: " . $e->getMessage()]);
    exit;
}

$blogs = [];
while ($row = $result->fetch_assoc()) {
    $blogs[] = $row;
}

if (count($blogs) > 0) {
    echo json_encode(["success" => true, "blogs" => $blogs]);
} else {
    echo json_encode(["success" => false, "message" => "No blogs found"]);
}

$stmt->close();
$conn->close();
