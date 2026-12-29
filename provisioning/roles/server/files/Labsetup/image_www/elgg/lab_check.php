<?php
require '/var/www/lab_private/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
$out = ['user' => null, 'flags' => []];
try {
    $pdo = lab_db();
    $user = lab_session_username($pdo);
    $out['user'] = $user;
    if ($user === 'alice') {
        $alice = lab_user_guid($pdo, 'alice');
        $samy = lab_user_guid($pdo, 'samy');
        if (!$alice || !$samy) throw new RuntimeException('Lab users not found');
        $flags = lab_flags();
        // Task 1: the payload must still be stored AND alert('...LAB1_XSS_EXECUTED...')
        // must actually have fired in Alice's browser on Samy's profile
        // (recorded by alert-log.php via lab_alert_hook.js).
        if (lab_profile_contains($pdo, $samy, ['<script', 'LAB1_XSS_EXECUTED', '</script>'])
            && lab_event_recorded('task1_alert')) {
            $out['flags']['task1'] = $flags['task1'];
        }
        // Harmless synthetic marker only. This does not read, validate, or transmit browser cookies.
        // Task 2: profile must reference the listener URL with a cookie expression
        // Task 2: Samy's profile must contain an <img> pointing at the listener on port 5555
        // and must reference document.cookie (cookie exfiltration).
        if (lab_profile_contains($pdo, $samy, ['<img', ':5555/?c=', 'document.cookie']))
            lab_issue_cookie(2, $flags['task2']);
<<<<<<< HEAD
        if (lab_is_friend($pdo, $alice, $samy)) $out['flags']['task4'] = $flags['task4'];
=======
        // Task 3: Samy must be in Alice's friends AND Samy's profile must still
        // hold the friend-add forging script, so the flag needs the XSS and not a
        // manual friend-add done by hand.
        if (lab_is_friend($pdo, $alice, $samy)
            && lab_profile_contains($pdo, $samy, ['<script', 'friends/add', '</script>'])) {
            $out['flags']['task4'] = $flags['task4'];
        }
>>>>>>> d646371 (v2)
        // Task 4: Alice's profile must contain the marker, AND Samy's profile must
        // contain the profile-edit forging script that produced it.
        if (lab_profile_contains($pdo, $alice, ['LAB5_PROFILE_UPDATED'])
            && lab_profile_contains($pdo, $samy, [
                '<script',
                'action/profile/edit',
                'LAB5_PROFILE_UPDATED',
                '</script>'
            ])) {
            $out['flags']['task5'] = $flags['task5'];
        }
        // Stricter Task 5 check
        if (lab_profile_contains($pdo, $alice, ['LAB6_XSS_WORM'])
            && lab_profile_contains($pdo, $samy, [
            '<script', 
            'id="worm"', // or id='worm'
            'document.getElementById', 
            'innerHTML',
            'LAB6_XSS_WORM',
            '</script>'
        ])) {
            $out['flags']['task6'] = $flags['task6'];
        }
    }
} catch (Throwable $e) {
    error_log('XSS lab_check error: ' . $e->getMessage());
    $out['error'] = 'lab check unavailable';
}
echo json_encode($out);
