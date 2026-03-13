<?php
require_once 'db.php';

$telegramId = $_GET['telegramId'] ?? '';

if (!$telegramId) {
    http_response_code(400);
    echo json_encode(['error' => 'telegramId required']);
    exit;
}

// Проверяем активные ключи у пользователя
$stmt = $pdo->prepare("
    SELECT v.*, p.plan_name, p.months 
    FROM vpn_keys v
    LEFT JOIN plans p ON v.host_name = p.host_name 
    WHERE v.user_id = ? AND v.expiry_date > datetime('now')
    ORDER BY v.expiry_date DESC
    LIMIT 1
");
$stmt->execute([$telegramId]);
$subscription = $stmt->fetch();

if ($subscription) {
    echo json_encode([
        'active' => true,
        'plan' => $subscription['plan_name'] ?? 'Unknown',
        'expiry_date' => $subscription['expiry_date'],
        'days_left' => round((strtotime($subscription['expiry_date']) - time()) / 86400)
    ]);
} else {
    echo json_encode(['active' => false]);
}
?>
