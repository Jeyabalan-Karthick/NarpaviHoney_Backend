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

         // $conn = Database::getConnection();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["success" => false, "message" => "Invalid request method"]);
        exit;
    }

    // Collect input
    $shop_id = isset($_POST['shop_id']) ? intval($_POST['shop_id']) : 0;
    $name    = isset($_POST['name']) ? trim($_POST['name']) : '';
    $slug    = isset($_POST['slug']) ? trim($_POST['slug']) : '';
    $edit    = isset($_POST['edit']) ? $_POST['edit'] : '0';
    $delete  = isset($_POST['delete']) ? $_POST['delete'] : '0';
    $id      = isset($_POST['id']) ? intval($_POST['id']) : 0;

    // Debug logging
    error_log("Category API - Edit mode: " . $edit);
    error_log("Category API - Delete mode: " . $delete);
    error_log("Category API - ID: " . $id);
    error_log("Category API - Name: " . $name);
    error_log("Category API - Slug: " . $slug);

    if ($delete === '1') {
        // Delete mode
        if ($id === 0) {
            echo json_encode(["success" => false, "message" => "Category ID is required for deletion"]);
            exit;
        }

        // Delete category
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(["success" => true, "message" => "Category deleted successfully"]);
            } else {
                echo json_encode(["success" => false, "message" => "Category not found or already deleted"]);
            }
        } else {
            echo json_encode(["success" => false, "message" => "Error: " . $stmt->error]);
        }
    } elseif ($edit === '1') {
        // Edit mode
        if ($id === 0) {
            echo json_encode(["success" => false, "message" => "Category ID is required for editing"]);
            exit;
        }

        // Update category
        $stmt = $conn->prepare("UPDATE categories SET name = ?, slug = ? WHERE id = ?");
        $stmt->bind_param("ssi", $name, $slug, $id);

        if ($stmt->execute()) {
            echo json_encode(["success" => true, "message" => "Category updated successfully"]);
        } else {
            echo json_encode(["success" => false, "message" => "Error: " . $stmt->error]);
        }
    } else {
        // Add mode
        if ($shop_id === 0) {
            echo json_encode(["success" => false, "message" => "shop_id is required"]);
            exit;
        }

        // Insert category
        $stmt = $conn->prepare("INSERT INTO categories (shop_id, name, slug) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $shop_id, $name, $slug);

        if ($stmt->execute()) {
            echo json_encode(["success" => true, "message" => "Category added successfully"]);
        } else {
            echo json_encode(["success" => false, "message" => "Error: " . $stmt->error]);
        }
    }

$stmt->close();
$conn->close();
