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
    $product_id    = isset($_POST['id']) ? intval($_POST['id']) : (isset($_POST['product_id']) ? intval($_POST['product_id']) : 0);
    $name          = isset($_POST['name']) ? trim($_POST['name']) : '';
    $slug          = isset($_POST['slug']) ? trim($_POST['slug']) : '';
    $description   = isset($_POST['description']) ? trim($_POST['description']) : '';
    $product_description = isset($_POST['product_description']) ? trim($_POST['product_description']) : '';
    $benefits      = isset($_POST['benefits']) ? trim($_POST['benefits']) : '';
    $how_to_use    = isset($_POST['how_to_use']) ? trim($_POST['how_to_use']) : '';
    $price         = isset($_POST['price']) ? floatval($_POST['price']) : 0;
    $variations    = isset($_POST['variations']) ? $_POST['variations'] : '';
    $stock         = isset($_POST['stock']) ? intval($_POST['stock']) : 0;
    $is_new_arrival = isset($_POST['is_new_arrival']) && $_POST['is_new_arrival'] !== '' ? 1 : 0;
    $category_id   = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;
    $status        = isset($_POST['status']) ? $_POST['status'] : 'active';

    // Debug: Log the variations data received
    error_log("Edit Product API - Raw variations received: " . $variations);
    
    // Validate and process variations JSON
    if (!empty($variations)) {
        // Try to decode the JSON to validate it
        $decoded_variations = json_decode($variations, true);
        error_log("Edit Product API - Decoded variations: " . json_encode($decoded_variations));
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Edit Product API - JSON decode error: " . json_last_error_msg());
            echo json_encode(["success" => false, "message" => "Invalid variations JSON format"]);
            exit;
        }
        // If valid JSON but empty array, set to empty JSON array
        if (empty($decoded_variations)) {
            $variations = '[]';
        } else {
            // Re-encode to ensure proper JSON format
            $variations = json_encode($decoded_variations);
        }
    } else {
        // If no variations provided, set to empty JSON array
        $variations = '[]';
    }
    
    error_log("Edit Product API - Final variations to save: " . $variations);
    error_log("Edit Product API - Variations JSON is valid: " . (json_decode($variations) !== null ? 'YES' : 'NO'));


    // Validate
    if ($product_id === 0 || $name === '' || $slug === '' || $price <= 0 || $category_id === 0) {
        $error_details = [];
        if ($product_id === 0) $error_details[] = "Product ID is required";
        if ($name === '') $error_details[] = "Product name is required";
        if ($slug === '') $error_details[] = "Product slug is required";
        if ($price <= 0) $error_details[] = "Product price must be greater than 0";
        if ($category_id === 0) $error_details[] = "Product category is required";
        
        error_log("Edit Product API - Validation failed: " . implode(", ", $error_details));
        echo json_encode(["success" => false, "message" => "Missing or invalid product details: " . implode(", ", $error_details)]);
        exit;
    }

    // Debug: Log all parameters before database update
    error_log("Edit Product API - Product ID: " . $product_id);
    error_log("Edit Product API - Name: " . $name);
    error_log("Edit Product API - Variations JSON: " . $variations);
    error_log("Edit Product API - Variations length: " . strlen($variations));
    
    // Check the current variations in the database before update
    $check_stmt = $conn->prepare("SELECT variations FROM products WHERE id = ?");
    $check_stmt->bind_param("i", $product_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    if ($check_row = $check_result->fetch_assoc()) {
        error_log("Edit Product API - Current variations in DB: " . $check_row['variations']);
    }
    $check_stmt->close();
    
    // Check the column definition for variations
    $col_check = $conn->query("SHOW COLUMNS FROM products LIKE 'variations'");
    if ($col_row = $col_check->fetch_assoc()) {
        error_log("Edit Product API - Variations column type: " . $col_row['Type']);
    }
    
    // Test variations data before update
    error_log("Edit Product API - Testing variations data: " . $variations);
    
    // Update product
    $stmt = $conn->prepare("UPDATE products 
    SET name = ?, slug = ?, description = ?, product_description = ?, benefits = ?, how_to_use = ?, price = ?, variations = ?, stock = ?, is_new_arrival = ?, category_id = ?, status = ?
    WHERE id = ?");
    
    // Debug: Log the bind_param string
    error_log("Edit Product API - Bind param string: ssssssdsiiisi");
    error_log("Edit Product API - Number of parameters: 13");
    
    $stmt->bind_param("ssssssdsiiisi", $name, $slug, $description, $product_description, $benefits, $how_to_use, $price, $variations, $stock, $is_new_arrival, $category_id, $status, $product_id);

    if ($stmt->execute()) {
        error_log("Edit Product API - Database update successful");
        
        // Verify the variations were saved correctly
        $verify_stmt = $conn->prepare("SELECT variations FROM products WHERE id = ?");
        $verify_stmt->bind_param("i", $product_id);
        $verify_stmt->execute();
        $verify_result = $verify_stmt->get_result();
        if ($verify_row = $verify_result->fetch_assoc()) {
            error_log("Edit Product API - Variations saved in DB: " . $verify_row['variations']);
            
            // If variations are empty, try a direct update
            if (empty($verify_row['variations']) || $verify_row['variations'] === '[]') {
                error_log("Edit Product API - Variations appear to be empty, attempting direct update");
                $direct_stmt = $conn->prepare("UPDATE products SET variations = ? WHERE id = ?");
                $direct_stmt->bind_param("si", $variations, $product_id);
                if ($direct_stmt->execute()) {
                    error_log("Edit Product API - Direct variations update successful");
                    
                    // Verify again after direct update
                    $verify2_stmt = $conn->prepare("SELECT variations FROM products WHERE id = ?");
                    $verify2_stmt->bind_param("i", $product_id);
                    $verify2_stmt->execute();
                    $verify2_result = $verify2_stmt->get_result();
                    if ($verify2_row = $verify2_result->fetch_assoc()) {
                        error_log("Edit Product API - Variations after direct update: " . $verify2_row['variations']);
                    }
                    $verify2_stmt->close();
                } else {
                    error_log("Edit Product API - Direct variations update failed: " . $direct_stmt->error);
                }
                $direct_stmt->close();
            }
        }
        $verify_stmt->close();

        // If new images uploaded, replace old ones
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

            // Delete old images from DB
            $conn->query("DELETE FROM product_images WHERE product_id = $product_id");

            // Insert new images (up to 4)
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

        $message = "Product updated successfully";
        if (isset($uploaded_count) && $uploaded_count > 0) {
            $message .= " with {$uploaded_count} new image(s)";
        }
        echo json_encode(["success" => true, "message" => $message]);
    } else {
        error_log("Edit Product API - Database update failed: " . $stmt->error);
        echo json_encode(["success" => false, "message" => "Error: " . $stmt->error]);
    }

$stmt->close();
$conn->close();
