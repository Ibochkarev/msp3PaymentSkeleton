<?php

/**
 * Optional package webhook when the provider cabinet allows only one URL.
 * Core URL: {site}/assets/components/minishop3/api.php?route=/api/v1/payment/webhook/{payment_method_id}
 */

$script = dirname(__FILE__, 4) . '/config.core.php';
if (!file_exists($script)) {
    http_response_code(500);
    exit('Config not found');
}
require_once $script;
require_once MODX_CORE_PATH . 'config/' . MODX_CONFIG_KEY . '.inc.php';
require_once MODX_CORE_PATH . 'model/modx/modx.class.php';

$modx = new modX();
$modx->initialize('web');
$modx->getService('error', 'error.modError');
$modx->setLogLevel(modX::LOG_LEVEL_ERROR);
$modx->setLogTarget('FILE');

$corePath = $modx->getOption('msp3paymentskeleton_core_path', null, MODX_CORE_PATH . 'components/msp3paymentskeleton/');
if (file_exists($corePath . 'bootstrap.php')) {
    require_once $corePath . 'bootstrap.php';
}

if (class_exists(\MiniShop3\MiniShop3::class) && !$modx->services->has('ms3')) {
    $modx->getService('MiniShop3', \MiniShop3\MiniShop3::class);
}

header('Content-Type: application/json');

$raw = file_get_contents('php://input');
$raw = is_string($raw) ? $raw : '';
$contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

$payload = null;
if ($raw !== '') {
    $decoded = json_decode($raw, true);
    $payload = is_array($decoded) ? $decoded : null;
}
if ($payload === null && str_contains($contentType, 'application/x-www-form-urlencoded')) {
    $payload = $_POST;
}
if (!is_array($payload) || $payload === []) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $raw === '' ? 'Empty body' : 'Invalid payload']);
    exit;
}

$headers = [];
foreach ($_SERVER as $key => $value) {
    if (str_starts_with($key, 'HTTP_')) {
        $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
        $headers[$name] = (string) $value;
    }
}

try {
    $handler = new \Msp3PaymentSkeleton\Service\WebhookHandler($modx);
    $result = $handler->handle($raw, $payload, $headers);
} catch (\Throwable $e) {
    $modx->log(modX::LOG_LEVEL_ERROR, '[msp3PaymentSkeleton] Webhook failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal error']);
    exit;
}

http_response_code($result['http']);
echo json_encode([
    'success' => $result['ok'],
    'message' => $result['message'],
]);
