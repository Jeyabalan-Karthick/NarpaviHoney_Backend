<?php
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

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["success" => false, "message" => "Invalid request method"]);
        exit;
    }

         // $conn = Database::getConnection();

    // Collect input
    $shop_id       = isset($_POST['shop_id']) ? intval($_POST['shop_id']) : 0;
    $category_id   = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;
    $name          = isset($_POST['name']) ? trim($_POST['name']) : '';
    $slug          = isset($_POST['slug']) ? trim($_POST['slug']) : '';
    $description   = isset($_POST['description']) ? trim($_POST['description']) : '';
    $product_description = isset($_POST['product_description']) ? trim($_POST['product_description']) : '';
    $benefits      = isset($_POST['benefits']) ? trim($_POST['benefits']) : '';
    $how_to_use    = isset($_POST['how_to_use']) ? trim($_POST['how_to_use']) : '';
    $price         = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $variations    = isset($_POST['variations']) ? $_POST['variations'] : '';
    $stock         = isset($_POST['stock']) ? intval($_POST['stock']) : 0;
    $is_new_arrival = isset($_POST['is_new_arrival']) ? 1 : 0;
    $status        = isset($_POST['status']) ? $_POST['status'] : 'active';

    // Validate and process variations JSON
    if (!empty($variations)) {
        // Try to decode the JSON to validate it
        $decoded_variations = json_decode($variations, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo json_encode(["success" => false, "message" => "Invalid variations JSON format"]);
            exit;
        }
        // If valid JSON but empty array, set to empty JSON array
        if (empty($decoded_variations)) {
            $variations = '[]';
        }
    } else {
        // If no variations provided, set to empty JSON array
        $variations = '[]';
    }

    // Validate
    if ($shop_id === 0 || $category_id === 0 || $name === '' || $slug === '' || $price <= 0) {
        echo json_encode(["success" => false, "message" => "Missing or invalid product details"]);
        exit;
    }

    // Insert product
    $stmt = $conn->prepare("INSERT INTO products 
    (shop_id, category_id, name, slug, description, product_description, benefits, how_to_use, price, variations, stock, is_new_arrival, status) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissssssdsiis", $shop_id, $category_id, $name, $slug, $description, $product_description, $benefits, $how_to_use, $price, $variations, $stock, $is_new_arrival, $status);


    if ($stmt->execute()) {
        $product_id = $stmt->insert_id;

        // Handle multiple images (up to 4)
        if (!empty($_FILES['images']['name'][0])) {
            // Use relative path for XAMPP/Windows
            $upload_dir = __DIR__ . "/../../uploads/products/";
            if (!is_dir($upload_dir)) {
                // Create directory with proper permissions
                if (!mkdir($upload_dir, 0755, true)) {
                    echo json_encode(["success" => false, "message" => "Failed to create upload directory"]);
                    exit;
                }
            }

            $image_count = count($_FILES['images']['name']);
            $uploaded_count = 0;

            for ($i = 0; $i < $image_count && $i < 4; $i++) {
                if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
                    $image_name = time() . "_" . basename($_FILES['images']['name'][$i]);
                    $target_path = $upload_dir . $image_name;

                    if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $target_path)) {
                        $img_stmt = $conn->prepare("INSERT INTO product_images (product_id, image_path) VALUES (?, ?)");
                        $img_stmt->bind_param("is", $product_id, $image_name);
                        if ($img_stmt->execute()) {
                            $uploaded_count++;
                        }
                        $img_stmt->close();
                    }
                }
            }
        }

        $message = "Product added successfully";
        if (isset($uploaded_count) && $uploaded_count > 0) {
            $message .= " with {$uploaded_count} image(s)";
        }
        echo json_encode(["success" => true, "message" => $message, "product_id" => $product_id]);
    } else {
        echo json_encode(["success" => false, "message" => "Error: " . $stmt->error]);
    }

$stmt->close();
$conn->close();
