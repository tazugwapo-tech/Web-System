<?php
/**
 * Role-based access control.
 *
 *   users ──< user_roles >── roles ──< role_permissions >── permissions
 *
 * A user may hold SEVERAL roles (a nurse can also be a patient). Their permissions are the
 * union of all their roles' permissions. Code only ever asks for a PERMISSION, never a role name.
 */

function role_names(int $userId): array
{
    return q('SELECT r.name FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? ORDER BY r.id', [$userId])->fetchAll(PDO::FETCH_COLUMN);
}

function role_labels(int $userId): array
{
    return q('SELECT r.label FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ? ORDER BY r.id', [$userId])->fetchAll(PDO::FETCH_COLUMN);
}

/** All permission codes of all the user's roles — read from the database on every request. */
function permissions_of(int $userId): array
{
    static $cache = [];
    return $cache[$userId] ??= q(
        'SELECT DISTINCT p.code
           FROM user_roles ur
           JOIN role_permissions rp ON rp.role_id = ur.role_id
           JOIN permissions p ON p.id = rp.permission_id
          WHERE ur.user_id = ?',
        [$userId]
    )->fetchAll(PDO::FETCH_COLUMN);
}

function can(array $user, string $permission): bool
{
    return in_array($permission, permissions_of((int) $user['id']), true);
}

function can_any(array $user, array $permissions): bool
{
    return (bool) array_intersect($permissions, permissions_of((int) $user['id']));
}

/** Stops the request with 403 unless the user holds at least one of the permissions. */
function require_any(array $user, array $permissions, string $where): void
{
    if (!can_any($user, $permissions)) {
        deny($user, $where . ' needs ' . implode(' or ', $permissions));
    }
}

function deny(array $user, string $reason): void
{
    audit('access_denied', $reason, (int) $user['id']);
    abort(403, 'Access denied', 'Your role doesn\'t allow this. The attempt was recorded in the audit log.', $user);
}

/** Static Separation of Duty: would this set of roles break a conflict rule? Returns the conflicting pair or null. */
function role_conflict(array $roleNames): ?array
{
    foreach (ROLE_CONFLICTS as $pair) {
        if (!array_diff($pair, $roleNames)) {
            return $pair;
        }
    }
    return null;
}

// ── Object-level rules: depend on the record, not just the permission ────────

/** May this user open this appointment at all? */
function can_view_appointment(array $user, array $appt): bool
{
    return (can($user, 'appointment.view_own') && (int) $appt['patient_id'] === (int) $user['id'])
        || (can($user, 'appointment.view_assigned') && (int) $appt['doctor_id'] === (int) $user['id'])
        || can($user, 'appointment.view_all');
}

/** Vital signs: the patient, the nurses who record them, and the assigned doctor. */
function can_see_vitals(array $user, array $appt): bool
{
    return (can($user, 'records.view_own') && (int) $appt['patient_id'] === (int) $user['id'])
        || can($user, 'vitals.record')
        || (can($user, 'consultation.write') && (int) $appt['doctor_id'] === (int) $user['id']);
}

/** Diagnosis and prescription: the patient and the doctor who handles the visit — NOT the admin, NOT nurses. */
function can_see_notes(array $user, array $appt): bool
{
    return (can($user, 'records.view_own') && (int) $appt['patient_id'] === (int) $user['id'])
        || (can($user, 'consultation.write') && (int) $appt['doctor_id'] === (int) $user['id']);
}

/** A doctor may open a patient's full history only if the patient has an appointment with them. */
function treats_patient(array $doctor, int $patientId): bool
{
    return (bool) val('SELECT 1 FROM appointments WHERE doctor_id = ? AND patient_id = ? LIMIT 1', [$doctor['id'], $patientId]);
}
