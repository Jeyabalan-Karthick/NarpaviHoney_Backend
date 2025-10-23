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
        $wishlist_item_id = intval($input['wishlist_item_id'] ?? 0);
        if (!$wishlist_item_id) { echo json_encode(['success'=>false,'message'=>'wishlist_item_id is required']); exit; }

        $result = Wishlist::removeWishlistItem($wishlist_item_id);
        echo json_encode($result);
    } catch (Exception $e) {
        error_log('Remove Wishlist Item API Error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Internal server error']);
    }
};



