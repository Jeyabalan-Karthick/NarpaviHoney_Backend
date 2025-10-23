<?php
${basename(__FILE__, '.php')} = function () {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

    try {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success'=>false,'message'=>'Method not allowed']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $user_id = intval($input['user_id'] ?? 0);
        $product_id = intval($input['product_id'] ?? 0);
        $session_id = $input['session_id'] ?? null;

        if (!$product_id) { echo json_encode(['success'=>false,'message'=>'Product ID is required']); exit; }
        if ($user_id == 0 && !$session_id) { echo json_encode(['success'=>false,'message'=>'Session ID is required for guest users']); exit; }

        $result = Wishlist::addToWishlist($user_id, $product_id, $session_id);
        echo json_encode($result);

    } catch (Exception $e) {
        error_log('Add to Wishlist API Error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Internal server error']);
    }
};



