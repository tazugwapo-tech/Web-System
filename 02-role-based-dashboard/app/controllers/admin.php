<?php

// Permission locks on the matrix, so the admin can't break the clinic from the Roles page:
const ALWAYS_ON = ['dashboard.view', 'profile.manage_own'];                         // every role keeps these
const ADMIN_LOCKED_ON = ['users.manage', 'roles.manage', 'audit.view'];             // no admin lock-out
const ADMIN_LOCKED_OFF = ['consultation.write', 'records.view_patient', 'vitals.record', 'records.view_own'];   // privacy wall

function lock_state(array $role, array $permission): ?bool
{
    if (in_array($permission['code'], ALWAYS_ON, true)) return true;
    if ($role['name'] === 'admin' && in_array($permission['code'], ADMIN_LOCKED_ON, true)) return true;
    if ($role['name'] === 'admin' && in_array($permission['code'], ADMIN_LOCKED_OFF, true)) return false;
    return null;   // not locked
}

/** Role IDs from a form (checkboxes), keeping only real roles. */
function posted_roles(array $roles): array
{
    $ids = is_array($_POST['roles'] ?? null) ? $_POST['roles'] : [];
    return array_values(array_intersect(array_keys($roles), array_map('intval', array_filter($ids, 'is_string'))));
}

function admin_users(array $user): void
{
    $roles = [];
    foreach (rows('SELECT * FROM roles ORDER BY id') as $r) {
        $roles[(int) $r['id']] = $r;
    }
    $errors = [];
    $form = ['full_name' => '', 'email' => '', 'roles' => []];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $action = input('action', 20);
        if ($action === 'create') {
            $form = ['full_name' => input('full_name', 100), 'email' => mb_strtolower(input('email', 255)), 'roles' => posted_roles($roles)];
            $names = array_map(fn ($id) => $roles[$id]['name'], $form['roles']);
            if (mb_strlen($form['full_name']) < 2)                  $errors[] = 'Enter the full name.';
            if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
            if (!$form['roles'])                                    $errors[] = 'Give the account at least one role.';
            if ($pair = role_conflict($names))                      $errors[] = 'Separation of duties: one person can\'t be both ' . $pair[0] . ' and ' . $pair[1] . '.';
            if (!$errors && val('SELECT 1 FROM users WHERE email = ?', [$form['email']])) $errors[] = 'That email is already registered.';
            if (!$errors) {
                $temp = temp_password();
                q('INSERT INTO users (full_name, email, password_hash, must_change_password, created_at) VALUES (?, ?, ?, 1, ?)',
                    [$form['full_name'], $form['email'], hash_password($temp), now()]);
                $newId = (int) db()->lastInsertId();
                foreach ($form['roles'] as $roleId) {
                    q('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)', [$newId, $roleId]);
                }
                audit('user_created', $form['email'] . ' as ' . implode(' + ', array_map(fn ($id) => $roles[$id]['label'], $form['roles'])), (int) $user['id']);
                flash('ok', "Account created for {$form['full_name']}. Temporary password: $temp — share it privately; it must be changed at first sign-in.");
                redirect(url('admin/users'));
            }
        } else {
            $target = row('SELECT * FROM users WHERE id = ?', [(int) input('user_id', 10)]);
            if (!$target) {
                $errors[] = 'User not found.';
            } elseif ((int) $target['id'] === (int) $user['id']) {
                $errors[] = 'You can\'t change your own roles, status or password here — ask another administrator.';
            } elseif ($action === 'roles') {
                $newRoles = posted_roles($roles);
                $names = array_map(fn ($id) => $roles[$id]['name'], $newRoles);
                if (!$newRoles) {
                    $errors[] = 'Keep at least one role.';
                } elseif ($pair = role_conflict($names)) {
                    $errors[] = 'Separation of duties: one person can\'t be both ' . $pair[0] . ' and ' . $pair[1] . '.';
                } else {
                    $before = implode(' + ', role_labels((int) $target['id']));
                    db()->beginTransaction();
                    q('DELETE FROM user_roles WHERE user_id = ?', [$target['id']]);
                    foreach ($newRoles as $roleId) {
                        q('INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)', [$target['id'], $roleId]);
                    }
                    $after = implode(' + ', role_labels((int) $target['id']));
                    audit('roles_changed', "{$target['email']}: $before → $after", (int) $user['id']);
                    db()->commit();
                    flash('ok', "{$target['full_name']} now has: $after. It applies on their next click.");
                    redirect(url('admin/users'));
                }
            } elseif ($action === 'toggle') {
                $active = $target['is_active'] ? 0 : 1;
                q('UPDATE users SET is_active = ?, session_version = session_version + 1 WHERE id = ?', [$active, $target['id']]);
                audit($active ? 'user_activated' : 'user_deactivated', $target['email'], (int) $user['id']);
                flash('ok', $target['full_name'] . ($active ? ' can sign in again.' : ' was deactivated and signed out.'));
                redirect(url('admin/users'));
            } elseif ($action === 'reset') {
                $temp = temp_password();
                q('UPDATE users SET password_hash = ?, must_change_password = 1, session_version = session_version + 1 WHERE id = ?', [hash_password($temp), $target['id']]);
                audit('password_reset', $target['email'], (int) $user['id']);
                flash('ok', "New temporary password for {$target['full_name']}: $temp — they must change it at next sign-in.");
                redirect(url('admin/users'));
            }
        }
    }

    $filter = query('role');
    if (!in_array($filter, array_column($roles, 'name'), true)) {
        $filter = '';
    }
    $people = rows(
        'SELECT u.*, GROUP_CONCAT(r.id ORDER BY r.id) AS role_ids
           FROM users u JOIN user_roles ur ON ur.user_id = u.id JOIN roles r ON r.id = ur.role_id
          GROUP BY u.id' . ($filter !== '' ? ' HAVING SUM(r.name = ?) > 0' : '') . ' ORDER BY MIN(r.id), u.full_name',
        $filter !== '' ? [$filter] : []
    );
    render('users', compact('roles', 'people', 'errors', 'form', 'filter'), $user);
}

