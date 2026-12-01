<?php
session_start();
header('Content-Type: application/json');
require '../config.php';

$last_id = isset($_GET['last_id']) ? (int)$_GET['last_id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE id > ? ORDER BY id DESC');
$stmt->execute([$last_id]);
$new_notifs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$unread_count = $pdo->query('SELECT COUNT(*) FROM notifications WHERE is_read = 0')->fetchColumn();

$recent = [];
if ($last_id == 0) {
    $recent = $pdo->query('SELECT * FROM notifications ORDER BY id DESC LIMIT 50')->fetchAll(PDO::FETCH_ASSOC);
    $new_notifs = [];
}

echo json_encode(['new' => $new_notifs, 'recent' => $recent, 'unread' => $unread_count]);
?>
