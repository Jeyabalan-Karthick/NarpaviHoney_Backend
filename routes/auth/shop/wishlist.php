<?php
/**
 * Wishlist API Endpoints
 * 
 * This file handles all wishlist-related operations:
 * - POST /wishlist/add - Add product to wishlist
 * - POST /wishlist/remove - Remove product from wishlist
 * - GET /wishlist/count - Get wishlist item count for user
 * - GET /wishlist/list - Get wishlist products with details
 */

// Include database configuration
require_once '../../../config/db.php';

// Set content type to JSON
header('Content-Type: application/json');

// Enable CORS for frontend
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Get request method and action
$method = $_SERVER['REQUEST_METHOD'];

// Get action from URL parameter or POST data
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// If no action in URL, try to extract from path
if (empty($action)) {
    $request_uri = $_SERVER['REQUEST_URI'];
    $path = parse_url($request_uri, PHP_URL_PATH);
    $path_parts = explode('/', trim($path, '/'));
    $action = end($path_parts);
}


function sendResponse($success, $message, $data = null, $status_code = 200) {
    http_response_code($status_code);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}


function validateRequired($params, $required_fields) {
    foreach ($required_fields as $field) {
        if (!isset($params[$field]) || empty($params[$field])) {
            return "Missing required field: $field";
        }
    }
    return null;
}

/**
 * Check if user exists
 */
function userExists($user_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

function productExists($product_id) {
    global $conn;
    $stmt = $conn->prepare("SELECT id FROM products WHERE id = ? AND status = 'active'");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows > 0;
}

/**
 * Add product to wishlist
 */
function addToWishlist($user_id, $product_id) {
    global $conn;
    
    // Check if already in wishlist
    $stmt = $conn->prepare("SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        return ['success' => false, 'message' => 'Product already in wishlist'];
    }
    
    // Add to wishlist
    $stmt = $conn->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $user_id, $product_id);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Product added to wishlist successfully'];
    } else {
        return ['success' => false, 'message' => 'Failed to add product to wishlist'];
    }
}

/**
 * Remove product from wishlist
 */
function removeFromWishlist($user_id, $product_id) {
    global $conn;
    
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $user_id, $product_id);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            return ['success' => true, 'message' => 'Product removed from wishlist successfully'];
        } else {
            return ['success' => false, 'message' => 'Product not found in wishlist'];
        }
    } else {
        return ['success' => false, 'message' => 'Failed to remove product from wishlist'];
    }
}

/**
 * Get wishlist count for user
 */
function getWishlistCount($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM wishlist WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    return ['success' => true, 'count' => (int)$row['count']];
}

/**
 * Get wishlist products with details
 */
function getWishlistProducts($user_id) {
    global $conn;
    
    $stmt = $conn->prepare("
        SELECT 
            w.id as wishlist_id,
            w.created_at as added_date,
            p.id as product_id,
            p.name as product_name,
            p.price as product_price,
            p.description as product_description,
            p.product_description as product_details,
            p.benefits as product_benefits,
            p.how_to_use as product_how_to_use,
            p.stock as product_stock,
            p.is_new_arrival,
            c.name as category_name,
            pi.image_path as product_image
        FROM wishlist w
        JOIN products p ON w.product_id = p.id
        LEFT JOIN categories c ON p.category_id = c.id
        LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_primary = 1
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC
    ");
    
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        // Get all images for the product
        $image_stmt = $conn->prepare("SELECT image_path FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC");
        $image_stmt->bind_param("i", $row['product_id']);
        $image_stmt->execute();
        $image_result = $image_stmt->get_result();
        
        $images = [];
        while ($image_row = $image_result->fetch_assoc()) {
            $images[] = $image_row['image_path'];
        }
        
        // Get product variations
        $variation_stmt = $conn->prepare("SELECT quantity, amount, strike_amount FROM product_variations WHERE product_id = ? ORDER BY amount ASC");
        $variation_stmt->bind_param("i", $row['product_id']);
        $variation_stmt->execute();
        $variation_result = $variation_stmt->get_result();
        
        $variations = [];
        while ($variation_row = $variation_result->fetch_assoc()) {
            $variations[] = [
                'quantity' => $variation_row['quantity'],
                'amount' => (float)$variation_row['amount'],
                'strike_amount' => $variation_row['strike_amount'] ? (float)$variation_row['strike_amount'] : null
            ];
        }
        
        $products[] = [
            'wishlist_id' => (int)$row['wishlist_id'],
            'product_id' => (int)$row['product_id'],
            'name' => $row['product_name'],
            'price' => (float)$row['product_price'],
            'description' => $row['product_description'],
            'product_description' => $row['product_details'],
            'benefits' => $row['product_benefits'],
            'how_to_use' => $row['product_how_to_use'],
            'stock' => (int)$row['product_stock'],
            'is_new_arrival' => (bool)$row['is_new_arrival'],
            'category_name' => $row['category_name'],
            'images' => $images,
            'variations' => $variations,
            'added_date' => $row['added_date']
        ];
    }
    
    return ['success' => true, 'products' => $products];
}