function admin_roles(array $user): void
{
    $roles = rows('SELECT * FROM roles ORDER BY id');
    $permissions = rows('SELECT * FROM permissions ORDER BY id');
    $matrix = [];
    foreach (rows('SELECT role_id, permission_id FROM role_permissions') as $rp) {
        $matrix[$rp['role_id'] . ':' . $rp['permission_id']] = true;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $posted = is_array($_POST['grant'] ?? null) ? $_POST['grant'] : [];
        $changes = 0;
        db()->beginTransaction();
        foreach ($roles as $role) {
            $ticked = is_array($posted[$role['id']] ?? null) ? $posted[$role['id']] : [];
            foreach ($permissions as $p) {
                $lock = lock_state($role, $p);
                $want = $lock ?? in_array((string) $p['id'], $ticked, true);   // locks win over the form
                $has = isset($matrix[$role['id'] . ':' . $p['id']]);
                if ($want && !$has) {
                    q('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)', [$role['id'], $p['id']]);
                    audit('permission_granted', "{$role['label']}: {$p['code']}", (int) $user['id']);
                    $changes++;
                } elseif (!$want && $has) {
                    q('DELETE FROM role_permissions WHERE role_id = ? AND permission_id = ?', [$role['id'], $p['id']]);
                    audit('permission_revoked', "{$role['label']}: {$p['code']}", (int) $user['id']);
                    $changes++;
                }
            }
        }
        db()->commit();
        flash('ok', $changes ? "Saved $changes change(s). Everyone with those roles gets them on their next click." : 'No changes.');
        redirect(url('admin/roles'));
    }

    $counts = [];
    foreach (rows('SELECT role_id, COUNT(*) AS n FROM user_roles GROUP BY role_id') as $c) {
        $counts[(int) $c['role_id']] = (int) $c['n'];
    }
    render('roles', compact('roles', 'permissions', 'matrix', 'counts'), $user);
}

function admin_audit(array $user): void
{
    $events = q('SELECT DISTINCT event FROM audit_log ORDER BY event')->fetchAll(PDO::FETCH_COLUMN);
    $filter = query('event');
    if (!in_array($filter, $events, true)) {   // allow-list: only events that exist
        $filter = '';
    }
    $list = rows(
        'SELECT l.*, u.full_name AS actor, p.full_name AS patient FROM audit_log l
      LEFT JOIN users u ON u.id = l.user_id LEFT JOIN users p ON p.id = l.patient_id'
        . ($filter !== '' ? ' WHERE l.event = ?' : '') . ' ORDER BY l.id DESC LIMIT 200',
        $filter !== '' ? [$filter] : []
    );
    render('audit', compact('events', 'filter', 'list'), $user);
}
