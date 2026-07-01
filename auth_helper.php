<?php

function validate_token($pdo) {
    $auth_header = null;

    if (isset($_SERVER['Authorization'])) {
        $auth_header = trim($_SERVER['Authorization']);
    } elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $auth_header = trim($_SERVER['HTTP_AUTHORIZATION']);
    } elseif (function_exists('apache_request_headers')) {
        $requestHeaders = apache_request_headers();
        $requestHeaders = array_combine(array_map('ucwords', array_keys($requestHeaders)), array_values($requestHeaders));
        if (isset($requestHeaders['Authorization'])) {
            $auth_header = trim($requestHeaders['Authorization']);
        }
    }

    if ($auth_header != null) {
        if (preg_match('/Bearer\s(\S+)/', $auth_header, $matches)) {
            $token = $matches[1];
            $stmt = $pdo->prepare("SELECT id FROM users WHERE token = ?");
            $stmt->execute([$token]);
            $user = $stmt->fetch();
            if ($user) {
                return $user['id'];
            }
        }
    }
    
    // If we reach here, token is invalid or missing
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Invalid or missing token']);
    exit();
}
?>