// Main request handling
try {
    // Get request data
    $input_data = [];
    if ($method === 'POST') {
        $input_data = $_POST;
    } elseif ($method === 'GET') {
        $input_data = $_GET;
    }
    
    // Route to appropriate handler based on action
    switch ($action) {
        case 'add':
            if ($method !== 'POST') {
                sendResponse(false, 'Method not allowed', null, 405);
            }
            
            // Validate required fields
            $error = validateRequired($input_data, ['user_id', 'product_id']);
            if ($error) {
                sendResponse(false, $error, null, 400);
            }
            
            $user_id = (int)$input_data['user_id'];
            $product_id = (int)$input_data['product_id'];
            
            // Validate user and product exist
            if (!userExists($user_id)) {
                sendResponse(false, 'User not found', null, 404);
            }
            
            if (!productExists($product_id)) {
                sendResponse(false, 'Product not found or inactive', null, 404);
            }
            
            // Add to wishlist
            $result = addToWishlist($user_id, $product_id);
            sendResponse($result['success'], $result['message']);
            break;
            
        case 'remove':
            if ($method !== 'POST') {
                sendResponse(false, 'Method not allowed', null, 405);
            }
            
            // Validate required fields
            $error = validateRequired($input_data, ['user_id', 'product_id']);
            if ($error) {
                sendResponse(false, $error, null, 400);
            }
            
            $user_id = (int)$input_data['user_id'];
            $product_id = (int)$input_data['product_id'];
            
            // Validate user exists
            if (!userExists($user_id)) {
                sendResponse(false, 'User not found', null, 404);
            }
            
            // Remove from wishlist
            $result = removeFromWishlist($user_id, $product_id);
            sendResponse($result['success'], $result['message']);
            break;
            
        case 'count':
            if ($method !== 'GET') {
                sendResponse(false, 'Method not allowed', null, 405);
            }
            
            // Validate required fields
            $error = validateRequired($input_data, ['user_id']);
            if ($error) {
                sendResponse(false, $error, null, 400);
            }
            
            $user_id = (int)$input_data['user_id'];
            
            // Validate user exists
            if (!userExists($user_id)) {
                sendResponse(false, 'User not found', null, 404);
            }
            
            // Get wishlist count
            $result = getWishlistCount($user_id);
            sendResponse($result['success'], 'Wishlist count retrieved successfully', ['count' => $result['count']]);
            break;
            
        case 'list':
            if ($method !== 'GET') {
                sendResponse(false, 'Method not allowed', null, 405);
            }
            
            // Validate required fields
            $error = validateRequired($input_data, ['user_id']);
            if ($error) {
                sendResponse(false, $error, null, 400);
            }
            
            $user_id = (int)$input_data['user_id'];
            
            // Validate user exists
            if (!userExists($user_id)) {
                sendResponse(false, 'User not found', null, 404);
            }
            
            // Get wishlist products
            $result = getWishlistProducts($user_id);
            sendResponse($result['success'], 'Wishlist products retrieved successfully', ['products' => $result['products']]);
            break;
            
        default:
            sendResponse(false, 'Invalid action. Available actions: add, remove, count, list', null, 400);
            break;
    }
    
} catch (Exception $e) {
    error_log("Wishlist API Error: " . $e->getMessage());
    sendResponse(false, 'Internal server error', null, 500);
}
?>
