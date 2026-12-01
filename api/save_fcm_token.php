<?php
session_start();
require_once '../config.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$token = $data['token'] ?? '';
$user_id = $_SESSION['user_id'] ?? null;

if (empty($token)) {
    echo json_encode(['success' => false, 'message' => 'Token kosong']);
    exit;
}

try {
    $stmt = $pdo->prepare("INSERT INTO fcm_tokens (user_id, token) VALUES (?, ?) ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), updated_at = CURRENT_TIMESTAMP");
    $stmt->execute([$user_id, $token]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}