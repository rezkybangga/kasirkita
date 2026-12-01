<?php
/**
 * Helper to send FCM Notifications using HTTP v1 API (No Composer required)
 */

function get_fcm_access_token($service_account_path) {
    if (!file_exists($service_account_path)) return null;
    $key_data = json_decode(file_get_contents($service_account_path), true);
    if (!$key_data) return null;

    $header = json_encode(['alg' => 'RS256', 'typ' => 'JWT']);
    $now = time();
    $claim = json_encode([
        'iss' => $key_data['client_email'],
        'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => 'https://oauth2.googleapis.com/token',
        'exp' => $now + 3600,
        'iat' => $now
    ]);

    $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
    $base64UrlClaim = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($claim));
    $signature_input = $base64UrlHeader . '.' . $base64UrlClaim;

    $signature = '';
    openssl_sign($signature_input, $signature, $key_data['private_key'], 'sha256WithRSAEncryption');
    $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
    
    $jwt = $signature_input . '.' . $base64UrlSignature;

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion' => $jwt
    ]));
    
    $res = curl_exec($ch);
    curl_close($ch);
    
    $token_data = json_decode($res, true);
    return $token_data['access_token'] ?? null;
}

function sendFCMNotification($pdo, $title, $body, $url = '/') {
    // IMPORTANT: SET THIS TO YOUR SERVICE ACCOUNT JSON PATH
    $service_account_path = __DIR__ . '/../firebase-adminsdk.json';
    
    // IMPORTANT: SET THIS TO YOUR FIREBASE PROJECT ID
    $project_id = 'PROJECT_ID_ANDA_DISINI';

    $access_token = get_fcm_access_token($service_account_path);
    if (!$access_token || $project_id === 'PROJECT_ID_ANDA_DISINI') {
        error_log("FCM Configuration Missing");
        return false;
    }

    $stmt = $pdo->query("SELECT token FROM fcm_tokens");
    $tokens = $stmt->fetchAll(PDO::FETCH_COLUMN);

    if (empty($tokens)) return false;

    $url_endpoint = "https://fcm.googleapis.com/v1/projects/{$project_id}/messages:send";
    
    $success = 0;
    foreach ($tokens as $token) {
        $message = [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body
                ],
                'webpush' => [
                    'fcm_options' => [
                        'link' => $url
                    ]
                ]
            ]
        ];

        $ch = curl_init($url_endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $access_token,
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($message));
        $result = curl_exec($ch);
        curl_close($ch);
        
        $resObj = json_decode($result, true);
        if(isset($resObj['name'])) $success++;
    }
    return $success;
}