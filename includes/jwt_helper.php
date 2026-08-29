<?php
/**
 * JWT Helper using HMAC-SHA256
 */
define('JWT_SECRET_KEY', 'DeepTechHealthcareSolutionsEnterpriseSecretKey2026');

function base64UrlEncode($data) {
    return str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($data));
}

function base64UrlDecode($data) {
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $padlen = 4 - $remainder;
        $data .= str_repeat('=', $padlen);
    }
    return base64_decode(str_replace(['-', '_'], ['+', '/'], $data));
}

function generateJWT($payload) {
    $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
    
    $base64UrlHeader = base64UrlEncode($header);
    $base64UrlPayload = base64UrlEncode(json_encode($payload));
    
    $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, JWT_SECRET_KEY, true);
    $base64UrlSignature = base64UrlEncode($signature);
    
    return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
}

function verifyJWT($jwt) {
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) {
        return false;
    }
    
    list($header, $payload, $signature) = $parts;
    
    $validSignature = hash_hmac('sha256', $header . "." . $payload, JWT_SECRET_KEY, true);
    $base64UrlSignature = base64UrlEncode($validSignature);
    
    if (!hash_equals($base64UrlSignature, $signature)) {
        return false;
    }
    
    $payloadData = json_decode(base64UrlDecode($payload), true);
    if (isset($payloadData['exp']) && $payloadData['exp'] < time()) {
        return false; // Expired
    }
    
    return $payloadData;
}
