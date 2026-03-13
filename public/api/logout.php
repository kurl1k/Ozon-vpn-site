<?php
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$token = $data['token'] ?? '';

if ($token) {
    $stmt = $pdo->prepare("DELETE FROM sessions WHERE token = ?");
    $stmt->execute([$token]);
}

echo json_encode(['success' => true]);
?>
