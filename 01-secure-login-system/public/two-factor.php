<?php
require __DIR__ . '/../src/bootstrap.php';

use Lunas\Http\Request;
use Lunas\Security\Csrf;
use Lunas\Security\Totp;
use Lunas\View;

$user = $app->sessions()->requireUser();
$uid = (int) $user['id'];
$enabled = (int) $user['totp_enabled'] === 1;
$error = null;
$freshCodes = null;

if (Request::isPost()) {
    Csrf::verify();
    $action = Request::post('action', 20);
    $code = preg_replace('/\s+/', '', Request::post('code', 20));

    if ($action === 'enable' && !$enabled) {
        // 2FA turns on only after the user proves their app produces the right code.
        $secret = $_SESSION['totp_setup'] ?? '';
        $step = $secret !== '' ? Totp::check($secret, $code, null) : null;
        if ($step === null) {
            $error = 'That code didn\'t match. Make sure your phone\'s clock is set automatically, then type the newest code.';
        } else {
            $app->db()->run('UPDATE users SET totp_enabled = 1, totp_secret = ?, totp_last_step = ? WHERE id = ?', [$app->crypto()->encrypt($secret), $step, $uid]);
            unset($_SESSION['totp_setup']);
            $freshCodes = $app->recoveryCodes()->regenerate($uid);
            $app->log()->add('2fa_enabled', $uid, $user['email']);
            $enabled = true;
        }
    } elseif ($action === 'disable' && $enabled) {
        // Needs BOTH the password and a current code: a stolen session alone can't switch 2FA off.
        $secret = $app->crypto()->decrypt($user['totp_secret']);
        $codeOk = $secret !== null && Totp::check($secret, $code, $user['totp_last_step'] === null ? null : (int) $user['totp_last_step']) !== null;
        if (!$codeOk || !$app->hasher()->verify(Request::secret('password'), $user['password_hash'])) {
            $error = 'Wrong password or code. Two-factor authentication is still on.';
        } else {
            $app->db()->run('UPDATE users SET totp_enabled = 0, totp_secret = NULL, totp_last_step = NULL WHERE id = ?', [$uid]);
            $app->recoveryCodes()->clear($uid);
            $app->trustedDevices()->forgetAll($uid);
            $app->log()->add('2fa_disabled', $uid, $user['email']);
            View::flash('warn', 'Two-factor authentication is off. Your account is protected by your password only.');
            Request::redirect('security.php');
        }
    } elseif ($action === 'codes' && $enabled) {
        if (!$app->hasher()->verify(Request::secret('password'), $user['password_hash'])) {
            $error = 'Wrong password. Your old recovery codes still work.';
        } else {
            $freshCodes = $app->recoveryCodes()->regenerate($uid);
            $app->log()->add('2fa_codes_regenerated', $uid, $user['email']);
        }
    }
}

$secret = null;
$uri = null;
if (!$enabled) {
    // The new secret waits in the session until a correct code confirms it; only then is it saved (encrypted).
    $secret = $_SESSION['totp_setup'] ??= Totp::newSecret();
    $uri = Totp::uri($secret, $app->config('two_factor')['issuer'], $user['email']);
}
$remaining = $enabled ? $app->recoveryCodes()->remaining($uid) : 0;

$app->view()->render('two-factor', compact('user', 'enabled', 'error', 'freshCodes', 'secret', 'uri', 'remaining'));
