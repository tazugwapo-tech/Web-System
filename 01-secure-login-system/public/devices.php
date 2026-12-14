<?php
require __DIR__ . '/../src/bootstrap.php';

use Lunas\Http\Request;
use Lunas\Security\Csrf;
use Lunas\View;

$user = $app->sessions()->requireUser();
$uid = (int) $user['id'];
$current = (int) $user['session_id'];

if (Request::isPost()) {
    Csrf::verify();
    $action = Request::post('action', 20);
    $id = (int) Request::post('id', 10);

    if ($action === 'revoke' && $id !== $current) {
        // The user_id is part of the UPDATE, so nobody can sign out someone else's session by changing the id.
        if ($app->sessions()->revoke($id, $uid, 'revoked_by_user')) {
            $app->log()->add('session_revoked', $uid, $user['email'], "session #$id");
            View::flash('ok', 'That device was signed out.');
        }
    } elseif ($action === 'revoke_others') {
        $count = $app->sessions()->revokeOthers($uid, $current, 'revoked_by_user');
        $app->log()->add('sessions_revoked_all', $uid, $user['email'], "$count session(s)");
        View::flash('ok', "Signed out of $count other device(s).");
    } elseif ($action === 'forget') {
        if ($app->trustedDevices()->forget($id, $uid)) {
            $app->log()->add('device_forgotten', $uid, $user['email']);
            View::flash('ok', 'That device will ask for a 2FA code again.');
        }
    }
    Request::redirect('devices.php');
}

$sessions = $app->sessions()->activeFor($uid);
$trusted = $app->trustedDevices()->listFor($uid);
$app->view()->render('devices', compact('user', 'sessions', 'trusted', 'current'));
