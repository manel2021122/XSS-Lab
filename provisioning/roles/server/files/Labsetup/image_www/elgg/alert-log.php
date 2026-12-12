<?php
/* Receives alert() reports from lab_alert_hook.js and records Task 1 evidence.
 * Nothing the browser sends is trusted on its own: the user comes from the
 * Elgg session cookie, and Samy's stored profile must still hold the payload. */
require '/var/www/lab_private/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['recorded' => false]);
    exit;
}

$raw = (string) file_get_contents('php://input', false, null, 0, 4096);
$data = json_decode($raw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['recorded' => false]);
    exit;
}

$message = isset($data['message']) ? (string) $data['message'] : '';
$page    = isset($data['page']) ? (string) $data['page'] : '';
$path    = (string) parse_url($page, PHP_URL_PATH);

$recorded = false;
try {
    $pdo  = lab_db();
    $user = lab_session_username($pdo);

    if ($user === 'alice'
        && preg_match('#^/profile/samy(/|$)#i', $path)
        && strpos($message, 'LAB1_XSS_EXECUTED') !== false) {
        $samy = lab_user_guid($pdo, 'samy');
        if ($samy && lab_profile_contains($pdo, $samy, ['<script', 'LAB1_XSS_EXECUTED'])) {
            lab_record_event('task1_alert', [
                'user' => $user,
                'page' => $path,
                'message' => substr($message, 0, 200),
                'at' => gmdate('c'),
            ]);
            $recorded = true;
        }
    }
} catch (Throwable $e) {
    error_log('XSS alert-log error: ' . $e->getMessage());
}

echo json_encode(['recorded' => $recorded]);
