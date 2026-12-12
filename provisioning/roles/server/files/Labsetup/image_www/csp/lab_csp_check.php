<?php
require '/var/www/lab_private/lib.php';
header('Content-Type: application/json');
header('Cache-Control: no-store');
$out = ['ok' => false];
try {
    $pdo = lab_db();
    $alice = lab_user_guid($pdo, 'alice');
    $samy = lab_user_guid($pdo, 'samy');
    $evidence = $alice && $samy
        && lab_profile_contains($pdo, $samy, ['LAB1_XSS_EXECUTED'])
        && lab_profile_contains($pdo, $samy, ['LAB2_HTTP_DEMO'])
        && lab_is_friend($pdo, $alice, $samy)
        && lab_profile_contains($pdo, $alice, ['LAB5_PROFILE_UPDATED'])
        && lab_profile_contains($pdo, $alice, ['<script', 'LAB6_XSS_WORM']);
    $host = 'www.example32c.com';
    if ($evidence && lab_csp_passes(lab_csp_fetch_policies($host), $host)) {
        $flags = lab_flags(); $out = ['ok' => true, 'flag' => $flags['task7']];
    } else $out['message'] = 'Complete the preceding lab tasks and verify the configured CSP policy.';
} catch (Throwable $e) {
    error_log('XSS CSP check error: ' . $e->getMessage());
    $out['error'] = 'lab check unavailable';
}
echo json_encode($out);
