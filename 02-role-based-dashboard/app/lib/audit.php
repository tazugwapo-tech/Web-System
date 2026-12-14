<?php
/**
 * Audit trail. Besides logins and admin changes it records every ACCESS DENIED and every time a
 * medical record is opened (record_viewed) — patients can see who looked at their record.
 */
function audit(string $event, ?string $details = null, ?int $userId = null, ?int $patientId = null, ?string $email = null): void
{
    q('INSERT INTO audit_log (user_id, patient_id, email, event, details, ip_address, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)', [
        $userId ?? ($_SESSION['uid'] ?? null), $patientId, $email,
        $event, $details === null ? null : mb_substr($details, 0, 255), client_ip(), now(),
    ]);
}

const AUDIT_LABELS = [
    'login'                  => ['Signed in', 'ok'],
    'login_failed'           => ['Failed sign-in', 'bad'],
    'login_locked'           => ['Sign-in locked', 'bad'],
    'logout'                 => ['Signed out', 'muted'],
    'session_ended'          => ['Session ended', 'muted'],
    'access_denied'          => ['ACCESS DENIED', 'bad'],
    'record_viewed'          => ['Medical record viewed', 'info'],
    'appointment_booked'     => ['Appointment booked', 'ok'],
    'appointment_cancelled'  => ['Appointment cancelled', 'warn'],
    'patient_checked_in'     => ['Patient checked in', 'info'],
    'vitals_recorded'        => ['Vital signs recorded', 'info'],
    'consultation_saved'     => ['Consultation notes saved', 'info'],
    'user_created'           => ['User created', 'ok'],
    'roles_changed'          => ['Roles changed', 'warn'],
    'user_activated'         => ['User activated', 'ok'],
    'user_deactivated'       => ['User deactivated', 'warn'],
    'password_reset'         => ['Password reset by admin', 'warn'],
    'password_changed'       => ['Password changed', 'ok'],
    'permission_granted'     => ['Permission granted', 'warn'],
    'permission_revoked'     => ['Permission revoked', 'warn'],
];

function audit_label(string $event): array
{
    return AUDIT_LABELS[$event] ?? [$event, 'muted'];
}
