<?php
/**
 * THE ACCESS MAP. Every page and action, the HTTP methods it accepts, the function that handles it,
 * and the permission(s) needed (any one of a list is enough).
 *
 *   'public'    → no sign-in needed (only the login page)
 *   'signed_in' → any signed-in user
 *
 * A route that isn't listed here doesn't exist (404). There is no other way into the app.
 */
return [
    // route                    methods     handler                  who may use it
    'login'                 => ['GET|POST', 'auth_login',            'public'],
    'logout'                => ['POST',     'auth_logout',           'signed_in'],
    'dashboard'             => ['GET',      'dashboard_index',       'dashboard.view'],
    'profile'               => ['GET|POST', 'profile_edit',          'profile.manage_own'],

    'appointments'          => ['GET',      'appointments_index',    ['appointment.view_own', 'appointment.view_assigned', 'appointment.view_all']],
    'appointments/show'     => ['GET',      'appointments_show',     ['appointment.view_own', 'appointment.view_assigned', 'appointment.view_all']],
    'appointments/book'     => ['GET|POST', 'appointments_book',     'appointment.book'],
    'appointments/cancel'   => ['POST',     'appointments_cancel',   'appointment.cancel_own'],
    'appointments/checkin'  => ['POST',     'appointments_checkin',  'appointment.checkin'],

    'vitals/save'           => ['POST',     'vitals_save',           'vitals.record'],
    'consultation/save'     => ['POST',     'consultation_save',     'consultation.write'],
    'records'               => ['GET',      'records_own',           'records.view_own'],
    'patients/history'      => ['GET',      'patients_history',      'records.view_patient'],

    'admin/users'           => ['GET|POST', 'admin_users',           'users.manage'],
    'admin/roles'           => ['GET|POST', 'admin_roles',           'roles.manage'],
    'admin/audit'           => ['GET',      'admin_audit',           'audit.view'],
];
