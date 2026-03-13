<?php
require_once 'db.php';

$telegramId = $_GET['telegramId'] ?? '';
$sessionToken = $_GET['token'] ?? '';

header('Content-Type: application/json');

if (!$telegramId && !$sessionToken) {
    http_response_code(400);
    echo json_encode(['error' => 'telegramId or token required']);
    exit;
}

if ($sessionToken) {
    try {
        $stmt = $pdo->prepare("SELECT user_id FROM sessions WHERE token = ? AND expires_at > datetime('now')");
        $stmt->execute([$sessionToken]);
        $session = $stmt->fetch();
        if ($session) {
            $telegramId = $session['user_id'];
        } else {
            echo json_encode(['exists' => false, 'error' => 'invalid_token']);
            exit;
        }
    } catch (PDOException $e) {}
}

// Получаем пользователя
try {
    $stmt = $pdo->prepare("SELECT telegram_id, username, total_spent, total_months, trial_used, registration_date, balance, referred_by, referral_balance FROM users WHERE telegram_id = ?");
    $stmt->execute([$telegramId]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    echo json_encode(['error' => 'database_error', 'message' => $e->getMessage()]);
    exit;
}

if (!$user) {
    echo json_encode(['exists' => false]);
    exit;
}

// Получаем ВСЕ активные подписки (ключи) пользователя
try {
    $stmt = $pdo->prepare("
        SELECT 
            v.key_id,
            v.key_email,
            v.expiry_date,
            v.created_date,
            v.host_name,
            CASE 
                WHEN v.key_email LIKE 'trial_%' THEN 'Пробный'
                WHEN v.key_email LIKE 'gift_%' THEN 'Подарок'
                ELSE 'Подписка'
            END as display_name
        FROM vpn_keys v
        WHERE v.user_id = ? AND v.expiry_date > datetime('now')
        ORDER BY v.expiry_date DESC
    ");
    $stmt->execute([$telegramId]);
    $allSubscriptions = $stmt->fetchAll();
} catch (PDOException $e) {
    $allSubscriptions = [];
}

// Получаем названия хостов из таблицы xui_hosts
$hostNames = [];
try {
    $stmt = $pdo->query("SELECT host_name FROM xui_hosts");
    $hosts = $stmt->fetchAll();
    foreach ($hosts as $h) {
        $hostNames[$h['host_name']] = $h['host_name']; // Просто используем имя как есть
    }
} catch (PDOException $e) {}

// Группируем ключи по хостам (БЕЗ дедупликации - показываем ВСЕ)
$subscriptionsByHost = [];
foreach ($allSubscriptions as $sub) {
    $host = $sub['host_name'];
    if (!isset($subscriptionsByHost[$host])) {
        $subscriptionsByHost[$host] = [];
    }
    $subscriptionsByHost[$host][] = $sub;
}

echo json_encode([
    'exists' => true,
    'user' => $user,
    'subscriptions_by_host' => $subscriptionsByHost,
    'host_names' => $hostNames
]);
?>
