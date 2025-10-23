<?php
${basename(__FILE__, '.php')} = function () {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

    try {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo json_encode(['success'=>false,'message'=>'Method not allowed']);
            exit;
        }

        $user_id = intval($_GET['user_id'] ?? 0);
        $session_id = $_GET['session_id'] ?? null;
        if ($user_id == 0 && !$session_id) { echo json_encode(['success'=>false,'message'=>'Session ID is required for guest users']); exit; }

        $result = Wishlist::getWishlistItems($user_id, $session_id);
        echo json_encode($result);

    } catch (Exception $e) {
        error_log('Get Wishlist API Error: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Internal server error']);
    }
};



